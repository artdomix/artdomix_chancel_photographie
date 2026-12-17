<?php
declare(strict_types=1);

namespace App\Model\Enum;

use Cake\Database\Type\EnumLabelInterface;

/**
 * Effet au survol d'une photo dans une grille, repris des effets d'Ohio.
 */
enum SurvolPhoto: string implements EnumLabelInterface
{
    case Zoom = 'zoom';
    case Voile = 'voile';
    case NoirEtBlanc = 'noir-et-blanc';
    case Relief = 'relief';
    case Aucun = 'aucun';

    /**
     * @return string
     */
    public function label(): string
    {
        return match ($this) {
            self::Zoom => __('Léger zoom'),
            self::Voile => __('Voile sombre'),
            self::NoirEtBlanc => __('Noir et blanc, couleur au survol'),
            self::Relief => __('Inclinaison en relief'),
            self::Aucun => __('Aucun effet'),
        };
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        $options = [];

        foreach (self::cases() as $cas) {
            $options[$cas->value] = $cas->label();
        }

        return $options;
    }
}
