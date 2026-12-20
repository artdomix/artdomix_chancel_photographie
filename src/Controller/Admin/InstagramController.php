<?php
declare(strict_types=1);

namespace App\Controller\Admin;

use App\Model\Entity\InstagramPublication;
use App\Model\Enum\CadrageInstagram;
use App\Model\Enum\StatutPublication;
use App\Model\Enum\UsageDiffusion;
use App\Model\Table\InstagramPublicationsTable;
use App\Service\Association\AssociateurPhotos;
use App\Service\Association\Liaison;
use App\Service\Diffusion\AccordsDiffusion;
use App\Service\Instagram\ClientInstagram;
use App\Service\Instagram\ConfigurationInstagram;
use App\Service\Instagram\InstagramException;
use App\Service\Instagram\PreparateurImage;
use App\Service\Instagram\PublicateurInstagram;
use Cake\Http\Exception\NotFoundException;
use Cake\Http\Response;
use Cake\I18n\DateTime;
use Exception;

/**
 * Préparation, planification et publication des posts Instagram.
 *
 * Le parcours : créer un brouillon (ou partir d'une photo), choisir les photos
 * avec l'écran de sélection commun, rédiger la légende, puis soit publier
 * tout de suite, soit planifier — c'est alors la tâche `bin/cake instagram
 * publier` qui publie à l'heure dite.
 */
class InstagramController extends AppController
{
    protected InstagramPublicationsTable $Publications;

    protected ConfigurationInstagram $configuration;

    /**
     * @return void
     */
    public function initialize(): void
    {
        parent::initialize();

        /** @var \App\Model\Table\InstagramPublicationsTable $table */
        $table = $this->fetchTable('InstagramPublications');
        $this->Publications = $table;
        $this->configuration = new ConfigurationInstagram();
    }

    /**
     * Tableau des publications : à venir, brouillons, échecs, historique.
     *
     * @return void
     */
    public function index(): void
    {
        $avecPhotos = ['Photos' => fn($q) => $q->orderBy(['InstagramPublicationsPhotos.ordre' => 'ASC'])];
        $parStatut = fn(StatutPublication $statut) => $this->Publications->find()
            ->where(['InstagramPublications.statut' => $statut->value])
            ->contain($avecPhotos);

        $this->set([
            'planifiees' => $parStatut(StatutPublication::Planifiee)
                ->orderBy(['InstagramPublications.planifiee_le' => 'ASC'])->all(),
            'brouillons' => $parStatut(StatutPublication::Brouillon)
                ->orderBy(['InstagramPublications.modified' => 'DESC'])->all(),
            'echecs' => $parStatut(StatutPublication::Echec)
                ->orderBy(['InstagramPublications.modified' => 'DESC'])->all(),
            'enCours' => $parStatut(StatutPublication::EnCours)->all(),
            'publiees' => $parStatut(StatutPublication::Publiee)
                ->orderBy(['InstagramPublications.publiee_le' => 'DESC'])->limit(30)->all(),
            'enRetard' => $this->Publications->find('dues', maintenant: DateTime::now()->subMinutes(15))->count(),
            'problemes' => $this->configuration->problemes(),
            'fuseau' => $this->configuration->fuseau(),
        ]);
        $this->set('title', 'Instagram');
    }

