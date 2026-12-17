<?php
declare(strict_types=1);

namespace App\Model\Enum;

use Cake\Database\Type\EnumLabelInterface;

/**
 * Ouverture d'une page d'album : la façon dont la série se présente avant ses
 * photos. Reprend les mises en page de projet du thème Ohio.
 *
 * Toutes supposent une photo de couverture, sauf `Sobre` ; sans couverture,
 * la page retombe sur l'ouverture sobre plutôt que d'afficher un cadre vide.
 */
enum EnteteAlbum: string implements EnumLabelInterface
{
    case Couverture = 'couverture';
    case PleinEcran = 'plein-ecran';
    case Partage = 'partage';
    case Sobre = 'sobre';

    /**
     * @return string
     */
    public function label(): string
    {
        return match ($this) {
            self::Couverture => __('Couverture encadrée'),
            self::PleinEcran => __('Couverture plein écran'),
            self::Partage => __('Écran partagé'),
            self::Sobre => __('Sobre, sans image'),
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
            self::Couverture => __('Le titre, puis la couverture en grand dans la largeur du site.'),
            self::PleinEcran => __('La couverture occupe tout l\'écran, le titre posé dessus.'),
            self::Partage => __('La couverture reste fixe d\'un côté, le titre et le propos de l\'autre.'),
            self::Sobre => __('Le titre et le propos seuls : les photos parlent ensuite.'),
        };
    }
}
