<?php
declare(strict_types=1);

namespace App\Model\Enum;

use Cake\Database\Type\EnumLabelInterface;

/**
 * Suite donnée à une demande de retrait.
 */
enum StatutRetrait: string implements EnumLabelInterface
{
    case EnAttente = 'en_attente';
    case Traitee = 'traitee';
    case Refusee = 'refusee';

    /**
     * @return string
     */
    public function label(): string
    {
        return match ($this) {
            self::EnAttente => __('En attente'),
            self::Traitee => __('Photo retirée'),
            self::Refusee => __('Refusée'),
        };
    }
}
