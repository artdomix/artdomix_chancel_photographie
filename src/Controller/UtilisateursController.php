<?php
declare(strict_types=1);

namespace App\Controller;

use App\Mailer\UtilisateurMailer;
use App\Model\Entity\User;
use App\Model\Enum\Role;
use App\Model\Table\UsersTable;
use App\Service\Compte\LienConnexion;
use Cake\Event\EventInterface;
use Cake\Http\Response;
use Cake\I18n\DateTime;
use Cake\Routing\Router;
use Cake\Utility\Security;
use Throwable;

/**
 * Connexion, déconnexion et réinitialisation de mot de passe.
 *
 * Le contrôleur vit hors préfixe : la même page de connexion sert aux
 * administrateurs et aux membres, la redirection après connexion dépend ensuite
 * du rôle.
 *
 * @property \App\Model\Table\UsersTable $Users
 */
class UtilisateursController extends AppController
{
    /**
     * Déclarée explicitement : depuis PHP 8.2, affecter une propriété non
     * déclarée émet une dépréciation.
     *
     * @var \App\Model\Table\UsersTable
     */
    protected UsersTable $Users;

    /**
     * @param \Cake\Event\EventInterface $event Événement de démarrage.
     * @return void
     */
    public function beforeFilter(EventInterface $event): void
    {
        parent::beforeFilter($event);

        $this->Users = $this->fetchTable('Users');
        $this->autoriserPublic(['connexion', 'motDePasseOublie', 'reinitialiser', 'acces']);
    }

    /**
     * @return \Cake\Http\Response|null
     */
    public function connexion(): ?Response
    {
        $resultat = $this->Authentication->getResult();

        if ($resultat !== null && $resultat->isValid()) {
            $utilisateur = $this->Authentication->getIdentity()->getOriginalData();

            $this->Users->updateAll(
                ['derniere_connexion' => new DateTime()],
                ['id' => $utilisateur->id],
            );

            // `redirect` est fourni par le middleware quand l'utilisateur visait
            // une page protégée. getLoginRedirect() valide que la cible est
            // interne : un `?redirect=https://ailleurs` serait sinon un tremplin
            // pour du hameçonnage.
            $cible = $this->Authentication->getLoginRedirect() ?? $this->accueilSelonRole($utilisateur->role);

            return $this->redirect($cible);
        }

        if ($this->request->is('post')) {
            $this->Flash->error(__('Identifiants incorrects.'));
        }

        $this->viewBuilder()->setLayout('connexion');

        return null;
    }

    /**
     * @return \Cake\Http\Response|null
     */
    public function deconnexion(): ?Response
    {
        $this->Authorization->skipAuthorization();
        $this->Authentication->logout();
        $this->request->getSession()->delete(LienConnexion::SESSION);
        $this->Flash->success(__('Vous êtes déconnecté.'));

        return $this->redirect(['action' => 'connexion']);
    }

    /**
     * Connexion par le lien que le photographe a remis au membre.
     *
     * @param string|null $jeton Jeton du lien.
     * @return \Cake\Http\Response|null
     */
    public function acces(?string $jeton = null): ?Response
    {
        // Le photographe qui essaie le lien perdrait sa propre session.
        $actuel = $this->Authentication->getIdentity()?->getOriginalData();

        if ($actuel instanceof User && $actuel->role === Role::Admin) {
            $this->Flash->info(__('Ce lien est à transmettre au membre. Pour l\'essayer, ouvrez-le en navigation privée.'));

            return $this->redirect($this->accueilSelonRole(Role::Admin));
        }

        $liens = new LienConnexion();
        $compte = $liens->trouver((string)$jeton);

        if ($compte === null) {
            $this->Flash->error(__('Ce lien est invalide ou a expiré. Demandez-en un nouveau au photographe.'));

            return $this->redirect(['action' => 'connexion']);
        }

        $this->Authentication->setIdentity($compte);
        $liens->ouvrirSession($this->request->getSession(), $compte);
        $this->Users->updateAll(['derniere_connexion' => new DateTime()], ['id' => $compte->id]);

        return $this->redirect($this->accueilSelonRole($compte->role));
    }

