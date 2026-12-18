<?php
declare(strict_types=1);

namespace App\Test\TestCase\Controller;

use App\Model\Entity\Candidature;
use App\Model\Enum\Role;
use App\Model\Enum\StatutCandidature;
use App\Service\Candidature\PhotosCandidature;
use App\Service\Image\UploadValidator;
use Cake\I18n\DateTime;
use Cake\ORM\TableRegistry;
use Cake\TestSuite\EmailTrait;
use Cake\TestSuite\IntegrationTestTrait;
use Cake\TestSuite\TestCase;
use Laminas\Diactoros\UploadedFile;

/**
 * Candidature : dépôt public, photos gardées privées, puis décision.
 */
class CandidaturesTest extends TestCase
{
    use EmailTrait;
    use IntegrationTestTrait;

    protected const EMAIL = 'candidate@candidature.test';

    protected const ADMIN = 'admin@candidature.test';

    protected string $dossier;

    /**
     * Copies d'images créées par le test.
     *
     * @var list<string>
     */
    protected array $copies = [];

    /**
     * @return void
     */
    public function setUp(): void
    {
        parent::setUp();
        $this->nettoyer();

        // Un dossier à part : les vraies photos de candidats ne sont pas touchées.
        $this->dossier = TMP . 'tests-candidatures-' . bin2hex(random_bytes(4));
        $this->mockService(PhotosCandidature::class, fn() => new PhotosCandidature(
            $this->dossier,
            new UploadValidator(),
        ));
    }

    /**
     * @return void
     */
    public function tearDown(): void
    {
        foreach (array_merge(glob($this->dossier . DS . '*') ?: [], $this->copies) as $fichier) {
            if (file_exists($fichier)) {
                unlink($fichier);
            }
        }

        if (is_dir($this->dossier)) {
            rmdir($this->dossier);
        }

        $this->nettoyer();
        parent::tearDown();
    }

    /**
     * @return void
     */
    protected function nettoyer(): void
    {
        $locator = TableRegistry::getTableLocator();
        $locator->get('Candidatures')->deleteAll(['email LIKE' => '%@candidature.test']);
        $locator->get('Modeles')->deleteAll(['nom' => 'Lou-Candidate']);
        $locator->get('Users')->deleteAll(['email LIKE' => '%@candidature.test']);
    }

    /**
     * @param array<string, mixed> $remplace Champs à changer.
     * @param list<string> $images Images de test à joindre.
     * @return void
     */
    protected function deposer(array $remplace = [], array $images = []): void
    {
        $this->enableCsrfToken();
        $this->enableSecurityToken();
        $this->get('/candidature');
        $this->assertResponseOk();
        preg_match('#name="captcha_uuid"[^>]*value="([^"]+)"#i', (string)$this->_response->getBody(), $trouve);
        $this->get('/captcha/captcha/display/' . $trouve[1]);

        $captchas = TableRegistry::getTableLocator()->get('Captcha.Captchas');
        $captcha = $captchas->find()->where(['uuid' => $trouve[1]])->firstOrFail();
        $captchas->updateAll(['created' => new DateTime('-10 seconds')], ['id' => $captcha->id]);

        $fichiers = array_map(function (string $image): UploadedFile {
            $copie = TMP . 'candidature-' . bin2hex(random_bytes(4));
            copy(TESTS . 'Fixture' . DS . 'images' . DS . $image, $copie);
            $this->copies[] = $copie;

            return new UploadedFile($copie, (int)filesize($copie), UPLOAD_ERR_OK, $image, 'image/jpeg');
        }, $images);

        $this->post('/candidature', $remplace + [
            'captcha_uuid' => $trouve[1],
            'captcha_result' => $captcha->result,
            'email_homepage' => '',
            'prenom' => 'Lou-Candidate',
            'nom' => 'Martin',
            'email' => self::EMAIL,
            'types_seance' => ['portrait', 'mode'],
            'experience' => 'debutant',
            'majeur' => '1',
            'photos' => $fichiers,
            // Champs glissés dans la requête : ils ne doivent rien changer.
            'statut' => 'acceptee',
            'user_id' => 1,
        ]);
    }

    /**
     * @return void
     */
    protected function connecterAdmin(): void
    {
        $users = TableRegistry::getTableLocator()->get('Users');
        $admin = $users->newEntity(['email' => self::ADMIN, 'password' => 'mot-de-passe-de-test']);
        $admin->role = Role::Admin;
        $users->saveOrFail($admin);
        $this->session(['Auth' => $admin]);
    }

