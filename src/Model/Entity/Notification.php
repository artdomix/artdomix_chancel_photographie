<?php
declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

/**
 * Nouveauté signalée à un membre.
 *
 * Rien n'est assignable en masse : une notification n'est écrite que par
 * `Notifieur`, jamais depuis un formulaire.
 *
 * @property int $id
 * @property int $user_id
 * @property string $message
 * @property string $chemin
 * @property \Cake\I18n\DateTime|null $lue_le
 * @property \Cake\I18n\DateTime $created
 * @property \Cake\I18n\DateTime|null $modified
 *
 * @property \App\Model\Entity\User $user
 */
class Notification extends Entity
{
    /**
     * @var array<string, bool>
     */
    protected array $_accessible = [];
}
