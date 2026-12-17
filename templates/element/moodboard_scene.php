<?php
/**
 * Scène d'un moodboard : les photos, dans la mise en page de son thème.
 *
 * Partagée entre la page publique et l'espace membre : c'est le même moodboard,
 * il doit se présenter de la même façon. Chaque thème attend une structure HTML
 * précise (colonnes pour le parallaxe, piste pour le carrousel, diapositives
 * pour le diaporama…) que `chancel-moodboard.js` anime d'après `data-theme`.
 * Chaque structure reste lisible telle quelle, sans JavaScript.
 *
 * Les couleurs passent par les variables `--mb-*` (voir chancel-theme.css) : la
 * page de partage suit le mode clair ou sombre du site, l'espace membre garde
 * le thème sombre d'origine.
 *
 * Les albums empruntent trois de ces scènes (défilement horizontal, diaporama,
 * écran partagé) : ils passent alors leurs photos et le thème voulu au lieu
 * d'un moodboard.
 *
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\Moodboard|null $moodboard
 * @var iterable|null $photos Photos à montrer, à défaut de celles du moodboard.
 * @var string|null $theme Thème, à défaut de celui du moodboard.
 * @var string|null $serie Slug de l'album parcouru, transmis aux fiches photo.
 * @var bool|null $espaceMembre Rendu dans le gabarit étroit de l'espace membre.
 * @var string|null $classe Classes ajoutées à la scène.
 */

$espaceMembre = (bool)($espaceMembre ?? false);
$photos = $photos ?? $moodboard->photos;
$theme = $theme ?? $moodboard->theme->value;
$serie = $serie ?? '';
$nombre = count($photos);

// Sur la page de partage la scène occupe toute la largeur et ses grilles
// s'alignent sur le titre ; dans l'espace membre, le gabarit borne déjà tout.
$conteneur = $espaceMembre ? '' : 'conteneur';
$margesPiste = $espaceMembre ? '' : 'px-[clamp(1.25rem,4.5vw,4rem)]';
$colonnesLarges = $espaceMembre ? '' : 'lg:grid-cols-4';
$classesScene = trim(
    'moodboard moodboard--' . $theme . ($espaceMembre ? ' moodboard--sombre' : '') . ' ' . ($classe ?? ''),
);

