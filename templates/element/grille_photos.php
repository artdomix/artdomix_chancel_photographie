<?php
/**
 * Grille de photos, réutilisée par les albums, les tags et la recherche.
 *
 * Quatre mises en page reprises des grilles de portfolio d'Ohio, réglables
 * album par album (voir `PresentationAlbum`) :
 *  - `maconnerie` (par défaut) : colonnes de hauteurs libres, chaque photo
 *    garde ses proportions — un portrait n'est pas recadré en carré pour tenir
 *    dans une case ;
 *  - `grille` : cases identiques en 4:5, recadrées ;
 *  - `metro` : cases carrées, une grande toutes les six ;
 *  - `justifiee` : rangées de même hauteur, largeurs tirées des proportions ;
 *  - `legendes` : cases en 3:2, titre et date sous la photo ;
 *  - `titre-survol` : cases carrées, titre centré sur la photo assombrie ;
 *  - `decalee` : grille dont une colonne sur deux descend d'un cran ;
 *  - `liste-survol` : grands titres en liste, la photo suit la souris ;
 *  - `carrousel` : une rangée qui glisse de côté, sans pagination.
 * Le recadrage des deux grilles régulières ne touche que la vignette : la
 * lightbox et la fiche montrent toujours la photo entière.
 *
 * Sert aussi de réponse aux requêtes htmx de pagination : le fragment est
 * autonome, il ne dépend d'aucune variable du layout, mais il doit recevoir
 * les mêmes réglages que la première page pour la prolonger à l'identique.
 *
 * @var \App\View\AppView $this
 * @var iterable $photos
 * @var bool|null $paginer
 * @var string|null $serie
 * @var string|null $presentation Mise en page, valeur de `PresentationAlbum`.
 * @var int|null $colonnes Colonnes sur grand écran, de 2 à 5.
 * @var string|null $survol Effet au survol, valeur de `SurvolPhoto`.
 * @var string|null $apparition Animation d'entrée, valeur de `ApparitionPhoto`.
 */

// L'accueil affiche une sélection non paginée : appeler le Paginator sur une
// requête qui n'a pas été paginée lève une exception. La pagination est donc
// explicitement demandée par les pages qui en ont une.
$paginer = $paginer ?? false;

// Slug de la série d'où l'on regarde, transmis à la fiche de chaque photo pour
// que « précédent / suivant » suive la série parcourue et non une autre.
$serie = $serie ?? '';

$presentation = $presentation ?? 'maconnerie';
$colonnes = max(2, min(5, (int)($colonnes ?? 4)));
$survol = $survol ?? 'zoom';
$apparition = $apparition ?? 'fondu-haut';

// Deux colonnes sur mobile quel que soit le réglage, puis le nombre choisi
// atteint par paliers. Les classes sont écrites en entier : Tailwind ne
// reconnaît que des noms complets.
$paliers = [
    2 => ['2'],
    3 => ['2', 'md:3'],
    4 => ['2', 'md:3', 'xl:4'],
    5 => ['2', 'md:3', 'lg:4', 'xl:5'],
][$colonnes];
$classesColonnes = static function (string $utilitaire) use ($paliers): string {
    return implode(' ', array_map(static function (string $palier) use ($utilitaire): string {
        [$prefixe, $nombre] = str_contains($palier, ':') ? explode(':', $palier) : ['', $palier];

        return ($prefixe !== '' ? $prefixe . ':' : '') . $utilitaire . '-' . $nombre;
    }, $paliers));
};

// Largeur affichée d'une vignette, pour que le navigateur choisisse la bonne
// déclinaison dans le `srcset`.
$sizes = [
    2 => '50vw',
    3 => '(min-width: 768px) 33vw, 50vw',
    4 => '(min-width: 1280px) 25vw, (min-width: 768px) 33vw, 50vw',
    5 => '(min-width: 1280px) 20vw, (min-width: 1024px) 25vw, (min-width: 768px) 33vw, 50vw',
][$colonnes];

$classesMiseEnPage = match ($presentation) {
    'grille', 'titre-survol', 'decalee' => 'grid gap-3 md:gap-5 ' . $classesColonnes('grid-cols'),
    'legendes' => 'grid gap-x-5 gap-y-10 md:gap-x-8 md:gap-y-14 ' . $classesColonnes('grid-cols'),
    'liste-survol' => 'border-t border-trait',
    'carrousel' => 'flex snap-x snap-mandatory gap-4 overflow-x-auto pb-6 md:gap-6',
    'metro' => 'grid grid-flow-dense gap-3 md:gap-5 ' . $classesColonnes('grid-cols'),
    'justifiee' => 'flex flex-wrap gap-3 md:gap-5',
    default => 'gap-3 *:mb-3 *:break-inside-avoid md:gap-5 md:*:mb-5 ' . $classesColonnes('columns'),
};
?>
<?php if (count($photos) === 0) : ?>
    <p class="rounded-[var(--radius-carte)] bg-fond-doux py-16 text-center text-encre-douce">Aucune photo pour l'instant.</p>
