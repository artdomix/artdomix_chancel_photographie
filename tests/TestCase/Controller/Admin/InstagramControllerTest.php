<?php
declare(strict_types=1);

namespace App\Test\TestCase\Controller\Admin;

use App\Model\Enum\Role;
use App\Model\Enum\StatutPublication;
use App\Service\Instagram\ConfigurationInstagram;
use App\Service\Instagram\PreparateurImage;
use App\Service\Instagram\PublicateurInstagram;
use App\Test\TestCase\Service\Instagram\FauxClientInstagram;
use Cake\Console\TestSuite\ConsoleIntegrationTestTrait;
use Cake\Core\Configure;
use Cake\I18n\DateTime;
use Cake\ORM\TableRegistry;
use Cake\TestSuite\IntegrationTestTrait;
use Cake\TestSuite\TestCase;
use Cake\Utility\Text;

/**
 * Parcours complet d'une publication Instagram depuis le back-office :
 * brouillon, choix des photos, planification, publication, annulation.
 *
 * Le publicateur est remplacé par un double branché sur un faux client : rien
 * ne part vers Instagram.
 */
class InstagramControllerTest extends TestCase
{
    use ConsoleIntegrationTestTrait;
    use IntegrationTestTrait;

    protected const EMAIL_ADMIN = 'admin-instagram@test.local';

    protected const EMAIL_MEMBRE = 'membre-instagram@test.local';

    protected const PREFIXE = 'test-ig-admin-';

    protected int $idAdmin;

    protected int $idMembre;

    protected int $idPhoto;

    protected string $racine;

    protected FauxClientInstagram $client;

    /**
     * @return void
     */
    public function setUp(): void
    {
        parent::setUp();

        $this->nettoyer();
        $this->enableCsrfToken();
        $this->enableSecurityToken();

        $users = TableRegistry::getTableLocator()->get('Users');
        $admin = $users->newEntity(['email' => self::EMAIL_ADMIN, 'password' => 'mot-de-passe-de-test-1', 'nom' => 'Admin']);
        $admin->role = Role::Admin;
        $users->saveOrFail($admin);
        $this->idAdmin = $admin->id;

        $membre = $users->newEntity(['email' => self::EMAIL_MEMBRE, 'password' => 'mot-de-passe-de-test-2', 'nom' => 'Membre']);
        $membre->role = Role::Membre;
        $users->saveOrFail($membre);
        $this->idMembre = $membre->id;

        $photos = TableRegistry::getTableLocator()->get('Photos');
        $photo = $photos->newEntity(['titre' => 'Brume sur la Marne']);
        $photo->set('uuid', Text::uuid());
        $photo->set('fichier', self::PREFIXE . 'brume');
        $photo->set('extension_origine', 'jpg');
        $photo->set('largeur', 1600);
        $photo->set('hauteur', 1067);
        $photo->set('actif', true);
        $photos->saveOrFail($photo);
        $this->idPhoto = $photo->id;

        $tags = TableRegistry::getTableLocator()->get('Tags');
        $tag = $tags->newEntity(['nom' => 'Noir et blanc ' . uniqid(), 'type' => 'technique']);
        $tags->saveOrFail($tag);
        TableRegistry::getTableLocator()->get('PhotosTags')->saveOrFail(
            TableRegistry::getTableLocator()->get('PhotosTags')->newEntity(['photo_id' => $photo->id, 'tag_id' => $tag->id]),
        );

        $this->racine = TMP . 'tests' . DS . 'ig-admin-' . uniqid();
        mkdir($this->racine . DS . 'photos', 0755, true);
        copy(
            TESTS . 'Fixture' . DS . 'images' . DS . 'paysage.jpg',
            $this->racine . DS . 'photos' . DS . self::PREFIXE . 'brume-large.jpeg',
        );

        Configure::write('Instagram', [
            'compte' => '1784',
            'jeton' => 'jeton-de-test',
            'urlPublique' => 'https://chancel.art-domix.fr',
            'fuseau' => 'Europe/Paris',
        ]);

        $configuration = new ConfigurationInstagram();
        $this->client = new FauxClientInstagram($configuration);
        $racine = $this->racine;
        $client = $this->client;
        $this->mockService(PublicateurInstagram::class, fn() => new PublicateurInstagram(
            $configuration,
            $client,
            new PreparateurImage($racine . DS . 'photos', $racine . DS . 'instagram'),
            function (): void {
            },
        ));

        $this->session(['Auth' => $users->get($this->idAdmin)]);
    }

