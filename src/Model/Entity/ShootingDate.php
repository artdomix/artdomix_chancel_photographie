<?php
declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

/**
 * Date proposée au modèle d'une séance.
 *
 * @property int $id
 * @property int $shooting_id
 * @property \Cake\I18n\DateTime $debut
 */
class ShootingDate extends Entity
{
    /**
     * @var array<string, bool>
     */
    protected array $_accessible = [
        'shooting_id' => true,
        'debut' => true,
    ];
}
