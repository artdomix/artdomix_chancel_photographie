<?php
declare(strict_types=1);

namespace App\Controller\Membre;

use App\Mailer\ModeleMailer;
use App\Model\Entity\Modele;
use App\Model\Enum\LieuParution;
use App\Model\Enum\StatutRetrait;
use App\Model\Table\DemandesRetraitTable;
use App\Service\Diffusion\AccordsDiffusion;
use App\Service\Diffusion\Parutions;
use App\Service\Notification\Notifieur;
use Cake\Http\Exception\NotFoundException;
use Cake\Http\Response;
use Cake\Routing\Router;

/**
 * « Où sont mes photos ? » : ce qu'un modèle trouve de lui sur le site et sur
 * Instagram, et la demande de retrait de chaque photo, endroit par endroit.
 *
 * Tout part de la fiche du compte connecté : il n'y a pas de ressource à
 * autoriser, personne ne peut viser les photos d'un autre.
 */
class ParutionsController extends AppController
{
    /**
     * @return void
     */
    public function index(): void
    {
        $this->Authorization->skipAuthorization();
        $fiche = $this->fiche();

        $this->set('parutions', (new Parutions())->duModele((int)$fiche->id));
        $this->set('enAttente', $this->demandes()->enAttente((int)$fiche->id));
        $this->set('choix', (new AccordsDiffusion())->choix((int)$fiche->id));
        $this->set('historique', $this->demandes()->find()
            ->where([
                'DemandesRetrait.modele_id' => $fiche->id,
                'DemandesRetrait.statut !=' => StatutRetrait::EnAttente,
            ])
            ->contain(['Photos'])
            ->orderBy(['DemandesRetrait.traitee_le' => 'DESC'])
            ->limit(20)
            ->all()
            ->toList());
        $this->set('title', 'Où sont mes photos ?');
    }

    /**
     * @return \Cake\Http\Response|null
     */
    public function demanderRetrait(): ?Response
    {
        $this->request->allowMethod('post');
        $this->Authorization->skipAuthorization();
        $fiche = $this->fiche();

        $lieu = LieuParution::tryFrom((string)$this->request->getData('lieu'));
        $lieuId = (int)$this->request->getData('lieu_id');
        $photoId = (int)$this->request->getData('photo_id');
        // Vérifiée contre ce que la page montre : un identifiant changé à la
        // main ne doit pas viser la photo d'une autre personne.
        $parution = $lieu === null ? null : (new Parutions())->trouver((int)$fiche->id, $lieu, $lieuId, $photoId);

        if ($parution === null) {
            throw new NotFoundException();
        }

        $retour = ['action' => 'index', '#' => $lieu->value . '-' . $lieuId];

        if (isset($this->demandes()->enAttente((int)$fiche->id)[DemandesRetraitTable::cle($lieu, $lieuId, $photoId)])) {
            $this->Flash->info(__('Cette demande est déjà en cours.'));

            return $this->redirect($retour);
        }

        $demande = $this->demandes()->newEntity(['motif' => trim((string)$this->request->getData('motif'))]);
        $demande->patch([
            'photo_id' => $photoId,
            'modele_id' => $fiche->id,
            'user_id' => $this->Authentication->getIdentity()->getIdentifier(),
            'lieu' => $lieu,
            'lieu_id' => $lieuId,
            'lieu_nom' => mb_substr($parution['nom'], 0, 190),
            'statut' => StatutRetrait::EnAttente,
        ], ['guard' => false]);

        if (!$this->demandes()->save($demande)) {
            $this->Flash->error(__('La demande n\'est pas partie : {0}', implode(' ', array_map(
                fn(array $erreurs): string => implode(' ', $erreurs),
                $demande->getErrors(),
            ))));

            return $this->redirect($retour);
        }

        $demande->modele = $fiche;
        $demande->photo = $this->fetchTable('Photos')->get($photoId);
        $notifieur = new Notifieur();
        $notifieur->envoyer(fn() => (new ModeleMailer())->send('demandeRetrait', [
            $demande, $notifieur->adressePhotographe(), Router::url('/admin/retraits', true),
        ]), 'Demande de retrait');

        $this->Flash->success(__('Demande envoyée. Vous serez prévenu de sa suite.'));

        return $this->redirect($retour);
    }

    /**
     * @return \App\Model\Entity\Modele
     */
    protected function fiche(): Modele
    {
        // Sans fiche modèle, aucune photo n'est rattachée au compte.
        if ($this->ficheModele === null) {
            throw new NotFoundException();
        }

        return $this->ficheModele;
    }

    /**
     * @return \App\Model\Table\DemandesRetraitTable
     */
    protected function demandes(): DemandesRetraitTable
    {
        /** @var \App\Model\Table\DemandesRetraitTable */
        return $this->fetchTable('DemandesRetrait');
    }
}
