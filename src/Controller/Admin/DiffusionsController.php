<?php
declare(strict_types=1);

namespace App\Controller\Admin;

use App\Model\Entity\Shooting;
use App\Model\Enum\EtatDiffusion;
use App\Model\Enum\UsageDiffusion;
use App\Model\Table\AutorisationsTable;
use App\Service\Diffusion\AccordsDiffusion;
use App\Service\Diffusion\TexteAutorisation;
use App\Service\Notification\Notifieur;
use Cake\Http\Exception\NotFoundException;
use Cake\Http\Response;

/**
 * Suivi des accords de diffusion.
 *
 * Rien ne s'y signe ni ne s'y accepte : le photographe demande, lit, et retire
 * du site ce qui a été refusé.
 */
class DiffusionsController extends AppController
{
    /**
     * @return void
     */
    public function index(): void
    {
        $accords = new AccordsDiffusion();
        $seances = $this->paginate(
            $this->fetchTable('Shootings')->find()
                ->innerJoinWith('Modeles')
                ->contain(['Modeles'])
                ->orderBy(['Shootings.date_shooting' => 'DESC', 'Shootings.id' => 'DESC']),
            ['limit' => 30],
        );
        $bilans = [];

        foreach ($seances as $seance) {
            /** @var \App\Model\Entity\Shooting $seance */
            $bilans[$seance->id] = [
                'autorisation' => $this->autorisations()->courante((int)$seance->id, (int)$seance->modele_id),
                'photos' => $this->compter($accords->etatsDeLaSeance($seance, UsageDiffusion::Site)),
                'aRetirer' => count($accords->refuseesEnLigne($seance)),
            ];
        }

        $this->set(compact('seances', 'bilans'));
        // Signées pour une séance ou une fiche supprimée depuis : elles restent
        // des preuves, et n'apparaîtraient plus nulle part ailleurs.
        $this->set('orphelines', $this->autorisations()->find()
            ->where(['OR' => [
                ['Autorisations.shooting_id IS' => null],
                ['Autorisations.modele_id IS' => null],
            ]])
            ->orderBy(['Autorisations.id' => 'DESC'])
            ->all());
        $this->set('provisoire', (new TexteAutorisation())->estProvisoire());
        $this->set('cleTexte', TexteAutorisation::CLE);
        $this->set('title', 'Accords de diffusion');
    }

    /**
     * @param string|null $id Identifiant de la séance.
     * @return void
     */
    public function voir(?string $id = null): void
    {
        $seance = $this->charger($id);
        $accords = new AccordsDiffusion();
        $site = $accords->etatsDeLaSeance($seance, UsageDiffusion::Site);

        $this->set('seance', $seance);
        $this->set('autorisations', $this->autorisations()->find()
            ->where(['Autorisations.shooting_id' => $seance->id])
            ->orderBy(['Autorisations.id' => 'DESC'])
            ->all()
            ->toList());
        $this->set('courante', $this->autorisations()->courante((int)$seance->id, (int)$seance->modele_id));
        $this->set('photos', $site === [] ? [] : $this->fetchTable('Photos')->find()
            ->where(['Photos.id IN' => array_keys($site)])
            ->orderBy(['Photos.id' => 'ASC'])
            ->all()
            ->toList());
        $this->set('etats', ['site' => $site, 'reseaux' => $accords->etatsDeLaSeance($seance, UsageDiffusion::Reseaux)]);
        $this->set('aRetirer', $accords->refuseesEnLigne($seance));
        $this->set('bilan', $this->compter($site));
        $this->set('title', 'Diffusion — ' . $seance->titre);
    }

    /**
     * Invite le modèle à signer et à regarder ses photos.
     *
     * @param string|null $id Identifiant de la séance.
     * @return \Cake\Http\Response|null
     */
    public function demander(?string $id = null): ?Response
    {
        $this->request->allowMethod('post');

        $seance = $this->charger($id);
        $compte = $seance->modele->user;

        if ($compte === null) {
            $this->Flash->error(__('Ce modèle n\'est pas relié à un compte membre : il ne peut pas répondre en ligne.'));

            return $this->redirect(['action' => 'voir', $seance->id]);
        }

        $envoi = (new Notifieur())->signaler(
            $compte,
            __('Séance « {0} » : choisissez où vos photos peuvent paraître.', $seance->titre),
            '/membre/diffusion/voir/' . $seance->id,
        );

        match ($envoi) {
            true => $this->Flash->success(__('{0} a été prévenu par e-mail.', $compte->email)),
            null => $this->Flash->info(__('Nouveauté ajoutée à son espace : les alertes par e-mail y sont coupées.')),
            false => $this->Flash->error(__('Le courriel n\'est pas parti. La nouveauté est visible dans son espace.')),
        };

        return $this->redirect(['action' => 'voir', $seance->id]);
    }

    /**
     * Retire du site les photos refusées encore en ligne.
     *
     * @param string|null $id Identifiant de la séance.
     * @return \Cake\Http\Response|null
     */
    public function retirerRefusees(?string $id = null): ?Response
    {
        $this->request->allowMethod('post');

        $seance = $this->charger($id);
        $photos = (new AccordsDiffusion())->refuseesEnLigne($seance);

        if ($photos !== []) {
            $this->fetchTable('Photos')->updateAll(['actif' => false], ['id IN' => $photos]);
        }

        $this->Flash->success(__('{0} photo(s) retirée(s) du site.', count($photos)));

        return $this->redirect(['action' => 'voir', $seance->id]);
    }

    /**
     * @param array<int, \App\Model\Enum\EtatDiffusion> $etats États par photo.
     * @return array<string, int>
     */
    protected function compter(array $etats): array
    {
        $bilan = array_fill_keys(array_column(EtatDiffusion::cases(), 'value'), 0);

        foreach ($etats as $etat) {
            $bilan[$etat->value]++;
        }

        return $bilan;
    }

    /**
     * @return \App\Model\Table\AutorisationsTable
     */
    protected function autorisations(): AutorisationsTable
    {
        /** @var \App\Model\Table\AutorisationsTable */
        return $this->fetchTable('Autorisations');
    }

    /**
     * @param string|null $id Identifiant de la séance.
     * @return \App\Model\Entity\Shooting
     */
    protected function charger(?string $id): Shooting
    {
        /** @var \App\Model\Entity\Shooting|null $seance */
        $seance = $this->fetchTable('Shootings')->find()
            ->where(['Shootings.id' => (int)$id, 'Shootings.modele_id IS NOT' => null])
            ->contain(['Modeles' => ['Users'], 'Galeries'])
            ->first();

        if ($seance === null) {
            throw new NotFoundException();
        }

        return $seance;
    }
}
