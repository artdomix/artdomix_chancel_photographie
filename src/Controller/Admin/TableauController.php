<?php
declare(strict_types=1);

namespace App\Controller\Admin;

use App\Model\Enum\Role;
use App\Model\Enum\StatutCandidature;
use App\Model\Enum\StatutPublication;
use App\Service\Diffusion\AccordsDiffusion;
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
            'messagesNonLus' => $messages->find()
                ->contain(['Demandes'])
                ->where(['Messages.lu' => false])
                ->orderBy(['Messages.created' => 'DESC'])
                ->limit(5)
                ->all(),
            'nbSansAlbum' => $photos->find('sansAlbum')->count(),
            'photosSansAlbum' => $photos->find('sansAlbum')->orderBy(['Photos.id' => 'DESC'])->limit(6)->all(),
            // Ce qui attend une décision : sans ce rappel, il faudrait ouvrir
            // chaque section pour savoir si quelqu'un attend une réponse.
            'aTraiter' => array_filter([
                'Candidatures' => $this->fetchTable('Candidatures')->find()
                    ->where(['statut' => StatutCandidature::Nouvelle])->count(),
                'Retours' => $this->fetchTable('MoodboardCommentaires')->find()
                    ->where(['valide' => false])->count(),
                'RetoursGaleries' => $this->fetchTable('GalerieCommentaires')->find()
                    ->where(['lu' => false])->count(),
                'Modeles' => $this->fetchTable('Modeles')->find()
                    ->where(['proposition_le IS NOT' => null])->count(),
                'Diffusions' => count((new AccordsDiffusion())->refuseesEnLigne()),
            ]),
            // Publiés sans relecture entre participants : c'est ici que le
            // photographe les voit passer.
            'derniersRetours' => $this->fetchTable('MoodboardCommentaires')->find()
                ->contain(['Moodboards'])
                ->innerJoinWith('Users', fn($q) => $q->where(['Users.role' => Role::Membre]))
                ->orderBy(['MoodboardCommentaires.created' => 'DESC'])
                ->limit(5)
                ->all(),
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
