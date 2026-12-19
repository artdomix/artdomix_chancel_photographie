<?php
declare(strict_types=1);

namespace App\Test\TestCase\Controller\Admin;

use App\Application;
use App\Model\Enum\Role;
use App\Service\Image\PhotoUploader;
use Cake\Core\Container;
use Cake\ORM\TableRegistry;
use Cake\TestSuite\IntegrationTestTrait;
use Cake\TestSuite\TestCase;
use Cake\Utility\Text;
use Laminas\Diactoros\UploadedFile;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Le module de rattachement des photos.
 *
 * Avant lui, aucun écran ne permettait de mettre une photo dans un moodboard ou
 * dans une galerie : les contrôleurs acceptaient bien `Photos._ids`, mais le
 * formulaire qui aurait dû l'alimenter n'existait pas. Ces tests exercent
 * l'écriture réelle en base, pas seulement l'affichage.
 */
class SelectionPhotosTest extends TestCase
{
    use IntegrationTestTrait;

    protected const EMAIL_ADMIN = 'admin-selection@test.local';

    protected const BASE_FICHIER = 'photo-selection-';

    protected const TITRE_IMPORT = 'import-selection-test';

    protected int $idAdmin;

    /**
     * @var list<string>
     */
    protected array $temporaires = [];

    /**
     * @var array<int>
     */
    protected array $photos = [];

    /**
     * @return void
     */
    public function setUp(): void
    {
        parent::setUp();

        $users = TableRegistry::getTableLocator()->get('Users');
        $users->deleteAll(['email' => self::EMAIL_ADMIN]);

        $admin = $users->newEntity([
            'email' => self::EMAIL_ADMIN,
            'password' => 'mot-de-passe-de-test',
            'nom' => 'Admin',
        ]);
        $admin->role = Role::Admin;
        $users->saveOrFail($admin);
        $this->idAdmin = $admin->id;

        $this->session(['Auth' => $users->get($admin->id)]);
        $this->enableCsrfToken();
        $this->enableSecurityToken();

        $photos = TableRegistry::getTableLocator()->get('Photos');
        $photos->deleteAll(['fichier LIKE' => self::BASE_FICHIER . '%']);

        foreach (range(1, 3) as $i) {
            $photo = $photos->newEntity(['titre' => 'Photo de sélection ' . $i]);
            $photo->set('uuid', Text::uuid());
            $photo->set('fichier', self::BASE_FICHIER . $i);
            $photo->set('extension_origine', 'jpg');
            $photo->set('largeur', 1600);
            $photo->set('hauteur', 1067);
            $photos->saveOrFail($photo);
            $this->photos[] = $photo->id;
        }
    }

    /**
     * @return void
     */
    public function tearDown(): void
    {
        // Les photos importées ont de vrais fichiers : le service les efface
        // avec la ligne, un deleteAll les laisserait sur le disque.
        $container = new Container();
        (new Application(CONFIG))->services($container);
        $importees = TableRegistry::getTableLocator()->get('Photos')->find()
            ->where(['titre LIKE' => self::TITRE_IMPORT . '%'])->all();

        foreach ($importees as $photo) {
            $container->get(PhotoUploader::class)->supprimer($photo);
        }

        foreach ($this->temporaires as $chemin) {
            if (file_exists($chemin)) {
                unlink($chemin);
            }
        }

        TableRegistry::getTableLocator()->get('InstagramPublications')->deleteAll(['legende' => self::TITRE_IMPORT]);
        TableRegistry::getTableLocator()->get('Albums')->deleteAll(['nom' => 'Album de sélection']);
        TableRegistry::getTableLocator()->get('Moodboards')->deleteAll(['titre' => 'Moodboard de sélection']);
        TableRegistry::getTableLocator()->get('Galeries')->deleteAll(['nom' => 'Galerie de sélection']);
        TableRegistry::getTableLocator()->get('Photos')
            ->deleteAll(['fichier LIKE' => self::BASE_FICHIER . '%']);
        TableRegistry::getTableLocator()->get('Users')->deleteAll(['email' => self::EMAIL_ADMIN]);

        parent::tearDown();
    }

