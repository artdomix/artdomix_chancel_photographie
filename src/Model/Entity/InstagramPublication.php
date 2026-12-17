<?php
declare(strict_types=1);

namespace App\Model\Entity;

use App\Model\Enum\CadrageInstagram;
use App\Model\Enum\StatutPublication;
use Cake\ORM\Entity;

/**
 * Publication Instagram : une image ou un carrousel, et sa légende.
 *
 * @property int $id
 * @property string|null $legende
 * @property \App\Model\Enum\StatutPublication $statut
 * @property \App\Model\Enum\CadrageInstagram $cadrage
 * @property \Cake\I18n\DateTime|null $planifiee_le
 * @property \Cake\I18n\DateTime|null $publiee_le
 * @property string|null $conteneur_id
 * @property string|null $media_id
 * @property string|null $permalien
 * @property int $tentatives
 * @property string|null $erreur
 * @property int|null $user_id
 * @property \Cake\I18n\DateTime $created
 * @property \Cake\I18n\DateTime|null $modified
 *
 * @property array<\App\Model\Entity\Photo> $photos
 * @property \App\Model\Entity\User|null $user
 */
class InstagramPublication extends Entity
{
    /**
     * Seuls les champs saisis dans le formulaire sont assignables en masse. Le
     * statut, les identifiants Instagram et le compte rendu d'erreur sont posés
     * par le code : un champ homonyme glissé dans une requête ne doit pas pouvoir
     * marquer une publication comme publiée.
     *
     * @var array<string, bool>
     */
    protected array $_accessible = [
        'legende' => true,
        'cadrage' => true,
        'planifiee_le' => true,
    ];

    /**
     * Libellé court pour les listes : le titre de la première photo, ou le début
     * de la légende.
     *
     * @return string
     */
    public function intitule(): string
    {
        $premiere = $this->photos[0] ?? null;

        if ($premiere !== null && $premiere->titre) {
            $suite = count($this->photos) > 1 ? ' ' . __('+ {0}', count($this->photos) - 1) : '';

            return $premiere->titre . $suite;
        }

        $legende = trim((string)$this->legende);

        if ($legende !== '') {
            return mb_strimwidth($legende, 0, 60, '…');
        }

        return __('Publication n° {0}', $this->id);
    }

    /**
     * @return bool
     */
    public function estCarrousel(): bool
    {
        return count($this->photos ?? []) > 1;
    }

    /**
     * Statut typé, même sur une entité neuve qui n'est pas encore passée par
     * la base.
     *
     * @return \App\Model\Enum\StatutPublication
     */
    public function statutCourant(): StatutPublication
    {
        $statut = $this->statut ?? StatutPublication::Brouillon;

        return $statut instanceof StatutPublication ? $statut : StatutPublication::from((string)$statut);
    }

    /**
     * @return \App\Model\Enum\CadrageInstagram
     */
    public function cadrageCourant(): CadrageInstagram
    {
        $cadrage = $this->cadrage ?? CadrageInstagram::Marges;

        return $cadrage instanceof CadrageInstagram ? $cadrage : CadrageInstagram::from((string)$cadrage);
    }
}
