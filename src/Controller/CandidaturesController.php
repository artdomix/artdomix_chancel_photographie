<?php
declare(strict_types=1);

namespace App\Controller;

use App\Mailer\ModeleMailer;
use App\Model\Entity\Candidature;
use App\Model\Enum\ExperienceModele;
use App\Model\Enum\TypeSeance;
use App\Model\Table\CandidaturesTable;
use App\Service\Candidature\PhotosCandidature;
use App\Service\Notification\Notifieur;
use Cake\Event\EventInterface;
use Cake\Http\Response;
use Cake\Routing\Router;

/**
 * Candidature « Poser pour moi ».
 */
class CandidaturesController extends AppController
{
    /**
     * @var \App\Model\Table\CandidaturesTable
     */
    protected CandidaturesTable $Candidatures;

    /**
     * @param \Cake\Event\EventInterface $event Événement de démarrage.
     * @return void
     */
    public function beforeFilter(EventInterface $event): void
    {
        parent::beforeFilter($event);

        /** @var \App\Model\Table\CandidaturesTable $candidatures */
        $candidatures = $this->fetchTable('Candidatures');
        $this->Candidatures = $candidatures;
        $this->autoriserPublic(['deposer']);

        // Même protection que le formulaire de contact : l'accusé de réception
        // part vers une adresse saisie par un inconnu.
        if ($this->Authentication->getIdentity() === null) {
            $this->Candidatures->addBehavior('Captcha.Captcha');
            $this->Candidatures->addBehavior('Captcha.PassiveCaptcha');
        }
    }

    /**
     * @param \App\Service\Candidature\PhotosCandidature $photos Rangement des photos.
     * @return \Cake\Http\Response|null
     */
    public function deposer(PhotosCandidature $photos): ?Response
    {
        $candidature = $this->Candidatures->newEmptyEntity();
        $erreurPhotos = null;

        if ($this->request->is('post')) {
            $fichiers = $photos->recues($this->request->getData('photos'));
            $erreurPhotos = $photos->erreur($fichiers);

            $candidature = $this->Candidatures->patchEntity($candidature, $this->request->getData());
            $candidature->ip = $this->request->clientIp();

            if ($erreurPhotos === null && $this->enregistrer($candidature, $fichiers, $photos)) {
                $this->prevenir($candidature);
                $this->Flash->success(__('Merci, votre candidature a bien été envoyée.'));

                return $this->redirect(['action' => 'deposer']);
            }

            $this->Flash->error(__('La candidature n\'a pas pu être envoyée, merci de vérifier le formulaire.'));
        }

        $this->set(compact('candidature', 'erreurPhotos'));
        $this->set('types', TypeSeance::options());
        $this->set('experiences', ExperienceModele::options());
        $this->set('maxPhotos', PhotosCandidature::MAX_PHOTOS);
        $this->set('maxMo', PhotosCandidature::MAX_MO);
        $this->set('title', 'Poser pour moi — Chancel Photographie');

        return null;
    }

    /**
     * Enregistre la candidature et ses photos ensemble.
     *
     * @param \App\Model\Entity\Candidature $candidature Candidature.
     * @param list<\Psr\Http\Message\UploadedFileInterface> $fichiers Photos contrôlées.
     * @param \App\Service\Candidature\PhotosCandidature $photos Rangement des photos.
     * @return bool
     */
    protected function enregistrer(Candidature $candidature, array $fichiers, PhotosCandidature $photos): bool
    {
        return (bool)$this->Candidatures->getConnection()->transactional(
            function () use ($candidature, $fichiers, $photos): bool {
                if (!$this->Candidatures->save($candidature)) {
                    return false;
                }

                $photos->ranger($candidature, $fichiers);

                return true;
            },
        );
    }

    /**
     * @param \App\Model\Entity\Candidature $candidature Candidature enregistrée.
     * @return void
     */
    protected function prevenir(Candidature $candidature): void
    {
        $notifieur = new Notifieur();
        $photographe = $notifieur->adressePhotographe();
        $lien = Router::url('/admin/candidatures/voir/' . $candidature->id, true);

        $notifieur->envoyer(
            fn() => (new ModeleMailer())->send('candidature', [$candidature, $photographe, $lien]),
            'Candidature au photographe',
        );
        $notifieur->envoyer(
            fn() => (new ModeleMailer())->send('accuseCandidature', [$candidature, $photographe]),
            'Accusé de réception de candidature',
        );
    }
}
