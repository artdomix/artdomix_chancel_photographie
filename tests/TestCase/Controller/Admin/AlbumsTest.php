<?php
declare(strict_types=1);

namespace App\Test\TestCase\Controller\Admin;

use App\Model\Enum\Role;
use Cake\ORM\TableRegistry;
use Cake\TestSuite\IntegrationTestTrait;
use Cake\TestSuite\TestCase;

/**
 * Lien de l'administration des albums vers leur page publique.
 */
class AlbumsTest extends TestCase
{
    use IntegrationTestTrait;

    protected const EMAIL = 'admin-albums@test.local';

    /**
     * @return void
     */
    public function setUp(): void
    {
        parent::setUp();
        $this->nettoyer();

        $users = TableRegistry::getTableLocator()->get('Users');
        $admin = $users->newEntity(['email' => self::EMAIL, 'password' => 'mot-de-passe-de-test-1', 'nom' => 'Admin']);
        $admin->role = Role::Admin;
        $users->saveOrFail($admin);
        $this->session(['Auth' => $users->get($admin->id)]);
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
        $albums = TableRegistry::getTableLocator()->get('Albums');

        // Un par un : le TreeBehavior referme les bornes derrière chacun.
        foreach ($albums->find()->where(['slug LIKE' => 'test-lien-%'])->all() as $album) {
            $albums->delete($albums->get($album->id));
        }

        TableRegistry::getTableLocator()->get('Users')->deleteAll(['email' => self::EMAIL]);
    }

    /**
     * @return void
     */
    public function testLeLienNeConcerneQueLesAlbumsVisibles(): void
    {
        $albums = TableRegistry::getTableLocator()->get('Albums');
        $cas = [
            'public' => ['visibilite' => 'public', 'actif' => true],
            'prive' => ['visibilite' => 'prive', 'actif' => true],
            'hors-ligne' => ['visibilite' => 'public', 'actif' => false],
        ];

        foreach ($cas as $nom => $etat) {
            $slug = 'test-lien-' . $nom;
            $album = $albums->saveOrFail($albums->newEntity(['nom' => 'Test lien ' . $nom, 'slug' => $slug] + $etat));
            $lien = 'href="/portfolio/' . $slug . '"';

            foreach (['/admin/albums', '/admin/albums/modifier/' . $album->id] as $adresse) {
                $this->get($adresse);
                $this->assertResponseOk();
                $nom === 'public'
                    ? $this->assertResponseContains($lien)
                    : $this->assertResponseNotContains($lien);
            }
        }

        // Le lien mène bien à une page.
        $this->get('/portfolio/test-lien-public');
        $this->assertResponseOk();

        $this->get('/admin/albums/modifier');
        $this->assertResponseOk();
        $this->assertResponseNotContains('Voir l\'album');
    }
}
