<?php
declare(strict_types=1);

namespace App\Service\Import;

/**
 * Lit le portfolio d'Inspiration (WordPress, thème Ohio) tel que le renvoie
 * son API REST.
 *
 * Les galeries d'Ohio n'affichent qu'une première page d'images et chargent la
 * suite au défilement. Le HTML rendu ne suffit donc pas : la liste complète des
 * pièces jointes est dans `data-lazy-load-params`, un JSON encodé en base64
 * que le script du thème renvoie au serveur. Cette classe réunit les deux
 * sources, sans rien télécharger elle-même : elle reste testable hors ligne.
 */
class LecteurInspiration
{
    /**
     * Texte lisible d'un champ WordPress : entités décodées, balises retirées.
     *
     * Certains titres d'Inspiration ont été enregistrés en Latin-1 : un octet
     * isolé ferait échouer l'écriture en `utf8mb4`, il est converti.
     *
     * @param string $texte Texte brut de l'API.
     * @return string
     */
    public function texte(string $texte): string
    {
        if (!mb_check_encoding($texte, 'UTF-8')) {
            $texte = mb_convert_encoding($texte, 'UTF-8', 'ISO-8859-1');
        }

        $texte = html_entity_decode(strip_tags($texte), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim((string)preg_replace('/\s+/u', ' ', $texte));
    }

    /**
     * Série du portfolio : titre, slug, catégories et images annoncées.
     *
     * @param array<string, mixed> $element Élément `ohio_portfolio` de l'API.
     * @return array{slug: string, titre: string, categories: list<int>, urls: list<string>, pieces: list<int>}
     */
    public function serie(array $element): array
    {
        $html = (string)($element['content']['rendered'] ?? '');

        return [
            'slug' => (string)($element['slug'] ?? ''),
            'titre' => $this->texte((string)($element['title']['rendered'] ?? '')),
            'categories' => array_values(array_map('intval', (array)($element['ohio_portfolio_category'] ?? []))),
            'urls' => $this->imagesAffichees($html),
            'pieces' => $this->piecesDifferees($html),
        ];
    }

    /**
     * Images de la première page, présentes dans le HTML.
     *
     * Une déclinaison redimensionnée par WordPress (`photo-768x1024.jpg`) est
     * ramenée à son fichier d'origine : c'est lui qu'on veut, pas une vignette.
     *
     * @param string $html Contenu rendu.
     * @return list<string>
     */
    public function imagesAffichees(string $html): array
    {
        preg_match_all('/<img\b[^>]*\bsrc="([^"]+\/wp-content\/uploads\/[^"]+)"/i', $html, $trouvees);

        $urls = [];

        foreach ($trouvees[1] as $url) {
            $url = html_entity_decode($url, ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $url = (string)preg_replace('/-\d+x\d+(\.[a-z0-9]+)$/i', '$1', $url);

            if (!in_array($url, $urls, true)) {
                $urls[] = $url;
            }
        }

        return $urls;
    }

    /**
     * Identifiants des pièces jointes de toutes les galeries de la série,
     * y compris celles chargées au défilement.
     *
     * @param string $html Contenu rendu.
     * @return list<int>
     */
    public function piecesDifferees(string $html): array
    {
        preg_match_all('/data-lazy-load-params="([A-Za-z0-9+\/=]+)"/', $html, $blocs);

        $ids = [];

        foreach ($blocs[1] as $bloc) {
            $parametres = json_decode((string)base64_decode($bloc, true), true);

            if (!is_array($parametres)) {
                continue;
            }

            foreach (explode(',', (string)($parametres['content_images'] ?? '')) as $id) {
                $id = (int)trim($id);

                if ($id > 0 && !in_array($id, $ids, true)) {
                    $ids[] = $id;
                }
            }
        }

        return $ids;
    }

    /**
     * Adresses des fichiers d'origine, par identifiant de pièce jointe.
     *
     * @param list<array<string, mixed>> $medias Réponse de `/wp/v2/media`.
     * @return array<int, string>
     */
    public function adressesMedias(array $medias): array
    {
        $adresses = [];

        foreach ($medias as $media) {
            $url = (string)($media['source_url'] ?? '');

            if ($url !== '' && isset($media['id'])) {
                $adresses[(int)$media['id']] = $url;
            }
        }

        return $adresses;
    }

    /**
     * Liste ordonnée et dédoublonnée des images d'une série : celles de la
     * première page d'abord, dans l'ordre affiché, puis les suivantes.
     *
     * @param array{urls: list<string>, pieces: list<int>} $serie Série lue.
     * @param array<int, string> $adresses Adresses des pièces jointes.
     * @return list<string>
     */
    public function images(array $serie, array $adresses): array
    {
        $images = [];

        $candidates = $serie['urls'];

        foreach ($serie['pieces'] as $id) {
            if (isset($adresses[$id])) {
                $candidates[] = $adresses[$id];
            }
        }

        // Dédoublonnage sur la clé, pas sur l'adresse : la page affiche le
        // fichier d'origine quand l'API donne sa version `-scaled`, et ce sont
        // pourtant la même image.
        foreach ($candidates as $url) {
            $images[$this->cle($url)] ??= $url;
        }

        return array_values($images);
    }

    /**
     * Identité d'une image, indépendante de la déclinaison servie.
     *
     * Sert aussi d'`origine` en base : une image présente dans deux séries,
     * ou rencontrée à un second import, n'est téléchargée qu'une fois.
     *
     * @param string $url Adresse d'une image WordPress.
     * @return string
     */
    public function cle(string $url): string
    {
        $url = (string)preg_replace('/^https?:/i', '', $url);

        return (string)preg_replace('/(-scaled|-\d+x\d+)(\.[a-z0-9]+)$/i', '$2', $url);
    }
}
