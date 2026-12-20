<?php
declare(strict_types=1);

namespace App\Controller\Membre;

use App\Model\Entity\Moodboard;
use App\Model\Entity\Photo;
use App\Model\Entity\User;
use App\Model\Enum\Role;
use App\Model\Enum\ThemeMoodboard;
use App\Model\Enum\TypeMoodboard;
use App\Model\Enum\Visibilite;
use App\Service\Image\PhotoUploader;
use App\Service\Notification\Notifieur;
use Cake\Event\EventInterface;
use Cake\Http\Exception\NotFoundException;
use Cake\Http\Response;

/**
 * Moodboards adressés au membre connecté.
 *
 * Le tableau de bord renvoyait jusqu'ici vers `/m/{jeton}`, c'est-à-dire le
 * chemin public — qui redemande le mot de passe d'un moodboard privé. Or le
 * destinataire est identifié : son compte suffit, et `MoodboardPolicy` est là
 * pour le dire.
 *
 * L'accès par lien reste servi par `App\Controller\MoodboardsController`, pour
 * les destinataires qui n'ont pas de compte.
 *
 * Le destinataire peut aussi y verser ses propres images d'inspiration et en
 * retirer, et chaque membre peut créer les siens. Un moodboard de préparation se
 * compose à plusieurs : les membres assignés le modifient ensemble.
 */
class MoodboardsController extends AppController
{
    /**
     * Plafond des photos qu'un membre peut verser dans un même moodboard.
     *
     * Chaque envoi produit une douzaine de dérivés sur un hébergement
     * mutualisé dont le disque est compté : sans limite, un moodboard pourrait
     * servir de stockage.
     */
    public const MAX_PHOTOS_MEMBRE = 40;

    /**
     * Moodboards qu'un membre peut créer.
     */
    public const MAX_MOODBOARDS = 20;

    /**
     * Membres qu'on peut assigner à un même moodboard.
     */
    public const MAX_MEMBRES = 10;

    /**
     * @param \Cake\Event\EventInterface $event Événement de démarrage.
     * @return void
     */
    public function beforeFilter(EventInterface $event): void
    {
        parent::beforeFilter($event);

        // Les photos partent une par une en JavaScript, et le favori bascule
        // par un bouton htmx : chaque requête porte l'en-tête CSRF, mais aucun
        // jeton de champs.
        $this->actionsJavascript(['ajouterPhoto', 'favori']);
    }

    /**
     * @param string|null $id Identifiant du moodboard.
     * @return void
     */
    public function voir(?string $id = null): void
    {
        $moodboard = $this->chargerMoodboard($id);

        $this->Authorization->authorize($moodboard, 'view');

        // Compteur en SQL direct : un `save()` toucherait `modified` et ferait
        // croire que le moodboard vient d'être édité.
        $this->fetchTable('Moodboards')->updateAll(['vues = vues + 1'], ['id' => $moodboard->id]);

        $this->set('moodboard', $moodboard);
        $this->set('commentaire', $this->fetchTable('MoodboardCommentaires')->newEmptyEntity());
        $this->set('peutCommenter', $this->Authorization->can($moodboard, 'commenter'));
        $this->set('peutGererPhotos', $this->Authorization->can($moodboard, 'gererPhotos'));
        $this->set('peutModifier', $this->Authorization->can($moodboard, 'modifier'));
        $this->set('peutAdministrer', $this->Authorization->can($moodboard, 'administrer'));
        // Qui compose le moodboard ne regarde pas un simple visiteur.
        $participe = $this->Authorization->can($moodboard, 'discuter');
        $this->set('participe', $participe);
        $this->set('modelesSeances', $participe ? $this->modelesDesSeances($moodboard) : []);
        $this->set('maxPhotosMembre', self::MAX_PHOTOS_MEMBRE);
        $this->set('saisiePosts', (string)$this->request->getSession()->consume('Moodboards.saisiePosts'));
        $this->set('peutMettreEnFavori', $this->Authorization->can($moodboard, 'mettreEnFavori'));
        $this->set('favoris', $this->favorisDuMembre((int)$moodboard->id));
        $this->set('title', $moodboard->titre);
    }

