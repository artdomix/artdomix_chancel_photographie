<?php
declare(strict_types=1);

namespace App\Test\TestCase\Service\Import;

use App\Service\Import\LecteurAncienSite;
use Cake\TestSuite\TestCase;

/**
 * Lecture du portfolio de l'ancien site, sur des extraits de ses pages.
 */
class LecteurAncienSiteTest extends TestCase
{
    /**
     * @return void
     */
    public function testLesAlbumsSontRangesSousLeurRubrique(): void
    {
        $html = <<<'HTML'
<html><body>
<ul><li><a href="/albums/view/duo">Duo</a></li></ul>
<article><h3>Shooting</h3></article>
<ul>
  <li><a href="/albums/view/duo"><img src="/img/photos/3/aaa.jpeg" alt="Duo"></a>
      <a href="/albums/view/duo">Duo</a></li>
  <li><a href="/albums/view/contre-lumiere-modele"><img src="/img/photos/3/bbb.jpeg" alt="Contre lumière"></a></li>
</ul>
<article><h3>Voyage</h3></article>
<ul><li><a href="/albums/view/coree-du-sud"><img src="/img/photos/3/ccc.jpeg" alt="Corée du sud"></a></li></ul>
</body></html>
HTML;

        $albums = (new LecteurAncienSite())->albums($html);

        $this->assertSame([
            ['rubrique' => 'Shooting', 'slug' => 'duo', 'nom' => 'Duo', 'couverture' => 'aaa.jpeg'],
            [
                'rubrique' => 'Shooting',
                'slug' => 'contre-lumiere-modele',
                'nom' => 'Contre lumière',
                'couverture' => 'bbb.jpeg',
            ],
            ['rubrique' => 'Voyage', 'slug' => 'coree-du-sud', 'nom' => 'Corée du sud', 'couverture' => 'ccc.jpeg'],
        ], $albums);
    }

    /**
     * Seules les images qui s'ouvrent en grand sont des photos de la galerie.
     *
     * @return void
     */
    public function testLAlbumDonneSaGalerieEtSonTexte(): void
    {
        $html = <<<'HTML'
<html><body>
<div class="row"><div class="col">
  <div class="title_2346 text-left"><h3 class="title">à propos</h3><p class="separator-left"></p></div>
  <p>Ombres et blancheur, une faible distinction du visage.</p>
</div></div>
<a href="/img/photos/5/h1.jpeg"><img src="/img/photos/6/h1.jpeg" alt="AP3A6941.jpg"></a>
<a href="/img/photos/5/h2.jpeg"><img src="/img/photos/6/h2.jpeg" alt="IMG_4427.jpg"></a>
<a href="/albums/view/suivant"><img src="/img/photos/3/autre.jpeg" alt="Album suivant"></a>
</body></html>
HTML;

        $album = (new LecteurAncienSite())->album($html);

        $this->assertSame('Ombres et blancheur, une faible distinction du visage.', $album['description']);
        $this->assertSame([
            ['nom' => 'AP3A6941.jpg', 'fichier' => 'h1.jpeg'],
            ['nom' => 'IMG_4427.jpg', 'fichier' => 'h2.jpeg'],
        ], $album['photos']);
    }

    /**
     * @return void
     */
    public function testUnAlbumSansTexteNEnInventePas(): void
    {
        $album = (new LecteurAncienSite())->album('<html><body><h3>Galerie</h3></body></html>');

        $this->assertNull($album['description']);
        $this->assertSame([], $album['photos']);
    }

    /**
     * Les copies d'un album à l'autre se ramènent au même nom ; un nom sans
     * lettre prend le nom de l'album et reste propre à son fichier.
     *
     * @return void
     */
    public function testIdentiteDesPhotos(): void
    {
        $lecteur = new LecteurAncienSite();

        $copie = $lecteur->identite('AP3A8755-2 (Copier).jpg', 'x.jpeg', 'Portraiture');
        $original = $lecteur->identite('AP3A8755-2.jpg', 'y.jpeg', 'Portrait');
        $this->assertSame('AP3A8755-2', $copie['titre']);
        $this->assertSame($original['cle'], $copie['cle']);

        $this->assertSame('JAP_2474', $lecteur->identite('JAP_2474-fb.jpg', 'z.jpeg', 'Japon')['titre']);

        $badminton = $lecteur->identite('03.jpg', 'a.jpeg', 'Badminton');
        $portrait = $lecteur->identite('03.jpg', 'b.jpeg', 'Portrait');
        $this->assertSame('Badminton 03', $badminton['titre']);
        $this->assertNotSame($badminton['cle'], $portrait['cle']);
    }

    /**
     * Un sous-album n'est pas sur la page du portfolio : son nom et sa
     * couverture se lisent sur sa propre page, sans confondre son titre avec
     * celui du site ni sa couverture avec celle de l'album suivant.
     *
     * @return void
     */
    public function testLEnteteDonneLeNomEtLaCouverture(): void
    {
        $html = <<<'HTML'
<html><body>
<h1 class="brand brand_"><a href="/">Chancel</a></h1>
<div class="fullwidth" data-background="/img/photos/2/bandeau.jpeg"><h1 class="title">Automobile - Détails</h1></div>
<div style="background-image: url('/img/photos/2/suivant.jpeg')"><h3 class="title">Album suivant</h3></div>
</body></html>
HTML;

        $lecteur = new LecteurAncienSite();

        $this->assertSame(
            ['nom' => 'Automobile - Détails', 'couverture' => 'bandeau.jpeg'],
            $lecteur->entete($html),
        );
        $this->assertNull($lecteur->entete('<html><body><h1>Not Found</h1></body></html>'));
    }
}
