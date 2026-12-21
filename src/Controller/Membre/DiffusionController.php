<?php
declare(strict_types=1);

namespace App\Controller\Membre;

use App\Mailer\ModeleMailer;
use App\Model\Entity\Autorisation;
use App\Model\Entity\Shooting;
use App\Model\Enum\AccordPhoto;
use App\Model\Enum\UsageDiffusion;
use App\Model\Table\AutorisationsTable;
use App\Service\Diffusion\AccordsDiffusion;
use App\Service\Diffusion\TexteAutorisation;
use App\Service\Notification\Notifieur;
use Cake\Event\EventInterface;
use Cake\Http\Exception\BadRequestException;
use Cake\Http\Exception\NotFoundException;
use Cake\Http\Response;
use Cake\I18n\DateTime;
use Cake\Routing\Router;

/**
 * Ce que le modèle autorise pour les photos d'une séance.
 *
 * Seul le modèle de la séance y accède, pas même le photographe : personne ne
 * signe ni ne choisit à sa place.
 */
class DiffusionController extends AppController
{
    /**
     * @param \Cake\Event\EventInterface $event Événement de démarrage.
     * @return void
     */
    public function beforeFilter(EventInterface $event): void
    {
        parent::beforeFilter($event);

        // Les boutons de chaque photo partent par htmx, sans jeton de champs.
        $this->actionsJavascript(['decider']);
    }

    /**
     * Autorisation de la séance et photos à accepter ou refuser.
     *
     * @param string|null $id Identifiant de la séance.
     * @return void
     */
    public function voir(?string $id = null): void
    {
        $seance = $this->charger($id);
        $this->preparer($seance, $this->autorisations()->newEmptyEntity());
    }

    /**
     * @param string|null $id Identifiant de la séance.
     * @return \Cake\Http\Response|null
     */
    public function signer(?string $id = null): ?Response
    {
        $this->request->allowMethod('post');

        $seance = $this->charger($id);
        $donnees = $this->request->getData();
        /** @var \App\Model\Entity\Autorisation $autorisation */
        $autorisation = $this->autorisations()->newEntity($donnees);

        if (!hash_equals((new TexteAutorisation())->empreinte(), (string)($donnees['empreinte'] ?? ''))) {
            $this->Flash->error(__('Le texte de l\'autorisation vient de changer. Relisez-le avant de signer.'));
        } elseif ($autorisation->hasErrors()) {
            $this->Flash->error(__('L\'autorisation n\'est pas encore signée : vérifiez les champs signalés.'));
        } else {
            (new AccordsDiffusion())->signer($seance, $autorisation, $this->request->clientIp());
            $this->prevenir($seance, __('{0} a signé l\'autorisation de diffusion.', $seance->modele->nom));
            $this->Flash->success(__('Merci, votre autorisation est signée.'));

            return $this->redirect(['action' => 'voir', $seance->id]);
        }

        $this->preparer($seance, $autorisation);

        return $this->render('voir');
    }

    /**
     * Retire l'autorisation. Effet immédiat, sans validation du photographe.
     *
     * @param string|null $id Identifiant de la séance.
     * @return \Cake\Http\Response|null
     */
    public function retirer(?string $id = null): ?Response
    {
        $this->request->allowMethod('post');

        $seance = $this->charger($id);
        $autorisation = $this->autorisations()->courante((int)$seance->id, (int)$seance->modele_id);

        if ($autorisation !== null && !$autorisation->estRetiree()) {
            $autorisation->retiree_le = DateTime::now();
            $this->autorisations()->saveOrFail($autorisation);
            $this->prevenir($seance, __(
                '{0} a retiré son autorisation de diffusion. Les photos encore en ligne sont à retirer.',
                $seance->modele->nom,
            ));
        }

        $this->Flash->success(__('Votre autorisation est retirée. Le photographe est prévenu.'));

        return $this->redirect(['action' => 'voir', $seance->id]);
    }

