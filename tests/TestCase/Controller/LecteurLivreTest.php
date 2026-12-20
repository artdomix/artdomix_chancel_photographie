<?php
declare(strict_types=1);

namespace App\Test\TestCase\Controller;

use App\Model\Table\LivresTable;
use Cake\ORM\TableRegistry;
use Cake\TestSuite\IntegrationTestTrait;
use Cake\TestSuite\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Feuilleter un livre par le lecteur Yumpu.
 */
class LecteurLivreTest extends TestCase
{
    use IntegrationTestTrait;

    protected const TITRE = 'Livre à feuilleter de test';

    protected const ADRESSE = 'https://www.yumpu.com/fr/embed/view/VpmWlAkbu0LotNdB';

    /**
     * @return void
     */
    public function tearDown(): void
    {
        $this->livres()->deleteAll(['titre' => self::TITRE]);

        parent::tearDown();
    }

    /**
     * @return \App\Model\Table\LivresTable
     */
    protected function livres(): LivresTable
    {
        /** @var \App\Model\Table\LivresTable */
        return TableRegistry::getTableLocator()->get('Livres');
    }

    /**
     * @return array<string, array{string, bool}>
     */
    public static function saisies(): array
    {
        return [
            'lien' => [self::ADRESSE, true],
            'code iframe' => ['<iframe width="512px" src="' . self::ADRESSE . '" onload="alert(1)"></iframe>', true],
            'page du document' => ['https://www.yumpu.com/fr/document/view/1234/zone', false],
            'autre site' => ['https://exemple.test/fr/embed/view/abc', false],
            'script' => ['javascript:alert(1)', false],
        ];
    }

    /**
     * @param string $saisie Valeur collée.
     * @param bool $acceptee Doit-elle l'être ?
     * @return void
     */
    #[DataProvider('saisies')]
    public function testSeuleLAdresseYumpuEstGardee(string $saisie, bool $acceptee): void
    {
        $livre = $this->livres()->newEntity(['titre' => self::TITRE, 'lien_lecteur' => $saisie]);

        if ($acceptee) {
            $this->assertSame([], $livre->getErrors());
            $this->assertSame(self::ADRESSE, $livre->lien_lecteur);
        } else {
            $this->assertArrayHasKey('lien_lecteur', $livre->getErrors());
        }
    }

    /**
     * Le bouton ne paraît qu'avec un lecteur, et la page n'embarque pas Yumpu.
     *
     * @return void
     */
    public function testLaPageProposeDeFeuilleter(): void
    {
        $livre = $this->livres()->saveOrFail($this->livres()->newEntity([
            'titre' => self::TITRE, 'actif' => true, 'lien_lecteur' => self::ADRESSE,
        ]));

        $this->get('/livres/' . $livre->slug);
        $this->assertResponseOk();
        $this->assertResponseContains('data-video-src="' . self::ADRESSE . '"');
        $this->assertResponseNotContains('<iframe');

        $this->livres()->updateAll(['lien_lecteur' => null], ['id' => $livre->id]);
        $this->get('/livres/' . $livre->slug);
        $this->assertResponseNotContains('Feuilleter');
    }
}
