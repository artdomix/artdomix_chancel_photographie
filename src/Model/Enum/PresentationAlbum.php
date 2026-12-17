<?php
declare(strict_types=1);

namespace App\Model\Enum;

use Cake\Database\Type\EnumLabelInterface;

/**
 * Mise en page des photos d'un album, reprise des grilles de portfolio d'Ohio.
 *
 * Deux familles : les grilles, paginées au défilement et réglables (colonnes,
 * survol, apparition), et les scènes, qui montrent la série d'un seul tenant et
 * reprennent trois thèmes animés des moodboards.
 */
enum PresentationAlbum: string implements EnumLabelInterface
{
    case Maconnerie = 'maconnerie';
    case Grille = 'grille';
    case Metro = 'metro';
    case Justifiee = 'justifiee';
    case Defilement = 'defilement';
    case Diaporama = 'diaporama';
    case EcranPartage = 'ecran-partage';

    /**
     * @return string
     */
    public function label(): string
    {
        return match ($this) {
            self::Maconnerie => __('Mosaïque en colonnes'),
            self::Grille => __('Grille régulière'),
            self::Metro => __('Grille métro'),
            self::Justifiee => __('Rangées justifiées'),
            self::Defilement => __('Défilement horizontal'),
            self::Diaporama => __('Diaporama plein écran'),
            self::EcranPartage => __('Écran partagé'),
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
            self::Maconnerie => __('Colonnes de hauteurs libres, chaque photo entière.'),
            self::Grille => __('Cases identiques, recadrées en 4:5 ; la photo entière s\'ouvre au clic.'),
            self::Metro => __('Cases carrées, une grande toutes les six : un rythme de magazine.'),
            self::Justifiee => __('Rangées de même hauteur qui remplissent la largeur, sans recadrage.'),
            self::Defilement => __('Les photos défilent de côté pendant que la page reste fixe.'),
            self::Diaporama => __('Une photo par écran, la suivante glisse par-dessus.'),
            self::EcranPartage => __('Les photos à droite, leur numéro et leur titre fixes à gauche.'),
        };
    }

    /**
     * Les scènes montrent toute la série d'un coup : leur défilement est
     * piloté par l'animation, il n'y a pas de bas de grille où charger la
     * page suivante.
     *
     * @return bool
     */
    public function estScene(): bool
    {
        return $this->themeScene() !== null;
    }

    /**
     * Thème de moodboard emprunté par une scène, `null` pour une grille.
     *
     * @return string|null
     */
    public function themeScene(): ?string
    {
        return match ($this) {
            self::Defilement => ThemeMoodboard::CarrouselPinne->value,
            self::Diaporama => ThemeMoodboard::DiaporamaPleinEcran->value,
            self::EcranPartage => ThemeMoodboard::EcranPartage->value,
            default => null,
        };
    }
}
