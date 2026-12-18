<?php
declare(strict_types=1);

namespace App\Test\TestCase\Controller\Admin;

use App\Model\Enum\Role;
use Cake\ORM\TableRegistry;
use Cake\TestSuite\IntegrationTestTrait;
use Cake\TestSuite\TestCase;
use Cake\Utility\Text;

/**
 * Éditeur de texte des pages et articles, et choix d'une photo dans la
 * photothèque.
 */
class EditeurEtChoixPhotoTest extends TestCase
{
    use IntegrationTestTrait;

    protected const EMAIL_ADMIN = 'admin-editeur@test.local';

    protected const PREFIXE = 'photo-choix-';

    protected const TITRE = 'Article de test éditeur';

    /**
     * @var list<int>
     */
    protected array $photos = [];

    /**
     * @return void
     */
    public function setUp(): void
    {
        parent::setUp();

        $this->nettoyer();

        $users = TableRegistry::getTableLocator()->get('Users');
        $admin = $users->newEntity([
            'email' => self::EMAIL_ADMIN,
            'password' => 'mot-de-passe-de-test-1',
            'nom' => 'Admin',
        ]);
        $admin->role = Role::Admin;
        $users->saveOrFail($admin);
        $this->session(['Auth' => $users->get($admin->id)]);

        $photos = TableRegistry::getTableLocator()->get('Photos');

        foreach (['Lavande', 'Glacier', 'Marée'] as $nom) {
            $photo = $photos->newEntity(['titre' => 'Choix ' . $nom]);
            $photo->set('uuid', Text::uuid());
            $photo->set('fichier', self::PREFIXE . mb_strtolower($nom));
            $photo->set('extension_origine', 'jpg');
            $photo->set('largeur', 1600);
            $photo->set('hauteur', 1000);
            $photo->set('actif', true);
            $photos->saveOrFail($photo);
            $this->photos[] = $photo->id;
        }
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
     * L'éditeur et ses bibliothèques ne sont chargés que là où un champ le
     * demande.
     *
     * @return void
     */
    public function testLeContenuDesPagesEtArticlesPasseParLEditeur(): void
    {
        foreach (['/admin/pages/modifier', '/admin/articles/modifier'] as $adresse) {
            $this->get($adresse);

            $this->assertResponseOk();
            $this->assertResponseContains('data-editeur="/admin/photos/choisir"');
            $this->assertResponseContains('summernote@0.9.1/dist/summernote-lite.min.js');
            $this->assertResponseContains('jquery@3.8.0/dist/jquery.min.js');
        }

        $this->get('/admin/videos/modifier');
        $this->assertResponseOk();
        $this->assertResponseNotContains('summernote');
    }

    /**
     * L'illustration d'un article se choisit dans la photothèque ; la photo
     * actuelle est montrée, et figure dans la liste qui porte la valeur.
     *
     * @return void
     */
    public function testLIllustrationMontreLaPhotoChoisie(): void
    {
        $articles = TableRegistry::getTableLocator()->get('Articles');
        $article = $articles->newEntity(['titre' => self::TITRE, 'contenu' => '<p>Texte.</p>']);
        $article->set('photo_id', $this->photos[1]);
        $articles->saveOrFail($article);

        $this->get('/admin/articles/modifier/' . $article->id);

        $this->assertResponseOk();
        $this->assertResponseContains('data-selecteur-photo');
        $this->assertResponseContains('Changer de photo…');
        $this->assertResponseContains('Choix Glacier');
        $this->assertResponseContains('<option value="' . $this->photos[1] . '" selected="selected">');
    }

    /**
     * Le portrait d'un modèle et la vignette d'une séance se choisissent aussi
     * dans la photothèque.
     *
     * @return void
     */
    public function testPortraitEtVignetteSeChoisissentDansLaPhototheque(): void
    {
        foreach (['/admin/modeles/modifier' => 'Portrait', '/admin/shootings/modifier' => 'Vignette'] as $adresse => $libelle) {
            $this->get($adresse);

            $this->assertResponseOk();
            $this->assertResponseContains('data-selecteur-photo');
            $this->assertResponseContains('data-url="/admin/photos/choisir"');
            $this->assertResponseContains('>' . $libelle . '</label>');
            $this->assertResponseContains('Choisir dans la photothèque…');
            $this->assertResponseContains('name="photo_id"');
        }
    }

    /**
     * Vignette d'une vidéo, couverture d'un livre et photo d'un tirage passent
     * par la même fenêtre. Le tirage exige une photo : il n'offre donc pas de
     * bouton « Retirer », contrairement aux deux autres.
     *
     * @return void
     */
    public function testVideosLivresEtTiragesSeChoisissentDansLaPhototheque(): void
    {
        $sections = [
            '/admin/videos/modifier' => ['Vignette', true],
            '/admin/livres/modifier' => ['Photo de couverture', true],
            '/admin/tirages/modifier' => ['Photo', false],
        ];

        foreach ($sections as $adresse => [$libelle, $retirable]) {
            $this->get($adresse);

            $this->assertResponseOk();
            $this->assertResponseContains('data-selecteur-photo');
            $this->assertResponseContains('>' . $libelle . '</label>');
            $this->assertResponseContains('Choisir dans la photothèque…');
            $this->assertResponseContains('name="photo_id"');

            if ($retirable) {
                $this->assertResponseContains('data-selecteur-retirer');
            } else {
                $this->assertResponseNotContains('data-selecteur-retirer');
            }
        }
    }

    /**
     * @return void
     */
    public function testLaPhotothequeSeParcourtEtSeCherche(): void
    {
        $this->get('/admin/photos/choisir');

        $this->assertResponseOk();
        $this->assertResponseContains('data-choix-photos');
        $this->assertResponseContains('data-choix-photo');
        $this->assertResponseContains('data-image="/media/photos/' . self::PREFIXE . 'lavande-content.jpeg"');
        // Fragment seul : la fenêtre l'insère dans la page en cours.
        $this->assertResponseNotContains('<html');

        $this->get('/admin/photos/choisir?q=Glacier');

        $this->assertResponseContains('Choix Glacier');
        $this->assertResponseNotContains('Choix Lavande');
    }

    /**
     * La suite de la grille n'apporte que des vignettes, sans formulaire.
     *
     * @return void
     */
    public function testLaSuiteNApporteQueDesVignettes(): void
    {
        $this->get('/admin/photos/choisir?suite=1');

        $this->assertResponseOk();
        $this->assertResponseContains('data-choix-photo');
        $this->assertResponseNotContains('<form');
    }

    /**
     * @return void
     */
    public function testLaPhotothequeEstReserveeALAdministration(): void
    {
        $this->session(['Auth' => null]);
        $this->get('/admin/photos/choisir');

        $this->assertRedirectContains('/connexion');
    }

    /**
     * @return void
     */
    protected function nettoyer(): void
    {
        $locator = TableRegistry::getTableLocator();
        $locator->get('Articles')->deleteAll(['titre' => self::TITRE]);
        $locator->get('Photos')->deleteAll(['fichier LIKE' => self::PREFIXE . '%']);
        $locator->get('Users')->deleteAll(['email' => self::EMAIL_ADMIN]);
    }
}
