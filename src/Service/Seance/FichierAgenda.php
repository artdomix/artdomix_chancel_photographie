<?php
declare(strict_types=1);

namespace App\Service\Seance;

use App\Model\Entity\Shooting;
use Cake\I18n\DateTime;

/**
 * Séance au format iCalendar, pour l'agenda du téléphone.
 */
class FichierAgenda
{
    /**
     * L'heure est écrite sans fuseau : « 14:30 » reste 14:30 à l'endroit du
     * rendez-vous, quel que soit le réglage du téléphone.
     *
     * @param \App\Model\Entity\Shooting $seance Séance dont la date est fixée.
     * @param string $lien Adresse de la fiche dans l'espace membre.
     * @return string
     */
    public function contenu(Shooting $seance, string $lien): string
    {
        $jour = $seance->date_shooting->format('Ymd');
        $lignes = [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//Chancel Photographie//Seances//FR',
            'BEGIN:VEVENT',
            'UID:seance-' . $seance->id . '@' . (parse_url($lien, PHP_URL_HOST) ?: 'chancel'),
            'DTSTAMP:' . DateTime::now('UTC')->format('Ymd\THis\Z'),
            $seance->heure_rdv === null
                ? 'DTSTART;VALUE=DATE:' . $jour
                : 'DTSTART:' . $jour . 'T' . $seance->heure_rdv->format('His'),
            'SUMMARY:' . $this->echapper($seance->titre),
            'DESCRIPTION:' . $this->echapper($lien),
        ];
        $adresse = (string)($seance->adresse_rdv ?: $seance->lieu);

        if ($adresse !== '') {
            $lignes[] = 'LOCATION:' . $this->echapper($adresse);
        }

        array_push($lignes, 'END:VEVENT', 'END:VCALENDAR');

        return implode("\r\n", array_map($this->plier(...), $lignes)) . "\r\n";
    }

    /**
     * @param string $texte Valeur brute.
     * @return string
     */
    protected function echapper(string $texte): string
    {
        $texte = str_replace(["\r\n", "\r"], "\n", $texte);

        return str_replace(['\\', ';', ',', "\n"], ['\\\\', '\\;', '\\,', '\\n'], $texte);
    }

    /**
     * Le format limite les lignes à 75 octets ; la suite commence par une espace.
     *
     * @param string $ligne Ligne complète.
     * @return string
     */
    protected function plier(string $ligne): string
    {
        $morceaux = [];

        $reste = strlen($ligne);

        while ($reste > 73) {
            // `mb_strcut` ne coupe pas au milieu d'une lettre accentuée.
            $morceau = mb_strcut($ligne, 0, 73, 'UTF-8');
            $morceaux[] = $morceau;
            $ligne = substr($ligne, strlen($morceau));
            $reste = strlen($ligne);
        }

        return implode("\r\n ", [...$morceaux, $ligne]);
    }
}