    /**
     * Crée un moodboard, privé et à soi.
     *
     * @return \Cake\Http\Response|null
     */
    public function creer(): ?Response
    {
        // Tout membre connecté peut créer : il n'y a encore rien à protéger.
        $this->Authorization->skipAuthorization();

        $moi = (int)$this->Authentication->getIdentity()->getIdentifier();
        $moodboards = $this->fetchTable('Moodboards');

        if ($moodboards->find()->where(['user_id' => $moi])->count() >= self::MAX_MOODBOARDS) {
            $this->Flash->error(__('Vous avez atteint la limite de {0} moodboards.', self::MAX_MOODBOARDS));

            return $this->redirect(['controller' => 'Tableau', 'action' => 'index']);
        }

        /** @var \App\Model\Entity\Moodboard $moodboard */
        $moodboard = $moodboards->newEmptyEntity();
        $moodboard->type = TypeMoodboard::Preparation;
        $moodboard->theme = ThemeMoodboard::MosaiqueFlip;

        if ($this->request->is('post')) {
            $moodboards->patchEntity($moodboard, $this->donneesPermises(true));
            $moodboard->user_id = $moi;
            $moodboard->visibilite = Visibilite::Prive;
            $moodboard->commentaires_actifs = true;

            if ($moodboards->save($moodboard)) {
                $this->Flash->success(__('Moodboard créé. Ajoutez-y vos photos.'));

                return $this->redirect(['action' => 'voir', $moodboard->id]);
            }

            $this->Flash->error(__("Le moodboard n'a pas pu être enregistré."));
        }

        $this->set(compact('moodboard'));
        $this->set('peutAdministrer', true);
        $this->set('title', 'Nouveau moodboard');

        return $this->render('formulaire');
    }

    /**
     * @param string|null $id Identifiant du moodboard.
     * @return \Cake\Http\Response|null
     */
    public function modifier(?string $id = null): ?Response
    {
        $moodboard = $this->chargerMoodboard($id);
        $this->Authorization->authorize($moodboard, 'modifier');
        $peutAdministrer = $this->Authorization->can($moodboard, 'administrer');

        if ($this->request->is(['post', 'put', 'patch'])) {
            $moodboards = $this->fetchTable('Moodboards');
            $moodboards->patchEntity($moodboard, $this->donneesPermises($peutAdministrer));

            if ($moodboards->save($moodboard, ['associated' => []])) {
                $this->Flash->success(__('Moodboard enregistré.'));

                return $this->redirect(['action' => 'voir', $moodboard->id]);
            }

            $this->Flash->error(__("Le moodboard n'a pas pu être enregistré."));
        }

        $this->set(compact('moodboard', 'peutAdministrer'));
        $this->set('title', 'Modifier le moodboard');

        return $this->render('formulaire');
    }

    /**
     * Champs qu'un membre peut changer.
     *
     * Liste blanche : la visibilité, le mot de passe ou le destinataire
     * n'appartiennent qu'au photographe, et le type décide de qui modifie.
     *
     * @param bool $avecType Le type est-il modifiable ?
     * @return array<string, mixed>
     */
    protected function donneesPermises(bool $avecType): array
    {
        return array_intersect_key(
            $this->request->getData(),
            array_flip(array_merge(
                ['titre', 'description', 'theme', 'liens_videos', 'liens_posts'],
                $avecType ? ['type'] : [],
            )),
        );
    }

