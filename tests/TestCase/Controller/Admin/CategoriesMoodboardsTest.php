<?php
declare(strict_types=1);

namespace App\Test\TestCase\Controller\Admin;

use App\Model\Enum\Role;
use Cake\ORM\TableRegistry;
use Cake\TestSuite\IntegrationTestTrait;
use Cake\TestSuite\TestCase;

/**
 * Catégories de moodboards : gestion, rattachement et filtre de la liste.
 */
class CategoriesMoodboardsTest extends TestCase
{
    use IntegrationTestTrait;

    protected const EMAIL_ADMIN = 'admin-categories-moodboards@test.local';

    protected const SLUG = 'categorie-de-test-moodboards';

    protected const TITRE_RANGE = 'Moodboard rangé de test';

    protected const TITRE_AUTRE = 'Moodboard hors catégorie de test';

    protected int $idCategorie = 0;

    protected int $idRange = 0;

    /**
     * @return void
     */
    public function setUp(): void
    {
        parent::setUp();

        $this->nettoyer();

        $users = TableRegistry::getTableLocator()->get('Users');
        $admin = $users->newEntity(['email' => self::EMAIL_ADMIN, 'password' => 'mot-de-passe-de-test', 'nom' => 'Admin']);
        $admin->role = Role::Admin;
        $users->saveOrFail($admin);
        $this->session(['Auth' => $users->get($admin->id)]);

        $categories = TableRegistry::getTableLocator()->get('CategoriesMoodboards');
        $categorie = $categories->saveOrFail($categories->newEntity(['nom' => 'Catégorie de test', 'slug' => self::SLUG]));
        $this->idCategorie = $categorie->id;

        $moodboards = TableRegistry::getTableLocator()->get('Moodboards');
        $range = $moodboards->newEntity([
            'titre' => self::TITRE_RANGE,
            'visibilite' => 'prive',
            'theme' => 'mosaique-flip',
        ]);
        $range->categories = [$categorie];
        $moodboards->saveOrFail($range);
        $this->idRange = $range->id;

        $moodboards->saveOrFail($moodboards->newEntity([
            'titre' => self::TITRE_AUTRE,
            'visibilite' => 'prive',
            'theme' => 'mosaique-flip',
        ]));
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
        $locator = TableRegistry::getTableLocator();
        $locator->get('Moodboards')->deleteAll(['titre IN' => [self::TITRE_RANGE, self::TITRE_AUTRE]]);
        $locator->get('CategoriesMoodboards')->deleteAll(['slug LIKE' => self::SLUG . '%']);
        $locator->get('Users')->deleteAll(['email' => self::EMAIL_ADMIN]);
    }

    /**
     * @return void
     */
    public function testLaListeDesCategoriesRepond(): void
    {
        $this->get('/admin/categories-moodboards');

        $this->assertResponseOk();
        $this->assertResponseContains('Catégorie de test');
    }

    /**
     * @return void
     */
    public function testLaListeDesMoodboardsSeFiltreParCategorie(): void
    {
        $this->get('/admin/moodboards?categorie=' . self::SLUG);

        $this->assertResponseOk();
        $this->assertResponseContains(self::TITRE_RANGE);
        $this->assertResponseNotContains(self::TITRE_AUTRE);
    }

    /**
     * @return void
     */
    public function testLeFormulaireRattacheLesCategories(): void
    {
        $this->get('/admin/moodboards/modifier/' . $this->idRange);
        $this->assertResponseOk();
        $this->assertResponseContains('name="categories[_ids][]"');

        $this->enableCsrfToken();
        $this->enableSecurityToken();
        $this->post('/admin/moodboards/modifier/' . $this->idRange, [
            'titre' => self::TITRE_RANGE,
            'theme' => 'mosaique-flip',
            'visibilite' => 'prive',
            'categories' => ['_ids' => []],
        ]);

        $this->assertRedirect('/admin/moodboards');
        $this->assertFalse(TableRegistry::getTableLocator()->get('MoodboardsCategories')->exists([
            'moodboard_id' => $this->idRange,
        ]), 'Décocher toutes les catégories doit les retirer.');
    }
}
