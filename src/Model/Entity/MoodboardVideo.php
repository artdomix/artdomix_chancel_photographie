<?php
declare(strict_types=1);

namespace App\Model\Entity;

use App\Model\Enum\Plateforme;
use Cake\ORM\Entity;

/**
 * Vidéo associée à un moodboard.
 *
 * @property int $id
 * @property int $moodboard_id
 * @property \App\Model\Enum\Plateforme $plateforme
 * @property string $video_ref
 * @property string|null $cle
 * @property int $ordre
 * @property \Cake\I18n\DateTime $created
 * @property \Cake\I18n\DateTime|null $modified
 */
class MoodboardVideo extends Entity
{
    /**
     * Rien d'assignable : les lignes sont écrites par `MoodboardsTable` à partir
     * des liens vérifiés, jamais depuis une requête.
     *
     * @var array<string, bool>
     */
    protected array $_accessible = [];

    /**
     * Page de la vidéo sur sa plateforme : c'est aussi ce que montre le
     * formulaire, où l'on reconnaît le lien qu'on a collé.
     *
     * @return string
     */
    public function lien(): string
    {
        return match ($this->plateforme) {
            Plateforme::Vimeo => 'https://vimeo.com/' . $this->video_ref . ($this->cle ? '/' . $this->cle : ''),
            Plateforme::Youtube => 'https://www.youtube.com/watch?v=' . $this->video_ref,
            Plateforme::Fichier => Plateforme::DOSSIER_FICHIERS . $this->video_ref,
        };
    }

    /**
     * Vidéo hébergée par le site, lue par `<video>` et non par une iframe. Ses
     * adresses sont des chemins : à passer par `Url->build()`.
     *
     * @return bool
     */
    public function estFichier(): bool
    {
        return $this->plateforme === Plateforme::Fichier;
    }

    /**
     * Lecteur à l'arrêt.
     *
     * @return string
     */
    public function urlLecteur(): string
    {
        return $this->url([]);
    }

    /**
     * Lecteur qui démarre, pour une fenêtre ouverte par un clic.
     *
     * @return string
     */
    public function urlLecture(): string
    {
        return $this->url(['autoplay' => 1]);
    }

    /**
     * Lecteur qui démarre sans être demandé, donc sans le son : les navigateurs
     * refusent la lecture automatique d'une vidéo sonore.
     *
     * @return string
     */
    public function urlLectureMuette(): string
    {
        return $this->url([
            'autoplay' => 1,
            $this->plateforme === Plateforme::Vimeo ? 'muted' : 'mute' => 1,
            'playsinline' => 1,
        ]);
    }

    /**
     * Image d'aperçu. Vimeo n'en donne pas sans passer par son API, et un fichier
     * n'en a pas : null.
     *
     * @return string|null
     */
    public function apercu(): ?string
    {
        return $this->plateforme === Plateforme::Youtube
            ? 'https://i.ytimg.com/vi/' . $this->video_ref . '/hqdefault.jpg'
            : null;
    }

    /**
     * @param array<string, int> $parametres Réglages de lecture.
     * @return string
     */
    private function url(array $parametres): string
    {
        // Les réglages d'un fichier sont des attributs du lecteur.
        if ($this->estFichier()) {
            return $this->plateforme->urlEmbed($this->video_ref);
        }

        $parametres += $this->plateforme === Plateforme::Vimeo
            // `dnt` désactive le suivi des visiteurs par Vimeo.
            ? array_filter(['h' => $this->cle, 'dnt' => 1])
            // Suggestions limitées à la même chaîne en fin de lecture.
            : ['rel' => 0];

        return $this->plateforme->urlEmbed($this->video_ref) . '?' . http_build_query($parametres);
    }
}
