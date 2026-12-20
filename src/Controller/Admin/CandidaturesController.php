<?php
declare(strict_types=1);

namespace App\Controller\Admin;

use App\Model\Entity\Candidature;
use App\Model\Enum\StatutCandidature;
use App\Service\Candidature\AccueilModele;
use App\Service\Candidature\PhotosCandidature;
use App\Service\Compte\LienAcces;
use App\Service\Notification\Notifieur;
use App\Service\Seance\CreateurSeance;
use Cake\Http\Exception\NotFoundException;
use Cake\Http\Response;
use RuntimeException;

/**
 * Candidatures reçues par « Poser pour moi ».
 *
 * Comme les messages de contact, elles se lisent et se tranchent, sans se
 * modifier : ce que la personne a écrit reste tel quel.
 */
class CandidaturesController extends AppController
{
    /**
     * @return void
     */
    public function index(): void
    {
        $statut = StatutCandidature::tryFrom((string)$this->request->getQuery('statut', ''));
        $requete = $this->fetchTable('Candidatures')->find()
            ->contain(['CandidaturePhotos'])
            ->orderBy(['Candidatures.created' => 'DESC']);

        if ($statut !== null) {
            $requete->where(['Candidatures.statut' => $statut]);
        }

        $this->set('candidatures', $this->paginate($requete, ['limit' => 30]));
        $this->set(compact('statut'));
        $this->set('title', 'Candidatures');
    }

    /**
     * @param string|null $id Identifiant de la candidature.
     * @return void
     */
    public function voir(?string $id = null): void
    {
        $candidature = $this->charger($id);

        $this->set(compact('candidature'));
        $this->set('compteExistant', $this->fetchTable('Users')->exists(['email' => $candidature->email]));
        $this->set('title', 'Candidature de ' . $candidature->nom_complet);
    }

    /**
     * Sert une photo, gardée hors de `webroot/`.
     *
     * @param \App\Service\Candidature\PhotosCandidature $photos Rangement des photos.
     * @param string|null $id Identifiant de la photo.
     * @return \Cake\Http\Response
     */
    public function photo(PhotosCandidature $photos, ?string $id = null): Response
    {
        /** @var \App\Model\Entity\CandidaturePhoto|null $photo */
        $photo = $this->fetchTable('CandidaturePhotos')->find()->where(['id' => (int)$id])->first();
        $chemin = $photo === null ? null : $photos->fichier($photo);

        if ($chemin === null) {
            throw new NotFoundException();
        }

        return $this->response
            ->withFile($chemin)
            ->withType($photos->type($photo))
            ->withHeader('X-Content-Type-Options', 'nosniff')
            // Aucun cache partagé ne doit garder la photo d'un candidat.
            ->withHeader('Cache-Control', 'private, max-age=3600');
    }

    /**
     * Accepte : compte membre, fiche modèle, et lien pour choisir son mot de passe.
     *
     * @param string|null $id Identifiant de la candidature.
     * @return \Cake\Http\Response|null
     */
    public function accepter(?string $id = null): ?Response
    {
        $this->request->allowMethod('post');

        $candidature = $this->charger($id);
        $retour = ['action' => 'voir', $candidature->id];

        if ($candidature->statut === StatutCandidature::Acceptee) {
            $this->Flash->info(__('Cette candidature est déjà acceptée.'));

            return $this->redirect($retour);
        }

        try {
            $accueil = (new AccueilModele())->accepter($candidature);
        } catch (RuntimeException $e) {
            $this->Flash->error($e->getMessage());

            return $this->redirect($retour);
        }

        $compte = $accueil['compte'];

        if (!$accueil['nouveau']) {
            (new Notifieur())->signaler(
                $compte,
                __('Votre candidature est acceptée : votre fiche modèle est ouverte.'),
                '/membre/fiche',
            );
            $this->Flash->success(__('Candidature acceptée et reliée au compte existant {0}.', $compte->email));

            return $this->redirect($retour);
        }

        $acces = new LienAcces();
        $lien = $acces->creer($compte);

        if ((new Notifieur())->envoyer(fn() => $acces->envoyer($compte, $lien), 'Accès modèle')) {
            $this->Flash->success(__(
                'Compte créé. {0} a reçu un lien pour choisir son mot de passe, valable {1} jours.',
                $compte->email,
                LienAcces::JOURS,
            ));
        } else {
            $this->Flash->error(__('Compte créé, mais le courriel n\'est pas parti. Lien à transmettre : {0}', $lien));
        }

        return $this->redirect($retour);
    }