    /**
     * Création ou modification d'une publication.
     *
     * Deux intentions possibles à l'envoi du formulaire : enregistrer un
     * brouillon, ou planifier. Publier tout de suite passe par `publier()`,
     * une fois le brouillon enregistré.
     *
     * @param string|null $id Identifiant, ou null pour une création.
     * @param \App\Service\Instagram\PublicateurInstagram|null $publicateur Service de publication.
     * @return \Cake\Http\Response|null
     */
    public function modifier(?string $id = null, ?PublicateurInstagram $publicateur = null): ?Response
    {
        $publication = $id === null ? $this->Publications->newEmptyEntity() : $this->charger($id);

        if (!$publication->isNew() && !$publication->statutCourant()->estModifiable()) {
            $this->Flash->error(__('Une publication en ligne ou en cours d\'envoi ne se modifie plus.'));

            return $this->redirect(['action' => 'index']);
        }

        if ($this->request->is(['post', 'put', 'patch'])) {
            $donnees = $this->request->getData();
            $intention = (string)($donnees['intention'] ?? 'brouillon');
            $donnees['planifiee_le'] = $this->versUtc((string)($donnees['planifiee_le'] ?? ''));

            $this->Publications->patchEntity($publication, $donnees, [
                'fields' => ['legende', 'cadrage', 'planifiee_le'],
            ]);

            if ($publication->isNew()) {
                $publication->set('user_id', $this->Authentication->getIdentity()?->getIdentifier());
            }

            $publication->set('statut', StatutPublication::Brouillon);
            $publication->set('erreur', null);

            if ($intention === 'planifier') {
                $refus = $this->refusPlanification($publication, $publicateur ?? PublicateurInstagram::parDefaut());

                if ($refus !== null) {
                    $this->Flash->error($refus);
                    $this->preparerFormulaire($publication);

                    return null;
                }

                $publication->set('statut', StatutPublication::Planifiee);
            }

            if ($this->Publications->save($publication, ['associated' => []])) {
                return $this->apresEnregistrement($publication, $intention);
            }

            $this->Flash->error(__("La publication n'a pas pu être enregistrée. Vérifiez les champs signalés."));
        }

        $this->preparerFormulaire($publication);

        return null;
    }

    /**
     * Crée un brouillon à partir d'une photo de la photothèque.
     *
     * La légende part du titre et de la description de la photo, et ses tags
     * deviennent des mots-dièse : il reste à relire plutôt qu'à tout écrire.
     *
     * @param string|null $photoId Identifiant de la photo.
     * @return \Cake\Http\Response|null
     */
    public function depuisPhoto(?string $photoId = null): ?Response
    {
        $this->request->allowMethod('post');

        $photo = $this->fetchTable('Photos')->find()
            ->where(['Photos.id' => (int)$photoId])
            ->contain(['Tags'])
            ->first();

        if ($photo === null) {
            throw new NotFoundException();
        }

        $publication = $this->Publications->newEntity([
            'legende' => $this->legendeProposee($photo),
            'cadrage' => CadrageInstagram::Marges->value,
        ]);
        $publication->set('statut', StatutPublication::Brouillon);
        $publication->set('user_id', $this->Authentication->getIdentity()?->getIdentifier());
        $this->Publications->saveOrFail($publication);

        (new AssociateurPhotos())->attacherPlusieurs(Liaison::pour('instagram'), $publication->id, [$photo->id]);

        $this->Flash->success(__('Brouillon créé. Relisez la légende, puis publiez ou planifiez.'));

        return $this->redirect(['action' => 'modifier', $publication->id]);
    }

    /**
     * Publie tout de suite.
     *
     * @param string|null $id Identifiant de la publication.
     * @param \App\Service\Instagram\PublicateurInstagram|null $publicateur Service de publication.
     * @return \Cake\Http\Response|null
     */
    public function publier(?string $id = null, ?PublicateurInstagram $publicateur = null): ?Response
    {
        $this->request->allowMethod('post');
        $publicateur ??= PublicateurInstagram::parDefaut();
        $publication = $this->charger((string)$id);

        try {
            $publication = $publicateur->publier($publication->id);
        } catch (InstagramException $e) {
            $this->Flash->error($e->getMessage());

            return $this->redirect(['action' => 'index']);
        }

        if ($publication->statutCourant() === StatutPublication::Publiee) {
            $this->Flash->success(__('Publié sur Instagram.'));
        } else {
            $this->Flash->error(__('La publication a échoué : {0}', (string)$publication->erreur));
        }

        return $this->redirect(['action' => 'index']);
    }

    /**
     * Annule une planification : la publication redevient un brouillon.
     *
     * @param string|null $id Identifiant de la publication.
     * @return \Cake\Http\Response|null
     */
    public function annuler(?string $id = null): ?Response
    {
        $this->request->allowMethod('post');

        $modifiees = $this->Publications->updateAll(
            ['statut' => StatutPublication::Brouillon->value],
            ['id' => (int)$id, 'statut' => StatutPublication::Planifiee->value],
        );

        if ($modifiees === 1) {
            $this->Flash->success(__('Planification annulée : la publication est revenue en brouillon.'));
        } else {
            $this->Flash->error(__("Cette publication n'est plus planifiée."));
        }

        return $this->redirect(['action' => 'index']);
    }