    /**
     * Supprime le moodboard, et les photos de membres qui n'existaient que pour lui.
     *
     * @param string|null $id Identifiant du moodboard.
     * @param \App\Service\Image\PhotoUploader|null $uploader Service d'import.
     * @return \Cake\Http\Response|null
     */
    public function supprimer(?string $id = null, ?PhotoUploader $uploader = null): ?Response
    {
        $this->request->allowMethod('post');

        $moodboard = $this->chargerMoodboard($id);
        $this->Authorization->authorize($moodboard, 'administrer');

        $photos = $moodboard->photos;
        $this->fetchTable('Moodboards')->deleteOrFail($moodboard);

        foreach ($photos as $photo) {
            if ($uploader !== null && $this->estOrpheline($photo)) {
                $uploader->supprimer($photo);
            }
        }

        $this->Flash->success(__('Moodboard supprimé.'));

        return $this->redirect(['controller' => 'Tableau', 'action' => 'index']);
    }

    /**
     * Assigne un membre, désigné par son adresse.
     *
     * Par son adresse et non dans une liste : un membre n'a pas à savoir qui
     * d'autre a un compte sur le site.
     *
     * @param string|null $id Identifiant du moodboard.
     * @return \Cake\Http\Response|null
     */
    public function assigner(?string $id = null): ?Response
    {
        $this->request->allowMethod('post');

        $moodboard = $this->chargerMoodboard($id);
        $this->Authorization->authorize($moodboard, 'administrer');
        $retour = $this->redirect(['action' => 'voir', $moodboard->id]);

        if (count($moodboard->membres) >= self::MAX_MEMBRES) {
            $this->Flash->error(__('Un moodboard réunit {0} membres au plus.', self::MAX_MEMBRES));

            return $retour;
        }

        $email = $this->request->getData('email');
        /** @var \App\Model\Entity\User|null $membre */
        $membre = $this->fetchTable('Users')->find('actifs')
            ->where(['Users.email' => is_string($email) ? trim($email) : '', 'Users.role' => Role::Membre])
            ->first();

        if ($membre === null) {
            $this->Flash->error(__('Aucun membre n\'a cette adresse. Le photographe peut lui ouvrir un compte.'));

            return $retour;
        }

        $dejaLa = array_map(
            fn(User $m): int => $m->id,
            [...$moodboard->membres, ...$this->modelesDesSeances($moodboard)],
        );

        if (in_array($membre->id, [...$dejaLa, $moodboard->user_id, $moodboard->destinataire_id], true)) {
            $this->Flash->info(__('Cette personne participe déjà au moodboard.'));

            return $retour;
        }

        $this->fetchTable('Moodboards')->getAssociation('Membres')->link($moodboard, [$membre]);
        (new Notifieur())->signaler(
            $membre,
            __('Vous participez au moodboard « {0} »', $moodboard->titre),
            '/membre/moodboards/voir/' . $moodboard->id,
        );
        $this->Flash->success(__('Membre assigné et prévenu.'));

        return $retour;
    }

    /**
     * @param string|null $id Identifiant du moodboard.
     * @param string|null $membreId Compte à retirer.
     * @return \Cake\Http\Response|null
     */
    public function retirerMembre(?string $id = null, ?string $membreId = null): ?Response
    {
        $this->request->allowMethod('post');

        $moodboard = $this->chargerMoodboard($id);
        $this->Authorization->authorize($moodboard, 'administrer');

        $this->fetchTable('Moodboards')->getAssociation('Membres')->junction()
            ->deleteAll(['moodboard_id' => $moodboard->id, 'user_id' => (int)$membreId]);
        $this->Flash->success(__('Membre retiré du moodboard.'));

        return $this->redirect(['action' => 'voir', $moodboard->id]);
    }

