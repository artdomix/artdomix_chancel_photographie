<?php
declare(strict_types=1);

namespace App\Model\Enum;

use Cake\Database\Type\EnumLabelInterface;

/**
 * Plateforme d'hébergement d'une vidéo.
 *
 * On stocke la plateforme et un identifiant plutôt qu'une URL complète : c'est
 * l'application qui compose l'iframe, ce qui évite d'injecter dans la page une
 * URL saisie à la main.
 *
 * `Fichier` désigne une vidéo hébergée par le site lui-même : l'identifiant est
 * alors le nom d'un fichier MP4 déposé dans `webroot/media/videos/`, lu par le
 * lecteur `<video>` du navigateur plutôt que par une iframe.
 */
enum Plateforme: string implements EnumLabelInterface
{
    case Youtube = 'youtube';
    case Vimeo = 'vimeo';
    case Fichier = 'fichier';

    /**
     * Dossier des vidéos hébergées, depuis la racine publique du site.
     */
    public const DOSSIER_FICHIERS = '/media/videos/';

    /**
     * @return string
     */
    public function label(): string
    {
        return match ($this) {
            self::Youtube => 'YouTube',
            self::Vimeo => 'Vimeo',
            self::Fichier => __('Fichier vidéo'),
        };
    }

    /**
     * URL d'intégration, construite à partir de l'identifiant seul.
     *
     * @param string $reference Identifiant de la vidéo sur la plateforme.
     * @return string
     */
    public function urlEmbed(string $reference): string
    {
        // `rawurlencode` : la référence vient de l'admin, mais rien ne garantit
        // qu'elle ne contienne pas un caractère qui casserait l'URL.
        $reference = rawurlencode($reference);

        return match ($this) {
            self::Youtube => 'https://www.youtube-nocookie.com/embed/' . $reference,
            self::Vimeo => 'https://player.vimeo.com/video/' . $reference,
            // Chemin depuis la racine publique : à passer par `Url->build()`,
            // qui ajoute le sous-dossier d'installation s'il y en a un.
            self::Fichier => self::DOSSIER_FICHIERS . $reference,
        };
    }

    /**
     * URL d'intégration qui lance la lecture d'elle-même, pour un lecteur
     * ouvert par un clic : le visiteur a déjà demandé à voir la vidéo, lui
     * faire cliquer une seconde fois sur « lecture » serait de trop. Vimeo
     * reçoit en plus `dnt=1`, qui désactive son suivi des visiteurs.
     *
     * @param string $reference Identifiant de la vidéo sur la plateforme.
     * @return string
     */
    public function urlLecture(string $reference): string
    {
        return $this->urlEmbed($reference) . match ($this) {
            self::Youtube => '?autoplay=1',
            self::Vimeo => '?autoplay=1&dnt=1',
            // Le lecteur du navigateur reçoit `autoplay` en attribut.
            self::Fichier => '',
        };
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        $options = [];

        foreach (self::cases() as $cas) {
            $options[$cas->value] = $cas->label();
        }

        return $options;
    }
}
