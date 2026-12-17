<?php
declare(strict_types=1);

namespace App\Model\Enum;

use Cake\Database\Type\EnumLabelInterface;

/**
 * Animation d'apparition des photos d'une grille, reprise des effets d'entrée
 * d'Ohio. Les valeurs sont lues telles quelles par `chancel.js`.
 */
enum ApparitionPhoto: string implements EnumLabelInterface
{
    case FonduHaut = 'fondu-haut';
    case FonduGauche = 'fondu-gauche';
    case FonduDroite = 'fondu-droite';
    case Glissement = 'glissement';
    case Bascule = 'bascule';
    case Zoom = 'zoom';
    case Aucune = 'aucune';

    /**
     * @return string
     */
    public function label(): string
    {
        return match ($this) {
            self::FonduHaut => __('Fondu en montant'),
            self::FonduGauche => __('Fondu depuis la gauche'),
            self::FonduDroite => __('Fondu depuis la droite'),
            self::Glissement => __('Rideau qui s\'ouvre'),
            self::Bascule => __('Bascule'),
            self::Zoom => __('Zoom avant'),
            self::Aucune => __('Aucune'),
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
