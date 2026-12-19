<?php
declare(strict_types=1);

namespace App\Service\Post;

use App\Model\Enum\Reseau;

/**
 * Post désigné par un lien Instagram, Facebook ou TikTok.
 *
 * L'adresse est recomposée à partir des seuls éléments reconnus : ni le lien
 * collé, ni ses paramètres de suivi (`igsh`, `fbclid`…) n'atteignent la page.
 */
final readonly class LienPost
{
    /**
     * @param \App\Model\Enum\Reseau $reseau Réseau du post.
     * @param string $adresse Adresse recomposée du post.
     */
    private function __construct(public Reseau $reseau, public string $adresse)
    {
    }

    /**
     * @param string $lien Lien collé par l'utilisateur.
     * @return self|null Null si ce n'est pas un post reconnu.
     */
    public static function lire(string $lien): ?self
    {
        $parties = self::decouper($lien);

        if ($parties === null) {
            return null;
        }

        [$hote, $chemin, $parametres] = $parties;

        $post = match ($hote) {
            'instagram.com' => self::instagram($chemin),
            'facebook.com' => self::facebook($chemin, $parametres),
            'tiktok.com' => self::tiktok($chemin),
            default => null,
        };

        return $post !== null && strlen($post->adresse) <= 255 ? $post : null;
    }

    /**
     * Lien court du bouton « Partager » d'une application : il faut le suivre
     * pour savoir quel post il désigne.
     *
     * @param string $lien Lien collé.
     * @return bool
     */
    public static function estCourt(string $lien): bool
    {
        $parties = self::decouper($lien);

        if ($parties === null) {
            return false;
        }

        [$hote, $chemin] = $parties;

        return match ($hote) {
            'vm.tiktok.com', 'vt.tiktok.com', 'fb.watch' => preg_match('#^[\w-]+$#D', $chemin) === 1,
            'tiktok.com' => preg_match('#^t/[\w-]+$#D', $chemin) === 1,
            'facebook.com' => preg_match('#^share/(?:[prv]/)?[\w-]+$#D', $chemin) === 1,
            'instagram.com' => preg_match('#^share/(?:p|reel)/[\w-]+$#D', $chemin) === 1,
            default => false,
        };
    }

    /**
     * Posts d'une saisie, un par ligne, sans doublon.
     *
     * @param string $saisie Contenu du champ.
     * @return array{posts: list<self>, illisibles: list<string>}
     */
    public static function lireListe(string $saisie): array
    {
        $posts = [];
        $illisibles = [];

        foreach (preg_split('/\s+/u', $saisie, -1, PREG_SPLIT_NO_EMPTY) ?: [] as $lien) {
            $post = self::lire($lien);

            if ($post === null) {
                $illisibles[] = $lien;

                continue;
            }

            $posts[$post->adresse] ??= $post;
        }

        return ['posts' => array_values($posts), 'illisibles' => $illisibles];
    }

    /**
     * Adresse d'intégration, à placer dans une iframe.
     *
     * @return string
     */
    public function urlIntegration(): string
    {
        return match ($this->reseau) {
            Reseau::Instagram => $this->adresse . 'embed/',
            Reseau::Tiktok => 'https://www.tiktok.com/embed/v2/' . basename($this->adresse),
            Reseau::Facebook => sprintf(
                'https://www.facebook.com/plugins/%s.php?%s',
                preg_match('#/videos/|/reel/|/watch/#', $this->adresse) === 1 ? 'video' : 'post',
                http_build_query(['href' => $this->adresse, 'show_text' => 'true', 'width' => 320]),
            ),
        };
    }

    /**
     * @param string $lien Lien collé.
     * @return array{string, string, array<string, mixed>}|null Hôte, chemin et paramètres.
     */
    private static function decouper(string $lien): ?array
    {
        $lien = trim($lien);

        // Copié sans son protocole, un lien reste un lien.
        if (preg_match('#^https?://#i', $lien) !== 1) {
            $lien = 'https://' . $lien;
        }

        $parties = parse_url($lien);

        if ($parties === false || empty($parties['host'])) {
            return null;
        }

        parse_str($parties['query'] ?? '', $parametres);

        return [
            // Comparé en entier ensuite, jamais cherché dans l'adresse.
            (string)preg_replace('/^(www|m|web|mbasic)\./', '', strtolower($parties['host'])),
            trim($parties['path'] ?? '', '/'),
            $parametres,
        ];
    }

    /**
     * @param string $chemin Chemin du lien, parfois précédé du nom du compte.
     * @return self|null
     */
    private static function instagram(string $chemin): ?self
    {
        // `/share/p/…` est un lien court : son code n'est pas celui du post.
        if (
            str_starts_with($chemin, 'share/')
            || preg_match('#^(?:[\w.]+/)?(p|reels?|tv)/([\w-]{5,60})(?:/embed(?:/captioned)?)?$#D', $chemin, $m) !== 1
        ) {
            return null;
        }

        return new self(
            Reseau::Instagram,
            sprintf('https://www.instagram.com/%s/%s/', $m[1] === 'reels' ? 'reel' : $m[1], $m[2]),
        );
    }

    /**
     * @param string $chemin Chemin du lien.
     * @return self|null
     */
    private static function tiktok(string $chemin): ?self
    {
        return preg_match('#^@[\w.]{1,40}/(?:video|photo)/\d{8,25}$#D', $chemin) === 1
            ? new self(Reseau::Tiktok, 'https://www.tiktok.com/' . $chemin)
            : null;
    }

    /**
     * Facebook a autant de formes d'adresse que d'époques : page, groupe,
     * photo, vidéo, reel, et les anciens `permalink.php`.
     *
     * @param string $chemin Chemin du lien.
     * @param array<string, mixed> $parametres Paramètres du lien.
     * @return self|null
     */
    private static function facebook(string $chemin, array $parametres): ?self
    {
        $id = static fn(string $nom): ?string => is_string($parametres[$nom] ?? null)
            && preg_match('/^(?:\d{5,25}|pfbid\w{10,120})$/D', $parametres[$nom]) === 1 ? $parametres[$nom] : null;
        $adresse = null;

        if (in_array($chemin, ['permalink.php', 'story.php'], true)) {
            $adresse = $id('story_fbid') !== null && $id('id') !== null
                ? 'permalink.php?story_fbid=' . $id('story_fbid') . '&id=' . $id('id')
                : null;
        } elseif (in_array($chemin, ['photo', 'photo.php'], true)) {
            $adresse = $id('fbid') !== null ? 'photo.php?fbid=' . $id('fbid') : null;
        } elseif ($chemin === 'watch') {
            $adresse = $id('v') !== null ? 'watch/?v=' . $id('v') : null;
        } elseif (preg_match('#^reel/(\d{5,25})$#D', $chemin, $m) === 1) {
            $adresse = 'reel/' . $m[1] . '/';
        } elseif (preg_match('#^groups/([\w.-]+)/(?:posts|permalink)/(\d{5,25})$#D', $chemin, $m) === 1) {
            $adresse = 'groups/' . $m[1] . '/posts/' . $m[2] . '/';
        } elseif (preg_match('#^([\w.-]+)/photos/(?:[\w.-]+/)?(\d{5,25})$#D', $chemin, $m) === 1) {
            $adresse = 'photo.php?fbid=' . $m[2];
        } elseif (
            // Le titre du post, parfois glissé avant l'identifiant, est écarté.
            preg_match('#^([\w.-]+)/(posts|videos)/(?:[^/]+/)?(\d{5,25}|pfbid\w{10,120})$#D', $chemin, $m) === 1
        ) {
            $adresse = $m[1] . '/' . $m[2] . '/' . $m[3] . '/';
        }

        return $adresse === null ? null : new self(Reseau::Facebook, 'https://www.facebook.com/' . $adresse);
    }
}
