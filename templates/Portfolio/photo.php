<?php
/**
 * Fiche d'une photo, sur le modèle des pages projet d'Ohio : l'image d'abord,
 * un panneau de détails qui reste en vue pendant le défilement, puis la
 * circulation vers les images voisines.
 *
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\Photo $photo
 * @var \App\Model\Entity\Album|null $serie
 * @var \App\Model\Entity\Photo|null $precedente
 * @var \App\Model\Entity\Photo|null $suivante
 * @var array<\App\Model\Entity\Photo> $memeSerie
 * @var list<\App\Model\Entity\Photo> $similaires
 * @var iterable $ancetres
 */
use App\Model\Entity\Photo;

// Le lien vers une photo emporte sa série : sans ce paramètre, la voisine
// affichée retomberait sur la première série de la photo, qui n'est pas
// forcément celle que le visiteur est en train de parcourir.
$versPhoto = fn(Photo $cible): string => $this->Url->build(
    '/photo/' . $cible->slug . ($serie !== null ? '?serie=' . $serie->slug : ''),
);

$fil = [['nom' => 'Portfolio', 'url' => '/portfolio']];
$chemin = '';

foreach ($ancetres as $ancetre) {
    $chemin .= '/' . $ancetre->slug;
    $fil[] = ['nom' => $ancetre->nom, 'url' => '/portfolio' . $chemin];
}

$titre = (string)($photo->titre ?? '');
$adresse = $this->Url->build('/photo/' . $photo->slug, ['fullBase' => true]);
$partages = [
    'Pinterest' => 'https://www.pinterest.com/pin/create/button/?' . http_build_query([
        'url' => $adresse,
        'media' => $this->Url->build($this->Photo->url($photo, 'large', 'jpeg'), ['fullBase' => true]),
        'description' => $titre,
    ]),
    'Facebook' => 'https://www.facebook.com/sharer/sharer.php?' . http_build_query(['u' => $adresse]),
    'E-mail' => 'mailto:?' . http_build_query(['subject' => $titre ?: 'Une photo de Chancel', 'body' => $adresse], '', '&', PHP_QUERY_RFC3986),
];
?>
<?= $this->Seo->partage([
    'titre' => ($photo->titre ?? 'Photo') . ' — Chancel Photographie',
    'description' => (string)($photo->description ?: $photo->alt ?: ''),
    'image' => $photo,
    'type' => 'article',
]) ?>
<?= $this->Seo->photoJsonLd($photo) ?>
<?php if ($serie !== null) : ?>
    <?= $this->Seo->filAriane($fil) ?>
<?php endif; ?>

