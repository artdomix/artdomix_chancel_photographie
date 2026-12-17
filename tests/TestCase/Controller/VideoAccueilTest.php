<?php
declare(strict_types=1);

namespace App\Test\TestCase\Controller;

use App\Model\Enum\Role;
use Cake\I18n\DateTime;
use Cake\ORM\TableRegistry;
use Cake\TestSuite\IntegrationTestTrait;
use Cake\TestSuite\TestCase;

/**
 * Bloc vidéo de l'accueil et choix de sa vidéo principale dans l'admin.
 */
class VideoAccueilTest extends TestCase
{
    use IntegrationTestTrait;

    protected const PREFIXE = 'Vidéo de test accueil';

    protected const EMAIL_ADMIN = 'admin-video-accueil@test.local';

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
    public function testLAccueilMontreLaVideoPrincipale(): void
    {
        $this->creerVideo('A', 'aaaaaaaaaa1', principale: true, age: 3);
        $this->creerVideo('B', 'bbbbbbbbbb1', age: 1);

        $this->get('/');

        $this->assertResponseOk();
        $this->assertResponseContains('id="titre-video"');
        $this->assertResponseContains('data-video-src="https://www.youtube-nocookie.com/embed/aaaaaaaaaa1?autoplay=1"');
        // La plus récente, non principale, passe dans « À voir aussi ».
        $this->assertResponseContains(self::PREFIXE . ' B');
        $this->assertResponseContains('À voir aussi');
    }

    /**
     * Sans vidéo cochée, l'accueil ne perd pas son bloc : il prend la plus
     * récente.
     *
     * @return void
     */
    public function testSansVideoPrincipaleLaPlusRecenteLaRemplace(): void
    {
        $this->creerVideo('Ancienne', 'cccccccccc1', age: 5);
        $this->creerVideo('Récente', '76979871', plateforme: 'vimeo', age: 1);

        $this->get('/');

        $this->assertResponseOk();
        $this->assertResponseContains('data-video-src="https://player.vimeo.com/video/76979871?autoplay=1&amp;dnt=1"');
    }

    /**
     * Une vidéo principale retirée du site ne reste pas à l'accueil.
     *
     * @return void
     */
    public function testUneVideoPrincipaleHorsLigneNEstPasMontree(): void
    {
        $this->creerVideo('Hors ligne', 'dddddddddd1', principale: true, actif: false);
        $this->creerVideo('En ligne', 'eeeeeeeeee1');

        $this->get('/');

        $this->assertResponseContains('embed/eeeeeeeeee1?autoplay=1');
        $this->assertResponseNotContains('dddddddddd1');
    }

    /**
     * @return void
     */
    public function testUneSeuleVideoEstPrincipale(): void
    {
        $premiere = $this->creerVideo('Première', 'ffffffffff1', principale: true);
        $seconde = $this->creerVideo('Seconde', 'gggggggggg1');

        $videos = TableRegistry::getTableLocator()->get('Videos');
        $videos->saveOrFail($videos->patchEntity($videos->get($seconde), ['principale' => true]));

        $this->assertFalse($videos->get($premiere)->principale);
        $this->assertTrue($videos->get($seconde)->principale);
    }

    /**
     * Une vidéo hébergée par le site se lit avec le lecteur du navigateur, sur
     * sa page comme dans la fenêtre de l'accueil.
     *
     * @return void
     */
    public function testUnFichierVideoSeLitAvecLeLecteurDuNavigateur(): void
    {
        $this->creerVideo('Fichier', 'concert.mp4', plateforme: 'fichier', principale: true);
        $slug = TableRegistry::getTableLocator()->get('Videos')->find()
            ->where(['titre' => self::PREFIXE . ' Fichier'])->firstOrFail()->slug;

        $this->get('/videos/' . $slug);
        $this->assertResponseOk();
        $this->assertResponseContains('<video');
        $this->assertResponseContains('src="/media/videos/concert.mp4"');
        $this->assertResponseNotContains('<iframe');

        $this->get('/');
        $this->assertResponseContains('data-video-src="/media/videos/concert.mp4"');
    }

    /**
     * Le nom d'un fichier vidéo finit dans une URL et désigne un fichier du
     * serveur : ni dossier, ni autre extension.
     *
     * @return void
     */
    public function testUnNomDeFichierVideoDouteuxEstRefuse(): void
    {
        $videos = TableRegistry::getTableLocator()->get('Videos');

        foreach (['../app_local.php', 'sous/dossier.mp4', 'script.php', '.mp4'] as $nom) {
            $video = $videos->newEntity([
                'titre' => self::PREFIXE . ' douteuse',
                'plateforme' => 'fichier',
                'video_ref' => $nom,
            ]);

            $this->assertFalse((bool)$videos->save($video), $nom . ' aurait dû être refusé.');
            $this->assertArrayHasKey('video_ref', $video->getErrors());
        }
    }

    /**
     * @return void
     */
    public function testLeFormulaireDAdminProposeLeChoix(): void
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

        $this->get('/admin/videos/modifier');

        $this->assertResponseOk();
        $this->assertResponseContains('Vidéo principale de l&#039;accueil');
        $this->assertResponseContains('name="principale"');
    }

    /**
     * @param string $suffixe Fin du titre.
     * @param string $reference Identifiant sur la plateforme.
     * @param string $plateforme Plateforme.
     * @param bool $principale Vidéo principale.
     * @param bool $actif En ligne.
     * @param int $age Ancienneté en jours, pour ordonner les vidéos.
     * @return int
     */
    protected function creerVideo(
        string $suffixe,
        string $reference,
        string $plateforme = 'youtube',
        bool $principale = false,
        bool $actif = true,
        int $age = 0,
    ): int {
        $videos = TableRegistry::getTableLocator()->get('Videos');
        $video = $videos->newEntity([
            'titre' => self::PREFIXE . ' ' . $suffixe,
            'plateforme' => $plateforme,
            'video_ref' => $reference,
            'principale' => $principale,
            'actif' => $actif,
        ]);
        $video->set('created', new DateTime('-' . $age . ' days'));
        $videos->saveOrFail($video);

        return $video->id;
    }

    /**
     * @return void
     */
    protected function nettoyer(): void
    {
        $locator = TableRegistry::getTableLocator();
        $locator->get('Videos')->deleteAll(['titre LIKE' => self::PREFIXE . '%']);
        $locator->get('Users')->deleteAll(['email' => self::EMAIL_ADMIN]);
    }
}
