<?php
declare(strict_types=1);

namespace App\Service\Instagram;

use App\Model\Entity\InstagramPublication;
use App\Model\Enum\EtatDiffusion;
use App\Model\Enum\StatutPublication;
use App\Model\Enum\UsageDiffusion;
use App\Model\Table\InstagramPublicationsTable;
use App\Service\Diffusion\AccordsDiffusion;
use Cake\I18n\DateTime;
use Cake\Log\Log;
use Cake\ORM\Locator\LocatorAwareTrait;
use Closure;
use Throwable;

/**
 * Publie une publication préparée dans le back-office.
 *
 * Sert les deux chemins : le bouton « Publier maintenant » et la tâche
 * planifiée `bin/cake instagram publier`. Dans les deux cas, la publication
 * est d'abord **réservée** (état `en_cours`), ce qui empêche une double
 * publication si les deux se croisent.
 *
 * Toute erreur est consignée sur la publication, qui passe en échec : le
 * photographe voit pourquoi dans le back-office, et peut corriger puis
 * réessayer.
 */
class PublicateurInstagram
{
    use LocatorAwareTrait;

    /**
     * Fonction d'attente entre deux interrogations d'Instagram.
     *
     * @var \Closure(int): void
     */
    protected Closure $attente;

    /**
     * @param \App\Service\Instagram\ConfigurationInstagram $configuration Configuration.
     * @param \App\Service\Instagram\ClientInstagram $client Client de l'API.
     * @param \App\Service\Instagram\PreparateurImage $preparateur Préparation des JPEG.
     * @param \Closure(int): void|null $attente Pause entre deux interrogations ; `sleep` par défaut.
     * @param int $essaisStatut Nombre d'interrogations avant d'abandonner.
     */
    public function __construct(
        protected ConfigurationInstagram $configuration,
        protected ClientInstagram $client,
        protected PreparateurImage $preparateur,
        ?Closure $attente = null,
        protected int $essaisStatut = 15,
    ) {
        $this->attente = $attente ?? static function (int $secondes): void {
            sleep($secondes);
        };
    }

    /**
     * Publicateur câblé sur la configuration et les dossiers de l'application.
     *
     * @return self
     */
    public static function parDefaut(): self
    {
        $configuration = new ConfigurationInstagram();

        return new self(
            $configuration,
            new ClientInstagram($configuration),
            new PreparateurImage(
                WWW_ROOT . 'media' . DIRECTORY_SEPARATOR . 'photos',
                WWW_ROOT . 'media' . DIRECTORY_SEPARATOR . 'instagram',
            ),
        );
    }

    /**
     * Ce qui empêche de publier, en clair. Vide si la publication est prête.
     *
     * @param \App\Model\Entity\InstagramPublication $publication Publication avec ses photos.
     * @return list<string>
     */
    public function verifier(InstagramPublication $publication): array
    {
        $problemes = $this->configuration->problemes();
        $photos = $publication->photos ?? [];

        if ($photos === []) {
            $problemes[] = __('Choisissez au moins une photo.');
        } elseif (count($photos) > InstagramPublicationsTable::PHOTOS_MAX) {
            $problemes[] = __(
                'Un carrousel compte au plus {0} photos : retirez-en {1}.',
                InstagramPublicationsTable::PHOTOS_MAX,
                count($photos) - InstagramPublicationsTable::PHOTOS_MAX,
            );
        }

        foreach ($photos as $photo) {
            if (!is_file($this->preparateur->source($photo))) {
                $problemes[] = __(
                    'Le fichier de la photo « {0} » est introuvable : régénérez ses dérivés.',
                    $photo->titre ?: $photo->fichier,
                );
            }
        }

        // Seul un refus exprimé arrête l'envoi ; une photo sans réponse est
        // signalée dans le formulaire, au photographe de juger. Vérifié aussi au
        // moment de publier : un modèle peut changer d'avis après la planification.
        $ids = array_values(array_filter(array_map(fn($photo): int => (int)$photo->id, $photos)));
        $etats = (new AccordsDiffusion())->etats($ids, UsageDiffusion::Reseaux);

        foreach ($photos as $photo) {
            if (($etats[(int)$photo->id] ?? null) === EtatDiffusion::Refuse) {
                $problemes[] = __(
                    'La photo « {0} » n\'est pas autorisée par son modèle sur les réseaux sociaux : retirez-la.',
                    $photo->titre ?: $photo->fichier,
                );
            }
        }

        $hashtags = InstagramPublicationsTable::compterHashtags((string)$publication->legende);

        if ($hashtags > InstagramPublicationsTable::HASHTAGS_MAX) {
            $problemes[] = __('La légende dépasse {0} mots-dièse.', InstagramPublicationsTable::HASHTAGS_MAX);
        }

        return $problemes;
    }

