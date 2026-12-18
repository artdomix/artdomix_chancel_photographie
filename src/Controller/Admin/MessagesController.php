<?php
declare(strict_types=1);

namespace App\Controller\Admin;

use App\Mailer\ContactMailer;
use App\Service\Notification\Notifieur;
use Cake\Event\EventInterface;
use Cake\Http\Exception\NotFoundException;
use Cake\Http\Response;
use Cake\I18n\DateTime;

/**
 * Messages reçus par le formulaire de contact.
 *
 * On les lit, on y répond, on les marque « lu » ou « traité » : rien ici ne doit
 * permettre de modifier le texte d'un message. Ce que le visiteur a écrit
 * est une pièce, pas un contenu éditorial.
 */
class MessagesController extends AppController
{
    /**
     * @param \Cake\Event\EventInterface $event Événement de démarrage.
     * @return void
     */
    public function beforeFilter(EventInterface $event): void
    {
        parent::beforeFilter($event);

        // Déplier un message sur le tableau de bord le marque lu, par htmx.
        $this->actionsJavascript(['marquerLu']);
    }

    /**
     * @return void
     */
    public function index(): void
    {
        $messages = $this->fetchTable('Messages');
        $filtre = (string)$this->request->getQuery('filtre', 'tous');

        $requete = $messages->find()
            ->contain(['Demandes'])
            ->orderBy(['Messages.created' => 'DESC']);

        if ($filtre === 'non-lus') {
            $requete->where(['Messages.lu' => false]);
        } elseif ($filtre === 'a-traiter') {
            $requete->where(['Messages.traite' => false]);
        }

        $this->set('messages', $this->paginate($requete, ['limit' => 30]));
        $this->set('nbNonLus', $messages->find()->where(['lu' => false])->count());
        $this->set(compact('filtre'));
        $this->set('title', 'Messages');
    }

    /**
     * Ouvre un message et le marque lu au passage.
     *
     * @param string|null $id Identifiant du message.
     * @return void
     */
    public function voir(?string $id = null): void
    {
        $messages = $this->fetchTable('Messages');
        $message = $messages->find()
            ->where(['Messages.id' => (int)$id])
            ->contain(['Demandes'])
            ->first();

        if ($message === null) {
            throw new NotFoundException();
        }

        // Marquage en SQL direct : passer par save() toucherait `modified` et
        // ferait croire que le message a été édité.
        if (!$message->lu) {
            $messages->updateAll(['lu' => true], ['id' => $message->id]);
            $message->lu = true;
        }

        $this->set(compact('message'));
        $this->set('title', $message->sujet ?: 'Message de ' . $message->nom);
    }

    /**
     * @param string|null $id Identifiant du message.
     * @return \Cake\Http\Response
     */
    public function marquerLu(?string $id = null): Response
    {
        $this->request->allowMethod('post');
        $this->fetchTable('Messages')->updateAll(['lu' => true], ['id' => (int)$id]);

        return $this->response->withStatus(204);
    }

    /**
     * Envoie une réponse par courriel, et classe le message une fois partie.
     *
     * @param string|null $id Identifiant du message.
     * @return \Cake\Http\Response|null
     */
    public function repondre(?string $id = null): ?Response
    {
        $this->request->allowMethod('post');

        $messages = $this->fetchTable('Messages');
        /** @var \App\Model\Entity\Message|null $message */
        $message = $messages->find()->where(['id' => (int)$id])->first();

        if ($message === null) {
            throw new NotFoundException();
        }

        // Retour d'où l'on vient : le tableau de bord ou la page du message.
        $retour = $this->redirect($this->referer(['action' => 'voir', $message->id], true));
        $recu = $this->request->getData('reponse');
        $reponse = is_string($recu) ? trim($recu) : '';

        if ($message->repondu_le !== null) {
            $this->Flash->info(__('Vous avez déjà répondu à ce message.'));

            return $retour;
        }

        if ($reponse === '') {
            $this->Flash->error(__('La réponse est vide.'));

            return $retour;
        }

        // Gardée avant l'envoi : si le courriel échoue, le texte n'est pas perdu.
        $message->reponse = $reponse;
        $messages->saveOrFail($message);

        $notifieur = new Notifieur();
        $parti = $notifieur->envoyer(fn() => (new ContactMailer())->send('reponse', [
            $message, $reponse, $notifieur->adressePhotographe(),
        ]), 'Réponse à ' . $message->email);

        if (!$parti) {
            $this->Flash->error(__('Le courriel n\'est pas parti. Votre texte est gardé, vous pourrez le renvoyer.'));

            return $retour;
        }

        $message->repondu_le = new DateTime();
        $message->lu = true;
        $message->traite = true;
        $messages->saveOrFail($message);
        $this->Flash->success(__('Réponse envoyée à {0}.', $message->email));

        return $retour;
    }

    /**
     * Bascule l'état « traité ».
     *
     * @param string|null $id Identifiant du message.
     * @return \Cake\Http\Response|null
     */
    public function basculerTraite(?string $id = null): ?Response
    {
        $this->request->allowMethod('post');

        $messages = $this->fetchTable('Messages');
        $message = $messages->find()->where(['id' => (int)$id])->first();

        if ($message === null) {
            throw new NotFoundException();
        }

        $messages->updateAll(['traite' => !$message->traite], ['id' => $message->id]);

        $this->Flash->success($message->traite
            ? __('Message rouvert.')
            : __('Message marqué comme traité.'));

        return $this->redirect($this->referer(['action' => 'index'], true));
    }

    /**
     * @param string|null $id Identifiant du message.
     * @return \Cake\Http\Response|null
     */
    public function supprimer(?string $id = null): ?Response
    {
        $this->request->allowMethod('post');

        $messages = $this->fetchTable('Messages');
        $message = $messages->find()->where(['id' => (int)$id])->first();

        if ($message === null) {
            throw new NotFoundException();
        }

        if ($messages->delete($message)) {
            $this->Flash->success(__('Message supprimé.'));
        } else {
            $this->Flash->error(__("Le message n'a pas pu être supprimé."));
        }

        return $this->redirect(['action' => 'index']);
    }
}
