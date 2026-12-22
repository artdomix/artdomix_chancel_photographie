<?php
declare(strict_types=1);

namespace App\Test\TestCase\Controller;

use App\Model\Enum\PresentationAlbum;
use App\Model\Enum\Role;
use App\Model\Enum\StyleEntete;
use App\Service\Site\Apparence;
use Cake\I18n\Date;
use Cake\I18n\DateTime;
use Cake\ORM\Table;
use Cake\ORM\TableRegistry;
use Cake\TestSuite\IntegrationTestTrait;
use Cake\TestSuite\TestCase;
use Cake\Utility\Text;

/**
 * Fonctions reprises d'Ohio : grilles et filtres d'album, navigation du blog,
 * bandeau d'annonce, maintenance et styles d'en-tête.
 */
class FonctionsOhioTest extends TestCase
{
    use IntegrationTestTrait;

    protected const TITRE = 'Test ohio';

    protected const DOMAINE = '@ohio.test';

    /**
     * @var array<string, int>
     */
    protected array $ids = [];

    /**
     * @return void
     */
    public function setUp(): void
    {
        parent::setUp();
        $this->nettoyer();

        $compte = $this->table('Users')->newEntity([
            'email' => 'admin' . self::DOMAINE, 'password' => 'mot-de-passe-de-test', 'prenom' => 'Admin',
        ]);
        $compte->role = Role::Admin;
        $this->ids['admin'] = $this->table('Users')->saveOrFail($compte)->id;

        foreach (['une', 'deux', 'trois'] as $nom) {
            $this->ids[$nom] = $this->creerPhoto($nom);
        }

        $albums = $this->table('Albums');
        $parent = $albums->saveOrFail($albums->newEntity([
            'nom' => self::TITRE . ' rubrique', 'slug' => 'test-ohio-rubrique', 'visibilite' => 'public',
            'actif' => true, 'filtres' => true,
        ]));
        $this->ids['rubrique'] = $parent->id;

        foreach (['nord' => ['une', 'deux'], 'sud' => ['trois']] as $nom => $photos) {
            $this->ids['serie-' . $nom] = $albums->saveOrFail($albums->newEntity([
                'nom' => self::TITRE . ' ' . $nom, 'slug' => 'test-ohio-' . $nom, 'visibilite' => 'public',
                'actif' => true, 'parent_id' => $parent->id,
                'photos' => ['_ids' => array_map(fn(string $p): int => $this->ids[$p], $photos)],
            ], ['associated' => ['Photos']]))->id;
        }

        $tags = $this->table('Tags');
        $tag = $tags->saveOrFail($tags->newEntity(['nom' => 'Test ohio brume']));
        $this->ids['tag'] = $tag->id;
        $this->table('PhotosTags')->saveOrFail($this->table('PhotosTags')->newEntity(
            ['photo_id' => $this->ids['deux'], 'tag_id' => $tag->id],
            ['accessibleFields' => ['*' => true]],
        ));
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
        $this->table('Config')->deleteAll(['cle IN' => Apparence::CLES]);
        $this->table('Articles')->deleteAll(['titre LIKE' => self::TITRE . '%']);
        $this->table('Tags')->deleteAll(['nom LIKE' => self::TITRE . '%']);

        // Les enfants d'abord : le TreeBehavior supprime le sous-arbre avec son parent.
        foreach ($this->table('Albums')->find()->where(['nom LIKE' => self::TITRE . '%'])->orderBy(['lft' => 'DESC'])->all() as $album) {
            if ($this->table('Albums')->exists(['id' => $album->id])) {
                $this->table('Albums')->delete($album);
            }
        }

        $this->table('Photos')->deleteAll(['fichier LIKE' => 'test-ohio-%']);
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
     * @param string $nom Fin du nom de fichier.
     * @return int
     */
    protected function creerPhoto(string $nom): int
    {
        $photo = $this->table('Photos')->newEntity(['titre' => 'Photo ohio ' . $nom, 'actif' => true]);
        $photo->patch([
            'uuid' => Text::uuid(), 'fichier' => 'test-ohio-' . $nom, 'extension_origine' => 'jpg',
            'largeur' => 800, 'hauteur' => 1200,
        ], ['guard' => false]);

        return $this->table('Photos')->saveOrFail($photo)->id;
    }

    /**
     * @param array<string, string> $valeurs Réglages à poser.
     * @return void
     */
    protected function regler(array $valeurs): void
    {
        /** @var \App\Model\Table\ConfigTable $config */
        $config = $this->table('Config');

        foreach ($valeurs as $cle => $valeur) {
            $config->ecrire($cle, $valeur, $cle);
        }
    }

    /**
     * @return void
     */
    protected function connecterAdmin(): void
    {
        $this->session(['Auth' => $this->table('Users')->get($this->ids['admin'])]);
        $this->enableCsrfToken();
        $this->enableSecurityToken();
    }

    /**
     * @return void
     */
    public function testUneRubriqueFiltrableMontreToutesLesPhotosDeSesSeries(): void
    {
        $this->get('/portfolio/test-ohio-rubrique');
        $this->assertResponseOk();
        $this->assertResponseContains('Toutes les photos');
        $this->assertResponseContains('id="grille-filtrable"');
        $this->assertResponseContains('?filtre=serie-test-ohio-nord');
        $this->assertResponseContains('?filtre=tag-test-ohio-brume');

        foreach (['une', 'deux', 'trois'] as $nom) {
            $this->assertResponseContains('test-ohio-' . $nom . '-grid');
        }
    }

    /**
     * @return void
     */
    public function testUnFiltreRemplaceBarreEtGrilleSansRecharger(): void
    {
        $this->configRequest(['headers' => ['HX-Request' => 'true', 'HX-Target' => 'grille-filtrable']]);
        $this->get('/portfolio/test-ohio-rubrique?filtre=serie-test-ohio-sud');
        $this->assertResponseOk();
        $this->assertResponseContains('id="grille-filtrable"');
        $this->assertResponseNotContains('<html');
        $this->assertResponseContains('test-ohio-trois-grid');
        $this->assertResponseNotContains('test-ohio-une-grid');

        $this->configRequest(['headers' => ['HX-Request' => 'true', 'HX-Target' => 'grille-filtrable']]);
        $this->get('/portfolio/test-ohio-rubrique?filtre=tag-test-ohio-brume');
        $this->assertResponseContains('test-ohio-deux-grid');
        $this->assertResponseNotContains('test-ohio-trois-grid');

        // Un filtre inconnu ne casse rien : la grille entière revient.
        $this->get('/portfolio/test-ohio-rubrique?filtre=serie-nexiste-pas');
        $this->assertResponseOk();
        $this->assertResponseContains('test-ohio-trois-grid');
    }

    /**
     * @return void
     */
    public function testSansFiltresLaRubriqueResteCommeAvant(): void
    {
        $album = $this->table('Albums')->get($this->ids['rubrique']);
        $album->set('filtres', false);
        $this->table('Albums')->saveOrFail($album);

        $this->get('/portfolio/test-ohio-rubrique');
        $this->assertResponseOk();
        $this->assertResponseNotContains('grille-filtrable');
        $this->assertResponseNotContains('test-ohio-une-grid');
    }

    /**
     * @return void
     */
    public function testLesCinqNouvellesGrillesSAffichent(): void
    {
        $grilles = [
            PresentationAlbum::Legendes,
            PresentationAlbum::TitreSurvol,
            PresentationAlbum::Decalee,
            PresentationAlbum::ListeSurvol,
            PresentationAlbum::Carrousel,
        ];

        foreach ($grilles as $grille) {
            $album = $this->table('Albums')->get($this->ids['serie-nord']);
            $album->set('presentation', $grille);
            $this->table('Albums')->saveOrFail($album);

            $this->get('/portfolio/test-ohio-rubrique/test-ohio-nord');
            $this->assertResponseOk($grille->value);
            $this->assertResponseContains('galerie--' . $grille->value, $grille->value);
            $this->assertResponseContains('test-ohio-une-grid', $grille->value);
        }

        $this->assertResponseContains('data-carrousel-piste');
    }

    /**
     * @return void
     */
    public function testUnArticleMeneAuPrecedentAuSuivantEtAuxAutres(): void
    {
        $articles = $this->table('Articles');
        $slugs = ['ancien' => 30, 'milieu' => 20, 'recent' => 10, 'autre' => 40];

        foreach ($slugs as $nom => $jours) {
            $articles->saveOrFail($articles->newEntity([
                'titre' => self::TITRE . ' ' . $nom, 'slug' => 'test-ohio-' . $nom, 'actif' => true,
                'publie_le' => DateTime::now()->subDays($jours),
            ]));
        }

        $this->get('/blog/test-ohio-milieu');
        $this->assertResponseOk();
        $this->assertResponseContains('rel="prev"');
        $this->assertResponseContains('/blog/test-ohio-ancien');
        $this->assertResponseContains('rel="next"');
        $this->assertResponseContains('/blog/test-ohio-recent');
        $this->assertResponseContains('À lire aussi');
        $this->assertResponseContains(self::TITRE . ' autre');
        $this->assertResponseContains('linkedin.com/sharing');
        $this->assertResponseContains('data-copier=');
    }

    /**
     * @return void
     */
    public function testLAdminRegleLApparenceEtLeBandeauParait(): void
    {
        $this->connecterAdmin();
        $this->get('/admin/apparence');
        $this->assertResponseOk();
        $this->assertResponseContains('Bande latérale étroite');

        $this->post('/admin/apparence', [
            'entete' => StyleEntete::Lateral->value,
            'bandeau_actif' => '1',
            'bandeau_texte' => 'Exposition test ohio',
            'bandeau_lien' => '/expositions',
            'bandeau_bouton' => 'Voir',
            'bandeau_fin' => '',
            'maintenance_actif' => '0',
            'maintenance_titre' => '',
            'maintenance_message' => '',
        ]);
        $this->assertRedirect();

        $this->_request = [];
        $this->get('/portfolio');
        $this->assertResponseOk();
        $this->assertResponseContains('entete--lateral');
        $this->assertResponseContains('data-style-entete="lateral"');
        $this->assertResponseContains('Exposition test ohio');
        $this->assertResponseContains('href="/expositions"');
    }

    /**
     * @return void
     */
    public function testUnLienDangereuxEtUneDateFausseSontRefuses(): void
    {
        $this->connecterAdmin();
        $this->post('/admin/apparence', ['entete' => 'classique', 'bandeau_lien' => 'javascript:alert(1)']);
        $this->assertRedirect();
        $this->assertSame('', (new Apparence())->valeurs()[Apparence::BANDEAU_LIEN]);

        $this->post('/admin/apparence', ['entete' => 'classique', 'bandeau_fin' => '31/12/2026']);
        $this->assertSame('', (new Apparence())->valeurs()[Apparence::BANDEAU_FIN]);
    }

    /**
     * @return void
     */
    public function testLeBandeauSEteintApresSaDateDeFin(): void
    {
        $this->regler([
            Apparence::BANDEAU_ACTIF => '1',
            Apparence::BANDEAU_TEXTE => 'Annonce périmée test ohio',
            Apparence::BANDEAU_FIN => Date::today()->subDays(1)->format('Y-m-d'),
        ]);
        $this->get('/portfolio');
        $this->assertResponseNotContains('Annonce périmée test ohio');

        $this->regler([Apparence::BANDEAU_FIN => Date::today()->format('Y-m-d')]);
        $this->get('/portfolio');
        $this->assertResponseContains('Annonce périmée test ohio');
    }

    /**
     * @return void
     */
    public function testLaMaintenanceFermeLeSiteSaufALAdmin(): void
    {
        $this->regler([
            Apparence::MAINTENANCE_ACTIF => '1',
            Apparence::MAINTENANCE_TITRE => 'Retour test ohio',
        ]);

        $this->get('/portfolio');
        $this->assertResponseCode(503);
        $this->assertHeader('Retry-After', '3600');
        $this->assertResponseContains('Retour test ohio');

        $this->get('/connexion');
        $this->assertResponseOk();

        $this->connecterAdmin();
        $this->get('/portfolio');
        $this->assertResponseOk();
        $this->assertResponseContains('Maintenance active');
    }

    /**
     * @return void
     */
    public function testChaqueStyleDEnteteSAffiche(): void
    {
        foreach (StyleEntete::cases() as $style) {
            $this->regler([Apparence::ENTETE => $style->value]);
            $this->get('/portfolio');
            $this->assertResponseOk($style->value);
            $this->assertResponseContains('entete--' . $style->value, $style->value);
            $this->assertResponseContains('data-menu-bascule', $style->value);
        }
    }

    /**
     * @return void
     */
    public function testLAccueilFaitDefilerLesPhotosDeLAlbumChoisi(): void
    {
        $this->regler([
            Apparence::DIAPORAMA_ALBUM => (string)$this->ids['serie-nord'],
            Apparence::DIAPORAMA_TRANSITION => '1500',
            Apparence::DIAPORAMA_ECHELLE => '1.2',
        ]);

        $this->get('/');
        $this->assertResponseOk();
        $this->assertResponseContains('data-heros-diaporama');
        $this->assertResponseContains('data-transition="1500"');
        $this->assertResponseContains('data-echelle="1.20"');
        // Seules les photos de l'album défilent ; la troisième paraît ailleurs sur l'accueil.
        $corps = (string)$this->_response->getBody();
        $debut = strpos($corps, 'data-heros-diaporama');
        $bloc = substr($corps, $debut, strpos($corps, 'bg-gradient-to-t', $debut) - $debut);
        $this->assertSame(2, substr_count($bloc, 'data-heros-diapo '));
        $this->assertStringContainsString('test-ohio-une-large', $bloc);
        $this->assertStringContainsString('test-ohio-deux-large', $bloc);
        $this->assertStringNotContainsString('test-ohio-trois-large', $bloc);
    }

    /**
     * @return void
     */
    public function testUnAlbumDUnePhotoDonneUneOuvertureFixe(): void
    {
        $this->regler([Apparence::DIAPORAMA_ALBUM => (string)$this->ids['serie-sud']]);

        $this->get('/');
        $this->assertResponseOk();
        $this->assertResponseNotContains('data-heros-diaporama');
        $this->assertResponseContains('test-ohio-trois-large');
    }

    /**
     * @return void
     */
    public function testLesReglagesDuDiaporamaSontBornes(): void
    {
        $this->connecterAdmin();
        $this->post('/admin/apparence', [
            'entete' => 'classique',
            'diaporama_album' => (string)$this->ids['serie-nord'],
            'diaporama_intervalle' => '1',
            'diaporama_transition' => '99999',
            'diaporama_echelle' => '3',
        ]);
        $this->assertRedirect();

        $diaporama = (new Apparence())->diaporama();
        $this->assertSame([
            'album_id' => $this->ids['serie-nord'],
            'intervalle' => Apparence::INTERVALLE[0],
            'transition' => Apparence::TRANSITION[1],
            'echelle' => Apparence::ECHELLE[1],
        ], $diaporama);

        $this->_request = [];
        $this->connecterAdmin();
        $this->get('/admin/apparence');
        $this->assertResponseContains('titre-diaporama');
        $this->assertResponseContains('2 photo(s) en ligne dans cet album.');
    }
}
