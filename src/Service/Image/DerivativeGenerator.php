<?php
declare(strict_types=1);

namespace App\Service\Image;

use Imagick;
use Intervention\Image\Drivers\Gd\Driver as PiloteGd;
use Intervention\Image\Drivers\Imagick\Driver as PiloteImagick;
use Intervention\Image\ImageManager;
use Intervention\Image\Interfaces\ImageInterface;
use RuntimeException;

/**
 * Produit les déclinaisons d'une photo à partir de son original.
 *
 * Trois principes hérités des défauts de l'ancien site :
 *
 * 1. **L'original n'est jamais servi.** Il reste hors de `webroot/`, seules les
 *    variantes sont publiques. L'ancien site exposait le fichier d'origine.
 * 2. **Aucune sortie parasite.** L'ancien composant `ResizeImg` faisait des
 *    `echo` à chaque étape, qui polluaient le HTML avant les redirections. Ici
 *    la classe ne produit rien : elle renvoie un résultat.
 * 3. **Traitement synchrone, une photo par requête.** L'hébergement mutualisé
 *    n'a pas de worker ; découper par photo garde chaque requête courte sans
 *    imposer de file d'attente à administrer.
 */
class DerivativeGenerator
{
    /**
     * Formats qu'une photo peut avoir sur le disque.
     *
     * L'AVIF n'est plus produit, mais il reste dans la liste : supprimer ou
     * régénérer une photo efface ainsi les fichiers des anciens imports.
     */
    public const FORMATS = ['avif', 'webp', 'jpeg'];

    protected ImageManager $manager;

    /**
     * @param string $racineMedia Dossier public des dérivés (webroot/media/photos).
     * @param array<string, mixed> $options Options : filigrane, texte du filigrane.
     */
    public function __construct(
        protected string $racineMedia,
        protected array $options = [],
    ) {
        $this->manager = self::gestionnaire();
    }

    /**
     * Moteur d'images commun au site : Imagick, nettement plus rapide que GD
     * pour réduire une photo de 30 mégapixels.
     *
     * Le repli sur GD évite qu'un hébergeur sans Imagick bloque tout import.
     *
     * `strip` retire les métadonnées des fichiers produits. GD le faisait de
     * fait ; Imagick, lui, recopierait les coordonnées GPS de la prise de vue
     * dans des images publiques.
     *
     * @return \Intervention\Image\ImageManager
     */
    public static function gestionnaire(): ImageManager
    {
        return new ImageManager(
            self::imagickDisponible() ? new PiloteImagick() : new PiloteGd(),
            strip: true,
        );
    }

    /**
     * @return bool
     */
    public static function imagickDisponible(): bool
    {
        return extension_loaded('imagick');
    }

    /**
     * Le WebP dépend de la compilation du moteur. On teste plutôt que de
     * supposer, et la photo enregistre ce qui a réellement été écrit.
     *
     * @return bool
     */
    public static function supporteWebp(): bool
    {
        return self::imagickDisponible()
            ? Imagick::queryFormats('WEBP') !== []
            : function_exists('imagewebp');
    }

    /**
     * Génère toutes les variantes d'un original.
     *
     * @param string $cheminOriginal Chemin absolu du fichier source.
     * @param string $nomBase Nom de base des dérivés, sans extension.
     * @return \App\Service\Image\ResultatGeneration
     * @throws \RuntimeException Si l'original est illisible.
     */
    public function generer(string $cheminOriginal, string $nomBase): ResultatGeneration
    {
        if (!is_file($cheminOriginal)) {
            throw new RuntimeException(sprintf('Original introuvable : %s', $cheminOriginal));
        }

        $source = $this->manager->read($cheminOriginal);
        $largeur = $source->width();
        $hauteur = $source->height();

        $fichiers = [];

        foreach (VarianteImage::toutes() as $variante) {
            $image = $this->redimensionner($source, $variante);

            if ($variante->filigraneAutorise && $this->filigraneActif()) {
                $image = $this->appliquerFiligrane($image);
            }

            foreach ($this->formatsPour($variante) as $format) {
                $chemin = $this->cheminVariante($nomBase, $variante->nom, $format);
                $this->ecrire($image, $chemin, $format, $variante->qualite);
                $fichiers[] = $chemin;
            }
        }

        return new ResultatGeneration(
            largeur: $largeur,
            hauteur: $hauteur,
            lqip: $this->genererLqip($source),
            couleurDominante: $this->couleurDominante($source),
            avif: false,
            webp: self::supporteWebp(),
            fichiers: $fichiers,
        );
    }

    /**
     * L'image entière, recompressée en JPEG de haute qualité.
     *
     * Ce n'est pas l'original : les métadonnées sont retirées, dont la position
     * GPS. Rien n'est écrit sur le disque.
     *
     * @param string $cheminOriginal Chemin absolu du fichier source.
     * @return string Contenu du fichier JPEG.
     */
    public function pleineTaille(string $cheminOriginal): string
    {
        return (string)$this->manager->read($cheminOriginal)->toJpeg(92);
    }

