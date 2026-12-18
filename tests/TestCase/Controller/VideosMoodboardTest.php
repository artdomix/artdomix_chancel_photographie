<?php
declare(strict_types=1);

namespace App\Test\TestCase\Controller;

use App\Model\Entity\Moodboard;
use App\Model\Enum\Role;
use App\Model\Enum\Visibilite;
use Cake\ORM\Table;
use Cake\ORM\TableRegistry;
use Cake\TestSuite\IntegrationTestTrait;
use Cake\TestSuite\TestCase;
use Cake\Utility\Text;

/**
 * Vidéos associées aux moodboards : saisie et affichage.
 */
class VideosMoodboardTest extends TestCase
{
    use IntegrationTestTrait;

    protected const DOMAINE = '@videos-moodboard.test';

    protected const TITRE = 'Test vidéos moodboard';

    protected const LIENS = "https://youtu.be/hfLvbK-eMvI\nhttps://vimeo.com/76979871";

    protected const FICHIER = 'test-videos-moodboard';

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
     * @return void
     */
    protected function nettoyer(): void
    {
        $this->table('Moodboards')->deleteAll(['titre LIKE' => self::TITRE . '%']);
        $this->table('Photos')->deleteAll(['fichier' => self::FICHIER]);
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
     * @param \App\Model\Enum\Role $role Rôle du compte connecté.
     * @return int
     */
    protected function connecter(Role $role): int
    {
        $compte = $this->table('Users')->newEntity([
            'email' => $role->value . self::DOMAINE, 'password' => 'mot-de-passe-de-test', 'prenom' => 'Test',
        ]);
        $compte->role = $role;
        $this->table('Users')->saveOrFail($compte);

        $this->session(['Auth' => $this->table('Users')->get($compte->id)]);
        $this->enableCsrfToken();
        $this->enableSecurityToken();

        return $compte->id;
    }

    /**
     * @param string $liens Liens, un par ligne.
     * @param int|null $createur Compte créateur.
     * @return \App\Model\Entity\Moodboard
     */
    protected function creer(string $liens, ?int $createur = null): Moodboard
    {
        $moodboard = $this->table('Moodboards')->newEntity([
            'titre' => self::TITRE, 'theme' => 'mosaique-flip', 'liens_videos' => $liens,
        ]);
        $moodboard->visibilite = Visibilite::Lien;
        $moodboard->user_id = $createur;

        return $this->table('Moodboards')->saveOrFail($moodboard);
    }

    /**
     * @param int $id Moodboard.
     * @return list<string>
     */
    protected function references(int $id): array
    {
        return $this->table('MoodboardVideos')->find()
            ->where(['moodboard_id' => $id])
            ->orderBy(['ordre' => 'ASC'])
            ->all()->extract('video_ref')->toList();
    }

    /**
     * @return void
     */
    public function testLaPremiereVideoEstMiseEnValeurEtLesAutresEnVignettes(): void
    {
        $moodboard = $this->creer(self::LIENS);
        $photo = $this->table('Photos')->newEntity(['titre' => 'Photo du moodboard']);
        $photo->patch([
            'uuid' => Text::uuid(), 'fichier' => self::FICHIER, 'extension_origine' => 'jpg',
            'largeur' => 1600, 'hauteur' => 1000,
        ], ['guard' => false]);
        $this->table('Photos')->saveOrFail($photo);
        $this->table('Moodboards')->getAssociation('Photos')->link($moodboard, [$photo]);

        $this->get('/m/' . $moodboard->share_token);
        $this->assertResponseOk();

        $page = (string)$this->_response->getBody();
        $this->assertSame(1, substr_count($page, 'data-video-vedette'));
        $this->assertMatchesRegularExpression(
            '#data-src-auto="https://www\.youtube-nocookie\.com/embed/hfLvbK-eMvI\?autoplay=1&amp;mute=1#',
            $page,
        );
        $this->assertSame(1, substr_count($page, 'data-video-popup'));
        $this->assertResponseContains('data-video-src="https://player.vimeo.com/video/76979871?autoplay=1');
        $this->assertResponseContains('2 vidéos');
        // Toutes les vidéos passent avant les photos.
        $this->assertGreaterThan(strpos($page, 'data-video-popup'), strpos($page, self::FICHIER));
        $this->assertResponseNotContains('encore vide');
    }

    /**
     * Une vidéo hébergée passe par `<video>`, et doit exister.
     *
     * @return void
     */
    public function testUneVideoHebergeeParLeSite(): void
    {
        $nom = self::FICHIER . '.mp4';
        $fichier = WWW_ROOT . 'media' . DS . 'videos' . DS . $nom;
        $cree = !is_dir(dirname($fichier)) && mkdir(dirname($fichier), 0755, true);
        $donnees = ['titre' => self::TITRE, 'theme' => 'mosaique-flip', 'liens_videos' => '/media/videos/' . $nom];

        $this->assertTrue($this->table('Moodboards')->newEntity($donnees)->hasErrors());

        file_put_contents($fichier, 'essai');

        try {
            $moodboard = $this->creer($donnees['liens_videos'] . "\n" . self::LIENS);
        } finally {
            if (file_exists($fichier)) {
                unlink($fichier);
            }

            if ($cree) {
                rmdir(dirname($fichier));
            }
        }

        $this->get('/m/' . $moodboard->share_token);
        $this->assertResponseRegExp('#data-src-arret="/media/videos/' . $nom . '"\s+data-fichier#');
        $this->assertSame([$nom, 'hfLvbK-eMvI', '76979871'], $this->references($moodboard->id));
    }

    /**
     * Les adresses d'une description deviennent des liens, sans ouvrir la porte
     * à du HTML saisi.
     *
     * @return void
     */
    public function testLaDescriptionRendSesLiensCliquables(): void
    {
        $moodboard = $this->creer('');
        $moodboard->set('description', "Voir https://exemple.test/page\n<script>alert(1)</script>");
        $this->table('Moodboards')->saveOrFail($moodboard);

        $this->get('/m/' . $moodboard->share_token);
        $this->assertResponseContains('<a href="https://exemple.test/page"');
        $this->assertResponseNotContains('<script>alert(1)');
    }

    /**
     * @return void
     */
    public function testUnMoodboardSansVideoNeChangePas(): void
    {
        $moodboard = $this->creer('');
        $this->get('/m/' . $moodboard->share_token);

        $this->assertResponseOk();
        $this->assertResponseNotContains('data-video-');
        $this->assertResponseContains('encore vide');
    }

    /**
     * @return void
     */
    public function testLAdministrationAjouteReordonneEtRetire(): void
    {
        $this->connecter(Role::Admin);
        $moodboard = $this->creer('');
        $adresse = '/admin/moodboards/modifier/' . $moodboard->id;
        $donnees = ['titre' => self::TITRE, 'theme' => 'mosaique-flip', 'visibilite' => 'lien'];

        $this->post($adresse, $donnees + ['liens_videos' => self::LIENS]);
        $this->assertRedirect('/admin/moodboards');
        $this->assertSame(['hfLvbK-eMvI', '76979871'], $this->references($moodboard->id));

        // Le formulaire rend les liens, dans l'ordre.
        $this->get($adresse);
        $this->assertResponseContains("https://www.youtube.com/watch?v=hfLvbK-eMvI\nhttps://vimeo.com/76979871<");

        $this->post($adresse, $donnees + ['liens_videos' => "https://vimeo.com/76979871\r\nhttps://youtu.be/hfLvbK-eMvI"]);
        $this->assertSame(['76979871', 'hfLvbK-eMvI'], $this->references($moodboard->id));

        $this->post($adresse, $donnees + ['liens_videos' => '']);
        $this->assertSame([], $this->references($moodboard->id));
    }

    /**
     * Un lien refusé est nommé, la saisie reste, et rien n'est perdu en base.
     *
     * @return void
     */
    public function testUnLienIllisibleEstRefuse(): void
    {
        $this->connecter(Role::Admin);
        $moodboard = $this->creer(self::LIENS);

        $this->post('/admin/moodboards/modifier/' . $moodboard->id, [
            'titre' => self::TITRE,
            'liens_videos' => "https://youtu.be/hfLvbK-eMvI\nhttps://ailleurs.example/film",
        ]);

        $this->assertResponseOk();
        $this->assertResponseContains('une vidéo YouTube ou Vimeo : https://ailleurs.example/film');
        $this->assertSame(['hfLvbK-eMvI', '76979871'], $this->references($moodboard->id));
    }

    /**
     * Enregistrer le moodboard par un chemin qui ignore les vidéos les garde.
     *
     * @return void
     */
    public function testEnregistrerSansLeChampGardeLesVideos(): void
    {
        $id = $this->creer(self::LIENS)->id;
        $moodboard = $this->table('Moodboards')->get($id);
        $moodboard->set('description', 'Une autre description');
        $this->table('Moodboards')->saveOrFail($moodboard);

        $this->assertSame(['hfLvbK-eMvI', '76979871'], $this->references($id));
    }

    /**
     * @return void
     */
    public function testUnMembreAssocieDesVideosASonMoodboard(): void
    {
        $moodboard = $this->creer('', $this->connecter(Role::Membre));

        $this->post('/membre/moodboards/modifier/' . $moodboard->id, [
            'titre' => self::TITRE, 'theme' => 'mosaique-flip', 'liens_videos' => self::LIENS,
        ]);
        $this->assertRedirect('/membre/moodboards/voir/' . $moodboard->id);
        $this->assertSame(['hfLvbK-eMvI', '76979871'], $this->references($moodboard->id));

        $this->get('/membre/moodboards/voir/' . $moodboard->id);
        $this->assertResponseContains('data-video-vedette');
        $this->assertResponseContains('data-video-popup');
        $this->assertResponseNotContains('encore vide');
    }
}
