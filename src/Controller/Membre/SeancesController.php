<?php
declare(strict_types=1);

namespace App\Controller\Membre;

use App\Model\Entity\Shooting;
use Cake\Event\EventInterface;
use Cake\Http\Exception\NotFoundException;
use Cake\Http\Response;
use Cake\ORM\Query\SelectQuery;

/**
 * Séances du modèle connecté : celles à préparer, et celles qui sont passées.
 */
class SeancesController extends AppController
{
    /**
     * @param \Cake\Event\EventInterface $event Événement de démarrage.
     * @return void
     */
    public function beforeFilter(EventInterface $event): void
    {
        parent::beforeFilter($event);

        // La liste à cocher bascule par htmx, sans jeton de champs.
        $this->actionsJavascript(['cocher']);
    }

    /**
     * @return void
     */
    public function index(): void
    {
        // Le compte est filtré dans la requête : rien à autoriser ensuite.
        $this->Authorization->skipAuthorization();

        $seances = $this->fetchTable('Shootings')->find()
            ->innerJoinWith('Modeles')
            ->where(['Modeles.user_id' => (int)$this->Authentication->getIdentity()->getIdentifier()])
            ->contain(['Photos', 'ShootingTaches'])
            ->orderBy(['Shootings.date_shooting' => 'DESC', 'Shootings.id' => 'DESC'])
            ->all()
            ->toList();

        // Une séance sans date est encore à fixer : elle reste avec celles à venir.
        $estPassee = fn(Shooting $s): bool => $s->date_shooting !== null && !$s->estAVenir();
        $aVenir = array_values(array_filter($seances, fn(Shooting $s): bool => !$estPassee($s)));

        // La plus proche d'abord, celles sans date à la fin.
        usort($aVenir, fn(Shooting $a, Shooting $b): int => ($a->date_shooting?->format('Y-m-d') ?? '9999')
            <=> ($b->date_shooting?->format('Y-m-d') ?? '9999'));

        $this->set('aVenir', $aVenir);
        $this->set('passees', array_values(array_filter($seances, $estPassee)));
        $this->set('title', 'Mes séances');
    }

    /**
     * @param string|null $id Identifiant de la séance.
     * @return void
     */
    public function voir(?string $id = null): void
    {
        $seance = $this->charger($id);
        $this->Authorization->authorize($seance, 'view');

        // Un moodboard expiré répondrait par une page introuvable.
        $moodboard = $seance->moodboard;

        if ($moodboard !== null && ($moodboard->estExpire() || !$this->Authorization->can($moodboard, 'view'))) {
            $moodboard = null;
        }

        $enLigne = $this->fetchTable('Shootings')->find('publiques')
            ->where(['Shootings.id' => $seance->id])
            ->count() > 0;

        $this->set(compact('seance', 'moodboard', 'enLigne'));
        $this->set('peutCocher', $this->Authorization->can($seance, 'cocher'));
        $this->set('title', $seance->titre);
    }

    /**
     * Coche ou décoche un point de la liste.
     *
     * @param string|null $id Identifiant de la séance.
     * @param string|null $tacheId Identifiant du point.
     * @return \Cake\Http\Response|null
     */
    public function cocher(?string $id = null, ?string $tacheId = null): ?Response
    {
        $this->request->allowMethod('post');

        $seance = $this->charger($id);
        $this->Authorization->authorize($seance, 'cocher');

        $taches = $this->fetchTable('ShootingTaches');
        $tache = $taches->find()
            ->where(['ShootingTaches.id' => (int)$tacheId, 'ShootingTaches.shooting_id' => $seance->id])
            ->first();

        if ($tache === null) {
            throw new NotFoundException();
        }

        $tache->faite = !$tache->faite;
        $taches->saveOrFail($tache);

        if ($this->request->is('htmx')) {
            $this->set(compact('seance', 'tache'));
            $this->set('peutCocher', true);

            return $this->render('/element/membre/tache_seance');
        }

        return $this->redirect(['action' => 'voir', $seance->id]);
    }

    /**
     * @param string|null $id Identifiant de la séance.
     * @return \App\Model\Entity\Shooting
     */
    protected function charger(?string $id): Shooting
    {
        /** @var \App\Model\Entity\Shooting|null $seance */
        $seance = $this->fetchTable('Shootings')->find()
            ->where(['Shootings.id' => (int)$id])
            ->contain([
                'Modeles',
                'Photos',
                'Moodboards',
                'ShootingTaches',
                // Le modèle les ouvre sur le site : un album privé y serait introuvable.
                'Albums' => fn(SelectQuery $q) => $q->find('publics')->orderBy(['Albums.lft' => 'ASC']),
            ])
            ->first();

        if ($seance === null) {
            throw new NotFoundException();
        }

        return $seance;
    }
}