    /**
     * Supprime toutes les déclinaisons d'une photo.
     *
     * @param string $nomBase Nom de base des dérivés.
     * @return int Nombre de fichiers effectivement supprimés.
     */
    public function supprimer(string $nomBase): int
    {
        $supprimes = 0;

        foreach (VarianteImage::toutes() as $variante) {
            foreach (self::FORMATS as $format) {
                $chemin = $this->cheminVariante($nomBase, $variante->nom, $format);

                // `file_exists()` avant `unlink()` : l'ancien site s'en passait et
                // émettait un warning PHP dès qu'une déclinaison manquait.
                if (is_file($chemin) && unlink($chemin)) {
                    $supprimes++;
                }
            }
        }

        return $supprimes;
    }

    /**
     * Chemin absolu d'une déclinaison.
     *
     * @param string $nomBase Nom de base.
     * @param string $variante Nom de la variante.
     * @param string $format Extension.
     * @return string
     */
    public function cheminVariante(string $nomBase, string $variante, string $format): string
    {
        return $this->racineMedia . DIRECTORY_SEPARATOR . $nomBase . '-' . $variante . '.' . $format;
    }

    /**
     * @param \App\Service\Image\VarianteImage $variante Variante à écrire.
     * @return list<string>
     */
    protected function formatsPour(VarianteImage $variante): array
    {
        return $variante->webp && self::supporteWebp() ? ['webp', 'jpeg'] : ['jpeg'];
    }

    /**
     * Redimensionne en préservant le ratio, sans jamais agrandir.
     *
     * Agrandir une petite image ne ferait qu'alourdir le fichier sans ajouter
     * de détail.
     *
     * @param \Intervention\Image\Interfaces\ImageInterface $source Image source.
     * @param \App\Service\Image\VarianteImage $variante Variante visée.
     * @return \Intervention\Image\Interfaces\ImageInterface
     */
    protected function redimensionner(ImageInterface $source, VarianteImage $variante): ImageInterface
    {
        $copie = clone $source;

        if ($copie->width() <= $variante->largeurMax) {
            return $copie;
        }

        return $copie->scale(width: $variante->largeurMax);
    }

    /**
     * @param \Intervention\Image\Interfaces\ImageInterface $image Image à écrire.
     * @param string $chemin Destination.
     * @param string $format Format de sortie.
     * @param int $qualite Qualité d'encodage.
     * @return void
     */
    protected function ecrire(ImageInterface $image, string $chemin, string $format, int $qualite): void
    {
        $dossier = dirname($chemin);

        if (!is_dir($dossier)) {
            mkdir($dossier, 0755, true);
        }

        match ($format) {
            'webp' => $image->toWebp($qualite)->save($chemin),
            default => $image->toJpeg($qualite)->save($chemin),
        };
    }

    /**
     * Miniature encodée en base64, affichée floutée pendant le chargement.
     *
     * 24 px de large : quelques centaines d'octets, assez pour donner une idée
     * de l'image et éviter le rectangle vide pendant l'animation GSAP.
     *
     * @param \Intervention\Image\Interfaces\ImageInterface $source Image source.
     * @return string
     */
    protected function genererLqip(ImageInterface $source): string
    {
        $miniature = (clone $source)->scale(width: 24);

        return 'data:image/jpeg;base64,' . base64_encode((string)$miniature->toJpeg(40));
    }

    /**
     * Couleur moyenne de l'image, utilisée comme fond avant chargement.
     *
     * @param \Intervention\Image\Interfaces\ImageInterface $source Image source.
     * @return string Code hexadécimal.
     */
    protected function couleurDominante(ImageInterface $source): string
    {
        // Réduire à 1 px délègue la moyenne pondérée au moteur : plus rapide et plus
        // fidèle qu'un échantillonnage manuel.
        $pixel = (clone $source)->scale(width: 1, height: 1)->pickColor(0, 0);

        return $pixel->toHex('#');
    }

    /**
     * @return bool
     */
    protected function filigraneActif(): bool
    {
        return (bool)($this->options['filigrane'] ?? false);
    }

    /**
     * Filigrane textuel en bas à droite.
     *
     * @param \Intervention\Image\Interfaces\ImageInterface $image Image à marquer.
     * @return \Intervention\Image\Interfaces\ImageInterface
     */
    protected function appliquerFiligrane(ImageInterface $image): ImageInterface
    {
        $texte = (string)($this->options['filigrane_texte'] ?? '© Chancel');

        if ($texte === '') {
            return $image;
        }

        // Imagick exige un fichier de police, que le dépôt n'a pas. Le texte est
        // donc dessiné par GD, qui a la sienne, puis posé sur la photo.
        if (self::imagickDisponible()) {
            $calque = (new ImageManager(new PiloteGd()))->create(min(800, $image->width()), 60);

            return $image->place((string)$this->ecrireFiligrane($calque, $texte)->toPng(), 'bottom-right');
        }

        return $this->ecrireFiligrane($image, $texte);
    }

    /**
     * @param \Intervention\Image\Interfaces\ImageInterface $image Image où écrire.
     * @param string $texte Texte du filigrane.
     * @return \Intervention\Image\Interfaces\ImageInterface
     */
    protected function ecrireFiligrane(ImageInterface $image, string $texte): ImageInterface
    {
        return $image->text($texte, $image->width() - 24, $image->height() - 24, function ($police): void {
            $police->size(max(14, (int)($this->options['filigrane_taille'] ?? 18)));
            $police->color('rgba(255, 255, 255, 0.55)');
            $police->align('right');
            $police->valign('bottom');
        });
    }
}
