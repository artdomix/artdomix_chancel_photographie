<?php
declare(strict_types=1);

namespace App\Test\TestCase\Controller\Admin;

use App\Model\Enum\Role;
use Cake\ORM\TableRegistry;
use Cake\TestSuite\EmailTrait;
use Cake\TestSuite\IntegrationTestTrait;
use Cake\TestSuite\TestCase;

/**
 * Gestion des comptes : liste, fiche, lien d'accès, invitation.
 */
class ComptesTest extends TestCase
{
    use EmailTrait;
    use IntegrationTestTrait;

    protected const EMAIL_ADMIN = 'admin-comptes@test.local';

    protected const EMAIL_MEMBRE = 'cliente-comptes@test.local';

    protected const EMAIL_INVITE = 'invite-comptes@test.local';

    protected int $idAdmin = 0;

    protected int $idMembre = 0;

    /**
     * @return void
     */
    public function setUp(): void
    {
        parent::setUp();

        $this->nettoyer();

        $users = TableRegistry::getTableLocator()->get('Users');
        $admin = $users->newEntity(['email' => self::EMAIL_ADMIN, 'password' => 'mot-de-passe-de-test-1', 'nom' => 'Admin']);
        $admin->role = Role::Admin;
        $users->saveOrFail($admin);
        $this->idAdmin = $admin->id;

        $membre = $users->newEntity([
            'email' => self::EMAIL_MEMBRE,
            'password' => 'mot-de-passe-de-test-2',
            'prenom' => 'Iris',
            'nom' => 'Valcourt',
            'societe' => 'Studio Valcourt',
        ]);
        $membre->role = Role::Membre;
        $users->saveOrFail($membre);
        $this->idMembre = $membre->id;

        $this->session(['Auth' => $users->get($admin->id)]);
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
    public function testLaListeSeChercheEtSeFiltreParRole(): void
    {
        $this->get('/admin/users?q=Valcourt');

        $this->assertResponseOk();
        $this->assertResponseContains(self::EMAIL_MEMBRE);
        $this->assertResponseNotContains(self::EMAIL_ADMIN);
        $this->assertResponseContains('href="/admin/users/voir/' . $this->idMembre . '"');

        $this->get('/admin/users?role=admin');

        $this->assertResponseContains(self::EMAIL_ADMIN);
        $this->assertResponseNotContains(self::EMAIL_MEMBRE);
    }

    /**
     * La fiche montre ce qui est adressé au compte et ses actions.
     *
     * @return void
     */
    public function testLaFicheMontreLeCompteEtSesActions(): void
    {
        $this->get('/admin/users/voir/' . $this->idMembre);

        $this->assertResponseOk();
        $this->assertResponseContains('Iris Valcourt');
        $this->assertResponseContains('Studio Valcourt');
        $this->assertResponseContains('Galeries client (0)');
        $this->assertResponseContains('Envoyer un lien d&#039;accès');
        $this->assertResponseContains('Désactiver le compte');
    }

    /**
     * Sur sa propre fiche, ni désactivation ni suppression.
     *
     * @return void
     */
    public function testSaPropreFicheNeProposePasDeSeRetirer(): void
    {
        $this->get('/admin/users/voir/' . $this->idAdmin);

        $this->assertResponseOk();
        $this->assertResponseContains('(votre compte)');
        $this->assertResponseNotContains('Désactiver le compte');
        $this->assertResponseNotContains('Supprimer définitivement');
    }

    /**
     * @return void
     */
    public function testLeLienDAccesEstEnvoyeEtValableUneSemaine(): void
    {
        $this->enableCsrfToken();
        $this->enableSecurityToken();
        $this->post('/admin/users/envoyer-lien/' . $this->idMembre);

        $this->assertRedirect('/admin/users/voir/' . $this->idMembre);

        $membre = TableRegistry::getTableLocator()->get('Users')->get($this->idMembre);
        $this->assertMatchesRegularExpression('/^[0-9a-f]{64}$/', (string)$membre->token);
        $this->assertGreaterThan(6 * 86400, $membre->token_expire->getTimestamp() - time());

        $this->assertMailSentTo(self::EMAIL_MEMBRE);
        $this->assertMailContains('/reinitialiser/' . $membre->token);
    }

    /**
     * La page où l'on choisit son mot de passe refuse les comptes désactivés :
     * pas de lien pour eux.
     *
     * @return void
     */
    public function testPasDeLienPourUnCompteDesactive(): void
    {
        $users = TableRegistry::getTableLocator()->get('Users');
        $membre = $users->get($this->idMembre);
        $membre->actif = false;
        $users->saveOrFail($membre);

        $this->enableCsrfToken();
        $this->enableSecurityToken();
        $this->post('/admin/users/envoyer-lien/' . $this->idMembre);

        $this->assertRedirect('/admin/users/voir/' . $this->idMembre);
        $this->assertNull($users->get($this->idMembre)->token);
        $this->assertNoMailSent();
    }

    /**
     * Un compte créé sans mot de passe reçoit une invitation.
     *
     * @return void
     */
    public function testUnCompteCreeSansMotDePasseEstInvite(): void
    {
        $this->enableCsrfToken();
        $this->enableSecurityToken();
        $this->post('/admin/users/modifier', [
            'email' => self::EMAIL_INVITE,
            'prenom' => 'Nina',
            'nom' => 'Invitée',
            'societe' => '',
            'telephone' => '',
            'role' => 'member',
            'password' => '',
            'actif' => '1',
        ]);

        $this->assertRedirect();

        $invite = TableRegistry::getTableLocator()->get('Users')->find()->where(['email' => self::EMAIL_INVITE])->firstOrFail();
        $this->assertSame(Role::Membre, $invite->role);
        $this->assertNotNull($invite->token);
        $this->assertMailSentTo(self::EMAIL_INVITE);
        $this->assertMailContains('Votre accès');
    }

    /**
     * Désactiver ramène à la page d'où l'on vient, avec un message de compte.
     *
     * @return void
     */
    public function testLaBasculeRevientALaFiche(): void
    {
        $this->enableCsrfToken();
        $this->enableSecurityToken();
        // Adresse absolue, comme celle qu'envoie un navigateur.
        $this->configRequest(['headers' => ['Referer' => 'http://localhost/admin/users/voir/' . $this->idMembre]]);
        $this->post('/admin/users/basculer/' . $this->idMembre);

        $this->assertRedirect('/admin/users/voir/' . $this->idMembre);
        $this->assertFlashMessage('Compte désactivé.');
        $this->assertFalse(TableRegistry::getTableLocator()->get('Users')->get($this->idMembre)->actif);
    }

    /**
     * @return void
     */
    protected function nettoyer(): void
    {
        TableRegistry::getTableLocator()->get('Users')
            ->deleteAll(['email IN' => [self::EMAIL_ADMIN, self::EMAIL_MEMBRE, self::EMAIL_INVITE]]);
    }
}
