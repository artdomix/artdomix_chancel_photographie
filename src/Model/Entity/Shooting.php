<?php
declare(strict_types=1);

namespace App\Model\Entity;

use App\Model\Enum\EtapeGalerie;
use App\Model\Enum\EtapeSeance;
use App\Model\Enum\VisibiliteAlbum;
use Cake\I18n\Date;
use Cake\ORM\Entity;

/**
 * Shooting Entity
 *
 * @property int $id
 * @property string $titre
 * @property string $slug
 * @property string|null $description
 * @property int|null $modele_id
 * @property int|null $photo_id
 * @property \Cake\I18n\Date|null $date_shooting
 * @property string|null $lieu
 * @property \Cake\I18n\Time|null $heure_rdv
 * @property string|null $adresse_rdv
 * @property \Cake\I18n\DateTime|null $confirmee_le
 * @property \Cake\I18n\DateTime|null $dates_declinees_le
 * @property string|null $reponse_modele
 * @property \Cake\I18n\Date|null $rappel_j7
 * @property \Cake\I18n\Date|null $rappel_j1
 * @property \App\Model\Enum\EtapeSeance $etape
 * @property string|null $tenue
 * @property string|null $maquillage
 * @property string|null $consignes
 * @property int|null $moodboard_id
 * @property bool $actif
 * @property \Cake\I18n\DateTime $created
 * @property \Cake\I18n\DateTime|null $modified
 *
 * @property \App\Model\Entity\Modele $modele
 * @property \App\Model\Entity\Photo $photo
 * @property \App\Model\Entity\Album[] $albums
 * @property \App\Model\Entity\Moodboard|null $moodboard
 * @property \App\Model\Entity\ShootingTache[] $shooting_taches
 * @property \App\Model\Entity\ShootingDate[] $shooting_dates
 * @property \App\Model\Entity\Galerie[] $galeries
 */
class Shooting extends Entity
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
        'titre' => true,
        'slug' => true,
        'description' => true,
        'modele_id' => true,
        'photo_id' => true,
        'date_shooting' => true,
        'lieu' => true,
        'heure_rdv' => true,
        'adresse_rdv' => true,
        'tenue' => true,
        'maquillage' => true,
        'consignes' => true,
        'moodboard_id' => true,
        'actif' => true,
        'created' => true,
        'modified' => true,
        'modele' => true,
        'photo' => true,
        'albums' => true,
    ];

    /**
     * La séance est-elle encore à venir ? Le jour même compte : c'est là que la
     * fiche de préparation sert le plus.
     *
     * @return bool
     */
    public function estAVenir(): bool
    {
        return $this->date_shooting !== null && $this->date_shooting->greaterThanOrEquals(Date::today());
    }

    /**
     * Où en est la séance, de la situation la plus avancée à la moins avancée.
     *
     * Les albums, les galeries et les dates proposées doivent être chargés : sans
     * eux, la séance paraîtrait moins avancée qu'elle ne l'est.
     *
     * @return \App\Model\Enum\EtapeSeance
     */
    protected function _getEtape(): EtapeSeance
    {
        foreach ($this->albums ?? [] as $album) {
            if ($album->actif && $album->visibilite === VisibiliteAlbum::Public) {
                return EtapeSeance::Diffusee;
            }
        }

        $epreuves = null;

        foreach ($this->galeries ?? [] as $galerie) {
            if (!$galerie->actif) {
                continue;
            }

            if ($galerie->etape !== EtapeGalerie::Epreuves) {
                return EtapeSeance::Livree;
            }

            $epreuves = $galerie;
        }

        if ($epreuves !== null) {
            return $epreuves->selectionFigee() ? EtapeSeance::Retouche : EtapeSeance::AChoisir;
        }

        return match (true) {
            $this->date_shooting !== null && !$this->estAVenir() => EtapeSeance::Realisee,
            $this->confirmee_le !== null => EtapeSeance::Confirmee,
            $this->dates_declinees_le !== null => EtapeSeance::Declinee,
            ($this->shooting_dates ?? []) !== [] => EtapeSeance::Proposee,
            $this->date_shooting !== null => EtapeSeance::AConfirmer,
            default => EtapeSeance::APlanifier,
        };
    }
}