    /**
     * Demande de réinitialisation.
     *
     * @return \Cake\Http\Response|null
     */
    public function motDePasseOublie(): ?Response
    {
        if ($this->request->is('post')) {
            $email = (string)$this->request->getData('email');
            $utilisateur = $this->Users->find('actifs')->where(['email' => $email])->first();

            if ($utilisateur !== null) {
                $utilisateur->token = bin2hex(Security::randomBytes(32));
                $utilisateur->token_expire = (new DateTime())->addHours(2);
                $this->Users->save($utilisateur);

                $this->envoyerLienReinitialisation($utilisateur);
            }

            // Le message est identique que l'adresse existe ou non : répondre
            // différemment permettrait d'énumérer les comptes du site.
            $this->Flash->success(__('Si un compte existe pour cette adresse, un lien vient de vous être envoyé.'));

            return $this->redirect(['action' => 'connexion']);
        }

        $this->viewBuilder()->setLayout('connexion');

        return null;
    }

    /**
     * Saisie du nouveau mot de passe.
     *
     * @param string|null $token Jeton reçu par e-mail.
     * @return \Cake\Http\Response|null
     */
    public function reinitialiser(?string $token = null): ?Response
    {
        $utilisateur = $token === null ? null : $this->Users->find()
            ->where([
                'token' => $token,
                'token_expire >' => new DateTime(),
                'actif' => true,
            ])
            ->first();

        if ($utilisateur === null) {
            $this->Flash->error(__('Ce lien est invalide ou a expiré.'));

            return $this->redirect(['action' => 'motDePasseOublie']);
        }

        if ($this->request->is(['post', 'put'])) {
            $this->Users->patchEntity($utilisateur, [
                'password' => $this->request->getData('password'),
            ], ['validate' => 'motDePasse']);

            // Le jeton est brûlé dès qu'il a servi : un lien de réinitialisation
            // ne doit fonctionner qu'une fois.
            $utilisateur->token = null;
            $utilisateur->token_expire = null;

            if ($this->Users->save($utilisateur)) {
                $this->Flash->success(__('Mot de passe mis à jour, vous pouvez vous connecter.'));

                return $this->redirect(['action' => 'connexion']);
            }

            $this->Flash->error(__('Mot de passe refusé, merci de réessayer.'));
        }

        $this->set(compact('utilisateur', 'token'));
        $this->viewBuilder()->setLayout('connexion');

        return null;
    }

    /**
     * @param \App\Model\Enum\Role $role Rôle de l'utilisateur connecté.
     * @return array<string, mixed>
     */
    protected function accueilSelonRole(Role $role): array
    {
        return $role === Role::Admin
            ? ['prefix' => 'Admin', 'controller' => 'Tableau', 'action' => 'index']
            : ['prefix' => 'Membre', 'controller' => 'Tableau', 'action' => 'index'];
    }

    /**
     * @param \App\Model\Entity\User $utilisateur Destinataire.
     * @return void
     */
    protected function envoyerLienReinitialisation(User $utilisateur): void
    {
        $lien = Router::url([
            'prefix' => false,
            'controller' => 'Utilisateurs',
            'action' => 'reinitialiser',
            $utilisateur->token,
        ], true);

        // L'échec d'envoi est journalisé, jamais propagé. Sans ce garde-fou, un
        // SMTP en panne faisait remonter une erreur 500 **uniquement** quand
        // l'adresse existait, là où une adresse inconnue redirigeait
        // normalement : la différence de réponse suffisait à énumérer les
        // comptes du site, ce que la réponse indifférenciée plus haut cherche
        // précisément à empêcher.
        try {
            (new UtilisateurMailer())->send('reinitialisation', [$utilisateur, $lien]);
        } catch (Throwable $e) {
            $this->log(
                sprintf('Lien de réinitialisation non envoyé à %s : %s', $utilisateur->email, $e->getMessage()),
                'warning',
            );
        }
    }
}
