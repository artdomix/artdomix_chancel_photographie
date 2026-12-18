<?php
declare(strict_types=1);

namespace App\Controller\Membre;

/**
 * Photos favorites du membre, tous moodboards réunis.
 */
class PosesController extends AppController
{
    /**
     * @return void
     */
    public function index(): void
    {
        $this->Authorization->skipAuthorization();

        $favoris = $this->fetchTable('MoodboardFavoris')->find()
            ->where(['MoodboardFavoris.user_id' => (int)$this->Authentication->getIdentity()->getIdentifier()])
            ->contain(['Moodboards', 'Photos'])
            ->orderBy(['MoodboardFavoris.created' => 'DESC', 'MoodboardFavoris.id' => 'DESC'])
            ->all();

        // Un favori survit à l'accès : un moodboard expiré, ou adressé depuis à
        // quelqu'un d'autre, ne doit pas rester consultable par ce détour.
        $accessibles = [];
        // Une photo peut être choisie dans plusieurs moodboards : montrée une fois.
        $poses = [];

        foreach ($favoris as $favori) {
            $moodboard = $favori->moodboard;
            $accessibles[$moodboard->id] ??= !$moodboard->estExpire()
                && $this->Authorization->can($moodboard, 'view');

            if ($accessibles[$moodboard->id]) {
                $poses[$favori->photo_id] ??= $favori;
            }
        }

        $this->set('poses', array_values($poses));
        $this->set('title', 'Mes poses favorites');
    }
}
