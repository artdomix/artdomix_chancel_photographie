<?php
declare(strict_types=1);

namespace App\Model\Enum;

use Cake\Database\Type\EnumLabelInterface;

/**
 * Présentation des sous-albums d'un album, reprise des listes de projets du
 * thème Ohio. Sans objet pour un album qui n'en a pas.
 */
enum PresentationSeries: string implements EnumLabelInterface
{
    case Cartes = 'cartes';
    case Grille = 'grille';
    case Superposee = 'superposee';
    case Liste = 'liste';
    case Alternee = 'alternee';
    case Carrousel = 'carrousel';
    case PleinEcran = 'plein-ecran';

    /**
     * @return string
     */
    public function label(): string
    {
        return match ($this) {
            self::Cartes => __('Cartes décalées'),
            self::Grille => __('Grille alignée'),
            self::Superposee => __('Titres sur l\'image'),
            self::Liste => __('Liste interactive'),
            self::Alternee => __('Rangées alternées'),
            self::Carrousel => __('Carrousel'),
            self::PleinEcran => __('Plein écran'),
        };
    }

    /**
     * Description affichée à l'admin au moment du choix.
     *
     * @return string
     */
    public function description(): string
    {
        return match ($this) {
            self::Cartes => __('Deux colonnes de grandes cartes, une sur deux plus bas.'),
            self::Grille => __('Trois colonnes régulières, le titre sous chaque image.'),
            self::Superposee => __('Images serrées, la première en grand, le titre posé dessus.'),
            self::Liste => __('Les noms en très grand ; la couverture apparaît au survol.'),
            self::Alternee => __('Une série par rangée, l\'image à gauche puis à droite.'),
            self::Carrousel => __('Les séries défilent de côté, au doigt ou avec les flèches.'),
            self::PleinEcran => __('Une série par écran, la suivante glisse par-dessus.'),
        };
    }
}
