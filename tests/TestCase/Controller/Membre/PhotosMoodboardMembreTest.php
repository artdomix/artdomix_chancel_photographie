<?php
declare(strict_types=1);

namespace App\Test\TestCase\Controller\Membre;

use App\Application;
use App\Model\Enum\Role;
use App\Service\Image\PhotoUploader;
use Cake\Core\Container;
use Cake\ORM\TableRegistry;
use Cake\TestSuite\IntegrationTestTrait;
use Cake\TestSuite\TestCase;
use Cake\Utility\Text;
use Laminas\Diactoros\UploadedFile;

/**
 * Le destinataire d'un moodboard y verse ses photos et en retire.
 *
 * Les tests envoient de vraies images : le pipeline produit les dérivés sur
 * disque, et la suppression doit les effacer. Un faux fichier prouverait que
 * la route répond, pas que le moodboard s'enrichit sans fuiter au portfolio.
 */
class PhotosMoodboardMembreTest extends TestCase
{
    use IntegrationTestTrait;

    protected const EMAIL_DESTINATAIRE = 'destinataire-moodboard@test.local';

    protected const EMAIL_AUTRE = 'autre-moodboard@test.local';

    protected const TITRE = 'Moodboard envois membre';

    protected const FICHIER_PHOTOGRAPHE = 'photo-photographe-moodboard';

    protected int $idDestinataire;

    protected int $idAutre;

    protected int $idMoodboard;

    protected int $idPhotoPhotographe;

    /**
     * @var list<string>
     */
    protected array $temporaires = [];

    /**
     * @return void
     */
    public function setUp(): void
    {
        parent::setUp();

        $this->nettoyer();

        $this->idDestinataire = $this->creerMembre(self::EMAIL_DESTINATAIRE);
        $this->idAutre = $this->creerMembre(self::EMAIL_AUTRE);

        $photos = TableRegistry::getTableLocator()->get('Photos');
        $photo = $photos->newEntity(['titre' => 'Photo du photographe']);
        $photo->set('uuid', Text::uuid());
        $photo->set('fichier', self::FICHIER_PHOTOGRAPHE);
        $photo->set('extension_origine', 'jpg');
        $photo->set('largeur', 1600);
        $photo->set('hauteur', 1067);
        $photos->saveOrFail($photo);
        $this->idPhotoPhotographe = $photo->id;

        // Moodboard public : tout membre peut le voir, seul le destinataire
        // peut y toucher. C'est le cas qui distingue les deux droits.
        $moodboards = TableRegistry::getTableLocator()->get('Moodboards');
        $moodboard = $moodboards->newEntity([
            'titre' => self::TITRE,
            'visibilite' => 'public',
            'theme' => 'mosaique-flip',
        ]);
        $moodboard->set('destinataire_id', $this->idDestinataire);
        $moodboard->photos = [$photo];
        $moodboards->saveOrFail($moodboard);
        $this->idMoodboard = $moodboard->id;
    }

    /**
     * @return void
     */
    public function tearDown(): void
    {
        $this->nettoyer();

        foreach ($this->temporaires as $chemin) {
            if (file_exists($chemin)) {
                unlink($chemin);
            }
        }

        parent::tearDown();
    }

    /**
     * Efface les photos envoyées par les comptes de test, fichiers compris,
     * puis les données de test.
     *
     * @return void
     */
    protected function nettoyer(): void
    {
        $locator = TableRegistry::getTableLocator();
        $ids = $locator->get('Users')->find()
            ->where(['email IN' => [self::EMAIL_DESTINATAIRE, self::EMAIL_AUTRE]])
            ->all()
            ->extract('id')
            ->toList();

        if ($ids !== []) {
            $uploader = $this->uploader();

            foreach ($locator->get('Photos')->find()->where(['user_id IN' => $ids])->all() as $photo) {
                $uploader->supprimer($photo);
            }
        }

        $locator->get('Moodboards')->deleteAll(['titre' => self::TITRE]);
        $locator->get('Photos')->deleteAll(['fichier' => self::FICHIER_PHOTOGRAPHE]);
        $locator->get('Users')->deleteAll(['email IN' => [self::EMAIL_DESTINATAIRE, self::EMAIL_AUTRE]]);
    }

    /**
     * @return \App\Service\Image\PhotoUploader
     */
    protected function uploader(): PhotoUploader
    {
        $container = new Container();
        (new Application(CONFIG))->services($container);

        return $container->get(PhotoUploader::class);
    }

    /**
     * @param string $email Adresse du compte.
     * @return int
     */
    protected function creerMembre(string $email): int
    {
        $users = TableRegistry::getTableLocator()->get('Users');
        $membre = $users->newEntity([
            'email' => $email,
            'password' => 'mot-de-passe-de-test',
            'nom' => 'Membre',
        ]);
        $membre->role = Role::Membre;
        $users->saveOrFail($membre);

        return $membre->id;
    }

    /**
     * @param int $id Compte à simuler.
     * @return void
     */
    protected function connecter(int $id): void
    {
        $this->session(['Auth' => TableRegistry::getTableLocator()->get('Users')->get($id)]);
    }

    /**
     * Une vraie image JPEG, assez grande pour passer la validation.
     *
     * @return \Laminas\Diactoros\UploadedFile
     */
    protected function image(): UploadedFile
    {
        $chemin = tempnam(sys_get_temp_dir(), 'moodboard') . '.jpg';
        $image = imagecreatetruecolor(800, 600);
        imagefill($image, 0, 0, (int)imagecolorallocate($image, 200, 120, 80));
        imagejpeg($image, $chemin, 85);
        $this->temporaires[] = $chemin;

        return new UploadedFile($chemin, (int)filesize($chemin), UPLOAD_ERR_OK, 'inspiration.jpg', 'image/jpeg');
    }