    /**
     * @return void
     */
    public function tearDown(): void
    {
        $this->nettoyer();
        Configure::delete('Instagram');

        foreach (glob($this->racine . DS . '*' . DS . '*') ?: [] as $fichier) {
            unlink($fichier);
        }
        foreach (glob($this->racine . DS . '*') ?: [] as $dossier) {
            rmdir($dossier);
        }
        if (is_dir($this->racine)) {
            rmdir($this->racine);
        }

        parent::tearDown();
    }

    /**
     * @return void
     */
    public function testLesEcransRepondent(): void
    {
        $this->get('/admin/instagram');
        $this->assertResponseOk();
        $this->assertResponseContains('Nouvelle publication');

        $this->get('/admin/instagram/modifier');
        $this->assertResponseOk();
        $this->assertResponseContains('Légende');
    }

    /**
     * Un brouillon neuf enchaîne sur le choix des photos, avec l'écran de
     * sélection commun.
     *
     * @return void
     */
    public function testUnBrouillonNeufMeneAuChoixDesPhotos(): void
    {
        $this->post('/admin/instagram/modifier', [
            'legende' => 'Matin de novembre',
            'cadrage' => 'marges',
            'planifiee_le' => '',
            'intention' => 'brouillon',
        ]);

        $publication = TableRegistry::getTableLocator()->get('InstagramPublications')->find()->firstOrFail();
        $this->assertSame(StatutPublication::Brouillon, $publication->statut);
        $this->assertSame($this->idAdmin, $publication->user_id);
        $this->assertRedirectContains('/admin/selection-photos/index/instagram/' . $publication->id);

        $this->get('/admin/selection-photos/index/instagram/' . $publication->id);
        $this->assertResponseOk();
        $this->assertResponseContains('sur 10 au plus');
    }

    /**
     * Partir d'une photo crée un brouillon qui la contient, avec une légende
     * reprise du titre et des tags.
     *
     * @return void
     */
    public function testUnBrouillonPeutPartirDUnePhoto(): void
    {
        $this->post('/admin/instagram/depuis-photo/' . $this->idPhoto);

        $publication = TableRegistry::getTableLocator()->get('InstagramPublications')->find()
            ->contain(['Photos'])->firstOrFail();

        $this->assertRedirect(['prefix' => 'Admin', 'controller' => 'Instagram', 'action' => 'modifier', $publication->id]);
        $this->assertCount(1, $publication->photos);
        $this->assertStringContainsString('Brume sur la Marne', (string)$publication->legende);
        $this->assertMatchesRegularExpression('/#noiretblanc\w*/', (string)$publication->legende);
    }

    /**
     * La date saisie est l'heure de Paris : elle est stockée en UTC.
     *
     * @return void
     */
    public function testPlanifierEnregistreLHeureDeParisEnUtc(): void
    {
        $id = $this->brouillonAvecPhoto();
        $demain = DateTime::now('Europe/Paris')->addDays(1)->setTime(18, 30);

        $this->post('/admin/instagram/modifier/' . $id, [
            'legende' => 'À demain',
            'cadrage' => 'recadrage',
            'planifiee_le' => $demain->format('Y-m-d\TH:i'),
            'intention' => 'planifier',
        ]);

        $this->assertRedirect(['prefix' => 'Admin', 'controller' => 'Instagram', 'action' => 'index']);

        $publication = TableRegistry::getTableLocator()->get('InstagramPublications')->get($id);
        $this->assertSame(StatutPublication::Planifiee, $publication->statut);
        $this->assertSame(
            $demain->setTimezone('UTC')->format('Y-m-d H:i'),
            $publication->planifiee_le->format('Y-m-d H:i'),
        );
    }

    /**
     * @return void
     */
    public function testUneDatePasseeEstRefusee(): void
    {
        $id = $this->brouillonAvecPhoto();

        $this->post('/admin/instagram/modifier/' . $id, [
            'legende' => 'Trop tard',
            'cadrage' => 'marges',
            'planifiee_le' => DateTime::now('Europe/Paris')->subDays(1)->format('Y-m-d\TH:i'),
            'intention' => 'planifier',
        ]);

        $this->assertResponseOk();
        $this->assertResponseContains('déjà passée');
        $this->assertSame(
            StatutPublication::Brouillon,
            TableRegistry::getTableLocator()->get('InstagramPublications')->get($id)->statut,
        );
    }

    /**
     * @return void
     */
    public function testTropDeMotsDieseSontRefuses(): void
    {
        $legende = implode(' ', array_map(fn(int $i) => '#mot' . $i, range(1, 31)));

        $this->post('/admin/instagram/modifier', [
            'legende' => $legende,
            'cadrage' => 'marges',
            'planifiee_le' => '',
            'intention' => 'brouillon',
        ]);

        $this->assertResponseOk();
        $this->assertResponseContains('30 mots-dièse');
        $this->assertSame(0, TableRegistry::getTableLocator()->get('InstagramPublications')->find()->count());
    }

