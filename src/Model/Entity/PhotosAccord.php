<?php
declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

/**
 * Choix d'un modèle pour une photo.
 *
 * @property int $id
 * @property int $photo_id
 * @property int $modele_id
 * @property \App\Model\Enum\AccordPhoto $accord
 */
class PhotosAccord extends Entity
{
    /**
     * @var array<string, bool>
     */
    protected array $_accessible = [
        'photo_id' => true,
        'modele_id' => true,
        'accord' => true,
    ];
}
