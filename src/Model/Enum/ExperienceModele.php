<?php
declare(strict_types=1);

namespace App\Model\Enum;

use Cake\Database\Type\EnumLabelInterface;

/**
 * Expérience déclarée par un candidat modèle.
 */
enum ExperienceModele: string implements EnumLabelInterface
{
    case Debutant = 'debutant';
    case QuelquesSeances = 'quelques-seances';
    case Confirme = 'confirme';

    /**
     * @return string
     */
    public function label(): string
    {
        return match ($this) {
            self::Debutant => __('Aucune, ce serait ma première séance'),
            self::QuelquesSeances => __('Quelques séances'),
            self::Confirme => __('Je pose régulièrement'),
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
