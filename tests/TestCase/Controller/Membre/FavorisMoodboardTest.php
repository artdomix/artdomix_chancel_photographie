<?php
declare(strict_types=1);

namespace App\Test\TestCase\Controller\Membre;

use App\Model\Enum\Role;
use Cake\ORM\TableRegistry;
use Cake\TestSuite\IntegrationTestTrait;
use Cake\TestSuite\TestCase;
use Cake\Utility\Text;

/**
 * Favoris d'un membre dans un moodboard : ils passent en tête, pour lui seul.
 */
class FavorisMoodboardTest extends TestCase
{
    use IntegrationTestTrait;

    protected const EMAIL_DESTINATAIRE = 'favoris-destinataire@test.local';

    protected const EMAIL_AUTRE = 'favoris-autre@test.local';

    protected const TITRE = 'Moodboard favoris membre';

    protected const PREFIXE = 'photo-favori-moodboard-';

    protected int $idDestinataire;

    protected int $idAutre;

    protected int $idMoodboard;

    /**
     * Photos du moodboard, dans l'ordre du photographe.
     *
     * @var list<int>
     */
    protected array $idsPhotos = [];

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
        $entites = [];

        foreach (['premiere', 'deuxieme', 'troisieme'] as $rang => $nom) {
            $photo = $photos->newEntity(['titre' => 'Photo ' . $nom]);
            $photo->set('uuid', Text::uuid());
            $photo->set('fichier', self::PREFIXE . $nom);
            $photo->set('extension_origine', 'jpg');
            $photo->set('largeur', 1600);
            $photo->set('hauteur', 1067);
            $photos->saveOrFail($photo);
            $entites[] = $photo;
            $this->idsPhotos[] = $photo->id;
        }

        $moodboards = TableRegistry::getTableLocator()->get('Moodboards');
        $moodboard = $moodboards->newEntity([
            'titre' => self::TITRE,
            'visibilite' => 'public',
            'theme' => 'mosaique-flip',
        ]);
        $moodboard->set('destinataire_id', $this->idDestinataire);
        $moodboards->saveOrFail($moodboard);
        $this->idMoodboard = $moodboard->id;

        $liaisons = TableRegistry::getTableLocator()->get('MoodboardsPhotos');

        foreach ($entites as $rang => $photo) {
            $liaisons->saveOrFail($liaisons->newEntity([
                'moodboard_id' => $moodboard->id,
                'photo_id' => $photo->id,
                'ordre' => $rang,
            ]));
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
     * @return void
     */
    protected function nettoyer(): void
    {
        $locator = TableRegistry::getTableLocator();
        $locator->get('Moodboards')->deleteAll(['titre' => self::TITRE]);
        $locator->get('Photos')->deleteAll(['fichier LIKE' => self::PREFIXE . '%']);
        $locator->get('Users')->deleteAll(['email IN' => [self::EMAIL_DESTINATAIRE, self::EMAIL_AUTRE]]);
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
     * @param int $photoId Photo à basculer.
     * @return void
     */
    protected function basculer(int $photoId): void
    {
        $this->_request = [];
        $this->enableCsrfToken();
        $this->configRequest(['headers' => ['HX-Request' => 'true']]);
        $this->post(sprintf('/membre/moodboards/favori/%d/%d', $this->idMoodboard, $photoId));
    }

    /**
     * Ordre des photos tel que la page membre les présente.
     *
     * @return list<int>
     */
    protected function ordreAffiche(): array
    {
        $this->_request = [];
        $this->get('/membre/moodboards/voir/' . $this->idMoodboard);
        $this->assertResponseOk();

        return array_map(
            fn($photo): int => $photo->id,
            $this->viewVariable('moodboard')->photos,
        );
    }

    /**
     * @return void
     */
    public function testUnFavoriPasseEnTete(): void
    {
        $this->connecter($this->idDestinataire);

        $this->basculer($this->idsPhotos[2]);

        $this->assertResponseOk();
        $this->assertResponseContains('aria-pressed="true"');
        $this->assertSame(
            [$this->idsPhotos[2], $this->idsPhotos[0], $this->idsPhotos[1]],
            $this->ordreAffiche(),
        );
        $this->assertResponseContains('favori-moodboard-' . $this->idsPhotos[2]);
    }

    /**
     * Entre favoris, l'ordre du photographe tient toujours.
     *
     * @return void
     */
    public function testLesFavorisGardentLOrdreDuPhotographe(): void
    {
        $this->connecter($this->idDestinataire);

        $this->basculer($this->idsPhotos[2]);
        $this->basculer($this->idsPhotos[1]);

        $this->assertSame(
            [$this->idsPhotos[1], $this->idsPhotos[2], $this->idsPhotos[0]],
            $this->ordreAffiche(),
        );
    }

    /**
     * @return void
     */
    public function testUnDeuxiemeClicRetireLeFavori(): void
    {
        $this->connecter($this->idDestinataire);

        $this->basculer($this->idsPhotos[2]);
        $this->basculer($this->idsPhotos[2]);

        $this->assertResponseContains('aria-pressed="false"');
        $this->assertSame($this->idsPhotos, $this->ordreAffiche());
    }

    /**
     * Le favori d'un membre ne change rien pour un autre.
     *
     * @return void
     */
    public function testLesFavorisSontPersonnels(): void
    {
        $this->connecter($this->idAutre);
        $this->basculer($this->idsPhotos[2]);
        $this->assertResponseOk('Un membre qui voit le moodboard peut y mettre des favoris.');

        $this->connecter($this->idDestinataire);
        $this->assertSame($this->idsPhotos, $this->ordreAffiche());
    }

    /**
     * @return void
     */
    public function testUnePhotoHorsDuMoodboardEstRefusee(): void
    {
        $this->connecter($this->idDestinataire);

        $photos = TableRegistry::getTableLocator()->get('Photos');
        $etrangere = $photos->newEntity(['titre' => 'Photo étrangère']);
        $etrangere->set('uuid', Text::uuid());
        $etrangere->set('fichier', self::PREFIXE . 'etrangere');
        $etrangere->set('extension_origine', 'jpg');
        $photos->saveOrFail($etrangere);

        $this->basculer($etrangere->id);

        $this->assertResponseCode(404);
        $this->assertFalse(TableRegistry::getTableLocator()->get('MoodboardFavoris')->exists([
            'photo_id' => $etrangere->id,
        ]));
    }

    /**
     * Un moodboard privé adressé à un autre ne se voit pas, et ne reçoit donc
     * pas de favori.
     *
     * @return void
     */
    public function testUnMoodboardPriveDUnAutreEstRefuse(): void
    {
        TableRegistry::getTableLocator()->get('Moodboards')
            ->updateAll(['visibilite' => 'prive'], ['id' => $this->idMoodboard]);
        $this->connecter($this->idAutre);

        $this->basculer($this->idsPhotos[0]);

        $this->assertResponseCode(403);
    }
}