    /**
     * Dépose un commentaire, qui peut citer une photo du moodboard.
     *
     * @param string|null $id Identifiant du moodboard.
     * @return \Cake\Http\Response|null
     */
    public function commenter(?string $id = null): ?Response
    {
        $this->request->allowMethod('post');

        $moodboard = $this->chargerMoodboard($id);

        // `commenter` recouvre déjà le droit de voir, et vérifie en plus que le
        // photographe a laissé les retours ouverts.
        $this->Authorization->authorize($moodboard, 'commenter');

        $commentaires = $this->fetchTable('MoodboardCommentaires');
        $commentaire = $commentaires->newEntity($this->request->getData());
        $commentaire->moodboard_id = $moodboard->id;
        $commentaire->user_id = $this->Authentication->getIdentity()->getIdentifier();
        $commentaire->photo_id = $moodboard->photo((int)$this->request->getData('photo_id'))?->id;

        // Ceux qui composent le moodboard discutent sans attendre ; un visiteur
        // passe par la relecture, comme partout ailleurs sur le site.
        $commentaire->valide = $this->Authorization->can($moodboard, 'discuter');

        if ($commentaires->save($commentaire)) {
            if ($commentaire->valide) {
                $this->annoncerCommentaire($moodboard);
            }

            $this->Flash->success($commentaire->valide
                ? __('Commentaire publié.')
                : __('Merci, votre retour a bien été transmis.'));
        } else {
            $this->Flash->error(__("Votre retour n'a pas pu être enregistré."));
        }

        return $this->redirect(['action' => 'voir', $moodboard->id]);
    }

    /**
     * Signale un commentaire aux autres participants, dans leur espace seulement :
     * un courriel par message d'une discussion serait vite insupportable.
     *
     * @param \App\Model\Entity\Moodboard $moodboard Moodboard commenté.
     * @return void
     */
    protected function annoncerCommentaire(Moodboard $moodboard): void
    {
        $moi = (int)$this->Authentication->getIdentity()->getIdentifier();
        $participants = array_map(
            fn(User $m): int => $m->id,
            [...$moodboard->membres, ...$this->modelesDesSeances($moodboard)],
        );
        $participants = array_diff(
            array_filter([...$participants, $moodboard->user_id, $moodboard->destinataire_id]),
            [$moi],
        );

        if ($participants === []) {
            return;
        }

        $comptes = $this->fetchTable('Users')->find('actifs')
            ->where(['Users.id IN' => $participants, 'Users.role' => Role::Membre])
            ->all();

        foreach ($comptes as $compte) {
            (new Notifieur())->signaler(
                $compte,
                __('Nouveau commentaire sur « {0} »', $moodboard->titre),
                '/membre/moodboards/voir/' . $moodboard->id,
                false,
            );
        }
    }

    /**
     * @param \App\Model\Entity\Moodboard $moodboard Moodboard visé.
     * @return list<\App\Model\Entity\User>
     */
    protected function modelesDesSeances(Moodboard $moodboard): array
    {
        /** @var \App\Model\Table\MoodboardsTable $moodboards */
        $moodboards = $this->fetchTable('Moodboards');

        return $moodboards->modelesDesSeances((int)$moodboard->id);
    }

