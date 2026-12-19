<?php
declare(strict_types=1);

namespace App\Model\Entity;

use App\Service\Post\LienPost;
use Cake\ORM\Entity;

/**
 * Post de réseau social associé à un moodboard.
 *
 * @property int $id
 * @property int $moodboard_id
 * @property \App\Model\Enum\Reseau $reseau
 * @property string $adresse
 * @property int $ordre
 * @property \Cake\I18n\DateTime $created
 * @property \Cake\I18n\DateTime|null $modified
 */
class MoodboardPost extends Entity
{
    /**
     * Rien d'assignable : les lignes sont écrites par `MoodboardsTable` à partir
     * des liens vérifiés.
     *
     * @var array<string, bool>
     */
    protected array $_accessible = [];

    /**
     * Adresse de l'iframe, ou null si l'adresse n'est plus reconnue.
     *
     * @return string|null
     */
    public function urlIntegration(): ?string
    {
        return LienPost::lire($this->adresse)?->urlIntegration();
    }
}
