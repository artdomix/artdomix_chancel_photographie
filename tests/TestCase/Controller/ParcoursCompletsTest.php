<?php
declare(strict_types=1);

namespace App\Test\TestCase\Controller;

use App\Model\Entity\Photo;
use App\Model\Entity\Tirage;
use App\Model\Entity\Typetirage;
use App\Model\Enum\Role;
use Cake\ORM\TableRegistry;
use Cake\TestSuite\EmailTrait;
use Cake\TestSuite\IntegrationTestTrait;
use Cake\TestSuite\TestCase;
use Cake\Utility\Text;

/**
 * Fonctionnalités qui s'arrêtaient en chemin et vont désormais au bout :
 *
 * - les séances et modèles « mis en ligne » en administration s'affichent
 *   enfin quelque part ;
 * - « Commander ce tirage » arrive au contact avec la demande déjà remplie ;
 * - une galerie livrée peut être annoncée au client.
 */
class ParcoursCompletsTest extends TestCase
{
    use EmailTrait;
    use IntegrationTestTrait;

    protected const PREFIXE = 'test-parcours-';

    protected const EMAIL_ADMIN = 'admin-parcours@test.local';

    protected const EMAIL_CLIENT = 'client-parcours@test.local';

    /**
     * @return void
     */
    public function setUp(): void
    {
        parent::setUp();

        $this->nettoyer();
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
     * Une séance en ligne a sa page, avec son modèle et l'album associé.
     *
     * @return void
     */
    public function testUneSeanceEnLigneEstPubliee(): void
    {
        $locator = TableRegistry::getTableLocator();
        $photo = $this->creerPhoto('seance');

        $album = $locator->get('Albums')->newEntity([
            'nom' => self::PREFIXE . 'album public',
            'visibilite' => 'public',
            'actif' => true,
        ]);
        $locator->get('Albums')->saveOrFail($album);
        $locator->get('AlbumsPhotos')->saveOrFail($locator->get('AlbumsPhotos')->newEntity([
            'album_id' => $album->id,
            'photo_id' => $photo->id,
            'ordre' => 0,
        ]));

        $modele = $locator->get('Modeles')->newEntity([
            'nom' => self::PREFIXE . 'Alice',
            'instagram' => '@alice.modele',
            'actif' => true,
        ]);
        $locator->get('Modeles')->saveOrFail($modele);

        $seance = $locator->get('Shootings')->newEntity([
            'titre' => self::PREFIXE . 'Lumière du matin',
            'description' => 'Une séance au bord de la Marne.',
            'modele_id' => $modele->id,
            'albums' => ['_ids' => [$album->id]],
            'photo_id' => $photo->id,
            'lieu' => 'Meaux',
            'actif' => true,
        ]);
        $locator->get('Shootings')->saveOrFail($seance);

        $this->get('/seances');
        $this->assertResponseOk();
        $this->assertResponseContains(self::PREFIXE . 'Lumière du matin');
        $this->assertResponseContains('/seances/' . $seance->slug);
        $this->assertResponseContains('href="/candidature"');

        $this->get('/seances/' . $seance->slug);
        $this->assertResponseOk();
        $this->assertResponseContains('Une séance au bord de la Marne.');
        $this->assertResponseContains(self::PREFIXE . 'Alice');
        $this->assertResponseContains('https://www.instagram.com/alice.modele/');
        $this->assertResponseContains('/portfolio/' . $album->slug);
    }

    /**
     * Le formulaire relie une séance à plusieurs albums, et la page montre les
     * photos de chaque album public.
     *
     * @return void
     */
    public function testUneSeanceSeRelieAPlusieursAlbums(): void
    {
        $locator = TableRegistry::getTableLocator();
        $albums = [];

        foreach (['un' => 'public', 'deux' => 'public', 'secret' => 'prive'] as $nom => $visibilite) {
            $album = $locator->get('Albums')->saveOrFail($locator->get('Albums')->newEntity([
                'nom' => self::PREFIXE . 'album ' . $nom, 'visibilite' => $visibilite, 'actif' => true,
            ]));
            $locator->get('AlbumsPhotos')->saveOrFail($locator->get('AlbumsPhotos')->newEntity([
                'album_id' => $album->id, 'photo_id' => $this->creerPhoto($nom)->id, 'ordre' => 0,
            ]));
            $albums[$nom] = $album;
        }

        $seance = $locator->get('Shootings')->saveOrFail($locator->get('Shootings')->newEntity([
            'titre' => self::PREFIXE . 'Deux albums', 'actif' => true,
        ]));
        $adresse = '/admin/shootings/modifier/' . $seance->id;

        $admin = $locator->get('Users')->newEntity([
            'email' => self::EMAIL_ADMIN, 'password' => 'mot-de-passe-de-test', 'nom' => 'Admin',
        ]);
        $admin->role = Role::Admin;
        $locator->get('Users')->saveOrFail($admin);
        $this->session(['Auth' => $locator->get('Users')->get($admin->id)]);
        $this->enableCsrfToken();
        $this->enableSecurityToken();

        $this->post($adresse, [
            'titre' => $seance->titre,
            'actif' => '1',
            'albums' => ['_ids' => array_map(fn($a): string => (string)$a->id, array_values($albums))],
        ]);
        $this->assertRedirect('/admin/shootings');

        // Le formulaire rouvert garde les trois cases cochées.
        $this->get($adresse);
        $this->assertResponseOk();
        $this->assertSame(3, preg_match_all(
            '#<input type="checkbox" name="albums\[_ids\]\[\]"[^>]*checked#',
            (string)$this->_response->getBody(),
        ));

        $this->get('/seances/' . $seance->slug);
        $this->assertResponseOk();

        foreach (['un', 'deux'] as $nom) {
            $this->assertResponseContains('/portfolio/' . $albums[$nom]->slug);
            $this->assertResponseContains(self::PREFIXE . $nom . '-');
        }

        $this->assertResponseNotContains($albums['secret']->slug);
        $this->assertResponseNotContains(self::PREFIXE . 'secret-');

        // Tout décocher délie les albums sans les supprimer.
        $this->post($adresse, ['titre' => $seance->titre, 'actif' => '1', 'albums' => ['_ids' => '']]);
        $this->assertFalse($locator->get('AlbumsShootings')->exists(['shooting_id' => $seance->id]));
        $this->assertTrue($locator->get('Albums')->exists(['id' => $albums['un']->id]));
    }

    /**
     * Un modèle retiré du site n'est plus nommé, et un album privé n'est pas
     * exposé, même depuis une séance restée en ligne. Une séance hors ligne
     * n'a pas de page.
     *
     * @return void
     */
    public function testUneSeanceNExposeNiModeleRetireNiAlbumPrive(): void
    {
        $locator = TableRegistry::getTableLocator();

        $album = $locator->get('Albums')->newEntity([
            'nom' => self::PREFIXE . 'album privé',
            'visibilite' => 'prive',
            'actif' => true,
        ]);
        $locator->get('Albums')->saveOrFail($album);

        $modele = $locator->get('Modeles')->newEntity(['nom' => self::PREFIXE . 'Bertrand', 'actif' => false]);
        $locator->get('Modeles')->saveOrFail($modele);

        $seance = $locator->get('Shootings')->newEntity([
            'titre' => self::PREFIXE . 'Séance discrète',
            'modele_id' => $modele->id,
            'albums' => ['_ids' => [$album->id]],
            'actif' => true,
        ]);
        $locator->get('Shootings')->saveOrFail($seance);

        $horsLigne = $locator->get('Shootings')->newEntity([
            'titre' => self::PREFIXE . 'Séance hors ligne',
            'actif' => false,
        ]);
        $locator->get('Shootings')->saveOrFail($horsLigne);

        $this->get('/seances/' . $seance->slug);
        $this->assertResponseOk();
        $this->assertResponseNotContains(self::PREFIXE . 'Bertrand');
        $this->assertResponseNotContains('/portfolio/' . $album->slug);

        $this->get('/seances/' . $horsLigne->slug);
        $this->assertResponseCode(404);
    }

    /**
     * « Commander ce tirage » préremplit la nature de la demande et le sujet.
     *
     * @return void
     */
    public function testLeContactEstPrerempliDepuisUnTirage(): void
    {
        $demandes = TableRegistry::getTableLocator()->get('Demandes');
        $demande = $demandes->find()->where(['slug' => 'achat-tirage'])->first()
            ?? $demandes->saveOrFail($demandes->newEntity([
                'nom' => 'Achat de tirage',
                'slug' => 'achat-tirage',
                'ordre' => 99,
                'actif' => true,
            ]));

        $this->get('/contact?demande=achat-tirage&sujet=' . rawurlencode('Commande de tirage : « Brume »'));

        $this->assertResponseOk();
        $this->assertMatchesRegularExpression(
            sprintf('#<option value="%d" selected="selected">#', $demande->id),
            (string)$this->_response->getBody(),
        );
        $this->assertResponseContains('value="Commande de tirage : « Brume »"');
    }

    /**
     * La référence d'un tirage suffit à savoir quoi tirer.
     *
     * @return void
     */
    public function testLaReferenceDUnTirageDecritLaCommande(): void
    {
        $tirage = new Tirage([
            'format' => '40 × 60 cm',
            'papier' => 'Hahnemühle Photo Rag',
            'photo' => new Photo(['titre' => 'Brume']),
            'typetirage' => new Typetirage(['nom' => 'Pigmentaire']),
        ]);

        $this->assertSame(
            'Commande de tirage : « Brume » — Pigmentaire, 40 × 60 cm, Hahnemühle Photo Rag',
            $tirage->reference(),
        );
    }

    /**
     * Le photographe peut annoncer au client que sa galerie est prête.
     *
     * @return void
     */
    public function testUneGalerieLivreePeutEtreAnnonceeAuClient(): void
    {
        $users = TableRegistry::getTableLocator()->get('Users');

        $admin = $users->newEntity(['email' => self::EMAIL_ADMIN, 'password' => 'mot-de-passe-de-test-1', 'nom' => 'Admin']);
        $admin->role = Role::Admin;
        $users->saveOrFail($admin);

        $client = $users->newEntity([
            'email' => self::EMAIL_CLIENT,
            'password' => 'mot-de-passe-de-test-2',
            'prenom' => 'Camille',
            'nom' => 'Client',
        ]);
        $client->role = Role::Membre;
        $users->saveOrFail($client);

        $galeries = TableRegistry::getTableLocator()->get('Galeries');
        $galerie = $galeries->newEntity([
            'nom' => self::PREFIXE . 'Mariage',
            'client_id' => $client->id,
            'actif' => true,
            'quota_favoris' => 20,
        ]);
        $galerie->share_token = bin2hex(random_bytes(16));
        $galeries->saveOrFail($galerie);

        $this->session(['Auth' => $users->get($admin->id)]);
        $this->enableCsrfToken();
        $this->enableSecurityToken();

        $this->get('/admin/galeries');
        $this->assertResponseContains('Prévenir le client');

        $this->post('/admin/galeries/prevenir/' . $galerie->id);

        $this->assertRedirect(['prefix' => 'Admin', 'controller' => 'Galeries', 'action' => 'index']);
        $this->assertMailCount(1);
        $this->assertMailSentTo(self::EMAIL_CLIENT);
        $this->assertMailContains(self::PREFIXE . 'Mariage');
        $this->assertMailContains('/membre/galeries/voir/' . $galerie->id);
        $this->assertMailContains('20 photos');
    }

    /**
     * @param string $nom Suffixe du fichier.
     * @return \App\Model\Entity\Photo
     */
    protected function creerPhoto(string $nom): Photo
    {
        $photos = TableRegistry::getTableLocator()->get('Photos');
        $photo = $photos->newEntity(['titre' => 'Photo ' . $nom]);
        $photo->set('uuid', Text::uuid());
        $photo->set('fichier', self::PREFIXE . $nom);
        $photo->set('extension_origine', 'jpg');
        $photo->set('largeur', 1600);
        $photo->set('hauteur', 1067);
        $photo->set('actif', true);
        $photos->saveOrFail($photo);

        /** @var \App\Model\Entity\Photo */
        return $photo;
    }

    /**
     * @return void
     */
    protected function nettoyer(): void
    {
        $locator = TableRegistry::getTableLocator();
        $locator->get('Shootings')->deleteAll(['titre LIKE' => self::PREFIXE . '%']);
        $locator->get('Modeles')->deleteAll(['nom LIKE' => self::PREFIXE . '%']);
        $locator->get('Galeries')->deleteAll(['nom LIKE' => self::PREFIXE . '%']);
        $locator->get('Albums')->deleteAll(['nom LIKE' => self::PREFIXE . '%']);
        $locator->get('Photos')->deleteAll(['fichier LIKE' => self::PREFIXE . '%']);
        $locator->get('Users')->deleteAll(['email IN' => [self::EMAIL_ADMIN, self::EMAIL_CLIENT]]);
        // Seule la demande créée par ce test porte l'ordre 99.
        $locator->get('Demandes')->deleteAll(['slug' => 'achat-tirage', 'ordre' => 99]);
    }
}
