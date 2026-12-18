<?php
declare(strict_types=1);

namespace App\Controller\Membre;

use App\Model\Entity\Moodboard;
use Cake\I18n\Date;

/**
 * Accueil de l'espace membre : ce que le client a reçu.
 */
class TableauController extends AppController
{
    /**
     * @return void
     */
    public function index(): void
    {
        $moiId = (int)$this->Authentication->getIdentity()->getIdentifier();

        // Le filtre sur le destinataire est posé dans la requête elle-même : le
        // membre ne doit jamais voir passer la livraison d'un autre client.
        $galeries = $this->fetchTable('Galeries')->find()
            ->where(['client_id' => $moiId, 'actif' => true])
            ->orderBy(['date_livraison' => 'DESC'])
            ->all();

        $moodboards = $this->fetchTable('Moodboards')->find()
            ->find('duMembre', membre: $moiId)
            ->orderBy(['Moodboards.created' => 'DESC'])
            ->all()
            ->groupBy(fn(Moodboard $m): string => $m->type->value)
            ->toArray();

        $this->Authorization->skipAuthorization();
        $nouveautes = $this->fetchTable('Notifications')->find('nonLues', membre: $moiId)->limit(10)->all();

        $prochaine = $this->fetchTable('Shootings')->find()
            ->innerJoinWith('Modeles')
            ->where(['Modeles.user_id' => $moiId, 'Shootings.date_shooting >=' => Date::today()])
            ->orderBy(['Shootings.date_shooting' => 'ASC'])
            ->first();

        $this->set(compact('galeries', 'moodboards', 'nouveautes', 'prochaine'));
        $this->set('title', 'Mon espace');
    }
}