    /**
     * Supprime une publication du back-office.
     *
     * @param string|null $id Identifiant de la publication.
     * @return \Cake\Http\Response|null
     */
    public function supprimer(?string $id = null): ?Response
    {
        $this->request->allowMethod(['post', 'delete']);
        $publication = $this->charger((string)$id);

        if ($publication->statutCourant() === StatutPublication::EnCours) {
            $this->Flash->error(__('Une publication en cours d\'envoi ne peut pas être supprimée.'));

            return $this->redirect(['action' => 'index']);
        }

        $this->Publications->delete($publication);

        // La suppression n'atteint pas Instagram : le dire évite de croire le
        // post retiré du compte.
        $this->Flash->success($publication->statutCourant() === StatutPublication::Publiee
            ? __('Retirée du back-office. Le post reste en ligne sur Instagram.')
            : __('Publication supprimée.'));

        return $this->redirect(['action' => 'index']);
    }

    /**
     * Vérifie que le compte et le jeton configurés sont acceptés par Instagram.
     *
     * @return \Cake\Http\Response|null
     */
    public function verifier(): ?Response
    {
        $this->request->allowMethod('post');

        if (!$this->configuration->estConfiguree()) {
            $this->Flash->error(__('Le compte Instagram n\'est pas configuré.'));

            return $this->redirect(['action' => 'index']);
        }

        try {
            $nom = (new ClientInstagram($this->configuration))->nomDuCompte();
            $this->Flash->success(__('Connexion établie avec le compte @{0}.', $nom));
        } catch (InstagramException $e) {
            $this->Flash->error($e->getMessage());
        }

        return $this->redirect(['action' => 'index']);
    }

    /**
     * Publie à la main ce qui est dû — le recours quand la tâche planifiée
     * n'est pas en place ou a cessé de tourner.
     *
     * @param \App\Service\Instagram\PublicateurInstagram|null $publicateur Service de publication.
     * @return \Cake\Http\Response|null
     */
    public function publierDues(?PublicateurInstagram $publicateur = null): ?Response
    {
        $this->request->allowMethod('post');
        $bilan = ($publicateur ?? PublicateurInstagram::parDefaut())->publierDues();

        $this->Flash->success(__(
            '{0} publication(s) mise(s) en ligne, {1} en échec.',
            $bilan['publiees'],
            $bilan['echecs'],
        ));

        return $this->redirect(['action' => 'index']);
    }

    /**
     * Raison pour laquelle la publication ne peut pas être planifiée, ou null.
     *
     * @param \App\Model\Entity\InstagramPublication $publication Publication patchée.
     * @param \App\Service\Instagram\PublicateurInstagram $publicateur Service de publication.
     * @return string|null
     */
    protected function refusPlanification(InstagramPublication $publication, PublicateurInstagram $publicateur): ?string
    {
        if ($publication->planifiee_le === null) {
            return __('Indiquez la date et l\'heure de publication.');
        }

        if ($publication->planifiee_le->isPast()) {
            return __('La date de publication est déjà passée : choisissez une date à venir, ou publiez maintenant.');
        }

        if ($publication->isNew()) {
            return __('Enregistrez d\'abord le brouillon et choisissez ses photos.');
        }

        $this->Publications->loadInto($publication, [
            'Photos' => fn($q) => $q->orderBy(['InstagramPublicationsPhotos.ordre' => 'ASC']),
        ]);
        $problemes = $publicateur->verifier($publication);

        return $problemes === [] ? null : implode(' ', $problemes);
    }

    /**
     * @param \App\Model\Entity\InstagramPublication $publication Publication enregistrée.
     * @param string $intention Intention exprimée à l'envoi.
     * @return \Cake\Http\Response
     */
    protected function apresEnregistrement(InstagramPublication $publication, string $intention): Response
    {
        if ($intention === 'planifier') {
            $this->Flash->success(__(
                'Publication planifiée le {0}.',
                $publication->planifiee_le?->setTimezone($this->configuration->fuseau())->format('d/m/Y à H:i'),
            ));

            return $this->redirect(['action' => 'index']);
        }

        $nbPhotos = $this->fetchTable('InstagramPublicationsPhotos')->find()
            ->where(['instagram_publication_id' => $publication->id])
            ->count();

        // Un brouillon neuf n'a pas encore de photos : on enchaîne sur leur
        // choix plutôt que de laisser le photographe chercher le bouton.
        if ($nbPhotos === 0) {
            $this->Flash->success(__('Brouillon enregistré. Choisissez maintenant les photos.'));

            return $this->redirect([
                'controller' => 'SelectionPhotos',
                'action' => 'index',
                'instagram',
                $publication->id,
            ]);
        }

        $this->Flash->success(__('Brouillon enregistré.'));

        return $this->redirect(['action' => 'modifier', $publication->id]);
    }

