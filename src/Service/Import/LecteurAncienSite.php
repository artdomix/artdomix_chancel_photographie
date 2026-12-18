<?php
declare(strict_types=1);

namespace App\Service\Import;

use DOMDocument;
use DOMElement;
use DOMNode;
use DOMXPath;

/**
 * Lit le portfolio de l'ancien site (CakePHP 3, chancel.art-domix.fr) dans son
 * HTML public : rubriques, albums, photos et textes « à propos ».
 *
 * Séparé de la commande d'import pour être testé sans réseau, sur des extraits
 * de pages. Le HTML de l'ancien site est figé depuis 2021 : ce lecteur n'a pas
 * à suivre d'évolution, seulement à lire ce qui existe.
 */
class LecteurAncienSite
{
    /**
     * Albums de la page `/portfolio`, dans l'ordre, avec leur rubrique.
     *
     * Les rubriques sont les titres `<h3>` qui précèdent les albums ; chaque
     * album y figure par un lien illustré vers `/albums/view/{slug}`.
     *
     * @param string $html Page du portfolio.
     * @return list<array{rubrique: string|null, slug: string, nom: string, couverture: string}>
     */
    public function albums(string $html): array
    {
        $xpath = $this->xpath($html);
        $albums = [];
        $rubrique = null;

        // L'union XPath rend les nœuds dans l'ordre du document : chaque lien
        // d'album arrive après le titre de sa rubrique.
        $noeuds = $xpath->query('//h3 | //a[starts-with(@href, "/albums/view/")][.//img]');

        foreach ($noeuds ?: [] as $noeud) {
            if (!$noeud instanceof DOMElement) {
                continue;
            }

            if ($noeud->tagName === 'h3') {
                $rubrique = $this->texte($noeud) ?: $rubrique;

                continue;
            }

            $slug = substr($noeud->getAttribute('href'), strlen('/albums/view/'));
            $image = $noeud->getElementsByTagName('img')->item(0);

            if ($slug === '' || $image === null || isset($albums[$slug])) {
                continue;
            }

            $albums[$slug] = [
                'rubrique' => $rubrique,
                'slug' => $slug,
                'nom' => trim($image->getAttribute('alt')) ?: $slug,
                'couverture' => basename($image->getAttribute('src')),
            ];
        }

        return array_values($albums);
    }

    /**
     * Photos et texte d'un album.
     *
     * Seules comptent les images qui ouvrent la photo en grand (lien vers
     * `/img/photos/…`) : c'est la galerie, et rien d'autre de la page.
     *
     * @param string $html Page de l'album.
     * @return array{description: string|null, photos: list<array{nom: string, fichier: string}>}
     */
    public function album(string $html): array
    {
        $xpath = $this->xpath($html);
        $photos = [];

        $images = $xpath->query(
            '//a[contains(@href, "/img/photos/")]//img[contains(@src, "/img/photos/")]',
        );

        foreach ($images ?: [] as $image) {
            if (!$image instanceof DOMElement) {
                continue;
            }

            $photos[] = [
                'nom' => trim($image->getAttribute('alt')),
                'fichier' => basename($image->getAttribute('src')),
            ];
        }

        return ['description' => $this->propos($xpath), 'photos' => $photos];
    }

    /**
     * Nom et couverture d'un album, lus sur sa propre page.
     *
     * Les sous-albums de l'ancien site (GT6 dans Gran turismo) n'apparaissent
     * pas sur `/portfolio`, d'où viennent d'habitude ces deux informations. Ici,
     * la couverture est la grande image du bandeau, et le nom son titre.
     *
     * @param string $html Page de l'album.
     * @return array{nom: string, couverture: string}|null
     */
    public function entete(string $html): ?array
    {
        $xpath = $this->xpath($html);
        $titres = $xpath->query('//h1[contains(concat(" ", @class, " "), " title ")]');
        $titre = $titres ? $titres->item(0) : null;
        $nom = $titre === null ? '' : $this->texte($titre);

        if ($nom === '') {
            return null;
        }

        $bandeaux = $xpath->query('//*[starts-with(@data-background, "/img/photos/")]');
        $bandeau = $bandeaux ? $bandeaux->item(0) : null;

        return [
            'nom' => $nom,
            'couverture' => $bandeau instanceof DOMElement ? basename($bandeau->getAttribute('data-background')) : '',
        ];
    }

    /**
     * Titre à donner à une photo importée, et clé qui repère ses doublons.
     *
     * L'ancien site a recopié des photos d'un album à l'autre sous un autre
     * nom (« AP3A8755-2 (Copier).jpg », « JAP_2474-fb.jpg ») : la clé les
     * ramène au même nom. Un nom sans lettre (« 03.jpg ») ne dit rien et se
     * retrouve dans plusieurs albums pour des photos différentes : il prend le
     * nom de l'album, et sa clé est le fichier lui-même.
     *
     * @param string $nom Nom de fichier d'origine (le `alt` de l'ancien site).
     * @param string $fichier Fichier sur l'ancien site.
     * @param string $album Nom de l'album, pour les noms sans lettre.
     * @return array{titre: string, cle: string}
     */
    public function identite(string $nom, string $fichier, string $album): array
    {
        $base = (string)preg_replace('/\.jpe?g$/i', '', trim($nom));
        $base = trim((string)preg_replace('/\s*\(Copier\)$/u', '', $base));
        $base = (string)preg_replace('/-fb$/', '', $base);

        if ($base === '' || preg_match('/\p{L}/u', $base) !== 1) {
            return ['titre' => trim($album . ' ' . $base), 'cle' => 'fichier:' . $fichier];
        }

        return ['titre' => $base, 'cle' => 'nom:' . mb_strtolower($base)];
    }

    /**
     * Texte du bloc « à propos » d'un album, s'il en a un.
     *
     * @param \DOMXPath $xpath Page de l'album.
     * @return string|null
     */
    protected function propos(DOMXPath $xpath): ?string
    {
        $titres = $xpath->query('//h3[contains(translate(., "PROPS", "props"), "propos")]');
        $titre = $titres ? $titres->item(0) : null;

        // Le titre est dans son propre bloc ; le texte le suit, un ou deux
        // niveaux plus haut selon les albums.
        $bloc = $titre?->parentNode;

        for ($niveau = 0; $niveau < 2 && $bloc !== null; $niveau++) {
            $bloc = $bloc->parentNode;
            $texte = $bloc === null ? '' : trim((string)preg_replace('/^\s*à propos\s*/iu', '', $this->texte($bloc)));

            if (mb_strlen($texte) >= 5) {
                return $texte;
            }
        }

        return null;
    }

    /**
     * @param \DOMNode $noeud Nœud à lire.
     * @return string
     */
    protected function texte(DOMNode $noeud): string
    {
        return trim((string)preg_replace('/\s+/u', ' ', $noeud->textContent));
    }

    /**
     * @param string $html Page à analyser.
     * @return \DOMXPath
     */
    protected function xpath(string $html): DOMXPath
    {
        $document = new DOMDocument();
        $precedent = libxml_use_internal_errors(true);
        // La déclaration d'encodage évite que libxml lise l'UTF-8 comme du
        // Latin-1 : sans elle, « Karaté » devenait « KaratÃ© ».
        $document->loadHTML('<?xml encoding="utf-8"?>' . $html);
        libxml_clear_errors();
        libxml_use_internal_errors($precedent);

        return new DOMXPath($document);
    }
}