    /**
     * Publie immédiatement une publication.
     *
     * @param int $id Identifiant de la publication.
     * @param list<\App\Model\Enum\StatutPublication>|null $depuis États depuis lesquels la publier.
     * @return \App\Model\Entity\InstagramPublication La publication, publiée ou en échec.
     * @throws \App\Service\Instagram\InstagramException Si elle n'a pas pu être réservée.
     */
    public function publier(int $id, ?array $depuis = null): InstagramPublication
    {
        $table = $this->table();
        $depuis ??= [StatutPublication::Brouillon, StatutPublication::Planifiee, StatutPublication::Echec];

        if (!$table->reserver($id, $depuis)) {
            throw new InstagramException(__(
                'Cette publication est déjà en cours d\'envoi, ou n\'est plus publiable.',
            ));
        }

        $publication = $this->charger($id);
        $prefixe = sprintf('publication-%d-', $publication->id);

        try {
            $problemes = $this->verifier($publication);

            if ($problemes !== []) {
                throw new InstagramException(implode(' ', $problemes));
            }

            $publication->set('tentatives', $publication->tentatives + 1);

            $conteneur = $this->creerConteneur($publication, $prefixe);
            $publication->set('conteneur_id', $conteneur);
            $table->saveOrFail($publication, ['associated' => []]);

            $this->attendreConteneur($conteneur);
            $mediaId = $this->client->publier($conteneur);

            $publication->set('statut', StatutPublication::Publiee);
            $publication->set('media_id', $mediaId);
            $publication->set('publiee_le', DateTime::now());
            $publication->set('erreur', null);
            $publication->set('permalien', $this->permalien($mediaId));
            $table->saveOrFail($publication, ['associated' => []]);

            $this->preparateur->nettoyer($prefixe);
        } catch (Throwable $e) {
            $message = $e instanceof InstagramException
                ? $e->getMessage()
                : __('Erreur inattendue : {0}', $e->getMessage());

            Log::warning(sprintf('Publication Instagram %d en échec : %s', $publication->id, $e->getMessage()));

            $publication->set('statut', StatutPublication::Echec);
            $publication->set('erreur', $message);
            $table->saveOrFail($publication, ['associated' => []]);
        }

        return $publication;
    }

    /**
     * Publie tout ce qui est dû. C'est le travail de la tâche planifiée.
     *
     * @return array{publiees: int, echecs: int, debloquees: int}
     */
    public function publierDues(): array
    {
        $table = $this->table();
        $bilan = ['publiees' => 0, 'echecs' => 0, 'debloquees' => $table->debloquer()];

        $ids = $table->find('dues')->select(['id'])->all()->extract('id')->toList();

        foreach ($ids as $id) {
            try {
                // Depuis « planifiée » seulement : une publication remise en
                // brouillon entre-temps ne doit pas partir.
                $publication = $this->publier((int)$id, [StatutPublication::Planifiee]);
            } catch (InstagramException) {
                // Réservée par un autre processus entre la recherche et
                // maintenant : elle n'est pas à nous.
                continue;
            }

            if ($publication->statutCourant() === StatutPublication::Publiee) {
                $bilan['publiees']++;
            } else {
                $bilan['echecs']++;
            }
        }

        return $bilan;
    }

    /**
     * Prépare les images et crée le conteneur à publier.
     *
     * @param \App\Model\Entity\InstagramPublication $publication Publication.
     * @param string $prefixe Préfixe des fichiers préparés.
     * @return string Identifiant du conteneur à publier.
     */
    protected function creerConteneur(InstagramPublication $publication, string $prefixe): string
    {
        $photos = array_values($publication->photos);
        $ratio = PreparateurImage::ratioCible($photos);
        $urls = [];

        foreach ($photos as $rang => $photo) {
            $fichier = $this->preparateur->preparer(
                $photo,
                $ratio,
                $publication->cadrageCourant(),
                $prefixe . $rang . '-' . $photo->id,
            );
            $urls[] = $this->configuration->urlPublique() . '/media/instagram/' . $fichier;
        }

        $legende = $publication->legende !== null ? trim($publication->legende) : null;

        if (count($urls) === 1) {
            return $this->client->creerConteneurImage($urls[0], $legende);
        }

        $enfants = [];

        foreach ($urls as $url) {
            $enfant = $this->client->creerConteneurImage($url, null, true);
            // Chaque élément doit être prêt avant d'être rassemblé : un
            // conteneur parent créé trop tôt est refusé.
            $this->attendreConteneur($enfant);
            $enfants[] = $enfant;
        }

        return $this->client->creerConteneurCarrousel($enfants, $legende);
    }

    /**
     * Attend qu'Instagram ait fini de télécharger et de vérifier un conteneur.
     *
     * @param string $conteneurId Conteneur à surveiller.
     * @return void
     */
    protected function attendreConteneur(string $conteneurId): void
    {
        for ($essai = 1; $essai <= $this->essaisStatut; $essai++) {
            $statut = $this->client->statutConteneur($conteneurId);

            if ($statut === 'FINISHED' || $statut === 'PUBLISHED') {
                return;
            }

            if ($statut === 'ERROR' || $statut === 'EXPIRED') {
                throw new InstagramException(__(
                    'Instagram n\'a pas pu traiter l\'image (état {0}). Vérifiez qu\'elle est '
                    . 'accessible depuis Internet, puis réessayez.',
                    $statut,
                ));
            }

            ($this->attente)(2);
        }

        throw new InstagramException(__(
            'Instagram n\'a pas terminé la préparation de l\'image à temps. Réessayez dans quelques minutes.',
        ));
    }

    /**
     * Le permalien est un confort : son absence ne remet pas en cause une
     * publication déjà en ligne.
     *
     * @param string $mediaId Média publié.
     * @return string|null
     */
    protected function permalien(string $mediaId): ?string
    {
        try {
            return $this->client->permalien($mediaId);
        } catch (InstagramException) {
            return null;
        }
    }

    /**
     * @param int $id Identifiant.
     * @return \App\Model\Entity\InstagramPublication
     */
    protected function charger(int $id): InstagramPublication
    {
        /** @var \App\Model\Entity\InstagramPublication */
        return $this->table()->find()
            ->where(['InstagramPublications.id' => $id])
            ->contain(['Photos' => fn($q) => $q->orderBy(['InstagramPublicationsPhotos.ordre' => 'ASC'])])
            ->firstOrFail();
    }

    /**
     * @return \App\Model\Table\InstagramPublicationsTable
     */
    protected function table(): InstagramPublicationsTable
    {
        /** @var \App\Model\Table\InstagramPublicationsTable */
        return $this->fetchTable('InstagramPublications');
    }
}