    /**
     * @param \Laminas\Diactoros\UploadedFile $fichier Fichier à envoyer.
     * @return void
     */
    protected function envoyer(UploadedFile $fichier): void
    {
        $this->enableCsrfToken();
        // Les fichiers passent par `files` : placés dans les données POST,
        // IntegrationTestTrait les écarte et la requête arrive sans fichier.
        $this->configRequest([
            'headers' => ['HX-Request' => 'true'],
            'files' => ['fichier' => $fichier],
        ]);
        $this->post('/membre/moodboards/ajouter-photo/' . $this->idMoodboard);
    }

    /**
     * @return \App\Model\Entity\Photo|null
     */
    protected function photoEnvoyee(): ?object
    {
        return TableRegistry::getTableLocator()->get('Photos')->find()
            ->where(['user_id' => $this->idDestinataire])
            ->first();
    }

    /**
     * @return void
     */
    public function testLeDestinataireVoitLeFormulaire(): void
    {
        $this->connecter($this->idDestinataire);

        $this->get('/membre/moodboards/voir/' . $this->idMoodboard);

        $this->assertResponseOk();
        $this->assertResponseContains('Ajouter vos photos');
        $this->assertResponseContains('data-depot-moodboard');
    }

    /**
     * @return void
     */
    public function testUnAutreMembreVoitSansPouvoirModifier(): void
    {
        $this->connecter($this->idAutre);

        $this->get('/membre/moodboards/voir/' . $this->idMoodboard);
        $this->assertResponseOk();
        $this->assertResponseNotContains('data-depot-moodboard');

        $this->envoyer($this->image());
        $this->assertResponseCode(403);
        $this->assertNull(
            TableRegistry::getTableLocator()->get('Photos')->find()->where(['user_id' => $this->idAutre])->first(),
        );
    }

    /**
     * La photo envoyée rejoint le moodboard, mais pas le portfolio.
     *
     * @return void
     */
    public function testLeDestinataireAjouteUnePhotoPrivee(): void
    {
        $this->connecter($this->idDestinataire);

        $this->envoyer($this->image());

        $this->assertResponseOk();
        $photo = $this->photoEnvoyee();
        $this->assertNotNull($photo, 'La photo aurait dû être enregistrée.');
        $this->assertFalse($photo->actif, 'Une photo de membre ne doit pas être publique.');
        $this->assertFileExists(WWW_ROOT . 'media' . DS . 'photos' . DS . $photo->fichier . '-thumb.jpeg');

        $liaison = TableRegistry::getTableLocator()->get('MoodboardsPhotos')->find()
            ->where(['moodboard_id' => $this->idMoodboard, 'photo_id' => $photo->id])
            ->first();
        $this->assertNotNull($liaison);
        $this->assertSame(1, $liaison->ordre, 'La photo devrait venir après celles du photographe.');

        $this->_request = [];
        $this->get('/photo/' . $photo->slug);
        $this->assertResponseCode(404);
    }

    /**
     * Retirer une photo du photographe la sort du moodboard sans la supprimer.
     *
     * @return void
     */
    public function testRetirerUnePhotoDuPhotographe(): void
    {
        $this->connecter($this->idDestinataire);
        $this->enableCsrfToken();
        $this->enableSecurityToken();

        $this->post(sprintf(
            '/membre/moodboards/retirer-photo/%d/%d',
            $this->idMoodboard,
            $this->idPhotoPhotographe,
        ));

        $this->assertRedirect('/membre/moodboards/voir/' . $this->idMoodboard);
        $this->assertFalse(TableRegistry::getTableLocator()->get('MoodboardsPhotos')->exists([
            'moodboard_id' => $this->idMoodboard,
            'photo_id' => $this->idPhotoPhotographe,
        ]));
        $this->assertTrue(TableRegistry::getTableLocator()->get('Photos')->exists(['id' => $this->idPhotoPhotographe]));
    }

    /**
     * Une photo du membre retirée n'a plus de raison d'exister : ligne et
     * fichiers disparaissent.
     *
     * @return void
     */
    public function testRetirerSaPhotoLaSupprime(): void
    {
        $this->connecter($this->idDestinataire);
        $this->envoyer($this->image());
        $photo = $this->photoEnvoyee();
        $this->assertNotNull($photo);
        $vignette = WWW_ROOT . 'media' . DS . 'photos' . DS . $photo->fichier . '-thumb.jpeg';

        // `configRequest()` fusionne : sans remise à zéro, le fichier déjà
        // envoyé repartirait avec le formulaire et fausserait son jeton.
        $this->_request = [];
        $this->enableCsrfToken();
        $this->enableSecurityToken();
        $this->post(sprintf('/membre/moodboards/retirer-photo/%d/%d', $this->idMoodboard, $photo->id));

        $this->assertRedirect('/membre/moodboards/voir/' . $this->idMoodboard);
        $this->assertFalse(TableRegistry::getTableLocator()->get('Photos')->exists(['id' => $photo->id]));
        $this->assertFileDoesNotExist($vignette);
    }

    /**
     * @return void
     */
    public function testUnAutreMembreNePeutPasRetirer(): void
    {
        $this->connecter($this->idAutre);
        $this->enableCsrfToken();
        $this->enableSecurityToken();

        $this->post(sprintf(
            '/membre/moodboards/retirer-photo/%d/%d',
            $this->idMoodboard,
            $this->idPhotoPhotographe,
        ));

        $this->assertResponseCode(403);
        $this->assertTrue(TableRegistry::getTableLocator()->get('MoodboardsPhotos')->exists([
            'moodboard_id' => $this->idMoodboard,
            'photo_id' => $this->idPhotoPhotographe,
        ]));
    }
}