    /**
     * Prépare la séance : fiche de préparation, moodboard et liste à cocher.
     *
     * @param string|null $id Identifiant de la candidature.
     * @return \Cake\Http\Response|null
     */
    public function creerSeance(?string $id = null): ?Response
    {
        $this->request->allowMethod('post');

        $candidature = $this->charger($id);

        if ($candidature->shooting_id !== null) {
            return $this->redirect(['controller' => 'Shootings', 'action' => 'modifier', $candidature->shooting_id]);
        }

        if ($candidature->statut !== StatutCandidature::Acceptee) {
            $this->Flash->error(__('Acceptez d\'abord la candidature.'));

            return $this->redirect(['action' => 'voir', $candidature->id]);
        }

        try {
            $seance = (new CreateurSeance())->depuisCandidature($candidature);
        } catch (RuntimeException $e) {
            $this->Flash->error($e->getMessage());

            return $this->redirect(['action' => 'voir', $candidature->id]);
        }

        $this->Flash->success(__('Séance et moodboard créés, hors ligne. Proposez maintenant des dates au modèle.'));

        return $this->redirect(['controller' => 'Shootings', 'action' => 'modifier', $seance->id]);
    }

    /**
     * Classe la candidature comme refusée. Rien n'est envoyé à la personne :
     * c'est au photographe de choisir ses mots.
     *
     * @param string|null $id Identifiant de la candidature.
     * @return \Cake\Http\Response|null
     */
    public function refuser(?string $id = null): ?Response
    {
        $this->request->allowMethod('post');

        $candidature = $this->charger($id);

        if ($candidature->statut === StatutCandidature::Acceptee) {
            $this->Flash->error(__('Cette candidature a déjà donné lieu à un compte.'));

            return $this->redirect(['action' => 'voir', $candidature->id]);
        }

        $candidature->statut = StatutCandidature::Refusee;
        $this->fetchTable('Candidatures')->saveOrFail($candidature);
        $this->Flash->success(__('Candidature refusée. Aucun message n\'a été envoyé.'));

        return $this->redirect(['action' => 'voir', $candidature->id]);
    }

    /**
     * Efface la candidature et ses photos. Le compte créé, lui, demeure.
     *
     * @param \App\Service\Candidature\PhotosCandidature $photos Rangement des photos.
     * @param string|null $id Identifiant de la candidature.
     * @return \Cake\Http\Response|null
     */
    public function supprimer(PhotosCandidature $photos, ?string $id = null): ?Response
    {
        $this->request->allowMethod('post');

        if ($photos->supprimer($this->charger($id))) {
            $this->Flash->success(__('Candidature et photos supprimées.'));
        } else {
            $this->Flash->error(__('La candidature n\'a pas pu être supprimée.'));
        }

        return $this->redirect(['action' => 'index']);
    }

    /**
     * @param string|null $id Identifiant de la candidature.
     * @return \App\Model\Entity\Candidature
     */
    protected function charger(?string $id): Candidature
    {
        /** @var \App\Model\Entity\Candidature|null $candidature */
        $candidature = $this->fetchTable('Candidatures')->find()
            ->where(['Candidatures.id' => (int)$id])
            ->contain(['CandidaturePhotos', 'Users'])
            ->first();

        if ($candidature === null) {
            throw new NotFoundException();
        }

        return $candidature;
    }
}