    /**
     * « Publier maintenant » publie et revient au tableau.
     *
     * @return void
     */
    public function testPublierMaintenant(): void
    {
        $id = $this->brouillonAvecPhoto();

        $this->post('/admin/instagram/publier/' . $id);

        $this->assertRedirect(['prefix' => 'Admin', 'controller' => 'Instagram', 'action' => 'index']);
        $this->assertFlashMessage('Publié sur Instagram.');

        $publication = TableRegistry::getTableLocator()->get('InstagramPublications')->get($id);
        $this->assertSame(StatutPublication::Publiee, $publication->statut);
        $this->assertNotEmpty($this->client->appelsA('publier'));
    }

    /**
     * @return void
     */
    public function testAnnulerUnePlanification(): void
    {
        $id = $this->brouillonAvecPhoto();
        TableRegistry::getTableLocator()->get('InstagramPublications')->updateAll(
            ['statut' => 'planifiee', 'planifiee_le' => DateTime::now()->addDays(1)],
            ['id' => $id],
        );

        $this->post('/admin/instagram/annuler/' . $id);

        $this->assertSame(
            StatutPublication::Brouillon,
            TableRegistry::getTableLocator()->get('InstagramPublications')->get($id)->statut,
        );
    }

    /**
     * Une publication en ligne ne se modifie plus.
     *
     * @return void
     */
    public function testUnePublicationEnLigneNeSeModifiePlus(): void
    {
        $id = $this->brouillonAvecPhoto();
        TableRegistry::getTableLocator()->get('InstagramPublications')->updateAll(['statut' => 'publiee'], ['id' => $id]);

        $this->get('/admin/instagram/modifier/' . $id);

        $this->assertRedirect(['prefix' => 'Admin', 'controller' => 'Instagram', 'action' => 'index']);
    }

    /**
     * La tâche planifiée publie ce qui est dû et le dit.
     *
     * @return void
     */
    public function testLaCommandePublieCeQuiEstDu(): void
    {
        $id = $this->brouillonAvecPhoto();
        TableRegistry::getTableLocator()->get('InstagramPublications')->updateAll(
            ['statut' => 'planifiee', 'planifiee_le' => DateTime::now()->subMinutes(1)],
            ['id' => $id],
        );

        $this->exec('instagram publier');

        $this->assertExitSuccess();
        $this->assertOutputContains('1 publication(s) mise(s) en ligne, 0 en échec.');
        $this->assertSame(
            StatutPublication::Publiee,
            TableRegistry::getTableLocator()->get('InstagramPublications')->get($id)->statut,
        );
    }

    /**
     * Sans configuration, la commande s'arrête et dit quoi renseigner.
     *
     * @return void
     */
    public function testLaCommandeSignaleUneConfigurationIncomplete(): void
    {
        Configure::write('Instagram', []);

        $this->exec('instagram publier');

        $this->assertExitError();
        $this->assertErrorContains('Instagram.compte');
    }

    /**
     * @return void
     */
    public function testUnMembreNAccedePasAInstagram(): void
    {
        $this->session(['Auth' => TableRegistry::getTableLocator()->get('Users')->get($this->idMembre)]);

        $this->get('/admin/instagram');

        $this->assertResponseCode(403);
    }

    /**
     * @return int
     */
    protected function brouillonAvecPhoto(): int
    {
        $table = TableRegistry::getTableLocator()->get('InstagramPublications');
        $publication = $table->newEntity(['legende' => 'Légende', 'cadrage' => 'marges']);
        $publication->set('statut', StatutPublication::Brouillon);
        $table->saveOrFail($publication);

        $jonction = TableRegistry::getTableLocator()->get('InstagramPublicationsPhotos');
        $jonction->saveOrFail($jonction->newEntity([
            'instagram_publication_id' => $publication->id,
            'photo_id' => $this->idPhoto,
            'ordre' => 0,
        ]));

        return $publication->id;
    }

    /**
     * @return void
     */
    protected function nettoyer(): void
    {
        $locator = TableRegistry::getTableLocator();
        $locator->get('InstagramPublications')->deleteAll([]);
        $locator->get('Tags')->deleteAll(['nom LIKE' => 'Noir et blanc %']);
        $locator->get('Photos')->deleteAll(['fichier LIKE' => self::PREFIXE . '%']);
        $locator->get('Users')->deleteAll(['email IN' => [self::EMAIL_ADMIN, self::EMAIL_MEMBRE]]);
    }
}
