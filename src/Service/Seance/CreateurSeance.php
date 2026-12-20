<?php
declare(strict_types=1);

namespace App\Service\Seance;

use App\Model\Entity\Candidature;
use App\Model\Entity\Shooting;
use App\Model\Enum\ThemeMoodboard;
use App\Model\Enum\TypeMoodboard;
use App\Model\Enum\Visibilite;
use Cake\ORM\Locator\LocatorAwareTrait;
use RuntimeException;

/**
 * Prépare la séance d'un modèle dont la candidature est acceptée.
 */
class CreateurSeance
{
    use LocatorAwareTrait;

    /**
     * Liste de départ, à adapter dans la séance.
     */
    protected const TACHES = <<<'TEXTE'
Confirmer la date
Regarder le moodboard et y ajouter vos idées
Préparer les tenues
Prendre une pièce d'identité
TEXTE;

    /**
     * Crée ensemble la séance, son moodboard de préparation et sa liste.
     *
     * La séance reste hors ligne et sans date : rien ne paraît, et personne
     * n'est encore prévenu.
     *
     * @param \App\Model\Entity\Candidature $candidature Candidature acceptée.
     * @return \App\Model\Entity\Shooting
     */
    public function depuisCandidature(Candidature $candidature): Shooting
    {
        /** @var \App\Model\Entity\Modele|null $fiche */
        $fiche = $candidature->user_id === null ? null : $this->fetchTable('Modeles')->find()
            ->where(['Modeles.user_id' => $candidature->user_id])
            ->first();

        if ($fiche === null) {
            throw new RuntimeException(__('Ce compte n\'a plus de fiche modèle : recréez-la avant la séance.'));
        }

        $seances = $this->fetchTable('Shootings');

        return $seances->getConnection()->transactional(function () use ($seances, $candidature, $fiche): Shooting {
            $type = $candidature->libellesTypes()[0] ?? null;
            $titre = ($type === null ? 'Séance' : 'Séance ' . mb_strtolower($type)) . ' — ' . $candidature->prenom;

            $moodboards = $this->fetchTable('Moodboards');
            $moodboard = $moodboards->saveOrFail($moodboards->newEntity([
                'titre' => $titre,
                'type' => TypeMoodboard::Preparation->value,
                'theme' => ThemeMoodboard::MosaiqueFlip->value,
                'visibilite' => Visibilite::Prive->value,
                'destinataire_id' => $candidature->user_id,
                'commentaires_actifs' => true,
            ]));

            /** @var \App\Model\Entity\Shooting $seance */
            $seance = $seances->saveOrFail($seances->newEntity([
                'titre' => $titre,
                'modele_id' => $fiche->id,
                'moodboard_id' => $moodboard->id,
                'actif' => false,
            ]));

            /** @var \App\Model\Table\ShootingTachesTable $taches */
            $taches = $this->fetchTable('ShootingTaches');
            $taches->synchroniser((int)$seance->id, self::TACHES);

            $candidature->shooting_id = $seance->id;
            $this->fetchTable('Candidatures')->saveOrFail($candidature, ['associated' => []]);

            return $seance;
        });
    }
}
