<?php
declare(strict_types=1);

namespace App\Model\Enum;

use Cake\Database\Type\EnumLabelInterface;

/**
 * À quoi sert un moodboard. Le type décide aussi de qui peut le modifier.
 */
enum TypeMoodboard: string implements EnumLabelInterface
{
    case Preparation = 'preparation';
    case Inspiration = 'inspiration';
    case CoupDeCoeur = 'coup-de-coeur';

    /**
     * @return string
     */
    public function label(): string
    {
        return match ($this) {
            self::Preparation => __('Préparation de séance'),
            self::Inspiration => __('Inspiration'),
            self::CoupDeCoeur => __('Coup de cœur'),
        };
    }

    /**
     * @return string
     */
    public function description(): string
    {
        return match ($this) {
            self::Preparation => __('Se compose à plusieurs : les membres assignés peuvent le modifier.'),
            self::Inspiration => __('Planche de référence : les membres assignés la consultent.'),
            self::CoupDeCoeur => __('Photos préférées : les membres assignés les consultent.'),
        };
    }
}
