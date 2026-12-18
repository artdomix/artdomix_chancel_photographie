<?php
declare(strict_types=1);

namespace App\Controller\Admin;

use App\Model\Entity\User;
use App\Model\Enum\Role;
use App\Service\Compte\LienAcces;
use App\Service\Compte\LienConnexion;
use Cake\Datasource\EntityInterface;
use Cake\Http\Response;
use Cake\Utility\Security;
use Throwable;

/**
 * Comptes d'accès : administrateurs et membres.
 *
 * Sans cet écran, aucun compte client ne pouvait être créé depuis le site — or
 * une galerie de proofing doit être adressée à un membre. Il fallait passer par
 * `bin/cake console`, ce que le README documentait faute de mieux.
 *
 * Deux protections encadrent la section, parce qu'une erreur ici coupe l'accès
 * au site : on ne peut ni retirer son propre rôle d'administrateur, ni
 * désactiver ou supprimer son propre compte.
 *
 * Au formulaire générique s'ajoutent une liste à soi (recherche, filtre par
 * rôle), une fiche par compte (ses galeries, ses moodboards, ses actions) et
 * l'envoi d'un lien d'accès : le titulaire choisit lui-même son mot de passe,
 * que l'administrateur n'a ainsi jamais à inventer ni à transmettre.
 */
class UsersController extends CrudController
{
    /**
     * Garde le lien de connexion entre sa création et son affichage.
     */
    protected const SESSION_LIEN = 'Admin.lienConnexion';

    /**
     * Le compte en cours de création recevra un lien d'accès une fois
     * enregistré (mot de passe laissé vide).
     */
    protected bool $inviter = false;

    protected string $modele = 'Users';

    protected string $sectionTitre = 'Comptes';

    protected string $sectionSingulier = 'compte';

    protected array $tri = ['Users.role' => 'ASC', 'Users.email' => 'ASC'];

    protected array $colonnes = [
        'email' => 'Adresse',
        'nom' => 'Nom',
        'role' => 'Rôle',
        'derniere_connexion' => 'Dernière connexion',
        'actif' => 'Actif',
    ];

    /**
     * @param \Cake\Datasource\EntityInterface $entite Entité en cours d'édition.
     * @return array<string, array<string, mixed>>
     */
    protected function champs(EntityInterface $entite): array
    {
        return [
            'email' => ['label' => 'Adresse électronique'],
            'prenom' => ['label' => 'Prénom'],
            'nom' => [],
            'societe' => ['label' => 'Société'],
            'telephone' => ['label' => 'Téléphone'],
            'role' => [
                'type' => 'select',
                'options' => Role::options(),
                'label' => 'Rôle',
                // Se rétrograder soi-même fermerait l'administration à clé.
                'disabled' => $this->estSoiMeme($entite),
                'aide' => $this->estSoiMeme($entite)
                    ? 'Vous ne pouvez pas changer votre propre rôle.'
                    : 'Un administrateur accède à tout le back-office.',
            ],
            'password' => [
                'type' => 'password',
                'value' => '',
                'label' => 'Mot de passe',
                'required' => false,
                'autocomplete' => 'new-password',
                'aide' => $entite->isNew()
                    ? 'Laisser vide pour envoyer au titulaire un lien où choisir lui-même son mot de passe.'
                    : 'Laisser vide pour conserver le mot de passe actuel.',
            ],
            'actif' => [
                'label' => 'Compte actif',
                'disabled' => $this->estSoiMeme($entite),
            ],
        ];
    }

    /**
     * @param array<string, mixed> $donnees Données brutes du formulaire.
     * @param \Cake\Datasource\EntityInterface $entite Entité visée.
     * @return array<string, mixed>
     */
    protected function preparerDonnees(array $donnees, EntityInterface $entite): array
    {
        // Champ vide sur une modification = « ne pas changer ». Sans ce retrait,
        // chaque enregistrement écraserait le mot de passe par une chaîne vide.
        if (!$entite->isNew() && ($donnees['password'] ?? '') === '') {
            unset($donnees['password']);
        }

        // Champ vide à la création = invitation. Le compte reçoit un mot de
        // passe aléatoire que personne ne connaîtra, puis un lien pour choisir
        // le sien.
        $this->inviter = $entite->isNew() && ($donnees['password'] ?? '') === '';

        if ($this->inviter) {
            $donnees['password'] = bin2hex(Security::randomBytes(32));
        }

        return $donnees;
    }