<?php else : ?>
    <?php if ($presentation === 'carrousel') : ?>
        <?php // Défilement natif : les flèches, posées par le JS, ne font que l'aider. ?>
        <div data-carrousel>
    <?php endif; ?>
    <div data-anim="grille" data-galerie data-apparition="<?= h($apparition) ?>" data-colonnes="<?= $colonnes ?>"
         <?= $presentation === 'carrousel' ? 'data-carrousel-piste tabindex="0" role="region" aria-label="Photos, à faire défiler de côté"' : '' ?>
         <?= $presentation === 'liste-survol' ? 'data-liste-survol' : '' ?>
         class="galerie galerie--<?= h($presentation) ?> survol--<?= h($survol) ?> <?= $classesMiseEnPage ?>">
        <?php
        $rang = 0;
        // La liste numérote ses lignes : une page chargée au défilement reprend
        // là où la précédente s'arrêtait.
        $numero = $paginer ? ($this->Paginator->current() - 1) * (int)$this->Paginator->param('perPage') : 0;
        ?>
        <?php foreach ($photos as $photo) : ?>
            <?php if ($presentation === 'legendes') : ?>
                <?php $date = $photo->exif?->date_capture ?? $photo->created; ?>
                <figure>
                    <?= $this->Photo->vignette($photo, ['sizes' => $sizes, 'serie' => $serie]) ?>
                    <figcaption class="mt-4">
                        <span class="block text-lg font-medium tracking-[-0.02em]"><?= h($photo->titre ?: __('Sans titre')) ?></span>
                        <?php if ($date !== null) : ?>
                            <time class="mt-1 block text-sm text-encre-douce" datetime="<?= h($date->format('Y-m-d')) ?>"><?= h($date->format('d/m/Y')) ?></time>
                        <?php endif; ?>
                    </figcaption>
                </figure>
            <?php elseif ($presentation === 'liste-survol') : ?>
                <?php
                // La ligne ouvre la visionneuse comme une vignette ; l'image
                // flottante n'est qu'un aperçu, posé à côté par le JS.
                $numero++;
                ?>
                <div class="liste-survol-ligne group relative border-b border-trait" data-anim-item>
                    <?= $this->Photo->vignette($photo, ['sizes' => '(min-width: 768px) 22rem, 6rem', 'serie' => $serie]) ?>
                    <span class="liste-survol-texte pointer-events-none" aria-hidden="true">
                        <span class="text-sm text-encre-douce"><?= sprintf('%02d', $numero) ?></span>
                        <span class="liste-survol-titre"><?= h($photo->titre ?: __('Photo {0}', $numero)) ?></span>
                    </span>
                </div>
            <?php elseif ($presentation === 'carrousel') : ?>
                <div class="w-[70vw] shrink-0 snap-start sm:w-[22rem] lg:w-[26rem]">
                    <?= $this->Photo->vignette($photo, [
                        'sizes' => '(min-width: 1024px) 26rem, (min-width: 640px) 22rem, 70vw',
                        'serie' => $serie,
                    ]) ?>
                </div>
            <?php elseif ($presentation === 'justifiee') : ?>
                <?php // `--ratio` règle la part de largeur prise dans la rangée, voir chancel-theme.css. ?>
                <div class="galerie-case" style="--ratio: <?= sprintf('%.4F', $this->Photo->ratio($photo)) ?>">
                    <?= $this->Photo->vignette($photo, [
                        'sizes' => $sizes,
                        'serie' => $serie,
                    ]) ?>
                </div>
            <?php elseif ($presentation === 'metro' && $rang++ % 6 === 0) : ?>
                <?php // Une grande case toutes les six, au même rang sur chaque page chargée. ?>
                <div class="galerie-grande">
                    <?= $this->Photo->vignette($photo, [
                        'sizes' => '(min-width: 768px) 50vw, 100vw',
                        'serie' => $serie,
                    ]) ?>
                </div>
            <?php else : ?>
                <?= $this->Photo->vignette($photo, [
                    'sizes' => $sizes,
                    'serie' => $serie,
                ]) ?>
            <?php endif; ?>
        <?php endforeach; ?>
    </div>
    <?php if ($presentation === 'carrousel') : ?>
            <div class="mt-4 flex gap-3" data-carrousel-fleches hidden>
                <button type="button" class="bouton-contour disabled:opacity-40" data-carrousel-pas="-1" aria-label="Photos précédentes">←</button>
                <button type="button" class="bouton-contour disabled:opacity-40" data-carrousel-pas="1" aria-label="Photos suivantes">→</button>
            </div>
        </div>
    <?php endif; ?>

    <?php if ($paginer && $this->Paginator->hasNext()) : ?>
        <?php
        // Chargement de la page suivante au scroll. Le bloc de chargement est
        // remplacé par la grille suivante, qui porte à son tour le sien.
        //
        // `generateUrl()` échappe déjà l'adresse : l'échapper une seconde fois
        // donnait `&amp;amp;page=2`, que le navigateur envoyait tel quel. Sur la
        // recherche (`?q=…&page=2`), le serveur ne voyait donc jamais le numéro
        // de page et renvoyait la première à chaque chargement.
        $suivante = $this->Paginator->generateUrl(
            ['page' => $this->Paginator->current() + 1],
            [],
            ['escape' => false],
        );
        ?>
        <div class="py-12 text-center"
             hx-get="<?= h($suivante) ?>"
             hx-trigger="revealed"
             hx-swap="outerHTML">
            <span class="inline-flex items-center gap-3 text-sm text-encre-douce">
                <span class="h-2 w-2 animate-pulse rounded-full bg-accent"></span>
                Chargement…
            </span>
            <noscript>
                <?= $this->Paginator->next('Page suivante', ['class' => 'lien-fleche']) ?>
            </noscript>
        </div>
    <?php endif; ?>
<?php endif; ?>
