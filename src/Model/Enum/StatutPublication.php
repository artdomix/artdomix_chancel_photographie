<?php
declare(strict_types=1);

namespace App\Model\Enum;

use Cake\Database\Type\EnumLabelInterface;

/**
 * État d'une publication Instagram.
 *
 * Adossé à la colonne ENUM `instagram_publications.statut`. Le cycle de vie
 * est détaillé dans la migration qui crée la table.
 */
enum StatutPublication: string implements EnumLabelInterface
{
    case Brouillon = 'brouillon';
    case Planifiee = 'planifiee';
    case EnCours = 'en_cours';
    case Publiee = 'publiee';
    case Echec = 'echec';

    /**
     * @return string
     */
    public function label(): string
    {
        return match ($this) {
            self::Brouillon => __('Brouillon'),
            self::Planifiee => __('Planifiée'),
            self::EnCours => __('Publication en cours'),
            self::Publiee => __('Publiée'),
            self::Echec => __('Échec'),
        };
    }

    /**
     * La publication peut-elle encore être modifiée ?
     *
     * Une publication en ligne ne se modifie plus d'ici — Instagram ne permet
     * pas de changer les images d'un média publié — et une publication en cours
     * appartient au processus qui l'a réservée.
     *
     * @return bool
     */
    public function estModifiable(): bool
    {
        return in_array($this, [self::Brouillon, self::Planifiee, self::Echec], true);
    }

    /**
     * Peut-on lancer la publication depuis cet état ?
     *
     * @return bool
     */
    public function estPubliable(): bool
    {
        return in_array($this, [self::Brouillon, self::Planifiee, self::Echec], true);
    }
}
