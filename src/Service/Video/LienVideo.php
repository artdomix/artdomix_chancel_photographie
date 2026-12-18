<?php
declare(strict_types=1);

namespace App\Service\Video;

use App\Model\Enum\Plateforme;

/**
 * Vidéo désignée par un lien YouTube ou Vimeo, tel qu'on le copie depuis la
 * barre d'adresse, le bouton « Partager » ou le code d'intégration. Une vidéo
 * hébergée par le site se désigne par son chemin, `/media/videos/film.mp4`.
 *
 * L'hôte est comparé en entier, jamais cherché dans l'adresse : sans cela,
 * `https://ailleurs.example/?u=youtube.com` passerait pour une vidéo.
 */
final readonly class LienVideo
{
    /**
     * @param \App\Model\Enum\Plateforme $plateforme Plateforme d'hébergement.
     * @param string $reference Identifiant de la vidéo.
     * @param string|null $cle Clé d'une vidéo Vimeo non répertoriée.
     */
    public function __construct(
        public Plateforme $plateforme,
        public string $reference,
        public ?string $cle = null,
    ) {
    }

    /**
     * @param string $lien Lien collé par l'utilisateur.
     * @return self|null Null si ce n'est pas un lien de vidéo reconnu.
     */
    public static function lire(string $lien): ?self
    {
        $lien = trim($lien);

        // Un nom de fichier seul : ni sous-dossier, ni remontée (`..`).
        if (preg_match('#^/media/videos/([\w-][\w.-]*\.(?:mp4|webm))$#Di', $lien, $m) === 1) {
            return strlen($m[1]) <= 190 ? new self(Plateforme::Fichier, $m[1]) : null;
        }

        // Copié sans son protocole, un lien reste un lien.
        if (preg_match('#^https?://#i', $lien) !== 1) {
            $lien = 'https://' . $lien;
        }

        $parties = parse_url($lien);

        if ($parties === false || empty($parties['host'])) {
            return null;
        }

        $hote = (string)preg_replace('/^(www|m|music)\./', '', strtolower($parties['host']));
        $chemin = trim($parties['path'] ?? '', '/');
        parse_str($parties['query'] ?? '', $parametres);

        return match ($hote) {
            'youtube.com', 'youtube-nocookie.com' => self::youtube(match (true) {
                $chemin === 'watch' => $parametres['v'] ?? '',
                preg_match('#^(?:embed|shorts|live|v)/([^/]+)#', $chemin, $m) === 1 => $m[1],
                default => '',
            }),
            'youtu.be' => self::youtube($chemin),
            'vimeo.com', 'player.vimeo.com' => self::vimeo($chemin, $parametres['h'] ?? null),
            default => null,
        };
    }

    /**
     * Vidéos d'une saisie, une par ligne. Un même lien collé deux fois ne
     * compte qu'une fois.
     *
     * @param string $saisie Contenu du champ.
     * @return array{videos: list<self>, illisibles: list<string>}
     */
    public static function lireListe(string $saisie): array
    {
        $videos = [];
        $illisibles = [];

        foreach (preg_split('/\s+/u', $saisie, -1, PREG_SPLIT_NO_EMPTY) ?: [] as $lien) {
            $video = self::lire($lien);

            if ($video === null) {
                $illisibles[] = $lien;

                continue;
            }

            $videos[$video->plateforme->value . ':' . $video->reference] ??= $video;
        }

        return ['videos' => array_values($videos), 'illisibles' => $illisibles];
    }

    /**
     * @param mixed $reference Identifiant supposé.
     * @return self|null
     */
    private static function youtube(mixed $reference): ?self
    {
        return is_string($reference) && preg_match('/^[\w-]{11}$/D', $reference) === 1
            ? new self(Plateforme::Youtube, $reference)
            : null;
    }

    /**
     * @param string $chemin Chemin du lien (`76979871`, `channels/staffpicks/76979871`…).
     * @param mixed $cle Clé passée en paramètre, dans un code d'intégration.
     * @return self|null
     */
    private static function vimeo(string $chemin, mixed $cle): ?self
    {
        // Une vidéo non répertoriée porte sa clé après l'identifiant.
        if (preg_match('#(?:^|/)(\d{5,12})(?:/([0-9a-f]{6,32}))?$#D', $chemin, $m) !== 1) {
            return null;
        }

        $cle = $m[2] ?? $cle;

        return new self(
            Plateforme::Vimeo,
            $m[1],
            is_string($cle) && preg_match('/^[0-9a-f]{6,32}$/D', $cle) === 1 ? $cle : null,
        );
    }
}
