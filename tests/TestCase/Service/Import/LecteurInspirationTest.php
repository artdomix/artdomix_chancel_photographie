<?php
declare(strict_types=1);

namespace App\Test\TestCase\Service\Import;

use App\Service\Import\LecteurInspiration;
use Cake\TestSuite\TestCase;

/**
 * Lecture du portfolio d'Inspiration, sur un contenu reproduisant la structure
 * d'une galerie Ohio : première page en HTML, suite dans les paramètres de
 * chargement différé.
 */
class LecteurInspirationTest extends TestCase
{
    protected LecteurInspiration $lecteur;

    /**
     * @return void
     */
    public function setUp(): void
    {
        parent::setUp();

        $this->lecteur = new LecteurInspiration();
    }

    /**
     * @return string
     */
    protected function contenu(): string
    {
        $parametres = base64_encode((string)json_encode([
            'pagination_items_per_page' => '2',
            'content_images' => '11,12,13,12',
        ]));

        return '<div class="clb-gallery">'
            . '<img class="gimg" src="https://exemple.test/wp-content/uploads/2025/03/a.jpg" alt="Alt">'
            . '<img class="gimg" src="https://exemple.test/wp-content/uploads/2025/03/b-768x1024.jpg" alt="Alt">'
            . '<div class="lazy-load" data-lazy-load-params="' . $parametres . '"></div>'
            . '</div>';
    }

    /**
     * @return void
     */
    public function testLitLaSerie(): void
    {
        $serie = $this->lecteur->serie([
            'slug' => 'rouge',
            'title' => ['rendered' => 'L&rsquo;art &#038; la mati&egrave;re'],
            'ohio_portfolio_category' => [68, '17'],
            'content' => ['rendered' => $this->contenu()],
        ]);

        $this->assertSame('rouge', $serie['slug']);
        $this->assertSame('L’art & la matière', $serie['titre']);
        $this->assertSame([68, 17], $serie['categories']);
        $this->assertSame([
            'https://exemple.test/wp-content/uploads/2025/03/a.jpg',
            'https://exemple.test/wp-content/uploads/2025/03/b.jpg',
        ], $serie['urls'], 'Une déclinaison redimensionnée doit être ramenée à son original.');
        $this->assertSame([11, 12, 13], $serie['pieces']);
    }

    /**
     * La première page et la suite se recouvrent : chaque image ne compte
     * qu'une fois, même servie sous sa version `-scaled`.
     *
     * @return void
     */
    public function testReunitEtDedoublonne(): void
    {
        $serie = $this->lecteur->serie(['slug' => 's', 'title' => ['rendered' => 'S'], 'content' => ['rendered' => $this->contenu()]]);
        $adresses = $this->lecteur->adressesMedias([
            ['id' => 11, 'source_url' => 'https://exemple.test/wp-content/uploads/2025/03/a-scaled.jpg'],
            ['id' => 12, 'source_url' => 'https://exemple.test/wp-content/uploads/2025/03/c.jpg'],
            ['id' => 13, 'source_url' => 'https://exemple.test/wp-content/uploads/2025/03/d.png'],
        ]);

        $this->assertSame([
            'https://exemple.test/wp-content/uploads/2025/03/a.jpg',
            'https://exemple.test/wp-content/uploads/2025/03/b.jpg',
            'https://exemple.test/wp-content/uploads/2025/03/c.jpg',
            'https://exemple.test/wp-content/uploads/2025/03/d.png',
        ], $this->lecteur->images($serie, $adresses));
    }

    /**
     * @return void
     */
    public function testCleIgnoreProtocoleEtDeclinaison(): void
    {
        $this->assertSame(
            $this->lecteur->cle('https://exemple.test/wp-content/uploads/x.jpg'),
            $this->lecteur->cle('http://exemple.test/wp-content/uploads/x-scaled.jpg'),
        );
        $this->assertSame(
            $this->lecteur->cle('https://exemple.test/wp-content/uploads/x.jpg'),
            $this->lecteur->cle('https://exemple.test/wp-content/uploads/x-300x200.jpg'),
        );
    }

    /**
     * @return void
     */
    public function testConvertitUnTitreLatin1(): void
    {
        $this->assertSame('Drapé', $this->lecteur->texte("Drap\xE9"));
    }
}
