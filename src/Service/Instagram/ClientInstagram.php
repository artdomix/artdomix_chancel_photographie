<?php
declare(strict_types=1);

namespace App\Service\Instagram;

use Cake\Http\Client;
use Cake\Http\Client\Response;
use Throwable;

/**
 * Appels à l'API de publication de contenu d'Instagram.
 *
 * Instagram publie en deux temps : on crée d'abord un « conteneur » à partir
 * de l'adresse d'une image — Instagram la télécharge et la vérifie —, puis on
 * publie ce conteneur. Un carrousel ajoute une étape : un conteneur par image,
 * puis un conteneur parent qui les rassemble.
 *
 * Cette classe ne fait que traduire ces appels ; l'enchaînement et les
 * conséquences en base appartiennent à `PublicateurInstagram`.
 */
class ClientInstagram
{
    protected Client $http;

    /**
     * @param \App\Service\Instagram\ConfigurationInstagram $configuration Configuration.
     * @param \Cake\Http\Client|null $http Client HTTP, remplaçable en test.
     */
    public function __construct(
        protected ConfigurationInstagram $configuration,
        ?Client $http = null,
    ) {
        $this->http = $http ?? new Client(['timeout' => 60]);
    }

    /**
     * Crée le conteneur d'une image seule, ou d'un élément de carrousel.
     *
     * @param string $urlImage Adresse publique du JPEG.
     * @param string|null $legende Légende — ignorée pour un élément de carrousel.
     * @param bool $elementCarrousel L'image fait-elle partie d'un carrousel ?
     * @return string Identifiant du conteneur.
     */
    public function creerConteneurImage(string $urlImage, ?string $legende, bool $elementCarrousel = false): string
    {
        $donnees = ['image_url' => $urlImage];

        if ($elementCarrousel) {
            $donnees['is_carousel_item'] = 'true';
        } elseif ($legende !== null && $legende !== '') {
            $donnees['caption'] = $legende;
        }

        return $this->identifiant($this->poster('/' . $this->configuration->compte() . '/media', $donnees));
    }

    /**
     * Crée le conteneur parent d'un carrousel.
     *
     * @param list<string> $enfants Conteneurs des images, dans l'ordre.
     * @param string|null $legende Légende du carrousel.
     * @return string Identifiant du conteneur.
     */
    public function creerConteneurCarrousel(array $enfants, ?string $legende): string
    {
        $donnees = [
            'media_type' => 'CAROUSEL',
            'children' => implode(',', $enfants),
        ];

        if ($legende !== null && $legende !== '') {
            $donnees['caption'] = $legende;
        }

        return $this->identifiant($this->poster('/' . $this->configuration->compte() . '/media', $donnees));
    }

    /**
     * État de préparation d'un conteneur : `FINISHED`, `IN_PROGRESS`, `ERROR`,
     * `EXPIRED` ou `PUBLISHED`.
     *
     * @param string $conteneurId Conteneur interrogé.
     * @return string
     */
    public function statutConteneur(string $conteneurId): string
    {
        $reponse = $this->lire('/' . $conteneurId, ['fields' => 'status_code']);

        return strtoupper((string)($reponse['status_code'] ?? ''));
    }

    /**
     * Publie un conteneur prêt.
     *
     * @param string $conteneurId Conteneur à publier.
     * @return string Identifiant du média publié.
     */
    public function publier(string $conteneurId): string
    {
        return $this->identifiant($this->poster(
            '/' . $this->configuration->compte() . '/media_publish',
            ['creation_id' => $conteneurId],
        ));
    }

    /**
     * Adresse publique d'un média publié.
     *
     * @param string $mediaId Média publié.
     * @return string|null
     */
    public function permalien(string $mediaId): ?string
    {
        $reponse = $this->lire('/' . $mediaId, ['fields' => 'permalink']);

        return isset($reponse['permalink']) ? (string)$reponse['permalink'] : null;
    }

    /**
     * Nom du compte configuré — sert à vérifier que le jeton est valide.
     *
     * @return string
     */
    public function nomDuCompte(): string
    {
        $reponse = $this->lire('/' . $this->configuration->compte(), ['fields' => 'username']);

        return (string)($reponse['username'] ?? '');
    }

    /**
     * @param string $chemin Chemin relatif à la racine de l'API.
     * @param array<string, string> $donnees Paramètres du formulaire.
     * @return array<string, mixed>
     */
    protected function poster(string $chemin, array $donnees): array
    {
        $donnees['access_token'] = $this->configuration->jeton();

        try {
            $reponse = $this->http->post($this->configuration->api() . $chemin, $donnees);
        } catch (Throwable $e) {
            throw new InstagramException(__('Instagram est injoignable : {0}', $e->getMessage()), 0, $e);
        }

        return $this->decoder($reponse);
    }

    /**
     * @param string $chemin Chemin relatif à la racine de l'API.
     * @param array<string, string> $parametres Paramètres de la requête.
     * @return array<string, mixed>
     */
    protected function lire(string $chemin, array $parametres): array
    {
        $parametres['access_token'] = $this->configuration->jeton();

        try {
            $reponse = $this->http->get($this->configuration->api() . $chemin, $parametres);
        } catch (Throwable $e) {
            throw new InstagramException(__('Instagram est injoignable : {0}', $e->getMessage()), 0, $e);
        }

        return $this->decoder($reponse);
    }

    /**
     * Décode la réponse, et transforme une erreur de l'API en exception lisible.
     *
     * Instagram renvoie ses erreurs dans `error`, avec parfois un message
     * destiné à l'utilisateur (`error_user_msg`) plus parlant que le message
     * technique : il est préféré quand il existe.
     *
     * @param \Cake\Http\Client\Response $reponse Réponse brute.
     * @return array<string, mixed>
     */
    protected function decoder(Response $reponse): array
    {
        $corps = $reponse->getJson();

        if (!is_array($corps)) {
            throw new InstagramException(__(
                'Réponse illisible d\'Instagram (code HTTP {0}).',
                $reponse->getStatusCode(),
            ));
        }

        if (isset($corps['error']) || !$reponse->isOk()) {
            $erreur = (array)($corps['error'] ?? []);
            $message = (string)($erreur['error_user_msg'] ?? $erreur['message'] ?? __('erreur inconnue'));

            throw new InstagramException(
                __('Instagram a refusé la demande : {0}', $message),
                (int)($erreur['code'] ?? $reponse->getStatusCode()),
            );
        }

        return $corps;
    }

    /**
     * @param array<string, mixed> $reponse Réponse décodée.
     * @return string
     */
    protected function identifiant(array $reponse): string
    {
        $id = (string)($reponse['id'] ?? '');

        if ($id === '') {
            throw new InstagramException(__('Instagram n\'a renvoyé aucun identifiant.'));
        }

        return $id;
    }
}
