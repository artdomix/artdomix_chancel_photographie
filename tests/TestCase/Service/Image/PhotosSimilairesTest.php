<?php
declare(strict_types=1);

namespace App\Test\TestCase\Service\Image;

use App\Model\Entity\Photo;
use App\Service\Image\PhotosSimilaires;
use Cake\ORM\TableRegistry;
use Cake\TestSuite\TestCase;
use Cake\Utility\Text;

/**
 * Les tags d'abord, la couleur ensuite, et jamais une photo retirée du site.
 */
class PhotosSimilairesTest extends TestCase
{
    protected const PREFIXE = 'test-similaire-';

    /**
     * @return void
     */
    public function tearDown(): void
    {
        $locator = TableRegistry::getTableLocator();
        $locator->get('Photos')->deleteAll(['fichier LIKE' => self::PREFIXE . '%']);
        $locator->get('Tags')->deleteAll(['nom' => 'Test similaire']);
        parent::tearDown();
    }

    /**
     * @param string $nom Fin du nom de fichier.
     * @param string $couleur Couleur dominante.
     * @param int|null $tag Tag porté.
     * @param bool $actif Visible sur le site.
     * @return int
     */
    protected function creer(string $nom, string $couleur, ?int $tag = null, bool $actif = true): int
    {
        $locator = TableRegistry::getTableLocator();
        $photo = $locator->get('Photos')->newEntity(['titre' => $nom, 'actif' => $actif]);
        $photo->patch([
            'uuid' => Text::uuid(),
            'fichier' => self::PREFIXE . $nom,
            'extension_origine' => 'jpg',
            'largeur' => 800,
            'hauteur' => 800,
            'couleur_dominante' => $couleur,
        ], ['guard' => false]);
        $locator->get('Photos')->saveOrFail($photo);

        if ($tag !== null) {
            $locator->get('PhotosTags')->saveOrFail($locator->get('PhotosTags')->newEntity([
                'photo_id' => $photo->id, 'tag_id' => $tag,
            ]));
        }

        return $photo->id;
    }

    /**
     * @return void
     */
    public function testOrdreEtExclusions(): void
    {
        $tags = TableRegistry::getTableLocator()->get('Tags');
        $tag = $tags->saveOrFail($tags->newEntity(['nom' => 'Test similaire']))->id;

        $depart = $this->creer('depart', '#fe01fd', $tag);
        $proche = $this->creer('proche', '#fd02fc');
        $tagguee = $this->creer('tagguee', '#00ff00', $tag);
        $moinsProche = $this->creer('moins-proche', '#f005ee');
        $this->creer('retiree', '#fe01fd', $tag, false);
        $montree = $this->creer('deja-montree', '#fe01fd', $tag);

        /** @var \App\Model\Entity\Photo $photo */
        $photo = TableRegistry::getTableLocator()->get('Photos')->get($depart, contain: ['Tags', 'Albums']);
        $similaires = (new PhotosSimilaires())->pour($photo, [$montree], 3);

        $this->assertSame(
            [$tagguee, $proche, $moinsProche],
            array_map(fn(Photo $p): int => $p->id, $similaires),
        );
    }
}
