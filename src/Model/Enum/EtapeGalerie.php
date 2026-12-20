<?php
declare(strict_types=1);

namespace App\Model\Enum;

use Cake\Database\Type\EnumLabelInterface;

/**
 * Ce que le client vient faire dans une galerie.
 *
 * `Libre` est le fonctionnement d'origine : on choisit et on télécharge au même
 * endroit, sans étape.
 */
enum EtapeGalerie: string implements EnumLabelInterface
{
    case Libre = 'libre';
    case Epreuves = 'epreuves';
    case Finales = 'finales';

    /**
     * @return string
     */
    public function label(): string
    {
        return match ($this) {
            self::Libre => __('Libre : choisir et télécharger'),
            self::Epreuves => __('Épreuves : choisir ses photos, sans téléchargement'),
            self::Finales => __('Photos finales : tout télécharger'),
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
