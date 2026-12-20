<?php
declare(strict_types=1);

namespace App\Model\Enum;

use Cake\Database\Type\EnumLabelInterface;

/**
 * Où en est une séance. Déduit de ses dates, galeries et albums : rien à tenir
 * à jour à la main.
 */
enum EtapeSeance: string implements EnumLabelInterface
{
    case APlanifier = 'a-planifier';
    case Proposee = 'proposee';
    case Declinee = 'declinee';
    case AConfirmer = 'a-confirmer';
    case Confirmee = 'confirmee';
    case Realisee = 'realisee';
    case AChoisir = 'a-choisir';
    case Retouche = 'retouche';
    case Livree = 'livree';
    case Diffusee = 'diffusee';

    /**
     * @return string
     */
    public function label(): string
    {
        return match ($this) {
            self::APlanifier => __('À planifier'),
            self::Proposee => __('Dates proposées'),
            self::Declinee => __('Dates déclinées'),
            self::AConfirmer => __('À confirmer'),
            self::Confirmee => __('Confirmée'),
            self::Realisee => __('Réalisée'),
            self::AChoisir => __('Photos à choisir'),
            self::Retouche => __('En retouche'),
            self::Livree => __('Photos livrées'),
            self::Diffusee => __('Photos diffusées'),
        };
    }

    /**
     * Rang dans le parcours montré au modèle : les situations voisines partagent
     * le même.
     *
     * @return int
     */
    public function rang(): int
    {
        return match ($this) {
            self::APlanifier, self::Proposee, self::Declinee, self::AConfirmer => 0,
            self::Confirmee => 1,
            self::Realisee => 2,
            self::AChoisir, self::Retouche => 3,
            self::Livree => 4,
            self::Diffusee => 5,
        };
    }

    /**
     * @return list<string>
     */
    public static function parcours(): array
    {
        return [
            __('Date à fixer'),
            __('Confirmée'),
            __('Réalisée'),
            __('Choix des photos'),
            __('Photos livrées'),
            __('Diffusion'),
        ];
    }
}
