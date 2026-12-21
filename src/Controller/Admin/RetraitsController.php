<?php
declare(strict_types=1);

namespace App\Controller\Admin;

use App\Model\Entity\DemandeRetrait;
use App\Model\Enum\LieuParution;
use App\Model\Enum\StatutRetrait;
use App\Service\Notification\Notifieur;
use Cake\Http\Exception\BadRequestException;
use Cake\Http\Exception\NotFoundException;
use Cake\Http\Response;
use Cake\I18n\DateTime;

/**
 * Demandes de retrait envoyées par les modèles depuis « Où sont mes photos ? ».
 */
class RetraitsController extends AppController
{
    /**
     * @return void
     */
    public function index(): void
    {
        $requete = $this->fetchTable('DemandesRetrait')->find()
            ->contain(['Photos', 'Modeles']);
        // Celles à traiter d'abord, puis les plus récentes.
        $requete->orderBy([
            $requete->expr()->case()
                ->when(['DemandesRetrait.statut' => StatutRetrait::EnAttente->value])->then(0)
                ->else(1),
        ])->orderBy(['DemandesRetrait.created' => 'DESC', 'DemandesRetrait.id' => 'DESC']);

        $this->set('demandes', $this->paginate($requete, ['limit' => 30]));
        $this->set('title', 'Demandes de retrait');
    }

    /**
     * Clôt la demande, en retirant la photo de l'album si on le demande, et
     * prévient le modèle.
     *
     * Un article ou une publication Instagram se retouche à la main : la photo
     * peut être au milieu d'un texte, ou déjà publiée chez Instagram.
     *
     * @param string|null $id Identifiant de la demande.
     * @return \Cake\Http\Response|null
     */
    public function traiter(?string $id = null): ?Response
    {
        $this->request->allowMethod('post');

        $demande = $this->charger($id);
        $statut = StatutRetrait::tryFrom((string)$this->request->getData('statut'));

        if ($statut === null || $statut === StatutRetrait::EnAttente) {
            throw new BadRequestException();
        }

        $reponse = trim((string)$this->request->getData('reponse'));
        $retirer = $statut === StatutRetrait::Traitee
            && $demande->lieu === LieuParution::Album
            && (bool)$this->request->getData('retirer');

        $table = $this->fetchTable('DemandesRetrait');
        $table->getConnection()->transactional(function () use ($table, $demande, $statut, $reponse, $retirer): bool {
            if ($retirer) {
                $this->fetchTable('AlbumsPhotos')->deleteAll([
                    'album_id' => $demande->lieu_id,
                    'photo_id' => $demande->photo_id,
                ]);
            }

            $demande->patch([
                'statut' => $statut,
                'reponse' => mb_substr($reponse, 0, 2000) ?: null,
                'traitee_le' => DateTime::now(),
            ], ['guard' => false]);
            $table->saveOrFail($demande);

            return true;
        });

        $lieu = mb_strtolower($demande->lieu->label());
        $message = $statut === StatutRetrait::Traitee
            ? __('Votre photo a été retirée : {0} « {1} ».', $lieu, $demande->lieu_nom)
            : __('Votre demande de retrait n\'a pas été retenue : {0} « {1} ».', $lieu, $demande->lieu_nom);
        $membre = $demande->modele?->user;

        if ($membre !== null) {
            (new Notifieur())->signaler($membre, $message, '/membre/parutions');
        }

        $this->Flash->success($retirer
            ? __('Photo retirée de l\'album, demande close.')
            : __('Demande close.'));

        return $this->redirect(['action' => 'index']);
    }

    /**
     * @param string|null $id Identifiant de la demande.
     * @return \App\Model\Entity\DemandeRetrait
     */
    protected function charger(?string $id): DemandeRetrait
    {
        /** @var \App\Model\Entity\DemandeRetrait|null $demande */
        $demande = $this->fetchTable('DemandesRetrait')->find()
            ->where(['DemandesRetrait.id' => (int)$id])
            ->contain(['Modeles' => ['Users']])
            ->first();

        if ($demande === null) {
            throw new NotFoundException();
        }

        return $demande;
    }
}