    /**
     * Verse une photo du membre dans le moodboard.
     *
     * Une photo par requête, comme à l'import de l'admin : les dérivés sont
     * produits dans la foulée, et une requête qui en traiterait vingt
     * dépasserait les limites du mutualisé.
     *
     * La photo est enregistrée **inactive** : toutes les pages publiques passent
     * par `find('actives')`, elle n'apparaît donc ni au portfolio, ni dans la
     * recherche, ni dans le plan du site. Seul le moodboard la montre.
     *
     * @param string|null $id Identifiant du moodboard.
     * @param \App\Service\Image\PhotoUploader|null $uploader Service d'import.
     * @return \Cake\Http\Response|null
     */
    public function ajouterPhoto(?string $id = null, ?PhotoUploader $uploader = null): ?Response
    {
        $this->request->allowMethod('post');

        $moodboard = $this->chargerMoodboard($id);
        $this->Authorization->authorize($moodboard, 'gererPhotos');

        if ($this->nombrePhotosMembre($moodboard) >= self::MAX_PHOTOS_MEMBRE) {
            return $this->reponseEnvoi($moodboard, false, __(
                'Ce moodboard a atteint la limite de {0} photos envoyées.',
                self::MAX_PHOTOS_MEMBRE,
            ));
        }

        $fichier = $this->request->getUploadedFile('fichier');

        if ($fichier === null || $uploader === null) {
            return $this->reponseEnvoi($moodboard, false, __('Aucun fichier reçu.'));
        }

        $resultat = $uploader->importer($fichier, [
            'actif' => false,
            'user_id' => $this->Authentication->getIdentity()->getIdentifier(),
        ]);

        if (!$resultat->reussi || $resultat->photo === null) {
            return $this->reponseEnvoi($moodboard, false, $resultat->premiereErreur());
        }

        $liaisons = $this->fetchTable('MoodboardsPhotos');
        $dernier = $liaisons->find()
            ->where(['moodboard_id' => $moodboard->id])
            ->select(['ordre' => $liaisons->find()->func()->max('ordre')])
            ->disableHydration()
            ->first();

        // En fin de moodboard : les photos du photographe gardent leur place,
        // les ajouts du client viennent à la suite.
        $liaisons->saveOrFail($liaisons->newEntity([
            'moodboard_id' => $moodboard->id,
            'photo_id' => $resultat->photo->id,
            'ordre' => (int)($dernier['ordre'] ?? 0) + 1,
        ]));

        return $this->reponseEnvoi(
            $moodboard,
            true,
            (string)($resultat->photo->titre ?? __('Photo ajoutée')),
        );
    }

    /**
     * Ajoute des posts Instagram, Facebook ou TikTok, par leurs liens.
     *
     * Même droit que pour les photos : qui alimente le moodboard en images
     * l'alimente aussi en posts.
     *
     * @param string|null $id Identifiant du moodboard.
     * @return \Cake\Http\Response|null
     */
    public function ajouterPosts(?string $id = null): ?Response
    {
        $this->request->allowMethod('post');

        $moodboard = $this->chargerMoodboard($id);
        $this->Authorization->authorize($moodboard, 'gererPhotos');

        /** @var \App\Model\Table\MoodboardsTable $moodboards */
        $moodboards = $this->fetchTable('Moodboards');
        $resultat = $moodboards->ajouterPosts((int)$moodboard->id, $this->request->getData('liens_posts'));

        if (is_string($resultat)) {
            $this->Flash->error($resultat);
            // Rendue au formulaire : recoller dix liens pour une faute dans un
            // seul serait décourageant.
            $saisie = $this->request->getData('liens_posts');
            $this->request->getSession()->write('Moodboards.saisiePosts', is_string($saisie) ? mb_substr($saisie, 0, 4000) : '');
        } elseif ($resultat === 0) {
            $this->Flash->info(__('Aucun nouveau post : collez un lien qui n\'est pas déjà dans le moodboard.'));
        } else {
            $this->Flash->success(__('{0} post(s) ajouté(s) au moodboard.', $resultat));
        }

        return $this->redirect(['action' => 'voir', $moodboard->id]);
    }

    /**
     * Retire un post du moodboard.
     *
     * @param string|null $id Identifiant du moodboard.
     * @param string|null $postId Identifiant du post.
     * @return \Cake\Http\Response|null
     */
    public function retirerPost(?string $id = null, ?string $postId = null): ?Response
    {
        $this->request->allowMethod('post');

        $moodboard = $this->chargerMoodboard($id);
        $this->Authorization->authorize($moodboard, 'gererPhotos');

        $posts = $this->fetchTable('MoodboardPosts');
        $post = $posts->find()->where(['id' => (int)$postId, 'moodboard_id' => $moodboard->id])->first();

        if ($post === null) {
            throw new NotFoundException();
        }

        $posts->deleteOrFail($post);
        $this->Flash->success(__('Post retiré du moodboard.'));

        return $this->redirect(['action' => 'voir', $moodboard->id]);
    }

