<?php
declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

/**
 * Point de la liste à cocher avant une séance.
 *
 * @property int $id
 * @property int $shooting_id
 * @property string $libelle
 * @property bool $faite
 * @property int $ordre
 * @property \Cake\I18n\DateTime $created
 * @property \Cake\I18n\DateTime|null $modified
 *
 * @property \App\Model\Entity\Shooting $shooting
 */
class ShootingTache extends Entity
{
    /**
     * @var array<string, bool>
     */
    protected array $_accessible = [
        'shooting_id' => true,
        'libelle' => true,
        'faite' => true,
        'ordre' => true,
    ];
}
