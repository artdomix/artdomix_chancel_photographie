<?php
/**
 * Sous-albums d'un album, selon la présentation choisie dans l'admin
 * (`PresentationSeries`), à la manière des listes de projets d'Ohio.
 *
 * @var \App\View\AppView $this
 * @var iterable<\App\Model\Entity\Album> $series
 * @var \App\Model\Enum\PresentationSeries $presentation
 * @var string $base Adresse de l'album parent : celle d'une série garde le
 *   chemin de sa rubrique, que reprend le fil d'Ariane.
 */

use App\Model\Entity\Album;
use App\Model\Enum\PresentationSeries;

// En liste : compter un résultat de requête pendant qu'on le parcourt arrêterait
// la boucle à la première série.
$series = collection($series)->toList();

$adresse = fn(Album $serie): string => $this->Url->build($base . '/' . $serie->slug);
$resume = fn(Album $serie, int $longueur = 140): string => mb_strimwidth(
    (string)($serie->chapeau ?: $serie->description),
    0,
    $longueur,
    '…',
);
// Sans couverture, le fond du cadre tient lieu d'image.
$image = fn(Album $serie, string $sizes, string $variante = 'content'): string => $serie->cover_photo === null
    ? ''
    : $this->Photo->image($serie->cover_photo, $variante, [
        'class' => 'absolute inset-0 h-full w-full object-cover',
        'sizes' => $sizes,
    ]);
?>
<?php if ($presentation === PresentationSeries::Grille) : ?>
    <div data-anim="grille" class="conteneur grid gap-x-8 gap-y-14 sm:grid-cols-2 lg:grid-cols-3">
        <?php foreach ($series as $serie) : ?>
            <article data-anim-item>
                <a href="<?= h($adresse($serie)) ?>" class="group block" data-curseur="Ouvrir">
                    <div class="cadre aspect-[4/3]">
                        <?= $image($serie, '(min-width: 1024px) 30vw, (min-width: 640px) 45vw, 100vw') ?>
                    </div>
                    <h3 class="mt-5 text-2xl"><?= h($serie->nom) ?></h3>
                    <?php if ($resume($serie) !== '') : ?>
                        <p class="mt-2 text-encre-douce"><?= h($resume($serie)) ?></p>
                    <?php endif; ?>
                </a>
            </article>
        <?php endforeach; ?>
    </div>

<?php elseif ($presentation === PresentationSeries::Superposee) : ?>
    <div data-anim="grille" class="conteneur grid auto-rows-[18rem] gap-4 sm:grid-cols-2 md:auto-rows-[22rem] lg:grid-cols-3">
        <?php foreach ($series as $rang => $serie) : ?>
            <article data-anim-item class="<?= $rang === 0 ? 'sm:col-span-2 sm:row-span-2' : '' ?>">
                <a href="<?= h($adresse($serie)) ?>" class="group block h-full" data-curseur="Ouvrir">
                    <div class="cadre h-full bg-[#111013] text-white">
                        <?= $image($serie, $rang === 0 ? '(min-width: 640px) 66vw, 100vw' : '(min-width: 1024px) 33vw, 100vw') ?>
                        <div class="absolute inset-0 flex flex-col justify-end bg-gradient-to-t from-black/75 via-black/15 to-transparent p-6 md:p-8">
                            <h3 class="<?= $rang === 0 ? 'text-3xl md:text-5xl' : 'text-2xl' ?>"><?= h($serie->nom) ?></h3>
                            <?php if ($rang === 0 && $resume($serie) !== '') : ?>
                                <p class="mt-3 max-w-md text-white/80"><?= h($resume($serie)) ?></p>
                            <?php endif; ?>
                        </div>
                    </div>
                </a>
            </article>
        <?php endforeach; ?>
    </div>

<?php elseif ($presentation === PresentationSeries::Liste) : ?>
    <?php
    // Sur grand écran, les couvertures sont empilées à droite et une seule se
    // montre (`.series-liste` dans la feuille de style). Sur mobile, où rien ne
    // se survole, chacune redevient une vignette devant son nom.
    ?>
    <div class="conteneur">
        <ul class="series-liste relative flex flex-col justify-center md:min-h-[34rem]">
            <?php foreach ($series as $rang => $serie) : ?>
                <li class="border-b border-trait md:w-[54%]">
                    <a href="<?= h($adresse($serie)) ?>" class="group flex items-center gap-5 py-5 md:py-7">
                        <span class="hidden w-8 text-sm text-encre-douce md:block"><?= sprintf('%02d', $rang + 1) ?></span>
                        <span class="series-liste-image cadre block h-20 w-20 shrink-0 md:pointer-events-none md:absolute md:right-0 md:top-0 md:h-full md:max-h-[40rem] md:w-2/5">
                            <?= $image($serie, '(min-width: 768px) 40vw, 5rem') ?>
                        </span>
                        <h3 class="min-w-0 text-[clamp(1.6rem,4.2vw,3.75rem)] transition-colors duration-300 group-hover:text-accent-fort">
                            <?= h($serie->nom) ?>
                        </h3>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    </div>