    /**
     * Retire une photo du moodboard.
     *
     * Le destinataire peut retirer n'importe quelle photo, y compris celles du
     * photographe : c'est son moodboard de travail. Une photo du photographe ne
     * fait que quitter le moodboard ; une photo envoyée par un membre, qui
     * n'existe que pour lui, est effacée avec ses fichiers dès que plus rien ne
     * s'en sert.
     *
     * @param string|null $id Identifiant du moodboard.
     * @param string|null $photoId Identifiant de la photo.
     * @param \App\Service\Image\PhotoUploader|null $uploader Service d'import.
     * @return \Cake\Http\Response|null
     */
    public function retirerPhoto(
        ?string $id = null,
        ?string $photoId = null,
        ?PhotoUploader $uploader = null,
    ): ?Response {
        $this->request->allowMethod('post');

        $moodboard = $this->chargerMoodboard($id);
        $this->Authorization->authorize($moodboard, 'gererPhotos');

        $liaisons = $this->fetchTable('MoodboardsPhotos');
        $liaison = $liaisons->find()
            ->where(['moodboard_id' => $moodboard->id, 'photo_id' => (int)$photoId])
            ->contain(['Photos'])
            ->first();

        if ($liaison === null) {
            throw new NotFoundException();
        }

        $liaisons->deleteOrFail($liaison);

        /** @var \App\Model\Entity\Photo $photo */
        $photo = $liaison->get('photo');

        if ($uploader !== null && $this->estOrpheline($photo)) {
            $uploader->supprimer($photo);
        }

        $this->Flash->success(__('Photo retirée du moodboard.'));

        return $this->redirect(['action' => 'voir', $moodboard->id]);
    }

    /**
     * Une photo envoyée par un membre, restée privée et qui n'est plus liée à
     * rien, peut quitter le disque.
     *
     * Les conditions sont cumulatives : si le photographe l'a activée, rangée
     * dans un album ou une galerie, ou gardée dans un autre moodboard, c'est
     * qu'il l'a adoptée — elle ne disparaît pas parce que le client la retire
     * d'ici.
     *
     * @param \App\Model\Entity\Photo $photo Photo retirée.
     * @return bool
     */
    protected function estOrpheline(Photo $photo): bool
    {
        if ($photo->user_id === null || $photo->actif) {
            return false;
        }

        foreach (['MoodboardsPhotos', 'AlbumsPhotos', 'GaleriesPhotos'] as $table) {
            if ($this->fetchTable($table)->exists(['photo_id' => $photo->id])) {
                return false;
            }
        }

        return true;
    }

    /**
     * @param \App\Model\Entity\Moodboard $moodboard Moodboard visé.
     * @return int
     */
    protected function nombrePhotosMembre(Moodboard $moodboard): int
    {
        return $this->fetchTable('MoodboardsPhotos')->find()
            ->innerJoinWith('Photos')
            ->where([
                'MoodboardsPhotos.moodboard_id' => $moodboard->id,
                'Photos.user_id IS NOT' => null,
            ])
            ->count();
    }

    /**
     * Réponse à un envoi : une ligne de compte rendu pour le script, qui envoie
     * les fichiers un à un ; une redirection pour le formulaire sans script.
     *
     * @param \App\Model\Entity\Moodboard $moodboard Moodboard visé.
     * @param bool $reussi Envoi abouti.
     * @param string $message Message à afficher.
     * @return \Cake\Http\Response|null
     */
    protected function reponseEnvoi(Moodboard $moodboard, bool $reussi, string $message): ?Response
    {
        if ($this->request->is('htmx')) {
            $this->set(compact('reussi', 'message'));

            return $this->render('/element/admin/ligne_import')
                ->withStatus($reussi ? 200 : 422);
        }

        $reussi
            ? $this->Flash->success(__('Photo ajoutée au moodboard.'))
            : $this->Flash->error($message);

        return $this->redirect(['action' => 'voir', $moodboard->id]);
    }

