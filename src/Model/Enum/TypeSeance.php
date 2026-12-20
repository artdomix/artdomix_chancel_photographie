<?php
declare(strict_types=1);

namespace App\Model\Enum;

use Cake\Database\Type\EnumLabelInterface;

/**
 * Types de séance proposés aux candidats modèles.
 */
enum TypeSeance: string implements EnumLabelInterface
{
    case Portrait = 'portrait';
    case Sport = 'sport';
    case Mode = 'mode';
    case Beaute = 'beaute';
    case Exterieur = 'exterieur';
    case Lingerie = 'lingerie';
    case Nu = 'nu';

    /**
     * @return string
     */
    public function label(): string
    {
        return match ($this) {
            self::Portrait => __('Portrait'),
            self::Sport => __('Sport'),
            self::Mode => __('Mode'),
            self::Beaute => __('Beauté'),
            self::Exterieur => __('Extérieur'),
            self::Lingerie => __('Lingerie'),
            self::Nu => __('Nu artistique'),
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
