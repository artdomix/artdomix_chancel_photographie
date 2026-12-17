<?php
declare(strict_types=1);

namespace App\Model\Enum;

use Cake\Database\Type\EnumLabelInterface;

/**
 * Thème d'animation d'un moodboard.
 *
 * La valeur est aussi le nom du module JavaScript chargé côté navigateur :
 * ajouter un cas ici sans créer le module correspondant ferait retomber le
 * rendu sur le thème par défaut, sans erreur visible. Les deux vont de pair.
 */
enum ThemeMoodboard: string implements EnumLabelInterface
{
    case MosaiqueFlip = 'mosaique-flip';
    case MurParallaxe = 'mur-parallaxe';
    case CarrouselPinne = 'carrousel-pinne';
    case GrilleCinetique = 'grille-cinetique';
    // Les quatre suivants reprennent des présentations de portfolio du thème Ohio.
    case DiaporamaPleinEcran = 'diaporama-plein-ecran';
    case EcranPartage = 'ecran-partage';
    case CartesRelief = 'cartes-relief';
    case BandeauxDefilants = 'bandeaux-defilants';

    /**
     * @return string
     */
    public function label(): string
    {
        return match ($this) {
            self::MosaiqueFlip => __('Mosaïque animée'),
            self::MurParallaxe => __('Mur en parallaxe'),
            self::CarrouselPinne => __('Carrousel épinglé'),
            self::GrilleCinetique => __('Grille cinétique'),
            self::DiaporamaPleinEcran => __('Diaporama plein écran'),
            self::EcranPartage => __('Écran partagé'),
            self::CartesRelief => __('Cartes en relief'),
            self::BandeauxDefilants => __('Bandeaux défilants'),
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
            self::MosaiqueFlip => __('Les vignettes se déploient depuis le centre.'),
            self::MurParallaxe => __('Trois colonnes défilent à des vitesses différentes.'),
            self::CarrouselPinne => __('Défilement horizontal, section épinglée (bureau uniquement).'),
            self::GrilleCinetique => __('Révélation par masque et réaction au pointeur.'),
            self::DiaporamaPleinEcran => __(
                'Une photo par écran, chacune glisse sur la précédente. Idéal pour une sélection courte.',
            ),
            self::EcranPartage => __('Les photos défilent à droite, leur numéro et leur note restent fixes à gauche.'),
            self::CartesRelief => __('Les photos basculent en place puis s\'inclinent sous la souris.'),
            self::BandeauxDefilants => __(
                'Des bandeaux de photos défilent en boucle, plus vite quand on fait défiler la page.',
            ),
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
