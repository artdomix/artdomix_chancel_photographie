<?php
declare(strict_types=1);

namespace App\Controller\Membre;

use App\Model\Entity\Moodboard;
use App\Model\Entity\Photo;
use App\Service\Image\PhotoUploader;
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
 * retirer : un moodboard devient alors un échange entre le photographe et son
 * client, et non plus une simple présentation.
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
        $this->set('maxPhotosMembre', self::MAX_PHOTOS_MEMBRE);
        $this->set('peutMettreEnFavori', $this->Authorization->can($moodboard, 'mettreEnFavori'));
        $this->set('favoris', $this->favorisDuMembre((int)$moodboard->id));
        $this->set('title', $moodboard->titre);
    }

    /**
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

        // Modération a priori, comme partout ailleurs sur le site : un retour
        // n'apparaît qu'une fois relu.
        $commentaire->valide = false;

        if ($commentaires->save($commentaire)) {
            $this->Flash->success(__('Merci, votre retour a bien été transmis.'));
        } else {
            $this->Flash->error(__("Votre retour n'a pas pu être enregistré."));
        }

        return $this->redirect(['action' => 'voir', $moodboard->id]);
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

        $photo = null;

        foreach ($moodboard->photos as $candidate) {
            if ($candidate->id === (int)$photoId) {
                $photo = $candidate;
                break;
            }
        }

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