<article class="conteneur pt-8 md:pt-12">
    <div class="grid gap-10 lg:grid-cols-[minmax(0,1fr)_22rem] lg:gap-16 xl:grid-cols-[minmax(0,1fr)_26rem]">
        <div data-anim="image">
            <?php // Image principale : jamais différée, c'est elle que mesure le LCP. ?>
            <button type="button" class="group block w-full"
                    data-lightbox data-lightbox-legende="<?= h($titre) ?>" data-curseur="Agrandir"
                    aria-label="<?= h(__('Agrandir : {0}', $titre !== '' ? $titre : __('photo'))) ?>">
                <span class="cadre block">
                    <?= $this->Photo->image($photo, 'large', [
                        'class' => 'block h-auto w-full',
                        'sizes' => '(min-width: 1024px) 66vw, 100vw',
                        'lazy' => false,
                        'lightbox' => true,
                    ]) ?>
                </span>
            </button>
        </div>

        <aside class="lg:sticky lg:top-28 lg:self-start">
            <?php if ($serie !== null) : ?>
                <nav aria-label="Fil d'Ariane" class="mb-8 text-sm text-encre-douce">
                    <ol class="flex flex-wrap items-center gap-x-2 gap-y-1">
                        <?php foreach ($fil as $i => $etape) : ?>
                            <?php if ($i > 0) : ?>
                                <li aria-hidden="true">/</li>
                            <?php endif; ?>
                            <li><a class="lien-menu" href="<?= $this->Url->build($etape['url']) ?>"><?= h($etape['nom']) ?></a></li>
                        <?php endforeach; ?>
                    </ol>
                </nav>
            <?php endif; ?>

            <p class="surtitre mb-4"><?= h($serie !== null ? $serie->nom : 'Photographie') ?></p>
            <h1 class="text-4xl tracking-[-0.04em] md:text-5xl"><?= h($titre) ?></h1>

            <?php if ($photo->description) : ?>
                <p class="mt-6 text-lg text-encre-douce"><?= h($photo->description) ?></p>
            <?php endif; ?>

            <?php if ($photo->exif !== null) : ?>
                <?php
                $lignes = array_filter([
                    'Boîtier' => $photo->exif->apn,
                    'Objectif' => $photo->exif->objectif,
                    'Ouverture' => $photo->exif->ouverture,
                    'Vitesse' => $photo->exif->exposition,
                    'ISO' => $photo->exif->iso,
                    'Focale' => $photo->exif->focale,
                    'Prise le' => $photo->exif->date_capture?->format('d/m/Y'),
                ]);
                ?>
                <?php if ($lignes !== []) : ?>
                    <dl class="mt-10 divide-y divide-trait border-y border-trait text-[0.95rem]">
                        <?php foreach ($lignes as $libelle => $valeur) : ?>
                            <div class="flex justify-between gap-6 py-3">
                                <dt class="text-encre-douce"><?= h($libelle) ?></dt>
                                <dd class="text-right font-medium"><?= h((string)$valeur) ?></dd>
                            </div>
                        <?php endforeach; ?>
                    </dl>
                <?php endif; ?>
            <?php endif; ?>

            <?php if (count($photo->tags) > 0) : ?>
                <nav aria-label="Tags" class="mt-8 flex flex-wrap gap-2">
                    <?php foreach ($photo->tags as $tag) : ?>
                        <a class="puce" href="<?= $this->Url->build('/tag/' . $tag->slug) ?>">#<?= h($tag->nom) ?></a>
                    <?php endforeach; ?>
                </nav>
            <?php endif; ?>

            <div class="mt-10 flex flex-wrap gap-3">
                <a class="bouton" href="<?= h($this->Url->build('/contact', ['?' => [
                    'demande' => 'achat-tirage',
                    'sujet' => __('Tirage de « {0} »', $titre !== '' ? $titre : $photo->slug),
                ]])) ?>">Demander un tirage</a>
            </div>

            <div class="mt-10 border-t border-trait pt-6">
                <p class="surtitre mb-4">Partager</p>
                <ul class="flex flex-wrap items-center gap-x-5 gap-y-2 text-sm font-medium">
                    <li>
                        <button type="button" class="lien-menu" data-copier="<?= h($adresse) ?>">
                            <span data-copier-etat>Copier le lien</span>
                        </button>
                    </li>
                    <?php foreach ($partages as $reseau => $url) : ?>
                        <li>
                            <a class="lien-menu" href="<?= h($url) ?>"
                               <?= $reseau === 'E-mail' ? '' : 'target="_blank" rel="noopener nofollow"' ?>><?= h($reseau) ?></a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </aside>
    </div>
</article>

