<?php
declare(strict_types=1);

namespace App\Controller\Admin;

use App\Model\Enum\StatutPublication;
use App\Service\Instagram\ConfigurationInstagram;

/**
 * Tableau de bord de l'administration.
 */
class TableauController extends AppController
{
    /**
     * @return void
     */
    public function index(): void
    {
        $photos = $this->fetchTable('Photos');
        $messages = $this->fetchTable('Messages');
        $instagram = $this->fetchTable('InstagramPublications');

        $this->set([
            'nbPhotos' => $photos->find()->count(),
            'nbAlbums' => $this->fetchTable('Albums')->find()->count(),
            'nbMoodboards' => $this->fetchTable('Moodboards')->find()->count(),
            'nbMessagesNonLus' => $messages->find()->where(['lu' => false])->count(),
            'dernieresPhotos' => $photos->find('chronologique')->limit(6)->all(),
            // Un échec de publication planifiée n'arrive à personne : sans ce
            // rappel, le photographe ne l'apprendrait qu'en ouvrant la section.
            'prochainesInstagram' => $instagram->find()
                ->where(['statut' => StatutPublication::Planifiee->value])
                ->orderBy(['planifiee_le' => 'ASC'])
                ->contain(['Photos'])
                ->limit(3)
                ->all(),
            'nbEchecsInstagram' => $instagram->find()->where(['statut' => StatutPublication::Echec->value])->count(),
            'fuseau' => (new ConfigurationInstagram())->fuseau(),
        ]);
        $this->set('title', 'Tableau de bord');
    }
}
