<?php
declare(strict_types=1);

namespace App\Model\Enum;

use Cake\Database\Type\EnumLabelInterface;

/**
 * Suite donnée à une candidature.
 */
enum StatutCandidature: string implements EnumLabelInterface
{
    case Nouvelle = 'nouvelle';
    case Acceptee = 'acceptee';
    case Refusee = 'refusee';

    /**
     * @return string
     */
    public function label(): string
    {
        return match ($this) {
            self::Nouvelle => __('À étudier'),
            self::Acceptee => __('Acceptée'),
            self::Refusee => __('Refusée'),
        };
    }
}