<?php elseif ($presentation === PresentationSeries::Alternee) : ?>
    <div data-anim="grille" class="conteneur space-y-16 md:space-y-28">
        <?php foreach ($series as $rang => $serie) : ?>
            <article data-anim-item>
                <a href="<?= h($adresse($serie)) ?>" data-curseur="Ouvrir"
                   class="group grid items-center gap-8 md:grid-cols-12 md:gap-16">
                    <div class="cadre aspect-[3/2] md:col-span-7 <?= $rang % 2 === 1 ? 'md:order-2' : '' ?>">
                        <?= $image($serie, '(min-width: 768px) 58vw, 100vw') ?>
                    </div>
                    <div class="md:col-span-5">
                        <p class="text-sm text-encre-douce"><?= sprintf('%02d', $rang + 1) ?></p>
                        <h3 class="titre-section mt-3"><?= h($serie->nom) ?></h3>
                        <?php if ($resume($serie) !== '') : ?>
                            <p class="chapo mt-5"><?= h($resume($serie, 220)) ?></p>
                        <?php endif; ?>
                        <span class="lien-fleche mt-7" aria-hidden="true">Voir la série <span class="fleche">→</span></span>
                    </div>
                </a>
            </article>
        <?php endforeach; ?>
    </div>

<?php elseif ($presentation === PresentationSeries::Carrousel) : ?>
    <?php // Défilement natif du navigateur : les flèches, posées par le JS, ne font que l'aider. ?>
    <div data-carrousel>
        <div data-carrousel-piste tabindex="0" role="region" aria-label="Séries, à faire défiler de côté"
             class="series-carrousel flex snap-x snap-mandatory gap-5 overflow-x-auto pb-6 md:gap-8">
            <?php foreach ($series as $rang => $serie) : ?>
                <article class="w-[78vw] shrink-0 snap-start sm:w-[24rem] lg:w-[28rem]">
                    <a href="<?= h($adresse($serie)) ?>" class="group block">
                        <div class="cadre aspect-[4/5]">
                            <?= $image($serie, '(min-width: 1024px) 28rem, (min-width: 640px) 24rem, 78vw') ?>
                        </div>
                        <p class="mt-5 text-sm text-encre-douce"><?= sprintf('%02d', $rang + 1) ?></p>
                        <h3 class="mt-1 text-2xl"><?= h($serie->nom) ?></h3>
                    </a>
                </article>
            <?php endforeach; ?>
        </div>
        <div class="conteneur mt-4 flex gap-3" data-carrousel-fleches hidden>
            <button type="button" class="bouton-contour disabled:opacity-40" data-carrousel-pas="-1" aria-label="Séries précédentes">←</button>
            <button type="button" class="bouton-contour disabled:opacity-40" data-carrousel-pas="1" aria-label="Séries suivantes">→</button>
        </div>
    </div>

<?php elseif ($presentation === PresentationSeries::PleinEcran) : ?>
    <?php // Empilement en CSS pur : chaque écran se colle en haut, le suivant le recouvre. ?>
    <div>
        <?php foreach ($series as $rang => $serie) : ?>
            <article class="sticky top-0 h-[100svh] min-h-[30rem] overflow-hidden bg-[#111013] text-white">
                <a href="<?= h($adresse($serie)) ?>" class="group block h-full" data-curseur="Ouvrir">
                    <?= $image($serie, '100vw', 'large') ?>
                    <div class="absolute inset-0 bg-gradient-to-t from-black/75 via-black/15 to-black/30"></div>
                    <div class="conteneur absolute inset-x-0 bottom-0 pb-14 md:pb-20">
                        <p class="text-sm text-white/75"><?= sprintf('%02d / %02d', $rang + 1, count($series)) ?></p>
                        <h3 class="titre-page mt-4"><?= h($serie->nom) ?></h3>
                        <?php if ($resume($serie) !== '') : ?>
                            <p class="mt-5 max-w-xl text-lg text-white/80"><?= h($resume($serie)) ?></p>
                        <?php endif; ?>
                        <span class="lien-fleche mt-7" aria-hidden="true">Voir la série <span class="fleche">→</span></span>
                    </div>
                </a>
            </article>
        <?php endforeach; ?>
    </div>

<?php else : ?>
    <div data-anim="grille" class="conteneur grid gap-x-10 gap-y-16 md:grid-cols-2 lg:gap-x-20">
        <?php foreach ($series as $rang => $serie) : ?>
            <?= $this->element('carte_serie', [
                'album' => $serie,
                'rang' => $rang,
                'url' => $base . '/' . $serie->slug,
            ]) ?>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
