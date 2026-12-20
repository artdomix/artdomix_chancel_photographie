<?php
declare(strict_types=1);

namespace App\Model\Entity;

use App\Model\Enum\UsageDiffusion;
use Cake\I18n\Date;
use Cake\ORM\Entity;

/**
 * Autorisation de diffusion signée par un modèle.
 *
 * @property int $id
 * @property int|null $shooting_id
 * @property int|null $modele_id
 * @property int|null $user_id
 * @property string $signataire
 * @property string|null $nom_affiche
 * @property string $usages
 * @property int $duree_annees
 * @property \Cake\I18n\Date $expire_le
 * @property string $texte
 * @property string|null $ip
 * @property \Cake\I18n\DateTime $signee_le
 * @property \Cake\I18n\DateTime|null $retiree_le
 *
 * @property \App\Model\Entity\Shooting|null $shooting
 * @property \App\Model\Entity\Modele|null $modele
 */
class Autorisation extends Entity
{
    /**
     * Seulement ce que le modèle choisit : la séance, la date et le texte sont
     * posés par le service.
     *
     * @var array<string, bool>
     */
    protected array $_accessible = [
        'signataire' => true,
        'nom_affiche' => true,
        'usages' => true,
        'duree_annees' => true,
    ];

    /**
     * @return list<\App\Model\Enum\UsageDiffusion>
     */
    public function listeUsages(): array
    {
        return array_values(array_filter(array_map(
            UsageDiffusion::tryFrom(...),
            explode(',', (string)$this->usages),
        )));
    }

    /**
     * @return bool
     */
    public function estRetiree(): bool
    {
        return $this->retiree_le !== null;
    }

    /**
     * @return bool
     */
    public function estExpiree(): bool
    {
        return $this->expire_le->lessThan(Date::today());
    }

    /**
     * @return bool
     */
    public function estActive(): bool
    {
        return !$this->estRetiree() && !$this->estExpiree();
    }

    /**
     * @return string
     */
    public function libelleEtat(): string
    {
        return match (true) {
            $this->estRetiree() => __('Retirée le {0}', $this->retiree_le->format('d/m/Y')),
            $this->estExpiree() => __('Expirée le {0}', $this->expire_le->format('d/m/Y')),
            default => __('Valable jusqu\'au {0}', $this->expire_le->format('d/m/Y')),
        };
    }
}
