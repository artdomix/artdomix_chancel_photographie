<?php
declare(strict_types=1);

namespace App\Test\TestCase\Controller;

use App\Model\Entity\User;
use App\Model\Enum\Role;
use App\Service\Compte\LienConnexion;
use Cake\I18n\DateTime;
use Cake\ORM\TableRegistry;
use Cake\TestSuite\IntegrationTestTrait;
use Cake\TestSuite\TestCase;

/**
 * Lien de connexion sans mot de passe : trois jours, sessions de six heures.
 */
class LienConnexionTest extends TestCase
{
    use IntegrationTestTrait;

    protected const DOMAINE = '@lien-connexion.test';

    protected User $admin;

    protected User $membre;

    /**
     * @return void
     */
    public function setUp(): void
    {
        parent::setUp();
        $this->nettoyer();
        $this->admin = $this->creerCompte('admin', Role::Admin);
        $this->membre = $this->creerCompte('membre', Role::Membre);
    }

    /**
     * @return void
     */
    public function tearDown(): void
    {
        $this->nettoyer();
        parent::tearDown();
    }

    /**
     * @return void
     */
    protected function nettoyer(): void
    {
        TableRegistry::getTableLocator()->get('Users')->deleteAll(['email LIKE' => '%' . self::DOMAINE]);
    }

    /**
     * @param string $nom Début de l'adresse.
     * @param \App\Model\Enum\Role $role Rôle.
     * @return \App\Model\Entity\User
     */
    protected function creerCompte(string $nom, Role $role): User
    {
        $users = TableRegistry::getTableLocator()->get('Users');
        $compte = $users->newEntity(['email' => $nom . self::DOMAINE, 'password' => 'mot-de-passe-de-test']);
        $compte->role = $role;

        // Relu : les valeurs par défaut de la base manquent à l'entité créée.
        return $users->get($users->saveOrFail($compte)->id);
    }

    /**
     * @return string Chemin d'un nouveau lien.
     */
    protected function chemin(): string
    {
        return (string)parse_url((new LienConnexion())->creer($this->membre), PHP_URL_PATH);
    }

    /**
     * Session telle que le lien l'ouvre.
     *
     * @param int $fin Fin de la session.
     * @return void
     */
    protected function sessionParLien(int $fin): void
    {
        $this->session([
            'Auth' => $this->membre,
            LienConnexion::SESSION => [
                'compte' => $this->membre->id, 'lien' => $this->membre->lien_connexion, 'fin' => $fin,
            ],
        ]);
    }

    /**
     * @return void
     */
    public function testLAdminCreeUnLienMontreUneSeuleFois(): void
    {
        $this->session(['Auth' => $this->admin]);
        $this->enableCsrfToken();
        $this->enableSecurityToken();
        $this->enableRetainFlashMessages();

        $this->post('/admin/users/creer-lien-connexion/' . $this->membre->id);
        $this->assertRedirect('/admin/users/voir/' . $this->membre->id);
        $lien = (string)$_SESSION['Admin']['lienConnexion']['lien'];

        $membre = TableRegistry::getTableLocator()->get('Users')->get($this->membre->id);
        $this->assertStringNotContainsString((string)$membre->lien_connexion, $lien);
        $this->assertEqualsWithDelta(3 * 86400, $membre->lien_connexion_expire->getTimestamp() - time(), 600);

        $this->session(['Admin' => ['lienConnexion' => ['compte' => $membre->id, 'lien' => $lien]]]);
        $this->get('/admin/users/voir/' . $membre->id);
        $this->assertResponseContains($lien);
        $this->assertSession(null, 'Admin.lienConnexion');

        // Jamais pour un administrateur.
        $this->post('/admin/users/creer-lien-connexion/' . $this->admin->id);
        $admin = TableRegistry::getTableLocator()->get('Users')->get($this->admin->id);
        $this->assertNull($admin->lien_connexion);
    }

    /**
     * @return void
     */
    public function testLeLienConnecteEtRessertPourSixHeures(): void
    {
        $chemin = $this->chemin();

        foreach ([1, 2] as $fois) {
            $this->get($chemin);
            $this->assertRedirect('/membre');
            $this->assertSame($this->membre->id, $_SESSION['Auth']->id);
            $fin = $_SESSION[LienConnexion::SESSION]['fin'];
            $this->assertEqualsWithDelta(time() + 6 * 3600, $fin, 10, 'Ouverture ' . $fois);
        }
    }

    /**
     * @return void
     */
    public function testUnLienPerimeOuInconnuNeConnectePas(): void
    {
        $chemin = $this->chemin();
        TableRegistry::getTableLocator()->get('Users')->updateAll(
            ['lien_connexion_expire' => new DateTime('-1 minute')],
            ['id' => $this->membre->id],
        );

        foreach ([$chemin, '/acces/inconnu', '/acces'] as $adresse) {
            $this->get($adresse);
            $this->assertRedirectContains('/connexion');
            $this->assertSession(null, 'Auth');
        }
    }

    /**
     * @return void
     */
    public function testLaSessionSArreteApresSixHeures(): void
    {
        $this->chemin();
        $this->sessionParLien(time() + 60);
        $this->get('/membre');
        $this->assertResponseOk();

        $this->sessionParLien(time() - 1);
        $this->get('/membre');
        $this->assertRedirectContains('/connexion');
        $this->assertSession(null, 'Auth');
    }

    /**
     * Révoquer, remplacer le lien ou désactiver le compte ferme les sessions.
     *
     * @return void
     */
    public function testRevoquerFermeLesSessionsOuvertes(): void
    {
        $users = TableRegistry::getTableLocator()->get('Users');
        $fermetures = [
            'révocation' => fn() => (new LienConnexion())->revoquer($users->get($this->membre->id)),
            'nouveau lien' => fn() => (new LienConnexion())->creer($users->get($this->membre->id)),
            'compte désactivé' => fn() => $users->updateAll(['actif' => false], ['id' => $this->membre->id]),
        ];

        foreach ($fermetures as $cas => $fermer) {
            $this->chemin();
            $this->sessionParLien(time() + 3600);
            $fermer();
            $this->get('/membre');
            $this->assertRedirectContains('/connexion', $cas);
        }
    }

    /**
     * @return void
     */
    public function testUnAdministrateurQuiEssaieLeLienResteLui(): void
    {
        $chemin = $this->chemin();
        $this->session(['Auth' => $this->admin]);
        $this->get($chemin);
        $this->assertRedirect('/admin');
        $this->assertSession($this->admin->id, 'Auth.id');
    }
}