    /**
     * @param \Cake\Datasource\EntityInterface $entite Entité déjà patchée.
     * @param array<string, mixed> $donnees Données du formulaire.
     * @return void
     */
    protected function avantEnregistrement(EntityInterface $entite, array $donnees): void
    {
        // `role` est délibérément hors de l'assignation en masse : il est posé
        // ici, explicitement, après avoir écarté le cas du compte courant. Un
        // champ `role` glissé dans une requête ne peut donc rien promouvoir.
        if ($this->estSoiMeme($entite)) {
            $entite->set('actif', true);

            return;
        }

        $role = Role::tryFrom((string)($donnees['role'] ?? ''));

        if ($role !== null) {
            $entite->set('role', $role);
        } elseif ($entite->isNew()) {
            $entite->set('role', Role::Membre);
        }
    }

    /**
     * @param \Cake\Datasource\EntityInterface $entite Compte enregistré.
     * @param array<string, mixed> $donnees Données du formulaire.
     * @return void
     */
    protected function apresEnregistrement(EntityInterface $entite, array $donnees): void
    {
        if ($this->inviter && $entite instanceof User) {
            $this->envoyerAcces($entite);
        }
    }

    /**
     * Comptes, avec recherche et filtre par rôle.
     *
     * @return void
     */
    public function index(): void
    {
        $recherche = trim((string)$this->request->getQuery('q', ''));
        $role = Role::tryFrom((string)$this->request->getQuery('role', ''));
        $users = $this->fetchTable('Users');

        $requete = $users->find()->orderBy($this->tri);

        if ($recherche !== '') {
            $motif = '%' . str_replace(['%', '_'], ['\\%', '\\_'], $recherche) . '%';
            $requete->where(['OR' => [
                'Users.email LIKE' => $motif,
                'Users.nom LIKE' => $motif,
                'Users.prenom LIKE' => $motif,
                'Users.societe LIKE' => $motif,
            ]]);
        }

        // Comptés après la recherche, avant le filtre : les onglets disent
        // combien d'administrateurs et de membres correspondent à ce qu'on
        // cherche.
        $compteurs = ['tous' => (clone $requete)->count()];

        foreach (Role::cases() as $cas) {
            $compteurs[$cas->value] = (clone $requete)->where(['Users.role' => $cas])->count();
        }

        if ($role !== null) {
            $requete->where(['Users.role' => $role]);
        }

        $this->set('comptes', $this->paginate($requete, ['limit' => 40]));
        $this->set(compact('recherche', 'role', 'compteurs'));
        $this->set('title', 'Comptes');
    }

    /**
     * Fiche d'un compte : qui c'est, ce qui lui est adressé, ce qu'on peut en
     * faire.
     *
     * @param string|null $id Identifiant du compte.
     * @return void
     */
    public function voir(?string $id = null): void
    {
        /** @var \App\Model\Entity\User $compte */
        $compte = $this->parId((string)$id);

        $this->set('compte', $compte);
        $this->set('soiMeme', $this->estSoiMeme($compte));
        $this->set('galeries', $this->fetchTable('Galeries')->find()
            ->where(['Galeries.client_id' => $compte->id])
            ->orderBy(['Galeries.created' => 'DESC'])
            ->all());
        $this->set('moodboards', $this->fetchTable('Moodboards')->find()
            ->where(['Moodboards.destinataire_id' => $compte->id])
            ->orderBy(['Moodboards.created' => 'DESC'])
            ->all());
        $this->set('fiche', $this->fetchTable('Modeles')->find()
            ->where(['Modeles.user_id' => $compte->id])
            ->first());
        $this->set('nbFavoris', $this->fetchTable('GalerieFavoris')->find()
            ->where(['user_id' => $compte->id])->count());
        $this->set('nbRetours', $this->fetchTable('GalerieCommentaires')->find()
            ->where(['user_id' => $compte->id])->count()
            + $this->fetchTable('MoodboardCommentaires')->find()->where(['user_id' => $compte->id])->count());
        $this->set('lienEnCours', $compte->token !== null && $compte->token_expire !== null
            && $compte->token_expire->isFuture());
        $this->set('lienConnexionActif', $compte->lien_connexion_expire?->isFuture() ?? false);

        // Montré une seule fois, juste après sa création : la base n'en garde que
        // l'empreinte.
        $cree = $this->request->getSession()->consume(self::SESSION_LIEN);
        $this->set('lienConnexion', ($cree['compte'] ?? null) === $compte->id ? $cree['lien'] : null);
        $this->set('title', $compte->nom_complet ?: $compte->email);
    }

    /**
     * Crée un lien de connexion sans mot de passe, à copier et à transmettre.
     *
     * @param string|null $id Identifiant du compte.
     * @return \Cake\Http\Response|null
     */
    public function creerLienConnexion(?string $id = null): ?Response
    {
        $this->request->allowMethod('post');

        /** @var \App\Model\Entity\User $compte */
        $compte = $this->parId((string)$id);

        if ($compte->role !== Role::Membre || !$compte->actif) {
            $this->Flash->error(__('Ce lien est réservé aux membres dont le compte est actif.'));

            return $this->redirect(['action' => 'voir', $compte->id]);
        }

        $this->request->getSession()->write(self::SESSION_LIEN, [
            'compte' => $compte->id,
            'lien' => (new LienConnexion())->creer($compte),
        ]);

        return $this->redirect(['action' => 'voir', $compte->id]);
    }

