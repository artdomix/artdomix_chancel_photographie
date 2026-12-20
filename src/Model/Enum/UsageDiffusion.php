<?php
declare(strict_types=1);

namespace App\Model\Enum;

use Cake\Database\Type\EnumLabelInterface;

/**
 * Usages qu'un modèle peut autoriser pour ses photos.
 */
enum UsageDiffusion: string implements EnumLabelInterface
{
    case Site = 'site';
    case Reseaux = 'reseaux';
    case Exposition = 'exposition';
    case Livre = 'livre';

    /**
     * @return string
     */
    public function label(): string
    {
        return match ($this) {
            self::Site => __('Site du photographe'),
            self::Reseaux => __('Réseaux sociaux du photographe'),
            self::Exposition => __('Expositions et tirages exposés'),
            self::Livre => __('Livres et publications imprimées'),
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