    /**
     * @param \App\Model\Entity\InstagramPublication $publication Publication éditée.
     * @return void
     */
    protected function preparerFormulaire(InstagramPublication $publication): void
    {
        // Lues par la jonction plutôt que par `loadInto()` : l'entité porte peut-
        // être une saisie refusée, qu'un rechargement effacerait du formulaire.
        $photos = $publication->isNew() ? [] : $this->fetchTable('InstagramPublicationsPhotos')->find()
            ->where(['InstagramPublicationsPhotos.instagram_publication_id' => $publication->id])
            ->contain(['Photos'])
            ->orderBy(['InstagramPublicationsPhotos.ordre' => 'ASC'])
            ->all()
            ->extract('photo')
            ->toList();

        $this->set([
            'publication' => $publication,
            'photos' => $photos,
            'etatsDiffusion' => (new AccordsDiffusion())->etats(
                array_map(fn($photo): int => $photo->id, $photos),
                UsageDiffusion::Reseaux,
            ),
            'ratio' => PreparateurImage::ratioCible($photos),
            'cadrages' => CadrageInstagram::options(),
            'problemes' => $this->configuration->problemes(),
            'planifieeLocale' => $publication->planifiee_le?->setTimezone($this->configuration->fuseau())
                ->format('Y-m-d\TH:i'),
            'fuseau' => $this->configuration->fuseau(),
            'legendeMax' => InstagramPublicationsTable::LEGENDE_MAX,
            'hashtagsMax' => InstagramPublicationsTable::HASHTAGS_MAX,
            'photosMax' => InstagramPublicationsTable::PHOTOS_MAX,
        ]);
        $this->set('title', $publication->isNew() ? 'Nouvelle publication Instagram' : 'Publication Instagram');
        $this->render('modifier');
    }

    /**
     * Convertit la date saisie, dans le fuseau du photographe, en UTC.
     *
     * Le champ `datetime-local` n'emporte aucun fuseau : « 18:00 » saisi à
     * Paris doit partir à 18:00 heure de Paris, pas à 18:00 UTC.
     *
     * @param string $saisie Valeur du champ, au format `AAAA-MM-JJTHH:MM`.
     * @return \Cake\I18n\DateTime|null
     */
    protected function versUtc(string $saisie): ?DateTime
    {
        if (trim($saisie) === '') {
            return null;
        }

        try {
            return (new DateTime($saisie, $this->configuration->fuseau()))->setTimezone('UTC');
        } catch (Exception) {
            return null;
        }
    }

    /**
     * Légende de départ pour une photo : titre, description, mots-dièse.
     *
     * @param \App\Model\Entity\Photo $photo Photo d'origine.
     * @return string
     */
    protected function legendeProposee(object $photo): string
    {
        $morceaux = array_filter([
            (string)($photo->titre ?? ''),
            (string)($photo->description ?? ''),
        ]);

        $hashtags = [];

        foreach ($photo->tags ?? [] as $tag) {
            // Un mot-dièse ne tolère ni espace ni ponctuation : « Noir et blanc »
            // devient #noiretblanc.
            $mot = preg_replace('/[^\p{L}\p{N}_]+/u', '', mb_strtolower((string)$tag->nom));

            if ($mot !== null && $mot !== '') {
                $hashtags[] = '#' . $mot;
            }
        }

        if ($hashtags !== []) {
            $hashtags = array_slice(array_unique($hashtags), 0, InstagramPublicationsTable::HASHTAGS_MAX);
            $morceaux[] = implode(' ', $hashtags);
        }

        return implode("\n\n", $morceaux);
    }

    /**
     * @param string|null $id Identifiant de la publication.
     * @return \App\Model\Entity\InstagramPublication
     */
    protected function charger(?string $id): InstagramPublication
    {
        $publication = $this->Publications->find()
            ->where(['InstagramPublications.id' => (int)$id])
            ->first();

        if ($publication === null) {
            throw new NotFoundException();
        }

        /** @var \App\Model\Entity\InstagramPublication */
        return $publication;
    }
}