    /**
     * @param string|null $id Identifiant du compte.
     * @return \Cake\Http\Response|null
     */
    public function revoquerLienConnexion(?string $id = null): ?Response
    {
        $this->request->allowMethod('post');

        /** @var \App\Model\Entity\User $compte */
        $compte = $this->parId((string)$id);
        (new LienConnexion())->revoquer($compte);
        $this->Flash->success(__('Lien révoqué. Les sessions ouvertes avec lui sont fermées.'));

        return $this->redirect(['action' => 'voir', $compte->id]);
    }

    /**
     * Envoie au titulaire un lien où choisir son mot de passe.
     *
     * @param string|null $id Identifiant du compte.
     * @return \Cake\Http\Response|null
     */
    public function envoyerLien(?string $id = null): ?Response
    {
        $this->request->allowMethod('post');

        /** @var \App\Model\Entity\User $compte */
        $compte = $this->parId((string)$id);

        // La page où l'on choisit son mot de passe n'accepte que les comptes
        // actifs : un lien envoyé à un compte désactivé mènerait à une erreur.
        if (!$compte->actif) {
            $this->Flash->error(__('Activez d\'abord ce compte : son lien ne fonctionnerait pas.'));

            return $this->redirect(['action' => 'voir', $compte->id]);
        }

        if ($this->envoyerAcces($compte)) {
            $this->Flash->success(__('Lien envoyé à {0}, valable {1} jours.', $compte->email, LienAcces::JOURS));
        }

        return $this->redirect(['action' => 'voir', $compte->id]);
    }

    /**
     * Pose un jeton d'accès sur le compte et l'envoie par courriel.
     *
     * Un échec d'envoi est signalé à l'administrateur, contrairement à la
     * réinitialisation publique : ici, personne ne cherche à savoir si
     * l'adresse existe, et l'administrateur doit savoir que le client n'a
     * rien reçu.
     *
     * @param \App\Model\Entity\User $compte Compte visé.
     * @return bool
     */
    protected function envoyerAcces(User $compte): bool
    {
        $acces = new LienAcces();
        $lien = $acces->creer($compte);

        try {
            $acces->envoyer($compte, $lien);
        } catch (Throwable $e) {
            $this->log(sprintf('Lien d\'accès non envoyé à %s : %s', $compte->email, $e->getMessage()), 'warning');
            $this->Flash->error(__(
                'Le courriel n\'a pas pu partir ({0}). Le lien reste valable : {1}',
                $e->getMessage(),
                $lien,
            ));

            return false;
        }

        return true;
    }

    /**
     * @param string|null $id Identifiant du compte.
     * @return \Cake\Http\Response|null
     */
    public function supprimer(?string $id = null): ?Response
    {
        $this->request->allowMethod(['post', 'delete']);

        if ($this->estSoiMeme($this->parId((string)$id))) {
            $this->Flash->error(__('Vous ne pouvez pas supprimer votre propre compte.'));

            return $this->redirect(['action' => 'index']);
        }

        return parent::supprimer($id);
    }

    /**
     * @param string|null $id Identifiant du compte.
     * @return \Cake\Http\Response|null
     */
    public function basculer(?string $id = null): ?Response
    {
        $this->request->allowMethod('post');
        $compte = $this->parId((string)$id);
        // Retour à la page d'où l'on vient : la liste ou la fiche du compte.
        $retour = $this->referer(['action' => 'index'], true);

        if ($this->estSoiMeme($compte)) {
            $this->Flash->error(__('Vous ne pouvez pas désactiver votre propre compte.'));

            return $this->redirect($retour);
        }

        $compte->set('actif', !$compte->get('actif'));

        if ($this->fetchTable('Users')->save($compte)) {
            $this->Flash->success($compte->get('actif') ? __('Compte activé.') : __('Compte désactivé.'));
        } else {
            $this->Flash->error(__("L'état du compte n'a pas pu être changé."));
        }

        return $this->redirect($retour);
    }

    /**
     * @param \Cake\Datasource\EntityInterface $entite Compte visé.
     * @return bool
     */
    protected function estSoiMeme(EntityInterface $entite): bool
    {
        if ($entite->isNew()) {
            return false;
        }

        return (int)$entite->get('id') === (int)$this->Authentication->getIdentity()?->getIdentifier();
    }
}
