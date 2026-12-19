<?php
declare(strict_types=1);

namespace App\Model\Enum;

use Cake\Database\Type\EnumLabelInterface;

/**
 * Réseau social d'un post associé à un moodboard.
 */
enum Reseau: string implements EnumLabelInterface
{
    case Instagram = 'instagram';
    case Facebook = 'facebook';
    case Tiktok = 'tiktok';

    /**
     * @return string
     */
    public function label(): string
    {
        return match ($this) {
            self::Instagram => 'Instagram',
            self::Facebook => 'Facebook',
            self::Tiktok => 'TikTok',
        };
    }
}
