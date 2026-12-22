<?php
declare(strict_types=1);

namespace App\Model\Enum;

use Cake\Database\Type\EnumLabelInterface;

/**
 * Disposition de l'en-tête du site public, reprise des huit en-têtes d'Ohio.
 *
 * Sur mobile, toutes reviennent au logo et au bouton « Menu » : c'est le menu
 * plein écran qui porte les rubriques. Les deux en-têtes latéraux ne prennent
 * effet qu'à partir des grands écrans.
 */
enum StyleEntete: string implements EnumLabelInterface
{
    case Classique = 'classique';
    case RubriquesADroite = 'rubriques-droite';
    case LogoAuCentre = 'logo-centre';
    case DeuxEtages = 'deux-etages';
    case RubriquesAGauche = 'rubriques-gauche';
    case Lateral = 'lateral';
    case BandeLaterale = 'bande-laterale';
    case Minimal = 'minimal';

    /**
     * @return string
     */
    public function label(): string
    {
        return match ($this) {
            self::Classique => __('Classique'),
            self::RubriquesADroite => __('Rubriques à droite'),
            self::LogoAuCentre => __('Logo au centre'),
            self::DeuxEtages => __('Deux étages'),
            self::RubriquesAGauche => __('Rubriques à gauche'),
            self::Lateral => __('Barre latérale'),
            self::BandeLaterale => __('Bande latérale étroite'),
            self::Minimal => __('Minimal'),
        };
    }

    /**
     * @return string
     */
    public function description(): string
    {
        return match ($this) {
            self::Classique => __('Logo à gauche, rubriques au centre, outils à droite.'),
            self::RubriquesADroite => __('Logo à gauche ; rubriques et outils groupés à droite.'),
            self::LogoAuCentre => __('Rubriques à gauche, logo au centre, outils à droite.'),
            self::DeuxEtages => __('Logo centré en haut, rubriques centrées en dessous.'),
            self::RubriquesAGauche => __('Logo suivi des rubriques à gauche, outils à droite.'),
            self::Lateral => __('Colonne fixe à gauche : logo, rubriques l\'une sous l\'autre, outils en bas.'),
            self::BandeLaterale => __('Bande étroite à gauche : logo vertical et bouton Menu.'),
            self::Minimal => __('Le logo et le bouton Menu, rien d\'autre.'),
        };
    }

    /**
     * Les en-têtes latéraux ne se masquent pas au défilement et décalent le
     * contenu au lieu de le surplomber.
     *
     * @return bool
     */
    public function estLateral(): bool
    {
        return $this === self::Lateral || $this === self::BandeLaterale;
    }
}
