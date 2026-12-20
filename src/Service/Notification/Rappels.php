<?php
declare(strict_types=1);

namespace App\Service\Notification;

use App\Model\Entity\Galerie;
use App\Model\Entity\Shooting;
use App\Model\Enum\EtapeGalerie;
use Cake\I18n\Date;
use Cake\I18n\DateTime;
use Cake\ORM\Locator\LocatorAwareTrait;

/**
 * Rappels automatiques : séances qui approchent, galeries qui se ferment.
 *
 * Chaque rappel est marqué avant l'envoi. S'il échoue, il est perdu ; dans
 * l'ordre inverse, une panne au mauvais moment l'enverrait à chaque passage.
 */
class Rappels
{
    use LocatorAwareTrait;

    protected const JOURS = 7;

    /**
     * @param bool $simulation Lister sans rien envoyer ni marquer.
     * @return list<string> Rappels envoyés, ou qui le seraient.
     */
    public function envoyer(bool $simulation = false): array
    {
        return [...$this->seances($simulation), ...$this->galeries($simulation)];
    }

    /**
     * @param bool $simulation Sans envoi.
     * @return list<string>
     */
    protected function seances(bool $simulation): array
    {
        $aujourdhui = Date::today();
        $table = $this->fetchTable('Shootings');
        $seances = $table->find()
            ->contain(['Modeles' => ['Users']])
            ->where([
                'Shootings.date_shooting >=' => $aujourdhui,
                'Shootings.date_shooting <=' => $aujourdhui->addDays(self::JOURS),
                // Un modèle qui vient de dire non n'a pas besoin d'un rappel.
                'Shootings.dates_declinees_le IS' => null,
            ])
            ->orderBy(['Shootings.date_shooting' => 'ASC'])
            ->all();
        $envoyes = [];

        foreach ($seances as $seance) {
            /** @var \App\Model\Entity\Shooting $seance */
            $compte = $seance->modele?->user;
            $jours = (int)$aujourdhui->diffInDays($seance->date_shooting);
            $colonne = $jours <= 1 ? 'rappel_j1' : 'rappel_j7';

            if ($compte === null || !$compte->actif || $this->dejaRappelee($seance, $colonne)) {
                continue;
            }

            $message = $this->messageSeance($seance, $jours);
            $envoyes[] = $compte->email . ' : ' . $message;

            if ($simulation) {
                continue;
            }

            $table->updateAll([$colonne => $seance->date_shooting], ['id' => $seance->id]);
            (new Notifieur())->signaler($compte, $message, '/membre/seances/voir/' . $seance->id);
        }

        return $envoyes;
    }

    /**
     * @param \App\Model\Entity\Shooting $seance Séance.
     * @param string $colonne Rappel visé.
     * @return bool
     */
    protected function dejaRappelee(Shooting $seance, string $colonne): bool
    {
        return $seance->get($colonne)?->format('Y-m-d') === $seance->date_shooting->format('Y-m-d');
    }

    /**
     * @param \App\Model\Entity\Shooting $seance Séance.
     * @param int $jours Jours restants.
     * @return string
     */
    protected function messageSeance(Shooting $seance, int $jours): string
    {
        $quand = match ($jours) {
            0 => __('aujourd\'hui'),
            1 => __('demain'),
            default => __('dans {0} jours, le {1}', $jours, $seance->date_shooting->format('d/m/Y')),
        };
        $heure = $seance->heure_rdv === null ? '' : __(' à {0}', $seance->heure_rdv->format('H:i'));

        return __('Votre séance « {0} » a lieu {1}{2}.', mb_substr($seance->titre, 0, 100), $quand, $heure)
            . ($seance->confirmee_le === null ? ' ' . __('Merci de confirmer votre présence.') : '');
    }

    /**
     * @param bool $simulation Sans envoi.
     * @return list<string>
     */
    protected function galeries(bool $simulation): array
    {
        $maintenant = DateTime::now();
        $table = $this->fetchTable('Galeries');
        $galeries = $table->find()
            ->contain(['Clients'])
            ->where([
                'Galeries.actif' => true,
                'Galeries.expires_at >' => $maintenant,
                'Galeries.expires_at <=' => $maintenant->addDays(self::JOURS),
            ])
            ->orderBy(['Galeries.expires_at' => 'ASC'])
            ->all();
        $envoyes = [];

        foreach ($galeries as $galerie) {
            /** @var \App\Model\Entity\Galerie $galerie */
            $client = $galerie->client;
            $echeance = $galerie->expires_at->format('Y-m-d H:i:s');

            if (
                $client === null || !$client->actif
                || $galerie->rappel_expiration?->format('Y-m-d H:i:s') === $echeance
            ) {
                continue;
            }

            $message = $this->messageGalerie($galerie);
            $envoyes[] = $client->email . ' : ' . $message;

            if ($simulation) {
                continue;
            }

            $table->updateAll(['rappel_expiration' => $galerie->expires_at], ['id' => $galerie->id]);
            (new Notifieur())->signaler($client, $message, '/membre/galeries/voir/' . $galerie->id);
        }

        return $envoyes;
    }

    /**
     * @param \App\Model\Entity\Galerie $galerie Galerie.
     * @return string
     */
    protected function messageGalerie(Galerie $galerie): string
    {
        $suite = match (true) {
            $galerie->telechargeable() => ' ' . __('Pensez à télécharger vos photos.'),
            $galerie->etape === EtapeGalerie::Epreuves && $galerie->choixOuvert() =>
                ' ' . __('Pensez à valider votre sélection.'),
            default => '',
        };

        return __(
            'La galerie « {0} » se ferme le {1}.',
            mb_substr($galerie->nom, 0, 100),
            $galerie->expires_at->format('d/m/Y'),
        ) . $suite;
    }
}
