<?php
declare(strict_types=1);

namespace App\Controller\Membre;

use Cake\Http\Exception\NotFoundException;
use Cake\Http\Response;
use Cake\I18n\DateTime;

/**
 * Nouveautés signalées au membre connecté.
 */
class NouveautesController extends AppController
{
    /**
     * Marque une nouveauté comme lue et mène à la page concernée.
     *
     * @param string|null $id Identifiant de la nouveauté.
     * @return \Cake\Http\Response|null
     */
    public function ouvrir(?string $id = null): ?Response
    {
        $this->Authorization->skipAuthorization();

        $notifications = $this->fetchTable('Notifications');
        // Le compte fait partie de la recherche : celle d'un autre est introuvable.
        $notification = $notifications->find()
            ->where([
                'Notifications.id' => (int)$id,
                'Notifications.user_id' => (int)$this->Authentication->getIdentity()->getIdentifier(),
            ])
            ->first();

        if ($notification === null) {
            throw new NotFoundException();
        }

        if ($notification->lue_le === null) {
            $notification->lue_le = new DateTime();
            $notifications->saveOrFail($notification);
        }

        return $this->redirect($notification->chemin);
    }

    /**
     * @return \Cake\Http\Response|null
     */
    public function toutLire(): ?Response
    {
        $this->request->allowMethod('post');
        $this->Authorization->skipAuthorization();

        $this->fetchTable('Notifications')->updateAll(['lue_le' => new DateTime()], [
            'user_id' => (int)$this->Authentication->getIdentity()->getIdentifier(),
            'lue_le IS' => null,
        ]);

        return $this->redirect(['controller' => 'Tableau', 'action' => 'index']);
    }
}
