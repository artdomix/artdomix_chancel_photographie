<?php
declare(strict_types=1);

namespace App\Controller\Admin;

use App\Model\Entity\GalerieCommentaire;
use App\Model\Enum\Role;
use App\Service\Notification\Notifieur;
use Cake\Http\Exception\NotFoundException;
use Cake\Http\Response;

/**
 * Retours laissés par les clients et les modèles sur leurs galeries.
 *
 * Contrairement à ceux des moodboards, ils ne se valident pas : l'échange reste
 * entre le photographe et le destinataire. Il suffit de savoir ce qui est lu.
 */
class RetoursGaleriesController extends AppController
{
    /**
     * @return void
     */
    public function index(): void
    {
        $requete = $this->fetchTable('GalerieCommentaires')->find()
            ->contain(['Galeries', 'Users', 'Photos'])
            ->orderBy(['GalerieCommentaires.lu' => 'ASC', 'GalerieCommentaires.created' => 'DESC']);

        $this->set('retours', $this->paginate($requete, ['limit' => 30]));
        $this->set('title', 'Retours sur les galeries');
    }

    /**
     * Marque le retour comme lu, ou le remet parmi ceux à lire.
     *
     * @param string|null $id Identifiant du retour.
     * @return \Cake\Http\Response|null
     */
    public function basculer(?string $id = null): ?Response
    {
        $this->request->allowMethod('post');

        $retour = $this->charger($id);
        $retour->lu = !$retour->lu;
        $this->fetchTable('GalerieCommentaires')->saveOrFail($retour);
        $this->Flash->success($retour->lu ? __('Retour marqué comme lu.') : __('Retour à lire de nouveau.'));

        return $this->redirect(['action' => 'index']);
    }

    /**
     * Répond sous la galerie et prévient l'auteur du retour.
     *
     * @param string|null $id Identifiant du retour.
     * @return \Cake\Http\Response|null
     */
    public function repondre(?string $id = null): ?Response
    {
        $this->request->allowMethod('post');

        $retour = $this->charger($id);
        $contenu = $this->request->getData('contenu');
        $contenu = is_string($contenu) ? trim($contenu) : '';

        if ($contenu === '') {
            $this->Flash->error(__('La réponse est vide.'));

            return $this->redirect(['action' => 'index']);
        }

        $commentaires = $this->fetchTable('GalerieCommentaires');
        $commentaires->getConnection()->transactional(function () use ($commentaires, $retour, $contenu): bool {
            $retour->lu = true;
            $commentaires->saveOrFail($retour);
            $commentaires->saveOrFail($commentaires->newEntity([
                'galerie_id' => $retour->galerie_id,
                'photo_id' => $retour->photo_id,
                'user_id' => $this->Authentication->getIdentity()->getIdentifier(),
                'auteur' => 'Chancel',
                'contenu' => $contenu,
                'lu' => true,
            ]));

            return true;
        });

        $this->prevenirAuteur($retour);

        return $this->redirect(['action' => 'index']);
    }

    /**
     * @param string|null $id Identifiant du retour.
     * @return \Cake\Http\Response|null
     */
    public function supprimer(?string $id = null): ?Response
    {
        $this->request->allowMethod('post');

        $this->fetchTable('GalerieCommentaires')->deleteOrFail($this->charger($id));
        $this->Flash->success(__('Retour supprimé.'));

        return $this->redirect(['action' => 'index']);
    }

    /**
     * @param \App\Model\Entity\GalerieCommentaire $retour Retour auquel on vient de répondre.
     * @return void
     */
    protected function prevenirAuteur(GalerieCommentaire $retour): void
    {
        if ($retour->user === null || $retour->user->role === Role::Admin) {
            $this->Flash->success(__('Réponse enregistrée. Il n\'y avait personne à prévenir.'));

            return;
        }

        $galerie = $retour->galerie;
        // Expirée, hors ligne ou adressée depuis à quelqu'un d'autre, la galerie
        // ne s'ouvrirait plus : mieux vaut que le photographe le sache.
        $ouverte = $galerie->actif && !$galerie->estExpire() && $galerie->client_id === $retour->user_id;

        if (!$ouverte) {
            $this->Flash->warning(__(
                'Réponse enregistrée, mais son auteur n\'a plus accès à la galerie : il n\'a pas été prévenu.',
            ));

            return;
        }

        $envoi = (new Notifieur())->signaler(
            $retour->user,
            __('Réponse à votre retour sur « {0} »', $galerie->nom),
            '/membre/galeries/voir/' . $galerie->id,
        );

        match ($envoi) {
            true => $this->Flash->success(__('Réponse publiée, et l\'auteur a été prévenu par e-mail.')),
            null => $this->Flash->success(__('Réponse publiée, et signalée dans l\'espace de l\'auteur.')),
            false => $this->Flash->error(__('Réponse publiée, mais le courriel n\'est pas parti.')),
        };
    }

    /**
     * @param string|null $id Identifiant du retour.
     * @return \App\Model\Entity\GalerieCommentaire
     */
    protected function charger(?string $id): GalerieCommentaire
    {
        /** @var \App\Model\Entity\GalerieCommentaire|null $retour */
        $retour = $this->fetchTable('GalerieCommentaires')->find()
            ->where(['GalerieCommentaires.id' => (int)$id])
            ->contain(['Galeries', 'Users'])
            ->first();

        if ($retour === null) {
            throw new NotFoundException();
        }

        return $retour;
    }
}
