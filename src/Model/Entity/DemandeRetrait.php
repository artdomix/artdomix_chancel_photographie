<?php
declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

/**
 * Photo qu'un modèle demande de retirer d'un endroit précis.
 *
 * @property int $id
 * @property int $photo_id
 * @property int $modele_id
 * @property int|null $user_id
 * @property \App\Model\Enum\LieuParution $lieu
 * @property int $lieu_id
 * @property string $lieu_nom
 * @property string|null $motif
 * @property \App\Model\Enum\StatutRetrait $statut
 * @property string|null $reponse
 * @property \Cake\I18n\DateTime|null $traitee_le
 * @property \Cake\I18n\DateTime $created
 * @property \App\Model\Entity\Photo|null $photo
 * @property \App\Model\Entity\Modele|null $modele
 * @property \App\Model\Entity\User|null $user
 */
class DemandeRetrait extends Entity
{
    /**
     * Seul le motif vient du formulaire : le reste est établi par le contrôleur,
     * d'après ce que la page a réellement montré au modèle.
     *
     * @var array<string, bool>
     */
    protected array $_accessible = [
        'motif' => true,
    ];
}