    /**
     * Accepte ou refuse une photo.
     *
     * @param string|null $id Identifiant de la séance.
     * @param string|null $photoId Identifiant de la photo.
     * @return \Cake\Http\Response|null
     */
    public function decider(?string $id = null, ?string $photoId = null): ?Response
    {
        $this->request->allowMethod('post');

        $seance = $this->charger($id);
        $recu = $this->request->getData('accord');
        $accord = AccordPhoto::tryFrom(is_string($recu) ? $recu : '');

        if ($accord === null) {
            throw new BadRequestException();
        }

        $accords = new AccordsDiffusion();
        // Cherchée parmi celles qu'on lui montre : sans cela, un identifiant
        // quelconque permettrait de se prononcer sur la photo d'une autre personne.
        $photo = $accords->photosATrancher($seance)->where(['Photos.id' => (int)$photoId])->first();

        if ($photo === null) {
            throw new NotFoundException();
        }

        $dejaSignalees = $accords->refuseesEnLigne($seance);
        $accords->decider((int)$seance->modele_id, $photo->id, $accord);

        // Un courriel pour la première photo à retirer ; les suivantes
        // s'ajoutent à la liste de l'administration.
        if ($dejaSignalees === [] && $accords->refuseesEnLigne($seance) !== []) {
            $this->prevenir($seance, __('{0} refuse une photo encore en ligne.', $seance->modele->nom));
        }

        if ($this->request->is('htmx')) {
            $this->set(compact('seance', 'photo', 'accord'));

            return $this->render('/element/membre/choix_photo');
        }

        return $this->redirect(['action' => 'voir', $seance->id]);
    }

    /**
     * Accepte d'un coup les photos restantes.
     *
     * Seulement celles affichées quand le bouton a été pressé : une photo
     * ajoutée entre-temps n'a pas été vue, elle attend son propre choix.
     *
     * @param string|null $id Identifiant de la séance.
     * @return \Cake\Http\Response|null
     */
    public function toutAccepter(?string $id = null): ?Response
    {
        $this->request->allowMethod('post');

        $seance = $this->charger($id);
        $accords = new AccordsDiffusion();
        $vues = array_map('intval', explode(',', (string)$this->request->getData('photos')));
        $choix = $accords->choix((int)$seance->modele_id);
        $nombre = 0;

        foreach ($accords->photosATrancher($seance)->where(['Photos.id IN' => $vues])->all() as $photo) {
            if (!isset($choix[$photo->id])) {
                $accords->decider((int)$seance->modele_id, $photo->id, AccordPhoto::Accepte);
                $nombre++;
            }
        }

        $this->Flash->success(__('{0} photo(s) acceptée(s).', $nombre));
        $ancre = $this->request->getData('ancre');

        // Revenir à l'album traité plutôt qu'en haut d'une longue page.
        return $this->redirect(['action' => 'voir', $seance->id] + (
            is_string($ancre) && preg_match('/^[a-z0-9-]{1,40}$/', $ancre) ? ['#' => $ancre] : []
        ));
    }

    /**
     * @param \App\Model\Entity\Shooting $seance Séance.
     * @param \App\Model\Entity\Autorisation $saisie Formulaire de signature.
     * @return void
     */
    protected function preparer(Shooting $seance, Autorisation $saisie): void
    {
        $accords = new AccordsDiffusion();
        $texte = new TexteAutorisation();

        $this->set(compact('seance', 'saisie'));
        $this->set('autorisation', $this->autorisations()->courante((int)$seance->id, (int)$seance->modele_id));
        $photos = $accords->photosATrancher($seance)->all()->toList();
        $this->set('photos', $photos);
        $this->set('groupes', $accords->parAlbum($seance, $photos));
        $this->set('choix', $accords->choix((int)$seance->modele_id));
        $this->set('clauses', $texte->clauses());
        $this->set('empreinte', $texte->empreinte());
        $this->set('usages', UsageDiffusion::options());
        $this->set('durees', AutorisationsTable::DUREES);
        $this->set('title', 'Diffusion des photos — ' . $seance->titre);
    }

    /**
     * @param \App\Model\Entity\Shooting $seance Séance.
     * @param string $message Nouveauté, en une phrase.
     * @return void
     */
    protected function prevenir(Shooting $seance, string $message): void
    {
        $notifieur = new Notifieur();
        $lien = Router::url('/admin/diffusions/voir/' . $seance->id, true);

        $notifieur->envoyer(fn() => (new ModeleMailer())->send('suiviSeance', [
            $seance, __('Diffusion des photos'), $message, $notifieur->adressePhotographe(), $lien,
        ]), 'Accord de diffusion');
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
            ->contain(['Modeles'])
            ->first();

        if ($seance === null) {
            throw new NotFoundException();
        }

        $this->Authorization->authorize($seance, 'decider');

        return $seance;
    }

    /**
     * @return \App\Model\Table\AutorisationsTable
     */
    protected function autorisations(): AutorisationsTable
    {
        /** @var \App\Model\Table\AutorisationsTable */
        return $this->fetchTable('Autorisations');
    }
}