    /**
     * @return \App\Model\Entity\Candidature|null
     */
    protected function candidature(): ?Candidature
    {
        /** @var \App\Model\Entity\Candidature|null $candidature */
        $candidature = TableRegistry::getTableLocator()->get('Candidatures')->find()
            ->where(['email' => self::EMAIL])->contain(['CandidaturePhotos'])->first();

        return $candidature;
    }

    /**
     * @return void
     */
    public function testUneCandidatureEstEnregistreeAvecSesPhotos(): void
    {
        $this->deposer([], ['portrait.jpg', 'paysage.jpg']);
        $this->assertRedirectContains('/candidature');

        $candidature = $this->candidature();
        $this->assertNotNull($candidature);
        $this->assertSame(StatutCandidature::Nouvelle, $candidature->statut);
        $this->assertNull($candidature->user_id);
        $this->assertSame('portrait,mode', $candidature->types_seance);
        $this->assertCount(2, $candidature->candidature_photos);
        $this->assertCount(2, glob($this->dossier . DS . '*.jpg'));
        $this->assertMailCount(2);

        // Les photos ne s'ouvrent qu'à l'administrateur.
        $adresse = '/admin/candidatures/photo/' . $candidature->candidature_photos[0]->id;
        $this->get($adresse);
        $this->assertRedirectContains('/connexion');
        $this->connecterAdmin();
        $this->get($adresse);
        $this->assertResponseOk();
        $this->assertContentType('image/jpeg');

        // Windows refuse d'effacer un fichier encore ouvert par la réponse.
        $this->_response->getBody()->close();
        $this->_response = null;
        $this->post('/admin/candidatures/supprimer/' . $candidature->id);
        $this->assertNull($this->candidature());
        $this->assertSame([], glob($this->dossier . DS . '*'));
    }

    /**
     * @return void
     */
    public function testLesRefusDuFormulaire(): void
    {
        $refus = [
            'majorité' => [['majeur' => '0'], []],
            'type de séance' => [['types_seance' => ['inconnu']], []],
            'captcha' => [['captcha_result' => '-1'], []],
            'nombre de photos' => [[], array_fill(0, 6, 'portrait.jpg')],
        ];

        foreach ($refus as $cas => [$remplace, $images]) {
            $this->deposer($remplace, $images);
            $this->assertResponseOk($cas . ' : le formulaire devrait revenir.');
            $this->assertNull($this->candidature(), $cas);
        }

        $this->assertMailCount(0);
    }

    /**
     * @return void
     */
    public function testAccepterCreeLeCompteEtLaFicheHorsLigne(): void
    {
        $this->deposer();
        $this->connecterAdmin();
        $id = $this->candidature()->id;

        $this->get('/admin/candidatures/voir/' . $id);
        $this->assertResponseOk();
        $this->post('/admin/candidatures/accepter/' . $id);
        $this->assertRedirect();

        $locator = TableRegistry::getTableLocator();
        $compte = $locator->get('Users')->find()->where(['email' => self::EMAIL])->firstOrFail();
        $this->assertSame(Role::Membre, $compte->role);
        $this->assertNotNull($compte->token);
        $fiche = $locator->get('Modeles')->find()->where(['user_id' => $compte->id])->firstOrFail();
        $this->assertFalse($fiche->actif);
        $this->assertFalse($fiche->page_publique);
        $this->assertSame('Lou-Candidate', $fiche->nom);

        // Notification, accusé, puis lien d'accès.
        $this->assertMailCount(3);
        $this->assertMailSentToAt(2, self::EMAIL);

        // Une seconde acceptation ne crée rien de plus.
        $this->post('/admin/candidatures/accepter/' . $id);
        $this->assertMailCount(3);
    }

    /**
     * L'adresse d'un administrateur ne doit pas permettre de s'y rattacher.
     *
     * @return void
     */
    public function testUneAdresseDAdministrateurNEstPasReliee(): void
    {
        $this->deposer();
        $this->connecterAdmin();
        $candidatures = TableRegistry::getTableLocator()->get('Candidatures');
        $id = $this->candidature()->id;
        $candidatures->updateAll(['email' => self::ADMIN], ['id' => $id]);

        $this->post('/admin/candidatures/accepter/' . $id);

        $this->assertSame(StatutCandidature::Nouvelle, $candidatures->get($id)->statut);
        $this->assertSame(0, TableRegistry::getTableLocator()->get('Modeles')->find()
            ->where(['nom' => 'Lou-Candidate'])->count());
    }
}
