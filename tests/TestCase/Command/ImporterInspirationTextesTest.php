<?php
declare(strict_types=1);

namespace App\Test\TestCase\Command;

use Cake\Console\TestSuite\ConsoleIntegrationTestTrait;
use Cake\Http\TestSuite\HttpClientTrait;
use Cake\ORM\Table;
use Cake\ORM\TableRegistry;
use Cake\TestSuite\TestCase;

/**
 * `importer_inspiration --textes` : descriptions et vidéos des moodboards déjà
 * importés, sans réseau.
 */
class ImporterInspirationTextesTest extends TestCase
{
    use ConsoleIntegrationTestTrait;
    use HttpClientTrait;

    protected const SOURCE = 'https://source.test';

    /**
     * @return void
     */
    public function setUp(): void
    {
        parent::setUp();
        $this->moodboards()->deleteAll(['slug LIKE' => 'test-textes-%']);

        $series = [];

        foreach (['vide', 'rempli', 'absent'] as $nom) {
            $series[] = [
                'slug' => 'test-textes-' . $nom,
                'title' => ['rendered' => 'Test ' . $nom],
                'link' => self::SOURCE . '/' . $nom,
            ];
            $this->mockClientGet(self::SOURCE . '/' . $nom, $this->newClientResponse(200, [], <<<'HTML'
<iframe src="https://www.youtube.com/embed/hfLvbK-eMvI"></iframe>
<div class="project-details"><p>Texte de la source</p></div>
HTML));
        }

        $api = self::SOURCE . '/wp-json/wp/v2/';
        $this->mockClientGet($api . 'ohio_portfolio_category?per_page=100&page=1', $this->newClientResponse(200, [], '[]'));
        $this->mockClientGet($api . 'ohio_portfolio?per_page=100&page=1', $this->newClientResponse(
            200,
            ['X-WP-TotalPages: 1'],
            (string)json_encode($series),
        ));
    }

    /**
     * @return void
     */
    public function tearDown(): void
    {
        $this->moodboards()->deleteAll(['slug LIKE' => 'test-textes-%']);
        parent::tearDown();
    }

    /**
     * @return \Cake\ORM\Table
     */
    protected function moodboards(): Table
    {
        return TableRegistry::getTableLocator()->get('Moodboards');
    }

    /**
     * @param string $nom Moodboard à relire.
     * @return array{string, string}
     */
    protected function contenu(string $nom): array
    {
        $moodboard = $this->moodboards()->find()
            ->where(['slug' => 'test-textes-' . $nom])->contain(['MoodboardVideos'])->firstOrFail();

        return [(string)$moodboard->description, $moodboard->liens_videos];
    }

    /**
     * @return void
     */
    public function testCompleteSansRienRemplacer(): void
    {
        $youtube = 'https://www.youtube.com/watch?v=hfLvbK-eMvI';

        $existants = ['vide' => [], 'rempli' => [
            'description' => 'Texte du photographe',
            'liens_videos' => 'https://vimeo.com/76979871',
        ]];

        foreach ($existants as $nom => $donnees) {
            $this->moodboards()->saveOrFail($this->moodboards()->newEntity(
                ['titre' => 'Test ' . $nom, 'slug' => 'test-textes-' . $nom] + $donnees,
            ));
        }

        $this->exec('importer_inspiration --textes --simulation --source ' . self::SOURCE);
        $this->assertExitSuccess();
        $this->assertSame(['', ''], $this->contenu('vide'));

        $this->exec('importer_inspiration --textes --source ' . self::SOURCE);
        $this->assertExitSuccess();
        $this->assertSame(['Texte de la source', $youtube], $this->contenu('vide'));
        $this->assertSame(['Texte du photographe', 'https://vimeo.com/76979871'], $this->contenu('rempli'));
        $this->assertFalse($this->moodboards()->exists(['slug' => 'test-textes-absent']));
    }
}
