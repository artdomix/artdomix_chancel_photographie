<?php
declare(strict_types=1);

namespace App\Model\Entity;

use App\Model\Enum\EtapeGalerie;
use Cake\ORM\Entity;

/**
 * Galerie Entity
 *
 * @property int $id
 * @property string $nom
 * @property string $slug
 * @property string|null $description
 * @property int|null $client_id
 * @property int|null $shooting_id
 * @property \App\Model\Enum\EtapeGalerie $etape
 * @property int|null $epreuves_id
 * @property \Cake\I18n\DateTime|null $selection_validee_le
 * @property bool $telechargement_hd
 * @property \Cake\I18n\DateTime|null $rappel_expiration
 * @property string $share_token
 * @property string|null $password_hash
 * @property \Cake\I18n\DateTime|null $expires_at
 * @property bool $telechargement_actif
 * @property int $quota_favoris
 * @property \Cake\I18n\Date|null $date_livraison
 * @property bool $actif
 * @property \Cake\I18n\DateTime $created
 * @property \Cake\I18n\DateTime|null $modified
 *
 * @property \App\Model\Entity\Client $client
 * @property \App\Model\Entity\Shooting|null $shooting
 * @property \App\Model\Entity\GalerieCommentaire[] $galerie_commentaires
 * @property \App\Model\Entity\GalerieFavori[] $galerie_favoris
 * @property \App\Model\Entity\Photo[] $photos
 */
class Galerie extends Entity
{
    use PartageableTrait;

    /**
     * @var list<string>
     */
    protected array $_hidden = ['password_hash'];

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
        'client_id' => true,
        'shooting_id' => true,
        'etape' => true,
        'share_token' => true,
        // Champ virtuel du formulaire, qui alimente `password_hash` via
        // PartageableTrait. Sans cette ligne, patchEntity() écarte
        // silencieusement la saisie et la livraison reste sans protection.
        'password' => true,
        'password_hash' => false,
        'expires_at' => true,
        'telechargement_actif' => true,
        'telechargement_hd' => true,
        'quota_favoris' => true,
        'date_livraison' => true,
        'actif' => true,
        'created' => true,
        'modified' => true,
        'client' => true,
        'galerie_commentaires' => true,
        'galerie_favoris' => true,
        'photos' => true,
    ];

    /**
     * Le client a-t-il validé sa sélection ?
     *
     * @return bool
     */
    public function selectionFigee(): bool
    {
        return $this->selection_validee_le !== null;
    }

    /**
     * Peut-on encore retenir ou retirer une photo ?
     *
     * @return bool
     */
    public function choixOuvert(): bool
    {
        return !$this->selectionFigee() && $this->etape !== EtapeGalerie::Finales;
    }

    /**
     * Des épreuves ne se téléchargent jamais, même si la case est restée cochée.
     *
     * @return bool
     */
    public function telechargeable(): bool
    {
        return $this->telechargement_actif && $this->etape !== EtapeGalerie::Epreuves;
    }
}
