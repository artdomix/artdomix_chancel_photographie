<?php
declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

/**
 * Photo mise en favori par un membre dans un moodboard.
 *
 * @property int $id
 * @property int $moodboard_id
 * @property int $photo_id
 * @property int $user_id
 * @property \Cake\I18n\DateTime $created
 * @property \Cake\I18n\DateTime|null $modified
 *
 * @property \App\Model\Entity\Moodboard $moodboard
 * @property \App\Model\Entity\Photo $photo
 * @property \App\Model\Entity\User $user
 */
class MoodboardFavori extends Entity
{
    /**
     * Les trois clés sont posées par le contrôleur, jamais lues dans la
     * requête : un champ glissé suffirait sinon à écrire au nom d'un autre.
     *
     * @var array<string, bool>
     */
    protected array $_accessible = [];
}
