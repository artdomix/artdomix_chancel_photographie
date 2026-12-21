<?php
declare(strict_types=1);

namespace App\Test\TestCase\Controller\Membre;

use App\Model\Entity\Modele;
use App\Model\Entity\Shooting;
use App\Model\Enum\LieuParution;
use App\Model\Enum\Role;
use App\Model\Enum\StatutPublication;
use App\Model\Enum\StatutRetrait;
use Cake\I18n\Date;
use Cake\I18n\DateTime;
use Cake\ORM\Table;
use Cake\ORM\TableRegistry;
use Cake\TestSuite\EmailTrait;
use Cake\TestSuite\IntegrationTestTrait;
use Cake\TestSuite\TestCase;
use Cake\Utility\Text;

/**
 * Choix rangés par album, « Où sont mes photos ? » et demandes de retrait.
 */
class ParutionsTest extends TestCase
{
    use EmailTrait;
    use IntegrationTestTrait;

    protected const DOMAINE = '@parutions.test';

    protected const TITRE = 'Test parutions';

    /**
     * @var array<string, int>
     */
    protected array $ids = [];

    protected Modele $fiche;

    protected Shooting $seance;

    /**
     * @return void
     */
    public function setUp(): void
    {
        parent::setUp();
        $this->nettoyer();

        foreach (['admin' => Role::Admin, 'modele' => Role::Membre, 'autre' => Role::Membre] as $nom => $role) {
            $compte = $this->table('Users')->newEntity([
                'email' => $nom . self::DOMAINE, 'password' => 'mot-de-passe-de-test', 'prenom' => ucfirst($nom),
            ]);
            $compte->role = $role;
            $this->ids[$nom] = $this->table('Users')->saveOrFail($compte)->id;
        }

        $this->fiche = $this->table('Modeles')->saveOrFail($this->table('Modeles')->newEntity([
            'nom' => self::TITRE, 'user_id' => $this->ids['modele'], 'actif' => true,
        ]));
        $this->seance = $this->table('Shootings')->saveOrFail($this->table('Shootings')->newEntity([
            'titre' => self::TITRE, 'modele_id' => $this->fiche->id, 'date_shooting' => Date::today()->subDays(2),
        ]));

        foreach (['une', 'deux', 'privee', 'etrangere'] as $nom) {
            $this->ids[$nom] = $this->creerPhoto($nom);
        }

        $albums = ['premier' => ['public', ['une']], 'second' => ['public', ['deux']], 'cache' => ['prive', ['privee']]];

        foreach ($albums as $nom => [$visibilite, $photos]) {
            $this->ids['album-' . $nom] = $this->table('Albums')->saveOrFail($this->table('Albums')->newEntity([
                'nom' => self::TITRE . ' ' . $nom, 'visibilite' => $visibilite, 'actif' => true,
                'photos' => ['_ids' => array_map(fn(string $p): int => $this->ids[$p], $photos)],
            ], ['associated' => ['Photos']]))->id;
            $this->table('AlbumsShootings')->saveOrFail($this->table('AlbumsShootings')->newEntity([
                'album_id' => $this->ids['album-' . $nom], 'shooting_id' => $this->seance->id,
            ], ['accessibleFields' => ['*' => true]]));
        }

        // Une photo d'une autre personne, dans un album public sans séance.
        $this->ids['album-etranger'] = $this->table('Albums')->saveOrFail($this->table('Albums')->newEntity([
            'nom' => self::TITRE . ' etranger', 'visibilite' => 'public', 'actif' => true,
            'photos' => ['_ids' => [$this->ids['etrangere']]],
        ], ['associated' => ['Photos']]))->id;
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
        $this->table('InstagramPublications')->deleteAll(['legende LIKE' => self::TITRE . '%']);
        $this->table('Articles')->deleteAll(['titre LIKE' => self::TITRE . '%']);
        $this->table('Shootings')->deleteAll(['titre LIKE' => self::TITRE . '%']);
        $this->table('Modeles')->deleteAll(['nom LIKE' => self::TITRE . '%']);
        $this->table('Albums')->deleteAll(['nom LIKE' => self::TITRE . '%']);
        $this->table('Photos')->deleteAll(['fichier LIKE' => 'test-parutions-%']);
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
     * @param string $nom Fin du nom de fichier.
     * @return int
     */
    protected function creerPhoto(string $nom): int
    {
        $photo = $this->table('Photos')->newEntity(['titre' => 'Photo ' . $nom, 'actif' => true]);
        $photo->patch([
            'uuid' => Text::uuid(), 'fichier' => 'test-parutions-' . $nom, 'extension_origine' => 'jpg',
            'largeur' => 800, 'hauteur' => 1200,
        ], ['guard' => false]);

        return $this->table('Photos')->saveOrFail($photo)->id;
    }

    /**
     * @param string $photo Photo visée.
     * @param string $album Album où elle paraît.
     * @return array<string, mixed>
     */
    protected function demande(string $photo = 'une', string $album = 'premier'): array
    {
        return [
            'lieu' => LieuParution::Album->value,
            'lieu_id' => $this->ids['album-' . $album],
            'photo_id' => $this->ids[$photo],
            'motif' => 'Je préfère ne plus la voir.',
        ];
    }

    /**
     * @return void
     */
    public function testLesChoixSontRangesParAlbum(): void
    {
        $this->connecter('modele');
        $this->get('/membre/diffusion/voir/' . $this->seance->id);
        $this->assertResponseOk();
        $this->assertResponseContains('id="album-' . $this->ids['album-premier'] . '"');
        $this->assertResponseContains('id="album-' . $this->ids['album-second'] . '"');
        $this->assertResponseContains('Accepter celles de cet album');
        $this->assertResponseNotContains('album-' . $this->ids['album-cache'] . '"');

        $this->get('/membre/seances/voir/' . $this->seance->id);
        $this->assertResponseContains('#album-' . $this->ids['album-premier']);

        $this->post('/membre/diffusion/tout-accepter/' . $this->seance->id, [
            'photos' => (string)$this->ids['deux'],
            'ancre' => 'album-' . $this->ids['album-second'],
        ]);
        $this->assertRedirectContains('#album-' . $this->ids['album-second']);
    }

    /**
     * @return void
     */
    public function testLaPageMontreAlbumsArticlesEtInstagram(): void
    {
        $articles = $this->table('Articles');
        $articles->saveOrFail($articles->newEntity([
            'titre' => self::TITRE . ' couverture', 'slug' => 'test-parutions-couverture', 'actif' => true,
            'photo_id' => $this->ids['une'], 'publie_le' => DateTime::now()->subDays(1),
        ]));
        $articles->saveOrFail($articles->newEntity([
            'titre' => self::TITRE . ' insertion', 'slug' => 'test-parutions-insertion', 'actif' => true,
            'contenu' => '<p><img src="/media/photos/test-parutions-deux-content.jpeg"></p>',
            'publie_le' => DateTime::now()->subDays(1),
        ]));
        $articles->saveOrFail($articles->newEntity([
            'titre' => self::TITRE . ' brouillon', 'slug' => 'test-parutions-brouillon', 'actif' => false,
            'photo_id' => $this->ids['une'],
        ]));

        $instagram = $this->table('InstagramPublications');
        $publication = $instagram->newEntity([
            'legende' => self::TITRE . ' en ligne', 'photos' => ['_ids' => [$this->ids['privee']]],
        ], ['accessibleFields' => ['photos' => true]]);
        $publication->patch([
            'statut' => StatutPublication::Publiee, 'publiee_le' => DateTime::now(),
            'permalien' => 'https://www.instagram.com/p/test-parutions/',
        ], ['guard' => false]);
        $instagram->saveOrFail($publication);

        $this->connecter('modele');
        $this->get('/membre/parutions');
        $this->assertResponseOk();
        $this->assertResponseContains('Où sont mes photos ?');
        $this->assertResponseContains('/portfolio/');
        $this->assertResponseContains(self::TITRE . ' couverture');
        $this->assertResponseContains(self::TITRE . ' insertion');
        $this->assertResponseNotContains(self::TITRE . ' brouillon');
        $this->assertResponseContains('https://www.instagram.com/p/test-parutions/');
        // L'album privé et la photo d'une autre personne n'y sont pas.
        $this->assertResponseNotContains(self::TITRE . ' cache');
        $this->assertResponseNotContains('test-parutions-etrangere');
    }

    /**
     * @return void
     */
    public function testSansFicheModeleLaPageNExistePas(): void
    {
        $this->connecter('autre');
        $this->get('/membre/parutions');
        $this->assertResponseCode(404);
    }

    /**
     * @return void
     */
    public function testLaDemandeDeRetraitPrevientLePhotographe(): void
    {
        $this->connecter('modele');
        $this->post('/membre/parutions/demander-retrait', $this->demande());
        $this->assertRedirectContains('#album-' . $this->ids['album-premier']);
        $this->assertMailCount(1);
        $this->assertMailContains('Je préfère ne plus la voir.');

        $demandes = $this->table('DemandesRetrait')->find()->where(['modele_id' => $this->fiche->id])->all()->toList();
        $this->assertCount(1, $demandes);
        $this->assertSame(StatutRetrait::EnAttente, $demandes[0]->statut);
        $this->assertSame(self::TITRE . ' premier', $demandes[0]->lieu_nom);

        // Une seconde fois : rien de plus.
        $this->post('/membre/parutions/demander-retrait', $this->demande());
        $this->assertSame(1, $this->table('DemandesRetrait')->find()->where(['modele_id' => $this->fiche->id])->count());

        $this->get('/membre/parutions');
        $this->assertResponseContains('Retrait demandé le');
    }

    /**
     * @return void
     */
    public function testOnNeDemandePasLeRetraitDeLaPhotoDUnAutre(): void
    {
        $this->connecter('modele');
        $this->post('/membre/parutions/demander-retrait', $this->demande('etrangere', 'etranger'));
        $this->assertResponseCode(404);
        // Ni d'une photo de l'album privé, qui n'est pas une parution.
        $this->post('/membre/parutions/demander-retrait', $this->demande('privee', 'cache'));
        $this->assertResponseCode(404);
        $this->assertSame(0, $this->table('DemandesRetrait')->find()->where(['modele_id' => $this->fiche->id])->count());
    }

    /**
     * @return void
     */
    public function testLAdministrationRetireLaPhotoEtPrevientLeModele(): void
    {
        $this->connecter('modele');
        $this->post('/membre/parutions/demander-retrait', $this->demande());
        $demande = $this->table('DemandesRetrait')->find()->where(['modele_id' => $this->fiche->id])->firstOrFail();

        $this->connecter('admin');
        $this->get('/admin/retraits');
        $this->assertResponseOk();
        $this->assertResponseContains('Je préfère ne plus la voir.');

        $this->post('/admin/retraits/traiter/' . $demande->id, [
            'statut' => StatutRetrait::Traitee->value, 'retirer' => '1', 'reponse' => 'C\'est fait.',
        ]);
        $this->assertRedirect();

        $this->assertSame(StatutRetrait::Traitee, $this->table('DemandesRetrait')->get($demande->id)->statut);
        $this->assertSame(0, $this->table('AlbumsPhotos')->find()->where([
            'album_id' => $this->ids['album-premier'], 'photo_id' => $this->ids['une'],
        ])->count());
        $this->assertSame(1, $this->table('Notifications')->find()->where([
            'user_id' => $this->ids['modele'], 'chemin' => '/membre/parutions',
        ])->count());

        $this->connecter('modele');
        $this->get('/membre/parutions');
        $this->assertResponseContains('photo retirée');
        $this->assertResponseContains('C&#039;est fait.');
    }

    /**
     * @return void
     */
    public function testUnRefusLaisseLaPhotoEnPlace(): void
    {
        $this->connecter('modele');
        $this->post('/membre/parutions/demander-retrait', $this->demande());
        $demande = $this->table('DemandesRetrait')->find()->where(['modele_id' => $this->fiche->id])->firstOrFail();

        $this->connecter('admin');
        $this->post('/admin/retraits/traiter/' . $demande->id, ['statut' => StatutRetrait::Refusee->value, 'retirer' => '1']);

        $this->assertSame(StatutRetrait::Refusee, $this->table('DemandesRetrait')->get($demande->id)->statut);
        $this->assertSame(1, $this->table('AlbumsPhotos')->find()->where([
            'album_id' => $this->ids['album-premier'], 'photo_id' => $this->ids['une'],
        ])->count());
    }
}