<?php if ($precedente !== null || $suivante !== null) : ?>
    <?php
    // Précédente / suivante dans l'ordre de la série, celui que le photographe
    // a choisi. C'est ce qui fait d'une photo une étape plutôt qu'un
    // aboutissement.
    ?>
    <nav aria-label="Navigation dans la série" class="conteneur mt-20 md:mt-28">
        <div class="grid border-y border-trait md:grid-cols-2">
            <?php if ($precedente !== null) : ?>
                <a class="group flex items-center gap-6 py-8 md:pr-10" href="<?= h($versPhoto($precedente)) ?>" rel="prev">
                    <span class="cadre hidden h-20 w-28 shrink-0 sm:block">
                        <img src="<?= h($this->Photo->url($precedente, 'thumb', 'jpeg')) ?>" alt=""
                             width="160" height="107" loading="lazy" class="h-full w-full object-cover">
                    </span>
                    <span>
                        <span class="block text-sm text-encre-douce">← Image précédente</span>
                        <span class="mt-1 block text-2xl font-semibold tracking-[-0.03em] transition-colors group-hover:text-accent-fort">
                            <?= h($precedente->titre ?? 'Photo précédente') ?>
                        </span>
                    </span>
                </a>
            <?php else : ?>
                <span class="hidden md:block"></span>
            <?php endif; ?>

            <?php if ($suivante !== null) : ?>
                <a class="group flex items-center justify-end gap-6 border-t border-trait py-8 text-right md:border-l md:border-t-0 md:pl-10"
                   href="<?= h($versPhoto($suivante)) ?>" rel="next">
                    <span>
                        <span class="block text-sm text-encre-douce">Image suivante →</span>
                        <span class="mt-1 block text-2xl font-semibold tracking-[-0.03em] transition-colors group-hover:text-accent-fort">
                            <?= h($suivante->titre ?? 'Photo suivante') ?>
                        </span>
                    </span>
                    <span class="cadre hidden h-20 w-28 shrink-0 sm:block">
                        <img src="<?= h($this->Photo->url($suivante, 'thumb', 'jpeg')) ?>" alt=""
                             width="160" height="107" loading="lazy" class="h-full w-full object-cover">
                    </span>
                </a>
            <?php endif; ?>
        </div>
    </nav>
<?php endif; ?>

<?php if ($memeSerie !== []) : ?>
    <section class="conteneur mt-20 md:mt-28">
        <div class="mb-10 flex flex-wrap items-end justify-between gap-6">
            <h2 class="text-3xl tracking-[-0.035em] md:text-4xl">Dans la même série</h2>
            <a class="lien-fleche" href="<?= $this->Url->build('/portfolio' . $chemin) ?>">
                <?= h($serie->nom) ?> <span class="fleche" aria-hidden="true">→</span>
            </a>
        </div>

        <ul class="grid grid-cols-3 gap-3 md:grid-cols-6 md:gap-4" data-anim="grille">
            <?php foreach ($memeSerie as $voisine) : ?>
                <li data-anim-item>
                    <a class="group block" href="<?= h($versPhoto($voisine)) ?>" data-curseur="Voir">
                        <span class="cadre block aspect-square">
                            <img src="<?= h($this->Photo->url($voisine, 'thumb', 'jpeg')) ?>"
                                 alt="<?= h((string)($voisine->titre ?? '')) ?>"
                                 width="320" height="320" loading="lazy"
                                 class="h-full w-full object-cover">
                        </span>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    </section>
<?php endif; ?>

<?php if ($similaires !== []) : ?>
    <section class="conteneur mt-20 md:mt-28">
        <h2 class="mb-10 text-3xl tracking-[-0.035em] md:text-4xl">Photos similaires</h2>

        <ul class="grid grid-cols-3 gap-3 md:grid-cols-6 md:gap-4" data-anim="grille">
            <?php foreach ($similaires as $similaire) : ?>
                <?php // Sans `?serie=` : la photo vient d'ailleurs, sa page retrouve sa propre série. ?>
                <li data-anim-item>
                    <a class="group block" href="<?= $this->Url->build('/photo/' . $similaire->slug) ?>" data-curseur="Voir">
                        <span class="cadre block aspect-square">
                            <img src="<?= h($this->Photo->url($similaire, 'thumb', 'jpeg')) ?>"
                                 alt="<?= h((string)($similaire->titre ?? '')) ?>"
                                 width="320" height="320" loading="lazy"
                                 class="h-full w-full object-cover">
                        </span>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    </section>
<?php endif; ?>
