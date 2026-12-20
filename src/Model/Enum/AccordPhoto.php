<?php
declare(strict_types=1);

namespace App\Model\Enum;

use Cake\Database\Type\EnumLabelInterface;

/**
 * Choix du modèle pour une photo. Sans choix, il n'y a pas de ligne en base.
 */
enum AccordPhoto: string implements EnumLabelInterface
{
    case Accepte = 'accepte';
    case Refuse = 'refuse';

    /**
     * @return string
     */
    public function label(): string
    {
        return match ($this) {
            self::Accepte => __('Acceptée'),
            self::Refuse => __('Refusée'),
        };
    }
}
