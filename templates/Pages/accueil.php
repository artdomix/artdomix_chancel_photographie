<?php
/**
 * Accueil, composé comme une page d'Ohio : une ouverture plein écran, une
 * phrase d'intention, les séries, une sélection, les rubriques, la vidéo et le
 * journal.
 *
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\Photo|null $heros
 * @var list<\App\Model\Entity\Photo> $diapos Photos du diaporama, vide s'il n'y en a qu'une.
 * @var array{album_id: int, intervalle: int, transition: int, echelle: float}|null $diaporama
 * @var iterable $selection
 * @var iterable $albums
 * @var iterable $articles
 * @var \App\Model\Entity\Video|null $video
 * @var iterable $autresVideos
 * @var int $nbPhotos
 * @var int $nbSeries
 */

$this->assign('entete', $heros !== null ? 'transparent' : 'plein');

$rubriques = [
    ['/seances', 'Séances', 'Portraits et prises de vue en studio ou en extérieur, avec leurs modèles.'],
    ['/tirages', 'Tirages d\'art', 'Chaque image peut être tirée sur papier d\'art, en édition limitée.'],
    ['/livres', 'Livres', 'Les séries au long cours, mises en pages et imprimées.'],
    ['/expositions', 'Expositions', 'Les accrochages passés et à venir, et leurs lieux.'],
];
?>
<?= $this->Seo->partage([
    'titre' => 'Chancel Photographie',
    'description' => 'Photographe en Seine-et-Marne. Portrait, voyage, automobile.',
    'image' => $heros,
]) ?>

<?php if ($heros !== null) : ?>
    <section data-anim="heros" class="relative h-[100svh] min-h-[36rem] overflow-hidden bg-[#111013] text-white">
        <?php if ($diapos !== []) : ?>
            <?php
            // Diaporama : les photos s'empilent, la première seule visible
            // tant que le script n'a pas pris la main — sans lui, ou pour qui
            // demande moins d'animations, l'ouverture reste une photo fixe.
            ?>
            <div data-heros-image data-heros-diaporama
                 data-intervalle="<?= (int)$diaporama['intervalle'] ?>"
                 data-transition="<?= (int)$diaporama['transition'] ?>"
                 data-echelle="<?= h(sprintf('%.2F', $diaporama['echelle'])) ?>"
                 class="absolute inset-0">
                <?php foreach ($diapos as $rang => $diapo) : ?>
                    <div data-heros-diapo class="absolute inset-0 overflow-hidden<?= $rang > 0 ? ' opacity-0' : '' ?>"
                         <?= $rang > 0 ? 'aria-hidden="true"' : '' ?>>
                        <?= $this->Photo->image($diapo, 'large', [
                            'class' => 'h-full w-full object-cover',
                            'sizes' => '100vw',
                            // La première est le LCP ; les suivantes attendent leur tour.
                            'lazy' => $rang > 0,
                        ]) ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else : ?>
        <div data-heros-image class="absolute inset-0">
            <?php // Image d'ouverture : chargée en priorité, c'est la mesure du LCP. ?>
            <?= $this->Photo->image($heros, 'large', [
                'class' => 'h-full w-full object-cover',
                'sizes' => '100vw',
                'lazy' => false,
            ]) ?>
        </div>
        <?php endif; ?>
        <div class="absolute inset-0 bg-gradient-to-t from-black/75 via-black/20 to-black/35"></div>

        <div class="conteneur absolute inset-x-0 bottom-0 pb-12 md:pb-16">
            <p class="surtitre mb-6 text-white/75" data-heros-suite>Photographe — Seine-et-Marne</p>
            <h1 class="titre-geant">
                <span class="-mb-[0.14em] block overflow-hidden pb-[0.14em]"><span class="block" data-heros-ligne>Chancel</span></span>
                <span class="-mb-[0.14em] block overflow-hidden pb-[0.14em]"><span class="block font-normal text-white/80" data-heros-ligne>photographie</span></span>
            </h1>

            <div class="mt-10 flex flex-wrap items-end justify-between gap-8">
                <p class="max-w-md text-lg text-white/80" data-heros-suite>
                    Portrait, voyage, automobile : des images construites avec patience, de la prise de vue au tirage.
                </p>
                <div class="flex flex-wrap items-center gap-6" data-heros-suite>
                    <a class="bouton bouton-clair" href="<?= $this->Url->build('/portfolio') ?>">
                        Voir le portfolio <span aria-hidden="true">→</span>
                    </a>
                    <a class="hidden items-center gap-3 text-sm text-white/75 transition-colors hover:text-white md:inline-flex" href="#introduction">
                        Défiler
                        <span class="flex h-10 w-6 justify-center rounded-full border border-white/40 pt-2" aria-hidden="true">
                            <span class="h-2 w-[2px] animate-bounce rounded-full bg-white"></span>
                        </span>
                    </a>
                </div>
            </div>
        </div>
    </section>
<?php else : ?>
    <?= $this->element('entete_page', [
        'surtitre' => 'Photographe — Seine-et-Marne',
        'titre' => 'Chancel photographie',
        'chapo' => 'Portrait, voyage, automobile : des images construites avec patience, de la prise de vue au tirage.',
    ]) ?>
<?php endif; ?>

