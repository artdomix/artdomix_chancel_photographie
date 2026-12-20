<?php
declare(strict_types=1);

namespace App\Test\TestCase\Controller\Membre;

use App\Model\Entity\Galerie;
use App\Model\Enum\EtapeGalerie;
use App\Model\Enum\Role;
use App\Service\Galerie\PhotosFinales;
use App\Service\Galerie\SelectionClient;
use App\Service\Image\DerivativeGenerator;
use App\Service\Image\ExifReader;
use App\Service\Image\PhotoUploader;
use App\Service\Image\UploadValidator;
use Cake\ORM\Table;
use Cake\ORM\TableRegistry;
use Cake\TestSuite\EmailTrait;
use Cake\TestSuite\IntegrationTestTrait;
use Cake\TestSuite\TestCase;
use Cake\Utility\Text;

/**
 * Épreuves à choisir, sélection validée, puis photos finales.
 */
class RenduPhotosTest extends TestCase
{
    use EmailTrait;
    use IntegrationTestTrait;

    protected const DOMAINE = '@rendu.test';

    protected const NOM = 'Test rendu';

    /**
     * @var array<string, int>
     */
    protected array $ids = [];

    protected string $originaux;

    /**
     * @return void
     */
    public function setUp(): void
    {
        parent::setUp();
        $this->nettoyer();
        $this->originaux = TMP . 'tests' . DS . 'originaux-rendu';

        foreach (['admin' => Role::Admin, 'client' => Role::Membre, 'autre' => Role::Membre] as $nom => $role) {
            $compte = $this->table('Users')->newEntity([
                'email' => $nom . self::DOMAINE, 'password' => 'mot-de-passe-de-test', 'prenom' => ucfirst($nom),
            ]);
            $compte->role = $role;
            $this->ids[$nom] = $this->table('Users')->saveOrFail($compte)->id;
        }

        foreach (['a', 'b', 'c'] as $nom) {
            $photo = $this->table('Photos')->newEntity(['titre' => 'Photo ' . $nom, 'actif' => false]);
            $photo->patch([
                'uuid' => Text::uuid(), 'fichier' => 'test-rendu-' . $nom, 'extension_origine' => 'jpg',
                'largeur' => 800, 'hauteur' => 1200,
            ], ['guard' => false]);
            $this->ids[$nom] = $this->table('Photos')->saveOrFail($photo)->id;
        }

        $galerie = $this->table('Galeries')->saveOrFail($this->table('Galeries')->newEntity([
            'nom' => self::NOM, 'client_id' => $this->ids['client'], 'etape' => 'epreuves',
            'telechargement_actif' => true, 'telechargement_hd' => true, 'actif' => true,
        ]));
        $this->ids['galerie'] = $galerie->id;

        // Ordre de la galerie inverse de celui des identifiants.
        foreach (['c', 'b', 'a'] as $ordre => $nom) {
            $this->table('GaleriesPhotos')->saveOrFail($this->table('GaleriesPhotos')->newEntity([
                'galerie_id' => $galerie->id, 'photo_id' => $this->ids[$nom], 'ordre' => $ordre,
            ]));
        }
    }

    /**
     * @return void
     */
    public function tearDown(): void
    {
        $this->nettoyer();

        if (is_file($this->originaux . DS . 'test-rendu-a.jpg')) {
            unlink($this->originaux . DS . 'test-rendu-a.jpg');
        }
        parent::tearDown();
    }

    /**
     * @return void
     */
    protected function nettoyer(): void
    {
        $this->table('Galeries')->deleteAll(['nom LIKE' => self::NOM . '%']);
        $this->table('Photos')->deleteAll(['fichier LIKE' => 'test-rendu-%']);
        $this->table('Users')->deleteAll(['email LIKE' => '%' . self::DOMAINE]);
    }

    /**
     * @param string $alias Table.
     * @return \Cake\ORM\Table
     */
    protected function table(string $alias): Table
    {
        return TableRegistry::getTableLocator()->get($alias);
    }

    /**
     * @param string $nom Compte à simuler.
     * @return void
     */
    protected function connecter(string $nom): void
    {
        $this->_request = [];
        $this->session(['Auth' => $this->table('Users')->get($this->ids[$nom])]);
        $this->enableCsrfToken();
        $this->enableSecurityToken();
    }

    /**
     * @return \App\Model\Entity\Galerie
     */
    protected function galerie(): Galerie
    {
        /** @var \App\Model\Entity\Galerie */
        return $this->table('Galeries')->get($this->ids['galerie']);
    }

    /**
     * @param string ...$photos Photos à retenir.
     * @return void
     */
    protected function retenir(string ...$photos): void
    {
        foreach ($photos as $nom) {
            (new SelectionClient())->basculer(
                $this->galerie(),
                $this->table('Photos')->get($this->ids[$nom]),
                ['user_id' => $this->ids['client']],
            );
        }
    }

