<?php
declare(strict_types=1);

namespace App\Controller\Admin;

use App\Model\Entity\MoodboardCommentaire;
use App\Service\Notification\Notifieur;
use Cake\Http\Exception\NotFoundException;
use Cake\Http\Response;

/**
 * Retours laissés sur les moodboards.
 *
 * Ils arrivent masqués, et rien ne permettait jusqu'ici de les lire ni de les
 * valider : ils restaient en base sans que personne ne les voie.
 */
class RetoursController extends AppController
{
    /**
     * @return void
     */
    public function index(): void
    {
        $requete = $this->fetchTable('MoodboardCommentaires')->find()
            ->contain(['Moodboards', 'Users', 'Photos'])
            ->orderBy(['MoodboardCommentaires.valide' => 'ASC', 'MoodboardCommentaires.created' => 'DESC']);

        $this->set('retours', $this->paginate($requete, ['limit' => 30]));
        $this->set('title', 'Retours sur les moodboards');
    }

    /**
     * @param string|null $id Identifiant du retour.
     * @return \Cake\Http\Response|null
     */
    public function basculer(?string $id = null): ?Response
    {
        $this->request->allowMethod('post');

        $retour = $this->charger($id);
        $retour->valide = !$retour->valide;
        $this->fetchTable('MoodboardCommentaires')->saveOrFail($retour);
        $this->Flash->success($retour->valide ? __('Retour affiché.') : __('Retour masqué.'));

        return $this->redirect(['action' => 'index']);
    }

    /**
     * Répond dans le moodboard et prévient l'auteur du retour.
     *
     * Répondre affiche aussi le retour : une réponse sans sa question n'aurait
     * pas de sens pour qui lit le moodboard.
     *
     * @param string|null $id Identifiant du retour.
     * @return \Cake\Http\Response|null
     */
    public function repondre(?string $id = null): ?Response
    {
        $this->request->allowMethod('post');

        $retour = $this->charger($id);
        $contenu = trim((string)$this->request->getData('contenu'));

        if ($contenu === '') {
            $this->Flash->error(__('La réponse est vide.'));

            return $this->redirect(['action' => 'index']);
        }

        $commentaires = $this->fetchTable('MoodboardCommentaires');
        $commentaires->getConnection()->transactional(function () use ($commentaires, $retour, $contenu): bool {
            $retour->valide = true;
            $commentaires->saveOrFail($retour);
            $commentaires->saveOrFail($commentaires->newEntity([
                'moodboard_id' => $retour->moodboard_id,
                'photo_id' => $retour->photo_id,
                'user_id' => $this->Authentication->getIdentity()->getIdentifier(),
                'auteur' => 'Chancel',
                'contenu' => $contenu,
                'valide' => true,
            ]));

            return true;
        });

        if ($retour->user === null) {
            $this->Flash->success(__('Réponse publiée. L\'auteur n\'a pas de compte : il ne sera pas prévenu.'));

            return $this->redirect(['action' => 'index']);
        }

        $envoi = (new Notifieur())->signaler(
            $retour->user,
            __('Réponse à votre retour sur « {0} »', $retour->moodboard->titre),
            '/membre/moodboards/voir/' . $retour->moodboard_id,
        );

        if ($envoi === false) {
            $this->Flash->error(__('Réponse publiée, mais le courriel n\'est pas parti.'));
        } else {
            $this->Flash->success($envoi
                ? __('Réponse publiée, et l\'auteur a été prévenu par e-mail.')
                : __('Réponse publiée, et signalée dans l\'espace de l\'auteur.'));
        }

        return $this->redirect(['action' => 'index']);
    }

    /**
     * @param string|null $id Identifiant du retour.
     * @return \Cake\Http\Response|null
     */
    public function supprimer(?string $id = null): ?Response
    {
        $this->request->allowMethod('post');

        $this->fetchTable('MoodboardCommentaires')->deleteOrFail($this->charger($id));
        $this->Flash->success(__('Retour supprimé.'));

        return $this->redirect(['action' => 'index']);
    }

    /**
     * @param string|null $id Identifiant du retour.
     * @return \App\Model\Entity\MoodboardCommentaire
     */
    protected function charger(?string $id): MoodboardCommentaire
    {
        /** @var \App\Model\Entity\MoodboardCommentaire|null $retour */
        $retour = $this->fetchTable('MoodboardCommentaires')->find()
            ->where(['MoodboardCommentaires.id' => (int)$id])
            ->contain(['Moodboards', 'Users'])
            ->first();

        if ($retour === null) {
            throw new NotFoundException();
        }

        return $retour;
    }
}