<section id="introduction" class="conteneur py-24 md:py-36">
    <div class="grid gap-10 md:grid-cols-[13rem_minmax(0,1fr)] lg:gap-20">
        <p class="surtitre" data-anim>Le regard</p>
        <div>
            <p class="enonce max-w-5xl" data-anim="mots">
                Je photographie des visages, des routes et des machines — avec la même attention
                pour la lumière que pour ceux qui la traversent.
            </p>

            <dl class="mt-16 grid grid-cols-2 gap-8 border-t border-trait pt-10 md:grid-cols-3" data-anim="grille">
                <div data-anim-item>
                    <dt class="text-sm text-encre-douce">Images en ligne</dt>
                    <dd class="mt-2 text-5xl font-semibold tracking-[-0.04em]"><?= h((string)$nbPhotos) ?></dd>
                </div>
                <div data-anim-item>
                    <dt class="text-sm text-encre-douce">Séries</dt>
                    <dd class="mt-2 text-5xl font-semibold tracking-[-0.04em]"><?= h((string)$nbSeries) ?></dd>
                </div>
                <div data-anim-item class="col-span-2 md:col-span-1">
                    <dt class="text-sm text-encre-douce">Tirages</dt>
                    <dd class="mt-2 text-2xl font-medium tracking-[-0.02em]">sur papier d'art, signés</dd>
                </div>
            </dl>
        </div>
    </div>
</section>

<?php if (count($albums) > 0) : ?>
    <section class="conteneur pb-24 md:pb-36">
        <div class="mb-14 flex flex-wrap items-end justify-between gap-6 md:mb-20">
            <div>
                <p class="surtitre mb-5" data-anim>Portfolio</p>
                <h2 class="titre-section" data-anim="mots">Séries</h2>
            </div>
            <a class="lien-fleche" href="<?= $this->Url->build('/portfolio') ?>">
                Toutes les séries <span class="fleche" aria-hidden="true">→</span>
            </a>
        </div>

        <div data-anim="grille" class="grid gap-x-10 gap-y-16 md:grid-cols-2 lg:gap-x-20">
            <?php foreach ($albums as $rang => $album) : ?>
                <?= $this->element('carte_serie', compact('album', 'rang')) ?>
            <?php endforeach; ?>
        </div>
    </section>
<?php endif; ?>

<section class="bg-fond-doux py-24 md:py-36">
    <div class="conteneur">
        <div class="mb-14 flex flex-wrap items-end justify-between gap-6">
            <div>
                <p class="surtitre mb-5" data-anim>Sélection</p>
                <h2 class="titre-section" data-anim="mots">Dernières images</h2>
            </div>
            <a class="lien-fleche" href="<?= $this->Url->build('/recherche') ?>">
                Chercher une image <span class="fleche" aria-hidden="true">→</span>
            </a>
        </div>
        <?= $this->element('grille_photos', ['photos' => $selection]) ?>
    </div>
</section>

<section class="conteneur py-24 md:py-36">
    <div class="grid gap-10 md:grid-cols-[13rem_minmax(0,1fr)] lg:gap-20">
        <p class="surtitre" data-anim>Au-delà de l'écran</p>
        <ul class="border-t border-trait" data-anim="grille">
            <?php foreach ($rubriques as $rang => [$chemin, $nom, $texte]) : ?>
                <li data-anim-item class="border-b border-trait">
                    <a href="<?= $this->Url->build($chemin) ?>"
                       class="group grid items-center gap-4 py-8 md:grid-cols-[3rem_minmax(0,1fr)_minmax(0,1fr)_3rem] md:py-10">
                        <span class="text-sm text-encre-douce"><?= sprintf('%02d', $rang + 1) ?></span>
                        <span class="text-3xl font-semibold tracking-[-0.035em] transition-transform duration-500 group-hover:translate-x-2 md:text-5xl">
                            <?= h($nom) ?>
                        </span>
                        <span class="text-encre-douce"><?= h($texte) ?></span>
                        <span class="hidden h-12 w-12 items-center justify-center justify-self-end rounded-full border border-trait transition-colors duration-500 group-hover:border-encre group-hover:bg-encre group-hover:text-fond md:flex" aria-hidden="true">→</span>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    </div>
</section>

<?php if ($video !== null) : ?>
    <?php
    // Sans vignette choisie pour la vidéo, la couverture reprend une image de la
    // sélection : la deuxième, la première ouvrant déjà la page.
    ?>
    <?= $this->element('video_accueil', [
        'video' => $video,
        'autresVideos' => $autresVideos,
        'couverture' => $selection->skip(1)->first() ?? $heros,
    ]) ?>
<?php endif; ?>

<?php if (count($articles) > 0) : ?>
    <section class="conteneur pb-8">
        <div class="mb-14 flex flex-wrap items-end justify-between gap-6">
            <div>
                <p class="surtitre mb-5" data-anim>Journal</p>
                <h2 class="titre-section" data-anim="mots">Carnets de route</h2>
            </div>
            <a class="lien-fleche" href="<?= $this->Url->build('/blog') ?>">
                Tout le journal <span class="fleche" aria-hidden="true">→</span>
            </a>
        </div>

        <div data-anim="grille" class="grid gap-12 md:grid-cols-2">
            <?php foreach ($articles as $article) : ?>
                <?= $this->element('carte_article', compact('article')) ?>
            <?php endforeach; ?>
        </div>
    </section>
<?php endif; ?>
