<?php
declare(strict_types=1);

namespace App\Test\TestCase\Controller;

use App\Model\Entity\Moodboard;
use App\Model\Enum\Role;
use App\Model\Enum\Visibilite;
use Cake\Http\TestSuite\HttpClientTrait;
use Cake\ORM\Table;
use Cake\ORM\TableRegistry;
use Cake\TestSuite\IntegrationTestTrait;
use Cake\TestSuite\TestCase;

/**
 * Posts de réseaux sociaux associés aux moodboards : saisie et affichage.
 */
class PostsMoodboardTest extends TestCase
{
    use HttpClientTrait;
    use IntegrationTestTrait;

    protected const DOMAINE = '@posts-moodboard.test';

    protected const TITRE = 'Test posts moodboard';

    protected const ADRESSES = [
        'https://www.instagram.com/p/fA9uwTtkSN/',
        'https://www.tiktok.com/@scout2015/video/6718335390845095173',
        'https://www.facebook.com/20531316728/posts/10154009990506729/',
    ];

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
            'titre' => self::TITRE, 'theme' => 'mosaique-flip', 'liens_posts' => $liens,
        ]);
        $moodboard->visibilite = Visibilite::Lien;
        $moodboard->user_id = $createur;

        return $this->table('Moodboards')->saveOrFail($moodboard);
    }

    /**
     * @param int $id Moodboard.
     * @return list<string>
     */
    protected function adresses(int $id): array
    {
        return $this->table('MoodboardPosts')->find()
            ->where(['moodboard_id' => $id])
            ->orderBy(['ordre' => 'ASC'])
            ->all()->extract('adresse')->toList();
    }

    /**
     * Rien ne doit partir vers les réseaux avant le clic : aucune iframe dans la
     * page, seulement de quoi les poser.
     *
     * @return void
     */
    public function testLesPostsAttendentUnClic(): void
    {
        $moodboard = $this->creer(implode("\n", self::ADRESSES));
        $this->get('/m/' . $moodboard->share_token);
        $this->assertResponseOk();

        $this->assertSame(3, substr_count((string)$this->_response->getBody(), 'data-post="'));
        $this->assertResponseNotContains('<iframe');
        $this->assertResponseContains('data-posts-afficher');
        $this->assertResponseContains('data-src="https://www.instagram.com/p/fA9uwTtkSN/embed/"');
        $this->assertResponseContains('data-src="https://www.tiktok.com/embed/v2/6718335390845095173"');
        $this->assertResponseContains('data-src="https://www.facebook.com/plugins/post.php?href=https%3A%2F%2F');
        $this->assertResponseContains('3 posts');
        $this->assertResponseNotContains('encore vide');
    }

    /**
     * @return void
     */
    public function testUnMoodboardSansPostNeChangePas(): void
    {
        $this->get('/m/' . $this->creer('')->share_token);

        $this->assertResponseOk();
        $this->assertResponseNotContains('data-post');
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
        $donnees = [
            'titre' => self::TITRE, 'theme' => 'mosaique-flip', 'visibilite' => 'lien',
            'liens_videos' => 'https://youtu.be/hfLvbK-eMvI',
        ];

        $this->post($adresse, $donnees + ['liens_posts' => implode("\r\n", self::ADRESSES)]);
        $this->assertRedirect('/admin/moodboards');
        $this->assertSame(self::ADRESSES, $this->adresses($moodboard->id));

        $this->get($adresse);
        $this->assertResponseContains(self::ADRESSES[0] . "\n" . self::ADRESSES[1]);

        $this->post($adresse, $donnees + ['liens_posts' => self::ADRESSES[2] . "\n" . self::ADRESSES[0]]);
        $this->assertSame([self::ADRESSES[2], self::ADRESSES[0]], $this->adresses($moodboard->id));

        $this->post($adresse, $donnees + ['liens_posts' => '']);
        $this->assertSame([], $this->adresses($moodboard->id));
        // Les vidéos ont leur propre champ : vider les posts n'y touche pas.
        $this->assertTrue($this->table('MoodboardVideos')->exists(['moodboard_id' => $moodboard->id]));
    }

    /**
     * @return void
     */
    public function testUnLienRefuseEstNomme(): void
    {
        $this->connecter(Role::Admin);
        $moodboard = $this->creer(self::ADRESSES[0]);
        $adresse = '/admin/moodboards/modifier/' . $moodboard->id;

        $this->post($adresse, ['titre' => self::TITRE, 'liens_posts' => 'https://www.instagram.com/art_domix/']);
        $this->assertResponseOk();
        $this->assertResponseContains('Instagram, Facebook ou TikTok : https://www.instagram.com/art_domix/');

        // Un lien court que le réseau refuse de résoudre.
        $court = 'https://www.facebook.com/share/p/abcDEF123/';
        $this->mockClientGet($court, $this->newClientResponse(400));
        $this->post($adresse, ['titre' => self::TITRE, 'liens_posts' => $court]);
        $this->assertResponseContains('adresse complète du post : ' . $court);

        $this->assertSame([self::ADRESSES[0]], $this->adresses($moodboard->id));
    }

    /**
     * @return void
     */
    public function testUnMembreAjouteDesPostsASonMoodboard(): void
    {
        $moodboard = $this->creer('', $this->connecter(Role::Membre));

        $this->post('/membre/moodboards/modifier/' . $moodboard->id, [
            'titre' => self::TITRE, 'theme' => 'mosaique-flip', 'liens_posts' => self::ADRESSES[0],
        ]);
        $this->assertRedirect('/membre/moodboards/voir/' . $moodboard->id);

        $this->get('/membre/moodboards/voir/' . $moodboard->id);
        $this->assertResponseContains('data-post="instagram"');
        $this->assertResponseNotContains('encore vide');
    }

    /**
     * Le destinataire d'une planche d'inspiration ne la modifie pas, mais il y
     * ajoute ses posts comme ses photos.
     *
     * @return void
     */
    public function testLeDestinataireAjouteEtRetireDepuisLaPage(): void
    {
        $moi = $this->connecter(Role::Membre);
        $moodboard = $this->creer(self::ADRESSES[0]);
        $this->table('Moodboards')->updateAll(
            ['destinataire_id' => $moi, 'type' => 'inspiration'],
            ['id' => $moodboard->id],
        );
        $page = '/membre/moodboards/voir/' . $moodboard->id;
        $ajout = '/membre/moodboards/ajouter-posts/' . $moodboard->id;

        $this->get($page);
        $this->assertResponseOk();
        $this->assertResponseContains('/membre/moodboards/ajouter-posts/' . $moodboard->id);

        // Déjà présent : ignoré. Les nouveaux passent à la suite.
        $this->post($ajout, ['liens_posts' => implode("\r\n", self::ADRESSES)]);
        $this->assertRedirect($page);
        $this->assertSame(self::ADRESSES, $this->adresses($moodboard->id));

        $this->post($ajout, ['liens_posts' => 'https://exemple.test/x']);
        $this->assertFlashMessage('Ce lien n\'est pas un post Instagram, Facebook ou TikTok : https://exemple.test/x');
        $this->assertSame(self::ADRESSES, $this->adresses($moodboard->id));

        $dixDePlus = array_map(fn(int $i): string => 'https://www.instagram.com/p/abcde' . $i . '/', range(1, 10));
        $this->post($ajout, ['liens_posts' => implode("\n", $dixDePlus)]);
        $this->assertCount(3, $this->adresses($moodboard->id), 'Treize posts dépassent la limite.');

        $post = $this->table('MoodboardPosts')->find()
            ->where(['moodboard_id' => $moodboard->id, 'reseau' => 'tiktok'])->firstOrFail();
        $autre = $this->creer('', $moi);
        $this->post('/membre/moodboards/retirer-post/' . $autre->id . '/' . $post->id);
        $this->assertResponseCode(404);
        $this->post('/membre/moodboards/retirer-post/' . $moodboard->id . '/' . $post->id);
        $this->assertRedirect($page);
        $this->assertSame([self::ADRESSES[0], self::ADRESSES[2]], $this->adresses($moodboard->id));
    }

    /**
     * Voir un moodboard public ne donne pas le droit d'y ajouter.
     *
     * @return void
     */
    public function testUnSimpleVisiteurNAjouteRien(): void
    {
        $this->connecter(Role::Membre);
        $moodboard = $this->creer(self::ADRESSES[0]);
        $this->table('Moodboards')->updateAll(['visibilite' => 'public'], ['id' => $moodboard->id]);

        $this->get('/membre/moodboards/voir/' . $moodboard->id);
        $this->assertResponseOk();
        $this->assertResponseNotContains('ajouter-posts');
        $this->post('/membre/moodboards/ajouter-posts/' . $moodboard->id, ['liens_posts' => self::ADRESSES[1]]);
        $this->assertResponseCode(403);
        $this->assertSame([self::ADRESSES[0]], $this->adresses($moodboard->id));
    }
}
