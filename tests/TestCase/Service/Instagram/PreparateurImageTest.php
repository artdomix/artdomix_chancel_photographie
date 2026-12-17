<?php
declare(strict_types=1);

namespace App\Test\TestCase\Service\Instagram;

use App\Model\Entity\Photo;
use App\Model\Enum\CadrageInstagram;
use App\Service\Instagram\InstagramException;
use App\Service\Instagram\PreparateurImage;
use Cake\TestSuite\TestCase;

/**
 * Les images envoyées à Instagram doivent tenir dans ses proportions : entre
 * 4:5 et 1,91:1, toutes au format de la première dans un carrousel.
 */
class PreparateurImageTest extends TestCase
{
    protected string $racine;

    /**
     * @return void
     */
    public function setUp(): void
    {
        parent::setUp();

        $this->racine = TMP . 'tests' . DS . 'preparateur-' . uniqid();
        mkdir($this->racine . DS . 'photos', 0755, true);
        copy(TESTS . 'Fixture' . DS . 'images' . DS . 'portrait.jpg', $this->racine . DS . 'photos' . DS . 'portrait-large.jpeg');
    }

    /**
     * @return void
     */
    public function tearDown(): void
    {
        foreach (glob($this->racine . DS . '*' . DS . '*') ?: [] as $fichier) {
            unlink($fichier);
        }
        foreach (glob($this->racine . DS . '*') ?: [] as $dossier) {
            rmdir($dossier);
        }
        rmdir($this->racine);

        parent::tearDown();
    }

    /**
     * @return void
     */
    public function testLesProportionsSontRameneesDansLesBornes(): void
    {
        $this->assertSame(0.8, PreparateurImage::ratioCible([$this->photo(1000, 2000)]), 'Trop haute : ramenée à 4:5.');
        $this->assertSame(1.91, PreparateurImage::ratioCible([$this->photo(3000, 1000)]), 'Trop large : ramenée à 1,91:1.');
        $this->assertEqualsWithDelta(1.5, PreparateurImage::ratioCible([$this->photo(1500, 1000)]), 0.0001);
        $this->assertEqualsWithDelta(
            1.5,
            PreparateurImage::ratioCible([$this->photo(1500, 1000), $this->photo(1000, 2000)]),
            0.0001,
            'Un carrousel suit la première image.',
        );
        $this->assertSame(1.0, PreparateurImage::ratioCible([]));
    }

    /**
     * Les deux cadrages produisent un JPEG de 1 080 px aux proportions voulues.
     *
     * @return void
     */
    public function testPrepareUnJpegAuxBonnesDimensions(): void
    {
        $preparateur = new PreparateurImage($this->racine . DS . 'photos', $this->racine . DS . 'sortie');
        $photo = $this->photo(1067, 1600, 'portrait');

        foreach (CadrageInstagram::cases() as $cadrage) {
            $fichier = $preparateur->preparer($photo, 0.8, $cadrage, 'essai-' . $cadrage->value);
            $infos = getimagesize($this->racine . DS . 'sortie' . DS . $fichier);

            $this->assertNotFalse($infos);
            $this->assertSame([1080, 1350], [$infos[0], $infos[1]], $cadrage->value);
            $this->assertSame('image/jpeg', $infos['mime']);
        }

        $this->assertSame(2, $preparateur->nettoyer('essai-'));
    }

    /**
     * @return void
     */
    public function testUnFichierManquantEstSignale(): void
    {
        $preparateur = new PreparateurImage($this->racine . DS . 'photos', $this->racine . DS . 'sortie');

        $this->expectException(InstagramException::class);
        $this->expectExceptionMessage('régénérez ses dérivés');
        $preparateur->preparer($this->photo(1000, 1000, 'absente'), 1.0, CadrageInstagram::Marges, 'x');
    }

    /**
     * @param int $largeur Largeur.
     * @param int $hauteur Hauteur.
     * @param string $fichier Nom de base des dérivés.
     * @return \App\Model\Entity\Photo
     */
    protected function photo(int $largeur, int $hauteur, string $fichier = 'portrait'): Photo
    {
        return new Photo(['largeur' => $largeur, 'hauteur' => $hauteur, 'fichier' => $fichier, 'titre' => $fichier]);
    }
}
