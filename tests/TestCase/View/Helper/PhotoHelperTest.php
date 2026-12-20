<?php
declare(strict_types=1);

namespace App\Test\TestCase\View\Helper;

use App\Model\Entity\Photo;
use App\View\Helper\PhotoHelper;
use Cake\TestSuite\TestCase;
use Cake\View\View;

/**
 * Le format et la taille proposés au navigateur.
 *
 * Seule la grande taille existe en WebP : une balise qui annoncerait les autres
 * afficherait une image cassée.
 */
class PhotoHelperTest extends TestCase
{
    /**
     * @param bool $webp La photo a-t-elle un WebP ?
     * @return \App\Model\Entity\Photo
     */
    protected function photo(bool $webp): Photo
    {
        // Comme une photo d'un ancien import, qui garde ses fichiers AVIF.
        return new Photo([
            'fichier' => 'essai',
            'largeur' => 3000,
            'hauteur' => 2000,
            'has_webp' => $webp,
            'has_avif' => true,
        ], ['guard' => false]);
    }

    /**
     * @return void
     */
    public function testUneVignetteEstServieEnJpegAdapteALEcran(): void
    {
        $html = (new PhotoHelper(new View()))->image($this->photo(true), 'grid', ['sizes' => '50vw']);

        $this->assertStringNotContainsString('<source', $html);
        $this->assertStringContainsString('essai-thumb.jpeg 320w', $html);
        $this->assertStringContainsString('sizes="50vw"', $html);
    }

    /**
     * @return void
     */
    public function testLaGrandeTailleProposeLeWebpAuxGrandsEcrans(): void
    {
        $helper = new PhotoHelper(new View());
        $html = $helper->image($this->photo(true), 'large', ['lightbox' => true]);

        $this->assertStringContainsString(
            '<source type="image/webp" media="(min-width: 1201px)" srcset="/media/photos/essai-large.webp">',
            $html,
        );
        $this->assertStringContainsString('data-lightbox-src="/media/photos/essai-large.webp"', $html);
        $this->assertStringNotContainsString('avif', $html);

        $sans = $helper->image($this->photo(false), 'large', ['lightbox' => true]);
        $this->assertStringNotContainsString('webp', $sans);
        $this->assertStringContainsString('data-lightbox-src="/media/photos/essai-large.jpeg"', $sans);
    }
}
