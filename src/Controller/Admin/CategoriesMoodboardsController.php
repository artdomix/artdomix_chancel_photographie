<?php
declare(strict_types=1);

namespace App\Controller\Admin;

use Cake\Datasource\EntityInterface;

/**
 * Catégories servant à ranger les moodboards (Studio, Portrait, Nu…).
 */
class CategoriesMoodboardsController extends CrudController
{
    protected string $modele = 'CategoriesMoodboards';

    protected string $sectionTitre = 'Catégories de moodboards';

    protected string $sectionSingulier = 'catégorie';

    protected array $tri = ['CategoriesMoodboards.nom' => 'ASC'];

    protected array $colonnes = [
        'nom' => 'Nom',
        'slug' => 'Adresse',
        'description' => 'Description',
    ];

    /**
     * @param \Cake\Datasource\EntityInterface $entite Entité en cours d'édition.
     * @return array<string, array<string, mixed>>
     */
    protected function champs(EntityInterface $entite): array
    {
        return [
            'nom' => [],
            'description' => ['type' => 'textarea', 'rows' => 3],
        ];
    }
}