    /**
     * Met une photo du moodboard en favori, ou l'en retire.
     *
     * Le favori est personnel : il fait remonter la photo en tête du moodboard
     * pour son auteur seulement, sans toucher à l'ordre choisi par le
     * photographe ni à ce que voient les autres.
     *
     * @param string|null $id Identifiant du moodboard.
     * @param string|null $photoId Identifiant de la photo.
     * @return \Cake\Http\Response|null
     */
    public function favori(?string $id = null, ?string $photoId = null): ?Response
    {
        $this->request->allowMethod('post');

        $moodboard = $this->chargerMoodboard($id);
        $this->Authorization->authorize($moodboard, 'mettreEnFavori');

        $photo = $moodboard->photo((int)$photoId);

        // Seulement une photo du moodboard : sans ce contrôle, un identifiant
        // quelconque créerait un favori sur une photo que le membre ne voit pas.
        if ($photo === null) {
            throw new NotFoundException();
        }

        $favoris = $this->fetchTable('MoodboardFavoris');
        $cles = [
            'moodboard_id' => $moodboard->id,
            'photo_id' => $photo->id,
            'user_id' => (int)$this->Authentication->getIdentity()->getIdentifier(),
        ];
        $existant = $favoris->find()->where($cles)->first();

        if ($existant !== null) {
            $favoris->deleteOrFail($existant);
        } else {
            $favori = $favoris->newEmptyEntity();
            $favori->patch($cles, ['guard' => false]);
            $favoris->saveOrFail($favori);
        }

        $actif = $existant === null;

        if ($this->request->is('htmx')) {
            $this->set(compact('moodboard', 'photo', 'actif'));

            return $this->render('/element/membre/favori_moodboard');
        }

        $this->Flash->success($actif
            ? __('Photo ajoutée à vos favoris.')
            : __('Photo retirée de vos favoris.'));

        return $this->redirect(['action' => 'voir', $moodboard->id]);
    }

    /**
     * @param int $moodboardId Moodboard visé.
     * @return list<int>
     */
    protected function favorisDuMembre(int $moodboardId): array
    {
        $identite = $this->Authentication->getIdentity();

        if ($identite === null) {
            return [];
        }

        /** @var \App\Model\Table\MoodboardFavorisTable $favoris */
        $favoris = $this->fetchTable('MoodboardFavoris');

        return $favoris->photosFavorites($moodboardId, (int)$identite->getIdentifier());
    }

    /**
     * Charge le moodboard, ses photos rangées pour le membre connecté : ses
     * favoris d'abord, puis l'ordre du photographe — y compris parmi les
     * favoris, pour que l'ensemble reste stable d'une visite à l'autre.
     *
     * @param string|null $id Identifiant du moodboard.
     * @return \App\Model\Entity\Moodboard
     */
    protected function chargerMoodboard(?string $id): Moodboard
    {
        $favoris = $this->favorisDuMembre((int)$id);

        /** @var \App\Model\Entity\Moodboard|null $moodboard */
        $moodboard = $this->fetchTable('Moodboards')->find()
            ->where(['Moodboards.id' => (int)$id])
            ->contain([
                'Photos' => function ($q) use ($favoris) {
                    if ($favoris !== []) {
                        $q->orderByAsc($q->expr()->case()
                            ->when(['Photos.id IN' => $favoris])
                            ->then(0, 'integer')
                            ->else(1, 'integer'));
                    }

                    return $q->orderBy(['MoodboardsPhotos.ordre' => 'ASC']);
                },
                'Users',
                'Destinataires',
                'Membres',
                'MoodboardVideos',
                'MoodboardPosts',
                'MoodboardCommentaires' => fn($q) => $q
                    ->where(['MoodboardCommentaires.valide' => true])
                    ->orderBy(['MoodboardCommentaires.created' => 'ASC']),
            ])
            ->first();

        if ($moodboard === null || $moodboard->estExpire()) {
            throw new NotFoundException();
        }

        return $moodboard;
    }
}