$ratio = fn($photo): string => sprintf('%.4F', $this->Photo->ratio($photo));
$note = fn($photo): string => trim((string)($photo->_joinData->note ?? ''));
$numero = fn(int $rang): string => sprintf('%02d', $rang);
?>
<div data-moodboard data-theme="<?= h($theme) ?>" data-galerie class="<?= h($classesScene) ?>">

    <?php if ($theme === 'mur-parallaxe') : ?>
        <?php
        // Réparti en trois colonnes, que le thème anime à des vitesses
        // différentes. Le découpage est fait ici pour que la page reste correcte
        // sans JavaScript.
        $colonnes = [[], [], []];

        foreach ($photos as $i => $photo) {
            $colonnes[$i % 3][] = $photo;
        }
        ?>
        <div class="<?= $conteneur ?> grid grid-cols-2 gap-3 md:grid-cols-3 md:gap-5">
            <?php foreach ($colonnes as $colonne) : ?>
                <div data-moodboard-colonne class="space-y-3 md:space-y-5">
                    <?php foreach ($colonne as $photo) : ?>
                        <div data-moodboard-item>
                            <?= $this->Photo->vignette($photo, [
                                'sizes' => '(min-width: 768px) 33vw, 50vw',
                                'serie' => $serie,
                            ]) ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endforeach; ?>
        </div>

    <?php elseif ($theme === 'carrousel-pinne') : ?>
        <?php
        // La piste reste défilable au doigt ou à la molette, y compris sur grand
        // écran : c'est ce qui garde les dernières photos accessibles si le JS ne
        // prend pas la main ou si le visiteur a demandé moins de mouvement. Le
        // thème la remplace par une translation.
        //
        // Sur grand écran, la section occupe toute la hauteur et centre ses
        // photos : elle reste épinglée le temps du défilement.
        ?>
        <div class="overflow-hidden md:flex md:min-h-svh md:flex-col md:justify-center">
            <div data-moodboard-piste class="flex gap-4 overflow-x-auto pb-4 md:gap-6 md:py-0 <?= $margesPiste ?>">
                <?php foreach ($photos as $photo) : ?>
                    <?php // `--ratio` fixe la largeur de la vignette, voir chancel-theme.css. ?>
                    <div data-moodboard-item class="shrink-0" style="--ratio: <?= $ratio($photo) ?>">
                        <?= $this->Photo->vignette($photo, [
                            'sizes' => '(min-width: 768px) 38vw, 70vw',
                            'serie' => $serie,
                        ]) ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

    <?php elseif ($theme === 'diaporama-plein-ecran') : ?>
        <?php
        // Une diapositive par photo, chacune collée en haut de l'écran
        // (`position: sticky`) : la suivante remonte et la recouvre. Le CSS
        // suffit à cet empilement, le thème n'ajoute que le recul de la photo
        // recouverte et l'ouverture de la suivante.
        ?>
        <?php foreach ($photos as $i => $photo) : ?>
            <?php
            // Le fond reprend la photo elle-même, très floutée : son aperçu
            // LQIP pèse quelques centaines d'octets, déjà présent dans la page.
            $fond = [];

            if ($photo->couleur_dominante) {
                $fond[] = 'background-color:' . $photo->couleur_dominante;
            }

            if ($photo->lqip) {
                $fond[] = "background-image:url('" . $photo->lqip . "')";
            }
            ?>
            <section data-diapo class="relative flex h-svh items-center justify-center overflow-hidden"
                     aria-label="<?= h(sprintf('Photo %d sur %d', $i + 1, $nombre)) ?>">
                <div class="diapo-fond" aria-hidden="true" style="<?= h(implode(';', $fond)) ?>"></div>
                <div data-diapo-contenu class="relative z-10 flex h-full w-full items-center justify-center">
                    <div data-moodboard-item style="--ratio: <?= $ratio($photo) ?>">
                        <?= $this->Photo->vignette($photo, [
                            'sizes' => '(min-width: 768px) 80vw, 88vw',
                            'serie' => $serie,
                        ]) ?>
                    </div>
                </div>
                <div class="pointer-events-none absolute inset-x-0 bottom-0 z-20 flex items-end justify-between gap-6 p-5 text-white md:p-8">
                    <p class="font-display text-sm tracking-[0.2em] tabular-nums">
                        <?= $numero($i + 1) ?> <span class="text-white/55">/ <?= $numero($nombre) ?></span>
                    </p>
                    <?php if ($note($photo) !== '') : ?>
                        <p class="max-w-md text-right text-sm leading-relaxed text-white/85"><?= h($note($photo)) ?></p>
                    <?php endif; ?>
                </div>
                <div data-diapo-voile class="pointer-events-none absolute inset-0 z-30 bg-black opacity-0" aria-hidden="true"></div>
            </section>
        <?php endforeach; ?>

    <?php elseif ($theme === 'ecran-partage') : ?>
        <?php
        // Deux colonnes sur grand écran : à gauche un panneau fixe, à droite les
        // photos. Le panneau n'est qu'un écho de la légende de la photo en
        // cours, d'où `aria-hidden` ; il n'apparaît qu'une fois piloté par le
        // thème (classe `est-pilote`). Sans lui, chaque photo garde sa légende
        // sous elle, sur une seule colonne.
        ?>
        <div data-partage-grille class="<?= $conteneur ?>">
            <div data-partage-panneau aria-hidden="true">
                <div class="sticky top-0 flex h-svh flex-col justify-center py-24">
                    <p class="flex items-baseline gap-3 font-display">
                        <span class="block overflow-hidden">
                            <span data-partage-numero class="block text-[clamp(4.5rem,10vw,9rem)] leading-none tracking-tight tabular-nums">01</span>
                        </span>
                        <span class="text-lg text-(--mb-doux) tabular-nums">/ <?= $numero($nombre) ?></span>
                    </p>
                    <div class="mt-8 h-px w-full max-w-xs bg-(--mb-trait)">
                        <div data-partage-progression class="h-full origin-left bg-(--mb-accent)"></div>
                    </div>
                    <p data-partage-titre class="mt-8 text-lg font-medium"></p>
                    <p data-partage-note class="mt-3 max-w-sm leading-relaxed text-(--mb-doux)"></p>
                </div>
            </div>

            <div data-partage-photos>
                <?php foreach ($photos as $i => $photo) : ?>
                    <?php $titre = trim((string)($photo->titre ?? '')); ?>
                    <figure data-moodboard-item data-partage-etape
                            data-titre="<?= h($titre) ?>" data-note="<?= h($note($photo)) ?>"
                            style="--ratio: <?= $ratio($photo) ?>">
                        <?= $this->Photo->vignette($photo, [
                            'sizes' => '(min-width: 768px) 55vw, 100vw',
                            'serie' => $serie,
                        ]) ?>
                        <figcaption data-partage-legende class="mt-4 flex gap-4 text-sm leading-relaxed">
                            <span class="font-display text-(--mb-doux) tabular-nums"><?= $numero($i + 1) ?></span>
                            <?php if ($titre !== '' || $note($photo) !== '') : ?>
                                <span>
                                    <?php if ($titre !== '') : ?>
                                        <span class="font-medium"><?= h($titre) ?></span>
                                    <?php endif; ?>
                                    <?php if ($note($photo) !== '') : ?>
                                        <span class="block text-(--mb-doux)"><?= h($note($photo)) ?></span>
                                    <?php endif; ?>
                                </span>
                            <?php endif; ?>
                        </figcaption>
                    </figure>
                <?php endforeach; ?>
            </div>
        </div>

    <?php elseif ($theme === 'cartes-relief') : ?>
        <?php
        // Colonnes CSS plutôt que grille : chaque photo garde ses proportions,
        // sans trou sous les plus courtes. L'inclinaison s'applique au cadre
        // (`data-relief`), l'entrée à la carte entière : deux éléments, deux
        // transformations qui ne se disputent pas. Une carte penchée paraît
        // plus large qu'elle n'est : la scène rogne en largeur.
        ?>
        <div class="<?= $conteneur ?> columns-2 gap-3 overflow-x-clip md:columns-3 md:gap-5 <?= $espaceMembre ? '' : 'lg:columns-4' ?>">
            <?php foreach ($photos as $photo) : ?>
                <div data-moodboard-item class="mb-3 break-inside-avoid md:mb-5">
                    <div data-relief class="relative">
                        <?= $this->Photo->vignette($photo, [
                            'sizes' => '(min-width: 1024px) 25vw, (min-width: 768px) 33vw, 50vw',
                            'serie' => $serie,
                        ]) ?>
                        <span data-relief-reflet class="relief-reflet" aria-hidden="true"></span>
                    </div>
                    <?php if ($note($photo) !== '') : ?>
                        <p class="mt-3 text-sm leading-relaxed text-(--mb-doux)"><?= h($note($photo)) ?></p>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>

    <?php elseif ($theme === 'bandeaux-defilants') : ?>
        <?php
        // Une à trois rangées selon le nombre de photos. Chaque rangée reste
        // défilable au doigt : sans le thème, rien n'est hors d'atteinte. Le
        // thème duplique les photos pour boucler sans fin, et les rangées
        // tournent en sens alternés. Le conteneur rogne en largeur : les rangées
        // entrent en glissant de côté, et ce décalage ne doit pas élargir la page.
        $nbRangees = $nombre >= 15 ? 3 : ($nombre >= 6 ? 2 : 1);
        $rangees = array_fill(0, $nbRangees, []);

        foreach ($photos as $i => $photo) {
            $rangees[$i % $nbRangees][] = $photo;
        }
        ?>
        <div class="space-y-3 overflow-x-clip md:space-y-5">
            <?php foreach ($rangees as $r => $rangee) : ?>
                <div data-bandeau data-sens="<?= $r % 2 === 0 ? '-1' : '1' ?>" class="overflow-x-auto">
                    <div data-bandeau-piste class="flex w-max gap-3 md:gap-5 <?= $margesPiste ?>">
                        <?php foreach ($rangee as $photo) : ?>
                            <div data-moodboard-item class="shrink-0" style="--ratio: <?= $ratio($photo) ?>">
                                <?= $this->Photo->vignette($photo, [
                                    'sizes' => '(min-width: 768px) 40vw, 60vw',
                                    'serie' => $serie,
                                ]) ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

    <?php else : ?>
        <?php // mosaique-flip et grille-cinetique partagent la même grille. ?>
        <div class="<?= $conteneur ?> grid grid-cols-2 gap-3 md:grid-cols-3 md:gap-5 <?= $colonnesLarges ?>">
            <?php foreach ($photos as $photo) : ?>
                <?php
                // Une photo mise en avant occupe deux cases : c'est le seul moyen
                // pour le photographe de hiérarchiser sa sélection.
                $miseEnAvant = (bool)($photo->_joinData->mise_en_avant ?? false);
                ?>
                <div data-moodboard-item class="<?= $miseEnAvant ? 'col-span-2 row-span-2' : '' ?>">
                    <?= $this->Photo->vignette($photo, [
                        'sizes' => $miseEnAvant
                            ? '(min-width: 1024px) 50vw, 100vw'
                            : '(min-width: 1024px) 25vw, 50vw',
                        'serie' => $serie,
                    ]) ?>
                    <?php if ($note($photo) !== '') : ?>
                        <p class="mt-3 text-sm leading-relaxed text-(--mb-doux)"><?= h($note($photo)) ?></p>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
