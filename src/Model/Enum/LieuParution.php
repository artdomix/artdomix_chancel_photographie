<?php
declare(strict_types=1);

namespace App\Model\Enum;

use Cake\Database\Type\EnumLabelInterface;

/**
 * Endroits où une photo peut paraître, et dont un modèle peut demander le retrait.
 */
enum LieuParution: string implements EnumLabelInterface
{
    case Album = 'album';
    case Article = 'article';
    case Instagram = 'instagram';

    /**
     * @return string
     */
    public function label(): string
    {
        return match ($this) {
            self::Album => __('Album'),
            self::Article => __('Article'),
            self::Instagram => __('Instagram'),
        };
    }
}
