<?php
declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

/**
 * Rang d'une photo dans une publication Instagram.
 *
 * @property int $id
 * @property int $instagram_publication_id
 * @property int $photo_id
 * @property int $ordre
 */
class InstagramPublicationsPhoto extends Entity
{
    /**
     * @var array<string, bool>
     */
    protected array $_accessible = [
        'instagram_publication_id' => true,
        'photo_id' => true,
        'ordre' => true,
    ];
}
