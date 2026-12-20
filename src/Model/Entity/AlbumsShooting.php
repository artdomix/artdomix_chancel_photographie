<?php
declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

/**
 * Liaison entre un album et une séance.
 *
 * @property int $id
 * @property int $album_id
 * @property int $shooting_id
 */
class AlbumsShooting extends Entity
{
    /**
     * @var array<string, bool>
     */
    protected array $_accessible = [
        'album_id' => true,
        'shooting_id' => true,
    ];
}
