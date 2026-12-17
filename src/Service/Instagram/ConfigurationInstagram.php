<?php
declare(strict_types=1);

namespace App\Service\Instagram;

use Cake\Core\Configure;
use DateTimeZone;

/**
 * Lecture de la configuration `Instagram` de `app_local.php`.
 *
 * Regroupée ici pour que les vérifications — compte renseigné, adresse
 * publique joignable — soient faites au même endroit, et pour que le
 * back-office puisse expliquer ce qui manque plutôt que d'échouer à la
 * première publication.
 */
class ConfigurationInstagram
{
    /**
     * @param array<string, mixed>|null $valeurs Configuration ; celle de l'application par défaut.
     */
    public function __construct(protected ?array $valeurs = null)
    {
        $this->valeurs ??= (array)Configure::read('Instagram', []);
    }

    /**
     * @return string
     */
    public function compte(): string
    {
        return trim((string)($this->valeurs['compte'] ?? ''));
    }

    /**
     * @return string
     */
    public function jeton(): string
    {
        return trim((string)($this->valeurs['jeton'] ?? ''));
    }

    /**
     * @return string
     */
    public function api(): string
    {
        return rtrim((string)($this->valeurs['api'] ?? 'https://graph.instagram.com/v23.0'), '/');
    }

    /**
     * @return \DateTimeZone
     */
    public function fuseau(): DateTimeZone
    {
        return new DateTimeZone((string)($this->valeurs['fuseau'] ?? 'Europe/Paris'));
    }

    /**
     * Adresse publique du site, sans barre finale.
     *
     * @return string
     */
    public function urlPublique(): string
    {
        $url = (string)($this->valeurs['urlPublique'] ?? '') ?: (string)Configure::read('App.fullBaseUrl', '');

        return rtrim($url, '/');
    }

    /**
     * Le compte et le jeton sont-ils renseignés ?
     *
     * @return bool
     */
    public function estConfiguree(): bool
    {
        return $this->compte() !== '' && $this->jeton() !== '';
    }

    /**
     * Ce qui empêche de publier, en clair. Vide si tout est en place.
     *
     * @return list<string>
     */
    public function problemes(): array
    {
        $problemes = [];

        if (!$this->estConfiguree()) {
            $problemes[] = __(
                'Le compte Instagram n\'est pas configuré : renseignez « Instagram.compte » '
                . 'et « Instagram.jeton » dans config/app_local.php.',
            );
        }

        if (!$this->urlEstPublique($this->urlPublique())) {
            $problemes[] = __(
                'L\'adresse publique du site est inconnue ou locale ({0}) : Instagram '
                . 'télécharge les images depuis le site et doit pouvoir le joindre. '
                . 'Renseignez « Instagram.urlPublique » ou « App.fullBaseUrl ».',
                $this->urlPublique() ?: __('vide'),
            );
        }

        return $problemes;
    }

    /**
     * Une adresse est-elle joignable depuis Internet ?
     *
     * Vérification de forme seulement : elle écarte les erreurs courantes
     * (adresse de développement, absence de schéma) sans résoudre le nom.
     *
     * @param string $url Adresse à vérifier.
     * @return bool
     */
    public function urlEstPublique(string $url): bool
    {
        $parties = parse_url($url);

        if (!is_array($parties) || !in_array($parties['scheme'] ?? '', ['http', 'https'], true)) {
            return false;
        }

        $hote = strtolower((string)($parties['host'] ?? ''));

        if ($hote === '' || $hote === 'localhost' || filter_var($hote, FILTER_VALIDATE_IP) !== false) {
            return false;
        }

        foreach (['.test', '.localhost', '.local', '.invalid', '.example'] as $suffixe) {
            if (str_ends_with($hote, $suffixe)) {
                return false;
            }
        }

        return true;
    }
}
