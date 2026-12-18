<?php
declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

/**
 * Catégorie de moodboards.
 *
 * @property int $id
 * @property string $nom
 * @property string $slug
 * @property string|null $description
 * @property \Cake\I18n\DateTime $created
 * @property \Cake\I18n\DateTime|null $modified
 *
 * @property \App\Model\Entity\Moodboard[] $moodboards
 */
class CategorieMoodboard extends Entity
{
    /**
     * @var array<string, bool>
     */
    protected array $_accessible = [
        'nom' => true,
        'slug' => true,
        'description' => true,
        'moodboards' => true,
    ];
}
