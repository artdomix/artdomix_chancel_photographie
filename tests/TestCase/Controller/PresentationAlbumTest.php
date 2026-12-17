<?php
declare(strict_types=1);

namespace App\Test\TestCase\Controller;

use App\Model\Enum\EnteteAlbum;
use App\Model\Enum\PresentationAlbum;
use App\Model\Enum\Role;
use Cake\ORM\TableRegistry;
use Cake\TestSuite\IntegrationTestTrait;
use Cake\TestSuite\TestCase;
use Cake\Utility\Text;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Présentation d'un album réglée dans l'admin : ouverture de la page et mise
 * en page des photos.
 */
class PresentationAlbumTest extends TestCase
{
    use IntegrationTestTrait;

    protected const PREFIXE = 'photo-presentation-';

    protected const ALBUM = 'Album de présentation';

    protected const EMAIL_ADMIN = 'admin-presentation@test.local';

    protected int $idAlbum = 0;

    protected string $slugAlbum = '';

    /**
     * @return void
     */
    public function setUp(): void
    {
        parent::setUp();

        $this->nettoyer();

        $ids = $this->creerPhotos(1, 3);

        $albums = TableRegistry::getTableLocator()->get('Albums');
        $album = $albums->newEntity([
            'nom' => self::ALBUM,
            'description' => 'Le propos de la série.',
            'visibilite' => 'public',
            'actif' => true,
        ]);
        $album->set('cover_photo_id', $ids[0]);
        $albums->saveOrFail($album);

        $this->idAlbum = $album->id;
        $this->slugAlbum = $album->slug;
        $this->rattacher($ids);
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
     * @return array<string, array{\App\Model\Enum\PresentationAlbum}>
     */
    public static function presentations(): array
    {
        $cas = [];

        foreach (PresentationAlbum::cases() as $presentation) {
            $cas[$presentation->value] = [$presentation];
        }

        return $cas;
    }

    /**
     * @return array<string, array{\App\Model\Enum\EnteteAlbum, string}>
     */
    public static function entetes(): array
    {
        return [
            'couverture' => [EnteteAlbum::Couverture, 'data-anim="parallaxe"'],
            'plein écran' => [EnteteAlbum::PleinEcran, 'data-anim="heros"'],
            'écran partagé' => [EnteteAlbum::Partage, 'md:sticky'],
        ];
    }

    /**
     * Les grilles passent par `grille_photos`, les scènes par le gabarit des
     * moodboards : dans les deux cas, toutes les photos doivent être là.
     *
     * @param \App\Model\Enum\PresentationAlbum $presentation Mise en page à rendre.
     * @return void
     */
    #[DataProvider('presentations')]
    public function testChaqueMiseEnPageAfficheLesPhotos(PresentationAlbum $presentation): void
    {
        $this->regler(['presentation' => $presentation->value]);

        $this->get('/portfolio/' . $this->slugAlbum);

        $this->assertResponseOk();
        $this->assertResponseContains('Photo de présentation 1');
        $this->assertResponseContains('Photo de présentation 3');

        if ($presentation->estScene()) {
            $this->assertResponseContains('data-theme="' . $presentation->themeScene() . '"');
            $this->assertResponseContains('chancel-moodboard.js');
        } else {
            $this->assertResponseContains('galerie--' . $presentation->value);
        }
    }

    /**
     * @param \App\Model\Enum\EnteteAlbum $entete Ouverture à rendre.
     * @param string $marque Fragment propre à cette ouverture.
     * @return void
     */
    #[DataProvider('entetes')]
    public function testChaqueOuvertureSAffiche(EnteteAlbum $entete, string $marque): void
    {
        $this->regler(['entete' => $entete->value]);

        $this->get('/portfolio/' . $this->slugAlbum);

        $this->assertResponseOk();
        $this->assertResponseContains($marque);
        $this->assertResponseContains('Le propos de la série.');
    }

    /**
     * Une ouverture illustrée sans photo de couverture afficherait un cadre
     * vide : la page retombe sur l'ouverture sobre.
     *
     * @return void
     */
    public function testSansCouvertureLOuvertureEstSobre(): void
    {
        $this->regler(['entete' => EnteteAlbum::PleinEcran->value, 'cover_photo_id' => null]);

        $this->get('/portfolio/' . $this->slugAlbum);

        $this->assertResponseOk();
        $this->assertResponseNotContains('data-anim="heros"');
        $this->assertResponseContains(self::ALBUM);
    }

    /**
     * La page chargée au défilement doit porter le bloc de chargement suivant,
     * garder la série dans les liens et prolonger la même mise en page. Sans
     * ces réglages, le défilement infini s'arrêtait à la deuxième page.
     *
     * @return void
     */
    public function testLaPaginationHtmxProlongeLaGrille(): void
    {
        // 3 photos déjà là + 23 : plus de deux pages de 24 n'est pas utile,
        // une de plus que la première suffit à exiger un chargement suivant.
        $this->rattacher($this->creerPhotos(4, 26), 3);
        $this->regler(['presentation' => PresentationAlbum::Grille->value, 'colonnes' => 3]);

        $this->configRequest(['headers' => ['HX-Request' => 'true']]);
        $this->get('/portfolio/' . $this->slugAlbum);

        $this->assertResponseOk();
        $this->assertResponseContains('hx-get=');
        $this->assertResponseContains('galerie--grille');
        $this->assertResponseContains('data-colonnes="3"');
        $this->assertResponseContains('?serie=' . $this->slugAlbum);
        // Fragment seul : ni en-tête de page ni pied de page.
        $this->assertResponseNotContains('<html');
    }

    /**
     * @return void
     */
    public function testLAdminProposeEtEnregistreLaPresentation(): void
    {
        $users = TableRegistry::getTableLocator()->get('Users');
        $admin = $users->newEntity([
            'email' => self::EMAIL_ADMIN,
            'password' => 'mot-de-passe-de-test-1',
            'nom' => 'Admin',
        ]);
        $admin->role = Role::Admin;
        $users->saveOrFail($admin);
        $this->session(['Auth' => $users->get($admin->id)]);

        $this->get('/admin/albums/modifier/' . $this->idAlbum);

        $this->assertResponseOk();
        $this->assertResponseContains('Mise en page des photos');
        $this->assertResponseContains('name="presentation"');
        $this->assertResponseContains(PresentationAlbum::Metro->description());
        $this->assertResponseContains('name="entete"');

        $this->enableCsrfToken();
        $this->enableSecurityToken();
        $this->post('/admin/albums/modifier/' . $this->idAlbum, [
            'nom' => self::ALBUM,
            'entete' => EnteteAlbum::Partage->value,
            'presentation' => PresentationAlbum::Metro->value,
            'colonnes' => '5',
            'survol' => 'relief',
            'apparition' => 'bascule',
        ]);

        $this->assertRedirect();

        $album = TableRegistry::getTableLocator()->get('Albums')->get($this->idAlbum);
        $this->assertSame(EnteteAlbum::Partage, $album->entete);
        $this->assertSame(PresentationAlbum::Metro, $album->presentation);
        $this->assertSame(5, $album->colonnes);
        $this->assertSame('relief', $album->survol->value);
        $this->assertSame('bascule', $album->apparition->value);
    }

    /**
     * Une rubrique sans photos à elle montre ses séries en cartes, à l'adresse
     * qui garde son chemin, sans grille vide.
     *
     * @return void
     */
    public function testUneRubriqueMontreSesSeries(): void
    {
        $albums = TableRegistry::getTableLocator()->get('Albums');
        $rubrique = $albums->saveOrFail($albums->newEntity([
            'nom' => self::ALBUM . ' rubrique',
            'visibilite' => 'public',
            'actif' => true,
        ]));
        $serie = $albums->get($this->idAlbum);
        $serie->parent_id = $rubrique->id;
        $albums->saveOrFail($serie);

        $this->get('/portfolio/' . $rubrique->slug);

        $this->assertResponseOk();
        $this->assertResponseContains('id="titre-series"');
        $this->assertResponseContains('href="/portfolio/' . $rubrique->slug . '/' . $this->slugAlbum . '"');
        $this->assertResponseNotContains('Aucune photo pour l');
    }

    /**
     * Six colonnes rendraient des vignettes trop petites : refusé.
     *
     * @return void
     */
    public function testLeNombreDeColonnesEstBorne(): void
    {
        $albums = TableRegistry::getTableLocator()->get('Albums');
        $album = $albums->patchEntity($albums->get($this->idAlbum), ['colonnes' => 6]);

        $this->assertArrayHasKey('colonnes', $album->getErrors());
    }

    /**
     * @param array<string, mixed> $reglages Colonnes à modifier.
     * @return void
     */
    protected function regler(array $reglages): void
    {
        $albums = TableRegistry::getTableLocator()->get('Albums');
        $album = $albums->get($this->idAlbum);

        foreach ($reglages as $champ => $valeur) {
            $album->set($champ, $valeur);
        }

        $albums->saveOrFail($album);
    }

    /**
     * @param int $de Premier numéro.
     * @param int $a Dernier numéro.
     * @return list<int>
     */
    protected function creerPhotos(int $de, int $a): array
    {
        $photos = TableRegistry::getTableLocator()->get('Photos');
        $ids = [];

        for ($i = $de; $i <= $a; $i++) {
            $photo = $photos->newEntity(['titre' => 'Photo de présentation ' . $i]);
            $photo->set('uuid', Text::uuid());
            $photo->set('fichier', self::PREFIXE . $i);
            $photo->set('extension_origine', 'jpg');
            $photo->set('largeur', $i % 2 === 0 ? 1067 : 1600);
            $photo->set('hauteur', $i % 2 === 0 ? 1600 : 1067);
            $photo->set('actif', true);
            $photos->saveOrFail($photo);
            $ids[] = $photo->id;
        }

        return $ids;
    }

    /**
     * @param list<int> $ids Photos à rattacher à l'album.
     * @param int $depart Rang de la première.
     * @return void
     */
    protected function rattacher(array $ids, int $depart = 0): void
    {
        $jonction = TableRegistry::getTableLocator()->get('AlbumsPhotos');
        $lignes = [];

        foreach ($ids as $position => $photoId) {
            $lignes[] = ['album_id' => $this->idAlbum, 'photo_id' => $photoId, 'ordre' => $depart + $position];
        }

        $jonction->saveManyOrFail($jonction->newEntities($lignes));
    }

    /**
     * @return void
     */
    protected function nettoyer(): void
    {
        $locator = TableRegistry::getTableLocator();
        $locator->get('Albums')->deleteAll(['nom IN' => [self::ALBUM, self::ALBUM . ' rubrique']]);
        $locator->get('Photos')->deleteAll(['fichier LIKE' => self::PREFIXE . '%']);
        $locator->get('Users')->deleteAll(['email' => self::EMAIL_ADMIN]);
    }
}
