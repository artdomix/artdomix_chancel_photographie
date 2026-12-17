<?php
declare(strict_types=1);

namespace App\Test\TestCase\Controller;

use Cake\ORM\TableRegistry;
use Cake\TestSuite\IntegrationTestTrait;
use Cake\TestSuite\TestCase;
use Cake\Utility\Text;

/**
 * Recherche plein texte et ses trois échanges htmx : la frappe, la page
 * suivante et le retour dans l'historique.
 */
class RechercheTest extends TestCase
{
    use IntegrationTestTrait;

    protected const PREFIXE = 'photo-recherche-';

    /**
     * Mot absent du reste de la base, pour ne trouver que les photos du test.
     */
    protected const MOT = 'zinzolin';

    /**
     * Deux de plus qu'une page de 24 : il faut une page suivante.
     */
    protected const NOMBRE = 26;

    /**
     * @return void
     */
    public function setUp(): void
    {
        parent::setUp();

        $this->nettoyer();

        $photos = TableRegistry::getTableLocator()->get('Photos');

        for ($i = 1; $i <= self::NOMBRE; $i++) {
            $photo = $photos->newEntity(['titre' => ucfirst(self::MOT) . ' ' . $i]);
            $photo->set('uuid', Text::uuid());
            $photo->set('fichier', self::PREFIXE . $i);
            $photo->set('extension_origine', 'jpg');
            $photo->set('largeur', 1600);
            $photo->set('hauteur', 1067);
            $photo->set('actif', true);
            $photos->saveOrFail($photo);
        }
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
     * Le compteur affichait le nombre de photos de la page (24), pas le total.
     *
     * @return void
     */
    public function testLeCompteurAnnonceLeTotal(): void
    {
        $this->get('/recherche?q=' . self::MOT);

        $this->assertResponseOk();
        $this->assertResponseContains(self::NOMBRE . ' résultats');
    }

    /**
     * L'adresse de la page suivante n'est échappée qu'une fois : échappée deux
     * fois, le navigateur envoyait `&amp;page=2` et recevait la première page.
     *
     * @return void
     */
    public function testLaPageSuivanteGardeSonNumero(): void
    {
        $this->get('/recherche?q=' . self::MOT);

        $this->assertResponseContains('hx-get="/recherche?q=' . self::MOT . '&amp;page=2"');
        $this->assertResponseNotContains('&amp;amp;');
    }

    /**
     * La page suivante remplace son bloc de chargement, au bas de la grille : elle
     * ne doit apporter que la suite des photos, sans le compteur ni le bloc des
     * résultats qui se répétaient au milieu de la page.
     *
     * @return void
     */
    public function testLaPageSuivanteNeRenvoieQueLaGrille(): void
    {
        $this->configRequest(['headers' => ['HX-Request' => 'true']]);
        $this->get('/recherche?q=' . self::MOT . '&page=2');

        $this->assertResponseOk();
        $this->assertResponseNotContains('id="resultats"');
        $this->assertResponseNotContains('résultats pour');
        $this->assertSame(
            self::NOMBRE - 24,
            substr_count((string)$this->_response->getBody(), 'data-lightbox-fiche='),
        );
    }

    /**
     * La frappe, elle, remplace tout le bloc des résultats, compteur compris.
     *
     * @return void
     */
    public function testLaFrappeRenvoieLeBlocDesResultats(): void
    {
        $this->configRequest(['headers' => ['HX-Request' => 'true', 'HX-Target' => 'resultats']]);
        $this->get('/recherche?q=' . self::MOT);

        $this->assertResponseOk();
        $this->assertResponseContains('id="resultats"');
        $this->assertResponseContains(self::NOMBRE . ' résultats');
        $this->assertResponseNotContains('role="search"');
    }

    /**
     * Au retour arrière, htmx redemande l'adresse inscrite dans l'historique
     * et attend la page entière : un fragment laissait une page sans en-tête
     * ni formulaire.
     *
     * @return void
     */
    public function testLeRetourDansLHistoriqueRecoitLaPageEntiere(): void
    {
        $this->configRequest(['headers' => ['HX-Request' => 'true', 'HX-History-Restore-Request' => 'true']]);
        $this->get('/recherche?q=' . self::MOT);

        $this->assertResponseOk();
        $this->assertResponseContains('<html');
        $this->assertResponseContains('role="search"');
    }

    /**
     * @return void
     */
    protected function nettoyer(): void
    {
        TableRegistry::getTableLocator()->get('Photos')
            ->deleteAll(['fichier LIKE' => self::PREFIXE . '%']);
    }
}
