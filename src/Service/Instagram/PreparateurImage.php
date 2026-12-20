<?php
declare(strict_types=1);

namespace App\Service\Instagram;

use App\Model\Entity\Photo;
use App\Model\Enum\CadrageInstagram;
use App\Service\Image\DerivativeGenerator;
use Intervention\Image\ImageManager;

/**
 * Prépare les images envoyées à Instagram.
 *
 * Instagram n'accepte que du JPEG, dans des proportions comprises entre 4:5
 * (portrait) et 1,91:1 (paysage), et recadre lui-même tous les éléments d'un
 * carrousel sur les proportions du premier. Plutôt que de le laisser couper au
 * hasard, chaque image est préparée ici dans un format commun, à 1 080 px de
 * large — la définition qu'Instagram affiche.
 *
 * La source est le dérivé `large` et non l'original : l'original n'est jamais
 * exposé (cf. CLAUDE.md), et le dérivé porte déjà le filigrane quand il est
 * activé.
 */
class PreparateurImage
{
    /**
     * Proportion la plus haute acceptée : 4:5.
     */
    public const RATIO_MIN = 0.8;

    /**
     * Proportion la plus large acceptée : 1,91:1.
     */
    public const RATIO_MAX = 1.91;

    /**
     * Largeur des images préparées.
     */
    public const LARGEUR = 1080;

    protected ImageManager $manager;

    /**
     * @param string $racinePhotos Dossier des dérivés (webroot/media/photos).
     * @param string $racineSortie Dossier public des images préparées (webroot/media/instagram).
     */
    public function __construct(
        protected string $racinePhotos,
        protected string $racineSortie,
    ) {
        $this->manager = DerivativeGenerator::gestionnaire();
    }

    /**
     * Proportions communes à toutes les images d'une publication.
     *
     * Celles de la première photo, ramenées dans les bornes d'Instagram : c'est
     * elle qui ouvre le carrousel et que l'on voit dans le fil.
     *
     * @param list<\App\Model\Entity\Photo> $photos Photos dans l'ordre.
     * @return float Largeur divisée par hauteur.
     */
    public static function ratioCible(array $photos): float
    {
        $premiere = $photos[0] ?? null;

        if ($premiere === null || !$premiere->largeur || !$premiere->hauteur) {
            return 1.0;
        }

        $ratio = $premiere->largeur / $premiere->hauteur;

        return max(self::RATIO_MIN, min(self::RATIO_MAX, $ratio));
    }

    /**
     * Chemin du JPEG qui sert de source à la préparation.
     *
     * @param \App\Model\Entity\Photo $photo Photo concernée.
     * @return string
     */
    public function source(Photo $photo): string
    {
        return $this->racinePhotos . DIRECTORY_SEPARATOR . $photo->fichier . '-large.jpeg';
    }

    /**
     * Produit le JPEG d'une photo aux proportions demandées.
     *
     * @param \App\Model\Entity\Photo $photo Photo à préparer.
     * @param float $ratio Proportions visées (largeur / hauteur).
     * @param \App\Model\Enum\CadrageInstagram $cadrage Marges ou recadrage.
     * @param string $nom Nom du fichier produit, sans extension.
     * @return string Nom du fichier produit, avec extension.
     */
    public function preparer(Photo $photo, float $ratio, CadrageInstagram $cadrage, string $nom): string
    {
        $source = $this->source($photo);

        if (!is_file($source)) {
            throw new InstagramException(__(
                'Le fichier de la photo « {0} » est introuvable : régénérez ses dérivés.',
                $photo->titre ?: $photo->fichier,
            ));
        }

        $largeur = self::LARGEUR;
        $hauteur = (int)round($largeur / $ratio);

        $image = $this->manager->read($source);
        $image = $cadrage === CadrageInstagram::Recadrage
            ? $image->cover($largeur, $hauteur)
            // Marges blanches : c'est le fond du fil Instagram en mode clair, la
            // photo y paraît posée sur la page plutôt qu'encadrée.
            : $image->contain($largeur, $hauteur, 'ffffff');

        if (!is_dir($this->racineSortie)) {
            mkdir($this->racineSortie, 0755, true);
        }

        $fichier = $nom . '.jpg';
        $image->toJpeg(90)->save($this->racineSortie . DIRECTORY_SEPARATOR . $fichier);

        return $fichier;
    }

    /**
     * Supprime les images préparées pour une publication.
     *
     * Une fois la publication en ligne, Instagram a sa copie : les garder ne
     * servirait qu'à occuper le disque du mutualisé.
     *
     * @param string $prefixe Préfixe commun des fichiers de la publication.
     * @return int Nombre de fichiers supprimés.
     */
    public function nettoyer(string $prefixe): int
    {
        $supprimes = 0;

        foreach (glob($this->racineSortie . DIRECTORY_SEPARATOR . $prefixe . '*.jpg') ?: [] as $chemin) {
            if (file_exists($chemin) && unlink($chemin)) {
                $supprimes++;
            }
        }

        return $supprimes;
    }
}