    /**
     * Crée l'entité porteuse correspondant à un type de liaison.
     *
     * @param string $type Type de liaison.
     * @return int
     */
    protected function creerCible(string $type): int
    {
        $entite = match ($type) {
            'album' => TableRegistry::getTableLocator()->get('Albums')
                ->newEntity(['nom' => 'Album de sélection']),
            'moodboard' => TableRegistry::getTableLocator()->get('Moodboards')
                ->newEntity(['titre' => 'Moodboard de sélection', 'theme' => 'mosaique-flip', 'visibilite' => 'lien']),
            'galerie' => TableRegistry::getTableLocator()->get('Galeries')
                ->newEntity(['nom' => 'Galerie de sélection']),
        };

        $table = match ($type) {
            'album' => 'Albums',
            'moodboard' => 'Moodboards',
            'galerie' => 'Galeries',
        };

        TableRegistry::getTableLocator()->get($table)->saveOrFail($entite);

        return $entite->id;
    }

    /**
     * @param string $type Type de liaison.
     * @return string
     */
    protected function jonction(string $type): string
    {
        return match ($type) {
            'album' => 'AlbumsPhotos',
            'moodboard' => 'MoodboardsPhotos',
            'galerie' => 'GaleriesPhotos',
        };
    }

    /**
     * @param string $type Type de liaison.
     * @return string
     */
    protected function cleEtrangere(string $type): string
    {
        return $type === 'album' ? 'album_id' : $type . '_id';
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function typesDeLiaison(): array
    {
        return ['album' => ['album'], 'moodboard' => ['moodboard'], 'galerie' => ['galerie']];
    }

    /**
     * Le cycle complet, identique pour les trois liaisons : ouvrir, rattacher,
     * réordonner, détacher.
     *
     * @param string $type Type de liaison.
     * @return void
     */
    #[DataProvider('typesDeLiaison')]
    public function testCycleDeRattachement(string $type): void
    {
        $cibleId = $this->creerCible($type);
        $jonction = TableRegistry::getTableLocator()->get($this->jonction($type));
        $cle = $this->cleEtrangere($type);

        $this->get(sprintf('/admin/selection-photos/index/%s/%d', $type, $cibleId));
        $this->assertResponseOk(sprintf("L'écran de sélection d'un %s devrait répondre.", $type));
        $this->assertResponseContains('Photothèque');

        // Rattachement de deux photos, une par requête comme le fait htmx.
        foreach ([$this->photos[0], $this->photos[1]] as $photoId) {
            $this->post(sprintf('/admin/selection-photos/basculer/%s/%d/%d', $type, $cibleId, $photoId));
            $this->assertResponseSuccess();
        }

        $liees = $jonction->find()->where([$cle => $cibleId])->orderBy(['ordre' => 'ASC'])->all()
            ->extract('photo_id')->toList();
        $this->assertSame([$this->photos[0], $this->photos[1]], $liees, 'Les deux photos devraient être rattachées.');

        // Deuxième clic sur la même photo : elle est retirée.
        $this->post(sprintf('/admin/selection-photos/basculer/%s/%d/%d', $type, $cibleId, $this->photos[0]));
        $this->assertSame(1, $jonction->find()->where([$cle => $cibleId])->count());

        // Réordonnancement : la photo 3 est ajoutée puis passée en premier.
        $this->post(sprintf('/admin/selection-photos/basculer/%s/%d/%d', $type, $cibleId, $this->photos[2]));
        $this->post(
            sprintf('/admin/selection-photos/ordonner/%s/%d', $type, $cibleId),
            ['ordre' => [$this->photos[2], $this->photos[1]]],
        );

        $ordonnees = $jonction->find()->where([$cle => $cibleId])->orderBy(['ordre' => 'ASC'])->all()
            ->extract('photo_id')->toList();
        $this->assertSame([$this->photos[2], $this->photos[1]], $ordonnees, "L'ordre devrait être enregistré.");

        // Retrait ciblé, puis vidage complet.
        $this->post(
            sprintf('/admin/selection-photos/retirer/%s/%d', $type, $cibleId),
            ['ids' => [$this->photos[1]]],
        );
        $this->assertSame(1, $jonction->find()->where([$cle => $cibleId])->count());

        $this->post(sprintf('/admin/selection-photos/retirer/%s/%d', $type, $cibleId));
        $this->assertSame(0, $jonction->find()->where([$cle => $cibleId])->count());
    }

    /**
     * Envoie un fichier comme le fait l'uploader du navigateur.
     *
     * @param string $type Type de liaison.
     * @param int $cibleId Identifiant de l'entité porteuse.
     * @param bool $valide Vraie image, ou texte déguisé en JPEG.
     * @return void
     */
    protected function importer(string $type, int $cibleId, bool $valide = true): void
    {
        $chemin = sys_get_temp_dir() . DS . uniqid('selection', true) . '.jpg';
        $this->temporaires[] = $chemin;

        if ($valide) {
            imagejpeg(imagecreatetruecolor(800, 600), $chemin, 85);
        } else {
            file_put_contents($chemin, 'ceci n est pas une image');
        }

        $this->configRequest([
            'headers' => ['HX-Request' => 'true'],
            'files' => ['fichier' => new UploadedFile(
                $chemin,
                (int)filesize($chemin),
                UPLOAD_ERR_OK,
                self::TITRE_IMPORT . '.jpg',
                'image/jpeg',
            )],
        ]);
        $this->post(sprintf('/admin/selection-photos/importer/%s/%d', $type, $cibleId));
        $this->_request = [];
    }

    /**
     * Une photo importée depuis l'écran de sélection y est rattachée aussitôt,
     * après celles déjà choisies.
     *
     * @param string $type Type de liaison.
     * @return void
     */
    #[DataProvider('typesDeLiaison')]
    public function testUnePhotoImporteeEstRattachee(string $type): void
    {
        $cibleId = $this->creerCible($type);
        $this->post(sprintf('/admin/selection-photos/basculer/%s/%d/%d', $type, $cibleId, $this->photos[0]));

        $this->importer($type, $cibleId);
        $this->assertResponseOk();
        $this->assertResponseContains('data-import="ok"');

        $importee = TableRegistry::getTableLocator()->get('Photos')->find()
            ->where(['titre LIKE' => self::TITRE_IMPORT . '%'])->firstOrFail();
        $liees = TableRegistry::getTableLocator()->get($this->jonction($type))->find()
            ->where([$this->cleEtrangere($type) => $cibleId])->orderBy(['ordre' => 'ASC'])->all()
            ->extract('photo_id')->toList();
        $this->assertSame([$this->photos[0], $importee->id], $liees);

        $this->get(sprintf('/admin/selection-photos/index/%s/%d', $type, $cibleId));
        $this->assertResponseContains(sprintf('data-url="/admin/selection-photos/importer/%s/%d"', $type, $cibleId));
        $this->assertResponseContains($importee->fichier . '-thumb.jpeg');
    }

    /**
     * @return void
     */
    public function testUnFichierInvalideNEstNiImporteNiRattache(): void
    {
        $cibleId = $this->creerCible('album');

        $this->importer('album', $cibleId, false);
        $this->assertResponseOk();
        $this->assertResponseContains('data-import="echec"');
        $this->assertResponseContains(self::TITRE_IMPORT . '.jpg');
        $this->assertSame(
            0,
            TableRegistry::getTableLocator()->get('AlbumsPhotos')->find()->where(['album_id' => $cibleId])->count(),
        );

        // Album inexistant : rien ne doit entrer dans la photothèque.
        $this->importer('album', 999999999);
        $this->assertResponseCode(404);
        $this->assertFalse(TableRegistry::getTableLocator()->get('Photos')
            ->exists(['titre LIKE' => self::TITRE_IMPORT . '%']));
    }

    /**
     * Sélection pleine : le fichier est refusé avant l'import, sinon il
     * resterait dans la photothèque sans être rattaché.
     *
     * @return void
     */
    public function testUneSelectionPleineRefuseLImport(): void
    {
        $publications = TableRegistry::getTableLocator()->get('InstagramPublications');
        $publication = $publications->saveOrFail($publications->newEntity(['legende' => self::TITRE_IMPORT]));
        $photos = TableRegistry::getTableLocator()->get('Photos');
        $jonction = TableRegistry::getTableLocator()->get('InstagramPublicationsPhotos');

        foreach (range(11, 20) as $i) {
            $photo = $photos->newEntity(['titre' => 'Photo de sélection ' . $i]);
            $photo->set('uuid', Text::uuid());
            $photo->set('fichier', self::BASE_FICHIER . $i);
            $photo->set('extension_origine', 'jpg');
            $photo->set('largeur', 1600);
            $photo->set('hauteur', 1067);
            $photos->saveOrFail($photo);
            $jonction->saveOrFail($jonction->newEntity([
                'instagram_publication_id' => $publication->id,
                'photo_id' => $photo->id,
                'ordre' => $i,
            ]));
        }

        $this->importer('instagram', $publication->id);
        $this->assertResponseOk();
        $this->assertResponseContains('data-import="echec"');
        $this->assertFalse($photos->exists(['titre LIKE' => self::TITRE_IMPORT . '%']));

        $this->get('/admin/selection-photos/index/instagram/' . $publication->id);
        $this->assertResponseOk();
        $this->assertResponseNotContains('data-upload-recharger');
    }

    /**
     * Une photo déjà rattachée ne doit pas l'être deux fois : l'index unique
     * ferait échouer l'enregistrement du lot entier.
     *
     * @return void
     */
    public function testUnRattachementEnMasseIgnoreLesDoublons(): void
    {
        $cibleId = $this->creerCible('album');
        $jonction = TableRegistry::getTableLocator()->get('AlbumsPhotos');

        $this->post('/admin/selection-photos/basculer/album/' . $cibleId . '/' . $this->photos[0]);

        $this->post('/admin/photos/en-masse', [
            'action_masse' => 'rattacher',
            'cible' => 'album:' . $cibleId,
            'ids' => $this->photos,
        ]);
        $this->assertRedirect('/admin/photos');

        $this->assertSame(
            3,
            $jonction->find()->where(['album_id' => $cibleId])->count(),
            'Les trois photos devraient être présentes, sans doublon.',
        );

        // Rejouer la même action ne doit rien ajouter ni rien casser.
        $this->post('/admin/photos/en-masse', [
            'action_masse' => 'rattacher',
            'cible' => 'album:' . $cibleId,
            'ids' => $this->photos,
        ]);
        $this->assertSame(3, $jonction->find()->where(['album_id' => $cibleId])->count());
    }

    /**
     * La note et la mise en avant d'un moodboard, lues par le gabarit public
     * mais jusqu'ici impossibles à saisir.
     *
     * @return void
     */
    public function testNoteEtMiseEnAvantDUnMoodboard(): void
    {
        $cibleId = $this->creerCible('moodboard');
        $this->post('/admin/selection-photos/basculer/moodboard/' . $cibleId . '/' . $this->photos[0]);

        $this->post(
            sprintf('/admin/selection-photos/annoter/moodboard/%d/%d', $cibleId, $this->photos[0]),
            ['note' => 'Cadrage à revoir', 'mise_en_avant' => '1'],
        );
        $this->assertRedirect('/admin/selection-photos/index/moodboard/' . $cibleId);

        $ligne = TableRegistry::getTableLocator()->get('MoodboardsPhotos')->find()
            ->where(['moodboard_id' => $cibleId, 'photo_id' => $this->photos[0]])
            ->firstOrFail();

        $this->assertSame('Cadrage à revoir', $ligne->note);
        $this->assertTrue((bool)$ligne->mise_en_avant);

        // Case décochée : le champ caché envoie « 0 », la colonne est NOT NULL.
        $this->post(
            sprintf('/admin/selection-photos/annoter/moodboard/%d/%d', $cibleId, $this->photos[0]),
            ['note' => '', 'mise_en_avant' => '0'],
        );

        $apres = TableRegistry::getTableLocator()->get('MoodboardsPhotos')->find()
            ->where(['moodboard_id' => $cibleId, 'photo_id' => $this->photos[0]])
            ->firstOrFail();

        $this->assertFalse((bool)$apres->mise_en_avant);
    }

    /**
     * La couverture d'un album, et le refus d'en désigner une hors sélection.
     *
     * @return void
     */
    public function testCouvertureDAlbum(): void
    {
        $cibleId = $this->creerCible('album');
        $albums = TableRegistry::getTableLocator()->get('Albums');

        $this->post('/admin/selection-photos/basculer/album/' . $cibleId . '/' . $this->photos[0]);

        $this->post(sprintf('/admin/selection-photos/couverture/album/%d/%d', $cibleId, $this->photos[0]));
        $this->assertSame($this->photos[0], $albums->get($cibleId)->cover_photo_id);

        // Une photo absente de l'album ne peut pas en être la couverture : elle
        // s'afficherait en vitrine sans figurer dans l'album ouvert au clic.
        $this->post(sprintf('/admin/selection-photos/couverture/album/%d/%d', $cibleId, $this->photos[1]));
        $this->assertResponseCode(404);
        $this->assertSame($this->photos[0], $albums->get($cibleId)->cover_photo_id);

        $this->post(sprintf('/admin/selection-photos/couverture/album/%d/aucune', $cibleId));
        $this->assertNull($albums->get($cibleId)->cover_photo_id);
    }

    /**
     * Le lien « Définir en couverture » doit être servi par un vrai formulaire.
     *
     * Il vit à l'intérieur du formulaire de la sélection, ce que le HTML
     * interdit d'imbriquer : `postLink` met donc son formulaire en réserve dans
     * le bloc `postLink`, et le layout doit le ressortir. Tant qu'il ne le
     * faisait pas, le lien s'affichait et ne déclenchait rien — un test qui se
     * contente de poster l'URL, comme celui ci-dessus, ne voit pas la panne.
     *
     * @return void
     */
    public function testLeLienDeCouvertureEstRelieAUnFormulaire(): void
    {
        $cibleId = $this->creerCible('album');
        $this->post('/admin/selection-photos/basculer/album/' . $cibleId . '/' . $this->photos[0]);

        $this->get('/admin/selection-photos/index/album/' . $cibleId);
        $this->assertResponseOk();

        $action = sprintf('/admin/selection-photos/couverture/album/%d/%d', $cibleId, $this->photos[0]);
        $this->assertResponseContains('Définir en couverture');
        $this->assertMatchesRegularExpression(
            '#<form[^>]+action="' . preg_quote($action, '#') . '"#',
            (string)$this->_response->getBody(),
        );
    }

    /**
     * La couverture n'a d'utilité que si le photographe voit laquelle il a
     * choisie sans ouvrir chaque album.
     *
     * @return void
     */
    public function testLaListeDesAlbumsMontreLaCouverture(): void
    {
        $cibleId = $this->creerCible('album');
        $this->post('/admin/selection-photos/basculer/album/' . $cibleId . '/' . $this->photos[0]);
        $this->post(sprintf('/admin/selection-photos/couverture/album/%d/%d', $cibleId, $this->photos[0]));

        $this->get('/admin/albums');
        $this->assertResponseOk();
        $this->assertResponseContains(self::BASE_FICHIER . '1-thumb.jpeg');
    }

    /**
     * Un album sans couverture s'affiche sans image sur le site : la liste le
     * signale plutôt que de laisser croire à un oubli d'affichage.
     *
     * @return void
     */
    public function testUnAlbumSansCouvertureEstSignale(): void
    {
        $this->creerCible('album');

        $this->get('/admin/albums');
        $this->assertResponseOk();
        $this->assertResponseContains('sans<br>image');
    }

    /**
     * Faute de colonne de couverture, un moodboard est reconnaissable à sa
     * première photo — celle-là même qui ouvre la page partagée.
     *
     * @return void
     */
    public function testLaListeDesMoodboardsMontreUnApercu(): void
    {
        $cibleId = $this->creerCible('moodboard');
        $this->post('/admin/selection-photos/basculer/moodboard/' . $cibleId . '/' . $this->photos[1]);

        $this->get('/admin/moodboards');
        $this->assertResponseOk();
        $this->assertResponseContains(self::BASE_FICHIER . '2-thumb.jpeg');
    }

    /**
     * La liste donne la taille de chaque sélection, pour repérer d'un coup
     * d'œil un moodboard vide ou trop chargé avant de l'envoyer.
     *
     * @return void
     */
    public function testLaListeDesMoodboardsCompteLesPhotos(): void
    {
        $cibleId = $this->creerCible('moodboard');
        $this->post('/admin/selection-photos/basculer/moodboard/' . $cibleId . '/' . $this->photos[0]);
        $this->post('/admin/selection-photos/basculer/moodboard/' . $cibleId . '/' . $this->photos[1]);

        $this->get('/admin/moodboards');
        $this->assertResponseOk();
        $this->assertResponseContains('<th scope="col" class="py-2">Photos</th>');
        $this->assertResponseContains('<td class="py-2 text-gris">2</td>');
    }

    /**
     * Le filtre de la photothèque : sur un millier de photos, retrouver celles
     * qui manquent à un album en parcourant les pages serait impraticable.
     *
     * @return void
     */
    public function testFiltreDeLaPhototheque(): void
    {
        $cibleId = $this->creerCible('album');

        // Une seule des trois photos est rattachée.
        $this->post('/admin/selection-photos/basculer/album/' . $cibleId . '/' . $this->photos[0]);

        // Les assertions visent l'identifiant des vignettes de la photothèque et
        // non le titre : celui-ci figure aussi dans le panneau de sélection du
        // haut, que le filtre ne concerne pas.
        $rattachee = sprintf('id="vignette-%d"', $this->photos[0]);
        $libre = sprintf('id="vignette-%d"', $this->photos[1]);

        // « Déjà rattachées » ne montre que la première.
        $this->get('/admin/selection-photos/index/album/' . $cibleId . '?filtre=liees');
        $this->assertResponseOk();
        $this->assertResponseContains($rattachee);
        $this->assertResponseNotContains($libre);

        // « Non rattachées » montre exactement l'inverse.
        $this->get('/admin/selection-photos/index/album/' . $cibleId . '?filtre=libres');
        $this->assertResponseOk();
        $this->assertResponseNotContains($rattachee);
        $this->assertResponseContains($libre);

        // Sans filtre, les trois sont là.
        $this->get('/admin/selection-photos/index/album/' . $cibleId);
        $this->assertResponseContains($rattachee);
        $this->assertResponseContains($libre);

        // Un filtre inventé retombe sur « toutes » plutôt que de renvoyer une
        // liste vide sans explication.
        $this->get('/admin/selection-photos/index/album/' . $cibleId . '?filtre=nimportequoi');
        $this->assertResponseOk();
        $this->assertResponseContains($rattachee);
        $this->assertResponseContains($libre);
    }

    /**
     * Les compteurs des onglets, et leur mise à jour hors bande après une
     * bascule : sans elle, les chiffres mentiraient jusqu'au rechargement.
     *
     * @return void
     */
    public function testCompteursDesOnglets(): void
    {
        $cibleId = $this->creerCible('album');

        $this->get('/admin/selection-photos/index/album/' . $cibleId);
        $this->assertResponseContains('Non rattachées');
        $this->assertResponseContains('Déjà rattachées');

        // Le bloc d'onglets ne doit apparaître qu'une fois : il porte un
        // identifiant, et chaque vignette a déjà rendu le sien par accident.
        $this->assertSame(
            1,
            substr_count((string)$this->_response->getBody(), 'id="onglets-phototheque"'),
            "Les onglets ne doivent être rendus qu'une fois sur la page.",
        );
        $this->assertResponseNotContains(
            'hx-swap-oob',
            "La page complète ne doit pas contenir d'échange hors bande.",
        );

        // En htmx, comme le fait le bouton : sans l'en-tête, l'action redirige
        // au lieu de renvoyer un fragment.
        $this->configRequest(['headers' => ['HX-Request' => 'true']]);
        $this->post('/admin/selection-photos/basculer/album/' . $cibleId . '/' . $this->photos[0]);

        // La réponse à la bascule embarque les onglets marqués `hx-swap-oob`.
        $this->assertResponseContains('hx-swap-oob="true"');
        $this->assertResponseContains('id="onglets-phototheque"');
        // Une photo vient d'être rattachée : le compteur « Déjà rattachées » le dit.
        $this->assertResponseContains('Déjà rattachées');
    }

    /**
     * Le filtre doit survivre à une recherche, et réciproquement : sinon taper
     * un mot ramènerait sur « Toutes » sans qu'on l'ait demandé.
     *
     * @return void
     */
    public function testLeFiltreEtLaRechercheSeConservent(): void
    {
        $cibleId = $this->creerCible('album');
        $this->post('/admin/selection-photos/basculer/album/' . $cibleId . '/' . $this->photos[0]);

        $this->get('/admin/selection-photos/index/album/' . $cibleId . '?filtre=libres');

        // Le champ caché du formulaire de recherche porte le filtre courant.
        $this->assertResponseContains('name="filtre" value="libres"');

        // Et les onglets conservent le terme cherché.
        $this->get('/admin/selection-photos/index/album/' . $cibleId . '?q=selection&filtre=libres');
        $this->assertResponseOk();
        $this->assertResponseContains('q=selection');
    }

    /**
     * Un type de liaison inconnu vient de l'URL : c'est une 404, pas une erreur
     * de programmation.
     *
     * @return void
     */
    public function testUnTypeInconnuRenvoieUne404(): void
    {
        $this->get('/admin/selection-photos/index/inexistant/1');

        $this->assertResponseCode(404);
    }
}
