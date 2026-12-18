<?php
declare(strict_types=1);

namespace App\Test\TestCase\Controller\Admin;

use App\Model\Enum\Role;
use Cake\ORM\Table;
use Cake\ORM\TableRegistry;
use Cake\TestSuite\EmailTrait;
use Cake\TestSuite\IntegrationTestTrait;
use Cake\TestSuite\TestCase;
use Cake\Utility\Text;

/**
 * Tableau de bord : messages lus et traités sur place, photos à ranger.
 */
class TableauDeBordTest extends TestCase
{
    use EmailTrait;
    use IntegrationTestTrait;

    protected const DOMAINE = '@tableau-de-bord.test';

    protected const PREFIXE = 'test-tableau-';

    protected int $idAdmin;

    /**
     * @return void
     */
    public function setUp(): void
    {
        parent::setUp();
        $this->nettoyer();

        $admin = $this->table('Users')->newEntity([
            'email' => 'admin' . self::DOMAINE, 'password' => 'mot-de-passe-de-test',
        ]);
        $admin->role = Role::Admin;
        $this->idAdmin = $this->table('Users')->saveOrFail($admin)->id;
        $this->session(['Auth' => $admin]);
        $this->enableCsrfToken();
        $this->enableSecurityToken();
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
        $this->table('Messages')->deleteAll(['email LIKE' => '%' . self::DOMAINE]);
        $this->table('Albums')->deleteAll(['nom' => 'Test tableau']);
        $this->table('Moodboards')->deleteAll(['titre' => 'Test tableau']);
        $this->table('Photos')->deleteAll(['fichier LIKE' => self::PREFIXE . '%']);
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
     * @param array<string, mixed> $colonnes Colonnes supplémentaires.
     * @return int
     */
    protected function creerPhoto(string $nom, array $colonnes = []): int
    {
        $photo = $this->table('Photos')->newEntity(['titre' => $nom]);
        $photo->patch($colonnes + [
            'uuid' => Text::uuid(), 'fichier' => self::PREFIXE . $nom, 'extension_origine' => 'jpg',
            'largeur' => 800, 'hauteur' => 800,
        ], ['guard' => false]);

        return $this->table('Photos')->saveOrFail($photo)->id;
    }

    /**
     * @return int
     */
    protected function creerMessage(): int
    {
        return $this->table('Messages')->saveOrFail($this->table('Messages')->newEntity([
            'nom' => 'Ana', 'email' => 'ana' . self::DOMAINE, 'sujet' => 'Séance en mai', 'contenu' => 'Êtes-vous libre ?',
        ]))->id;
    }

    /**
     * @return void
     */
    public function testOnRepondAUnMessageDepuisLeTableau(): void
    {
        $id = $this->creerMessage();

        $this->get('/admin');
        $this->assertResponseOk();
        $this->assertResponseContains('Êtes-vous libre ?');
        $this->assertResponseContains('href="/admin/photos/ajouter"');
        $this->assertFalse($this->table('Messages')->get($id)->lu);

        $this->post('/admin/messages/marquer-lu/' . $id);
        $this->assertResponseCode(204);
        $this->assertTrue($this->table('Messages')->get($id)->lu);

        $this->configRequest(['headers' => ['Referer' => 'http://localhost/admin']]);
        $this->post('/admin/messages/repondre/' . $id, ['reponse' => 'Oui, le 12.']);
        $this->assertRedirect('/admin');
        $this->assertMailCount(1);
        $this->assertMailSentTo('ana' . self::DOMAINE);
        $this->assertMailSubjectContains('Re: Séance en mai');
        $this->assertMailContains('Oui, le 12.');

        $message = $this->table('Messages')->get($id);
        $this->assertTrue($message->traite);
        $this->assertNotNull($message->repondu_le);

        // Un double envoi du formulaire n'écrit pas deux fois à la personne.
        $this->post('/admin/messages/repondre/' . $id, ['reponse' => 'Encore']);
        $this->assertMailCount(1);
        $this->get('/admin/messages/voir/' . $id);
        $this->assertResponseContains('Oui, le 12.');
    }

    /**
     * @return void
     */
    public function testUneReponseVideNePartPas(): void
    {
        $id = $this->creerMessage();
        $this->post('/admin/messages/repondre/' . $id, ['reponse' => '  ']);
        $this->assertMailCount(0);
        $this->assertNull($this->table('Messages')->get($id)->repondu_le);
    }

    /**
     * Ni les photos des membres, ni les imports, ni ce qui est déjà rangé.
     *
     * @return void
     */
    public function testSeulesMesPhotosSansAlbumSontAnnoncees(): void
    {
        $aRanger = $this->creerPhoto('a-ranger');
        $this->creerPhoto('membre', ['user_id' => $this->idAdmin]);
        $this->creerPhoto('importee', ['origine' => 'exemple.test/photo.jpg']);
        $couverture = $this->creerPhoto('couverture');
        $rangee = $this->creerPhoto('rangee');
        $moodboardee = $this->creerPhoto('moodboardee');

        $album = $this->table('Albums')->saveOrFail($this->table('Albums')->newEntity([
            'nom' => 'Test tableau', 'visibilite' => 'prive', 'cover_photo_id' => $couverture,
        ]));
        $this->table('AlbumsPhotos')->saveOrFail($this->table('AlbumsPhotos')->newEntity([
            'album_id' => $album->id, 'photo_id' => $rangee, 'ordre' => 0,
        ]));
        $moodboard = $this->table('Moodboards')->saveOrFail($this->table('Moodboards')->newEntity([
            'titre' => 'Test tableau', 'visibilite' => 'prive', 'theme' => 'mosaique-flip',
        ]));
        $this->table('MoodboardsPhotos')->saveOrFail($this->table('MoodboardsPhotos')->newEntity([
            'moodboard_id' => $moodboard->id, 'photo_id' => $moodboardee, 'ordre' => 0,
        ]));

        $trouvees = $this->table('Photos')->find('sansAlbum')
            ->where(['Photos.fichier LIKE' => self::PREFIXE . '%'])
            ->all()
            ->extract('id')
            ->toList();
        $this->assertSame([$aRanger], $trouvees);

        $this->get('/admin');
        $this->assertResponseContains('Mes photos sans album');
        $this->get('/admin/photos?filtre=sans-album');
        $this->assertResponseOk();
        $this->assertResponseContains(self::PREFIXE . 'a-ranger');
        $this->assertResponseNotContains(self::PREFIXE . 'moodboardee');
    }
}
