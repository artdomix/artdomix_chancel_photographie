<?php
declare(strict_types=1);

namespace App\Service\Seance;

use App\Model\Entity\Shooting;
use App\Model\Entity\ShootingDate;
use Cake\I18n\Date;
use Cake\I18n\DateTime;
use Cake\I18n\Time;
use Cake\ORM\Locator\LocatorAwareTrait;

/**
 * Dates d'une séance : proposées par le photographe, choisies par le modèle.
 */
class Planification
{
    use LocatorAwareTrait;

    /**
     * Au-delà, choisir devient plus long que de se téléphoner.
     */
    public const MAX_DATES = 3;

    /**
     * Remplace les dates proposées. Une réponse antérieure ne vaut plus.
     *
     * @param \App\Model\Entity\Shooting $seance Séance.
     * @param list<\Cake\I18n\DateTime> $debuts Dates proposées.
     * @return void
     */
    public function proposer(Shooting $seance, array $debuts): void
    {
        $dates = $this->fetchTable('ShootingDates');
        $dates->getConnection()->transactional(function () use ($dates, $seance, $debuts): bool {
            $dates->deleteAll(['shooting_id' => $seance->id]);
            $uniques = [];

            foreach ($debuts as $debut) {
                $uniques[$debut->format('Y-m-d H:i')] = $debut;
            }

            foreach (array_slice($uniques, 0, self::MAX_DATES) as $debut) {
                $dates->saveOrFail($dates->newEntity(['shooting_id' => $seance->id, 'debut' => $debut]));
            }

            $this->repondre($seance, null, null, null);

            return true;
        });
    }

    /**
     * Le modèle retient une date : elle devient celle de la séance.
     *
     * @param \App\Model\Entity\Shooting $seance Séance.
     * @param \App\Model\Entity\ShootingDate $date Date retenue.
     * @return void
     */
    public function choisir(Shooting $seance, ShootingDate $date): void
    {
        $dates = $this->fetchTable('ShootingDates');
        $dates->getConnection()->transactional(function () use ($dates, $seance, $date): bool {
            $seance->date_shooting = new Date($date->debut->format('Y-m-d'));
            $seance->heure_rdv = new Time($date->debut->format('H:i:s'));
            $this->repondre($seance, DateTime::now(), null, null);
            $dates->deleteAll(['shooting_id' => $seance->id]);

            return true;
        });
    }

    /**
     * Le modèle confirme la date fixée par le photographe.
     *
     * @param \App\Model\Entity\Shooting $seance Séance.
     * @return void
     */
    public function confirmer(Shooting $seance): void
    {
        $this->repondre($seance, DateTime::now(), null, null);
    }

    /**
     * Aucune date ne convient, ou un empêchement survient. La date fixée reste
     * affichée : c'est au photographe de la changer.
     *
     * @param \App\Model\Entity\Shooting $seance Séance.
     * @param string $message Ce que le modèle propose à la place.
     * @return void
     */
    public function decliner(Shooting $seance, string $message): void
    {
        $this->repondre($seance, null, DateTime::now(), mb_substr(trim($message), 0, 500) ?: null);
        $this->fetchTable('ShootingDates')->deleteAll(['shooting_id' => $seance->id]);
    }

    /**
     * @param \App\Model\Entity\Shooting $seance Séance.
     * @param \Cake\I18n\DateTime|null $confirmee Date de confirmation.
     * @param \Cake\I18n\DateTime|null $declinee Date du refus.
     * @param string|null $message Message du modèle.
     * @return void
     */
    protected function repondre(Shooting $seance, ?DateTime $confirmee, ?DateTime $declinee, ?string $message): void
    {
        $seance->confirmee_le = $confirmee;
        $seance->dates_declinees_le = $declinee;
        $seance->reponse_modele = $message;
        // Même si la valeur est inchangée : la table remettrait sinon la
        // confirmation à zéro en voyant la date bouger.
        $seance->setDirty('confirmee_le', true);
        $this->fetchTable('Shootings')->saveOrFail($seance, ['associated' => []]);
    }
}
