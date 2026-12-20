<?php
declare(strict_types=1);

namespace App\Controller\Membre;

use App\Mailer\ModeleMailer;
use App\Model\Entity\Shooting;
use App\Service\Notification\Notifieur;
use App\Service\Seance\FichierAgenda;
use App\Service\Seance\Planification;
use Cake\Event\EventInterface;
use Cake\Http\Exception\NotFoundException;
use Cake\Http\Response;
use Cake\ORM\Query\SelectQuery;
use Cake\Routing\Router;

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
            ->contain([
                'Photos',
                'ShootingTaches',
                'ShootingDates',
                'Galeries',
                'Albums' => fn(SelectQuery $q) => $q->find('publics'),
            ])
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
        $this->set('peutRepondre', $this->Authorization->can($seance, 'repondre'));
        $this->set('peutDecider', $this->Authorization->can($seance, 'decider'));
        $this->set('title', $seance->titre);
    }

    /**
     * Retient une des dates proposées.
     *
     * @param string|null $id Identifiant de la séance.
     * @param string|null $dateId Identifiant de la date.
     * @return \Cake\Http\Response|null
     */
    public function choisirDate(?string $id = null, ?string $dateId = null): ?Response
    {
        $this->request->allowMethod('post');

        $seance = $this->charger($id);
        $this->Authorization->authorize($seance, 'repondre');

        /** @var \App\Model\Entity\ShootingDate|null $date */
        $date = $this->fetchTable('ShootingDates')->find()
            ->where(['ShootingDates.id' => (int)$dateId, 'ShootingDates.shooting_id' => $seance->id])
            ->first();

        // Proposée il y a longtemps, ou remplacée par d'autres entre-temps.
        if ($date === null || $date->debut->isPast()) {
            $this->Flash->error(__('Cette date n\'est plus proposée.'));

            return $this->redirect(['action' => 'voir', $seance->id]);
        }

        (new Planification())->choisir($seance, $date);
        $this->prevenir($seance, __(
            '{0} a choisi le {1}.',
            $seance->modele->nom,
            $date->debut->format('d/m/Y à H:i'),
        ));
        $this->Flash->success(__('C\'est noté, votre séance est confirmée.'));

        return $this->redirect(['action' => 'voir', $seance->id]);
    }

    /**
     * Confirme la date déjà fixée.
     *
     * @param string|null $id Identifiant de la séance.
     * @return \Cake\Http\Response|null
     */
    public function confirmer(?string $id = null): ?Response
    {
        $this->request->allowMethod('post');

        $seance = $this->charger($id);
        $this->Authorization->authorize($seance, 'repondre');

        if ($seance->date_shooting === null) {
            throw new NotFoundException();
        }

        (new Planification())->confirmer($seance);
        $this->prevenir($seance, __(
            '{0} confirme sa présence le {1}.',
            $seance->modele->nom,
            $seance->date_shooting->format('d/m/Y'),
        ));
        $this->Flash->success(__('Merci, votre présence est confirmée.'));

        return $this->redirect(['action' => 'voir', $seance->id]);
    }

    /**
     * Signale qu'aucune date ne convient, ou un empêchement.
     *
     * @param string|null $id Identifiant de la séance.
     * @return \Cake\Http\Response|null
     */
    public function decliner(?string $id = null): ?Response
    {
        $this->request->allowMethod('post');

        $seance = $this->charger($id);
        $this->Authorization->authorize($seance, 'repondre');

        $message = $this->request->getData('message');
        (new Planification())->decliner($seance, is_string($message) ? $message : '');
        $this->prevenir($seance, trim(
            __('{0} n\'est pas disponible.', $seance->modele->nom) . "\n" . $seance->reponse_modele,
        ));
        $this->Flash->success(__('Le photographe est prévenu. Il vous proposera d\'autres dates.'));

        return $this->redirect(['action' => 'voir', $seance->id]);
    }

    /**
     * Fichier à ouvrir dans l'agenda du téléphone.
     *
     * @param string|null $id Identifiant de la séance.
     * @return \Cake\Http\Response
     */
    public function agenda(?string $id = null): Response
    {
        $seance = $this->charger($id);
        $this->Authorization->authorize($seance, 'view');

        if ($seance->date_shooting === null) {
            throw new NotFoundException();
        }

        $contenu = (new FichierAgenda())->contenu(
            $seance,
            Router::url('/membre/seances/voir/' . $seance->id, true),
        );

        return $this->response
            ->withHeader('Content-Type', 'text/calendar; charset=UTF-8')
            ->withStringBody($contenu)
            ->withDownload('seance-' . $seance->slug . '.ics');
    }

    /**
     * @param \App\Model\Entity\Shooting $seance Séance.
     * @param string $message Réponse du modèle.
     * @return void
     */
    protected function prevenir(Shooting $seance, string $message): void
    {
        $notifieur = new Notifieur();
        $lien = Router::url('/admin/shootings/modifier/' . $seance->id, true);

        $notifieur->envoyer(fn() => (new ModeleMailer())->send('suiviSeance', [
            $seance, __('Date de la séance'), $message, $notifieur->adressePhotographe(), $lien,
        ]), 'Réponse du modèle');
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
                'ShootingDates',
                'Galeries',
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