    /**
     * @return void
     */
    public function testLeClientValideSaSelectionQuiNeBougePlus(): void
    {
        $id = $this->ids['galerie'];
        $this->connecter('client');
        $this->post('/membre/galeries/valider/' . $id);
        $this->assertFalse($this->galerie()->selectionFigee(), 'Une sélection vide ne se valide pas.');

        $this->retenir('a', 'b');
        $this->get('/membre/galeries/voir/' . $id);
        $this->assertResponseContains('Valider ma sélection');
        $this->post('/membre/galeries/valider/' . $id);
        $this->assertRedirect();
        $this->assertTrue($this->galerie()->selectionFigee());
        $this->assertMailCount(1);
        $this->assertMailContains('2 photo(s) retenue(s)');

        // Ni le client, ni le lien de partage n'y changent plus rien.
        $this->post('/membre/galeries/favori/' . $id . '/' . $this->ids['c']);
        $this->assertResponseCode(403);
        $this->post('/g/favori/' . $this->galerie()->share_token . '/' . $this->ids['c']);
        $this->assertSame(2, $this->table('GalerieFavoris')->find()->where(['galerie_id' => $id])->count());
        $this->get('/membre/galeries/voir/' . $id);
        $this->assertResponseOk();
        $this->assertResponseNotContains('Valider ma sélection');

        $this->connecter('admin');
        $this->post('/admin/galeries/rouvrir/' . $id);
        $this->assertFalse($this->galerie()->selectionFigee());
        $this->assertMailSentTo('client' . self::DOMAINE);
    }

    /**
     * @return void
     */
    public function testUnAutreMembreNeValidePas(): void
    {
        $this->retenir('a');

        foreach (['autre', 'admin'] as $nom) {
            $this->connecter($nom);
            $this->post('/membre/galeries/valider/' . $this->ids['galerie']);
            $this->assertResponseCode(403);
        }
    }

    /**
     * La case « téléchargement » est cochée : l'étape l'emporte.
     *
     * @return void
     */
    public function testDesEpreuvesNeSeTelechargentPas(): void
    {
        $id = $this->ids['galerie'];
        $this->connecter('client');

        foreach (['telecharger/' . $id, 'telecharger-hd/' . $id . '/' . $this->ids['a']] as $chemin) {
            $this->get('/membre/galeries/' . $chemin);
            $this->assertResponseCode(403);
        }

        $this->get('/g/telecharger/' . $this->galerie()->share_token);
        $this->assertResponseCode(404);
    }

    /**
     * @return void
     */
    public function testLesPhotosFinalesReprennentLaSelection(): void
    {
        $this->retenir('a', 'c');
        $this->connecter('admin');
        $this->get('/admin/galeries/favoris/' . $this->ids['galerie']);
        $this->assertResponseContains('Créer la galerie des photos finales');
        $this->post('/admin/galeries/creer-finale/' . $this->ids['galerie']);
        $this->assertRedirect();

        $finale = (new PhotosFinales())->existante($this->galerie());
        $this->assertNotNull($finale);
        $this->assertSame(EtapeGalerie::Finales, $finale->etape);
        $this->assertFalse($finale->actif);
        $this->assertSame($this->ids['client'], $finale->client_id);
        $this->assertSame(
            [$this->ids['c'], $this->ids['a']],
            $this->table('GaleriesPhotos')->find()->where(['galerie_id' => $finale->id])
                ->orderBy(['ordre' => 'ASC'])->all()->extract('photo_id')->toList(),
        );

        // Un second clic ouvre la galerie existante.
        $this->post('/admin/galeries/creer-finale/' . $this->ids['galerie']);
        $this->assertSame(1, $this->table('Galeries')->find()->where(['epreuves_id' => $this->ids['galerie']])->count());
    }

    /**
     * @return void
     */
    public function testUneGalerieLibreGardeSonFonctionnement(): void
    {
        $this->table('Galeries')->updateAll(['etape' => 'libre'], ['id' => $this->ids['galerie']]);
        $galerie = $this->galerie();
        $this->assertTrue($galerie->choixOuvert());
        $this->assertTrue($galerie->telechargeable());
        $this->connecter('client');
        $this->get('/membre/galeries/voir/' . $galerie->id);
        $this->assertResponseOk();
        $this->assertResponseNotContains('Valider ma sélection');
        $this->assertResponseContains('Retenir');
    }

    /**
     * @return void
     */
    public function testLaHauteDefinitionSeTelechargePhotoParPhoto(): void
    {
        $this->mockService(PhotoUploader::class, fn(): PhotoUploader => new PhotoUploader(
            $this->originaux,
            new DerivativeGenerator(TMP . 'tests'),
            new ExifReader(),
            new UploadValidator(),
        ));

        if (!is_dir($this->originaux)) {
            mkdir($this->originaux, 0755, true);
        }

        $image = imagecreatetruecolor(3000, 2000);
        imagejpeg($image, $this->originaux . DS . 'test-rendu-a.jpg');
        $this->table('Galeries')->updateAll(['etape' => 'finales'], ['id' => $this->ids['galerie']]);
        $adresse = '/membre/galeries/telecharger-hd/' . $this->ids['galerie'] . '/';

        $this->connecter('client');
        $this->get($adresse . $this->ids['a']);
        $this->assertResponseOk();
        $this->assertContentType('image/jpeg');
        $this->assertSame([3000, 2000], array_slice((array)getimagesizefromstring((string)$this->_response->getBody()), 0, 2));

        // Original absent.
        $this->get($adresse . $this->ids['b']);
        $this->assertResponseCode(404);

        $this->connecter('autre');
        $this->get($adresse . $this->ids['a']);
        $this->assertResponseCode(403);

        $this->table('Galeries')->updateAll(['telechargement_hd' => false], ['id' => $this->ids['galerie']]);
        $this->connecter('client');
        $this->get($adresse . $this->ids['a']);
        $this->assertResponseCode(403);
    }
}
