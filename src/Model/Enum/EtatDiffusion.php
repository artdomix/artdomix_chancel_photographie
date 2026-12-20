<?php
declare(strict_types=1);

namespace App\Model\Enum;

/**
 * Peut-on diffuser cette photo pour un usage donné ?
 *
 * Calculé à partir de l'autorisation et du choix du modèle, jamais enregistré.
 */
enum EtatDiffusion: string
{
    case Accorde = 'accorde';
    case Manquant = 'manquant';
    case Refuse = 'refuse';

    /**
     * @return string
     */
    public function label(): string
    {
        return match ($this) {
            self::Accorde => __('Accord donné'),
            self::Manquant => __('En attente d\'accord'),
            self::Refuse => __('Refusée'),
        };
    }

    /**
     * Le plus restrictif des deux : à plusieurs sur une photo, il suffit d'un
     * refus.
     *
     * @param self|null $autre État à comparer.
     * @return self
     */
    public function leMoinsFavorable(?self $autre): self
    {
        $rang = [self::Accorde->value => 0, self::Manquant->value => 1, self::Refuse->value => 2];

        return $autre !== null && $rang[$autre->value] > $rang[$this->value] ? $autre : $this;
    }
}
