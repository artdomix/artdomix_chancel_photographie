<?php
declare(strict_types=1);

namespace App\Service\Candidature;

use App\Model\Entity\Candidature;
use App\Model\Entity\CandidaturePhoto;
use App\Service\Image\UploadValidator;
use Cake\ORM\Locator\LocatorAwareTrait;
use Cake\Utility\Text;
use Psr\Http\Message\UploadedFileInterface;
use Throwable;

/**
 * Photos envoyées par les candidats : contrôle, rangement, effacement.
 *
 * Elles restent dans `storage/`, hors de `webroot/` : aucune adresse ne permet
 * de les atteindre sans passer par l'administration. Aucun dérivé n'est produit,
 * un inconnu ne doit pas pouvoir faire travailler le serveur à volonté.
 */
class PhotosCandidature
{
    use LocatorAwareTrait;

    /**
     * Nombre de photos par candidature.
     */
    public const MAX_PHOTOS = 5;

    /**
     * Poids d'une photo, en mégaoctets.
     */
    public const MAX_MO = 8;

    /**
     * Formats lisibles par tous les navigateurs : la photo est montrée telle
     * quelle dans l'administration.
     *
     * @var array<string, string>
     */
    protected const TYPES = ['jpg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'];

    /**
     * @param string $dossier Dossier de rangement.
     * @param \App\Service\Image\UploadValidator $validateur Contrôle des fichiers.
     */
    public function __construct(
        protected string $dossier,
        protected UploadValidator $validateur,
    ) {
    }

    /**
     * Écarte les champs laissés vides.
     *
     * @param mixed $recus Contenu du champ de fichiers.
     * @return list<\Psr\Http\Message\UploadedFileInterface>
     */
    public function recues(mixed $recus): array
    {
        return array_values(array_filter(
            is_array($recus) ? $recus : [$recus],
            static fn($f): bool => $f instanceof UploadedFileInterface && $f->getError() !== UPLOAD_ERR_NO_FILE,
        ));
    }

    /**
     * @param list<\Psr\Http\Message\UploadedFileInterface> $fichiers Fichiers reçus.
     * @return string|null Première erreur, ou null si tout est acceptable.
     */
    public function erreur(array $fichiers): ?string
    {
        if (count($fichiers) > self::MAX_PHOTOS) {
            return __('Choisissez {0} photos au maximum.', self::MAX_PHOTOS);
        }

        foreach ($fichiers as $fichier) {
            $erreurs = $this->validateur->valider($fichier);

            if ($erreurs !== []) {
                return $erreurs[0];
            }

            if (!isset(self::TYPES[$this->validateur->extension($fichier)])) {
                return __('Les photos doivent être au format JPEG, PNG ou WebP.');
            }
        }

        return null;
    }

    /**
     * Range les photos d'une candidature déjà enregistrée.
     *
     * @param \App\Model\Entity\Candidature $candidature Candidature.
     * @param list<\Psr\Http\Message\UploadedFileInterface> $fichiers Fichiers contrôlés.
     * @return void
     */
    public function ranger(Candidature $candidature, array $fichiers): void
    {
        if ($fichiers !== [] && !is_dir($this->dossier)) {
            mkdir($this->dossier, 0755, true);
        }

        $table = $this->fetchTable('CandidaturePhotos');

        foreach ($fichiers as $fichier) {
            // Nom tiré au sort : celui du visiteur peut contenir n'importe quoi.
            $nom = str_replace('-', '', Text::uuid()) . '.' . $this->validateur->extension($fichier);
            $fichier->moveTo($this->chemin($nom));

            $photo = $table->newEmptyEntity();
            $photo->patch(['candidature_id' => $candidature->id, 'fichier' => $nom], ['guard' => false]);

            try {
                $table->saveOrFail($photo);
            } catch (Throwable $e) {
                $this->effacer($nom);

                throw $e;
            }
        }
    }

    /**
     * Supprime une candidature et ses fichiers.
     *
     * @param \App\Model\Entity\Candidature $candidature Candidature.
     * @return bool
     */
    public function supprimer(Candidature $candidature): bool
    {
        // Relevés avant la suppression : la base efface les lignes en cascade.
        $fichiers = $this->fetchTable('CandidaturePhotos')->find()
            ->where(['candidature_id' => $candidature->id])
            ->all()
            ->extract('fichier')
            ->toList();

        if (!$this->fetchTable('Candidatures')->delete($candidature)) {
            return false;
        }

        array_map($this->effacer(...), $fichiers);

        return true;
    }

    /**
     * @param \App\Model\Entity\CandidaturePhoto $photo Photo.
     * @return string|null Chemin du fichier, ou null s'il a disparu.
     */
    public function fichier(CandidaturePhoto $photo): ?string
    {
        $chemin = $this->chemin($photo->fichier);

        return is_file($chemin) ? $chemin : null;
    }

    /**
     * @param \App\Model\Entity\CandidaturePhoto $photo Photo.
     * @return string
     */
    public function type(CandidaturePhoto $photo): string
    {
        return self::TYPES[pathinfo($photo->fichier, PATHINFO_EXTENSION)] ?? 'application/octet-stream';
    }

    /**
     * @param string $nom Nom du fichier.
     * @return string
     */
    protected function chemin(string $nom): string
    {
        return $this->dossier . DIRECTORY_SEPARATOR . basename($nom);
    }

    /**
     * @param string $nom Nom du fichier.
     * @return void
     */
    protected function effacer(string $nom): void
    {
        $chemin = $this->chemin($nom);

        if (file_exists($chemin)) {
            unlink($chemin);
        }
    }
}
