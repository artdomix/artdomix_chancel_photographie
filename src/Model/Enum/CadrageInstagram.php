<?php
declare(strict_types=1);

namespace App\Model\Enum;

use Cake\Database\Type\EnumLabelInterface;

/**
 * Manière d'amener une photo dans les proportions qu'accepte Instagram.
 *
 * Instagram refuse une image plus haute que 4:5 ou plus large que 1,91:1. Une
 * photo hors de ces bornes doit donc être soit complétée de marges, soit
 * recadrée : c'est un choix de photographe, pas une décision technique.
 */
enum CadrageInstagram: string implements EnumLabelInterface
{
    case Marges = 'marges';
    case Recadrage = 'recadrage';

    /**
     * @return string
     */
    public function label(): string
    {
        return match ($this) {
            self::Marges => __('Photo entière, avec des marges si besoin'),
            self::Recadrage => __('Recadrer au centre pour remplir le cadre'),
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
