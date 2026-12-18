<?php
declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

/**
 * Modele Entity
 *
 * @property int $id
 * @property string $nom
 * @property string $slug
 * @property string|null $description
 * @property int|null $photo_id
 * @property string|null $instagram
 * @property string|null $site
 * @property bool $actif
 * @property int|null $user_id
 * @property bool $page_publique
 * @property string|null $proposition_description
 * @property string|null $proposition_instagram
 * @property string|null $proposition_site
 * @property \Cake\I18n\DateTime|null $proposition_le
 * @property \Cake\I18n\DateTime $created
 * @property \Cake\I18n\DateTime|null $modified
 *
 * @property \App\Model\Entity\Photo $photo
 * @property \App\Model\Entity\Shooting[] $shootings
 * @property \App\Model\Entity\User|null $user
 */
class Modele extends Entity
{
    /**
     * Fields that can be mass assigned using newEntity() or patchEntity().
     *
     * Note that when '*' is set to true, this allows all unspecified fields to
     * be mass assigned. For security purposes, it is advised to set '*' to false
     * (or remove it), and explicitly make individual fields accessible as needed.
     *
     * @var array<string, bool>
     */
    protected array $_accessible = [
        'nom' => true,
        'slug' => true,
        'description' => true,
        'photo_id' => true,
        'instagram' => true,
        'site' => true,
        'actif' => true,
        'user_id' => true,
        'page_publique' => true,
        'created' => true,
        'modified' => true,
        'photo' => true,
        'shootings' => true,
    ];

    /**
     * Champs que le modèle peut proposer de modifier.
     *
     * @var list<string>
     */
    public const CHAMPS_PROPOSABLES = ['description', 'instagram', 'site'];

    /**
     * Le modèle a-t-il demandé des changements encore à valider ?
     *
     * @return bool
     */
    public function aUneProposition(): bool
    {
        return $this->proposition_le !== null;
    }

    /**
     * Adresse du profil Instagram, que le champ contienne un nom (`@studio`,
     * `studio`) ou une adresse complète.
     *
     * Rien n'est rendu si la saisie ne ressemble à aucun des deux : un lien
     * fabriqué à partir d'une valeur quelconque mènerait n'importe où.
     *
     * @return string|null
     */
    public function lienInstagram(): ?string
    {
        $saisie = trim((string)$this->instagram);

        if ($saisie === '') {
            return null;
        }

        if (preg_match('#^https?://(www\.)?instagram\.com/[A-Za-z0-9._]{1,30}/?$#i', $saisie)) {
            return $saisie;
        }

        $nom = ltrim($saisie, '@');

        return preg_match('/^[A-Za-z0-9._]{1,30}$/', $nom) ? 'https://www.instagram.com/' . $nom . '/' : null;
    }

    /**
     * Site personnel, seulement s'il s'agit d'une adresse web.
     *
     * @return string|null
     */
    public function lienSite(): ?string
    {
        $site = trim((string)$this->site);

        return $site !== '' && filter_var($site, FILTER_VALIDATE_URL) && preg_match('#^https?://#i', $site)
            ? $site
            : null;
    }
}
