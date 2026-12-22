<?php
/**
 * Une série : son ouverture, son propos, puis ses photos.
 *
 * L'ouverture et la mise en page des photos se règlent album par album dans
 * l'admin (`EnteteAlbum`, `PresentationAlbum`) ; les valeurs par défaut
 * donnent la page d'origine : titre, couverture encadrée, mosaïque.
 *
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\Album $album
 * @var iterable $sousAlbums
 * @var iterable $photos
 * @var iterable $ancetres
 * @var \App\Model\Entity\Album|null $seriePrecedente
 * @var \App\Model\Entity\Album|null $serieSuivante
 * @var list<array{cle: string, libelle: string, nombre: int, famille: string}> $options Filtres de la grille.
 * @var string $filtre Filtre actif.
 */

use App\Model\Enum\EnteteAlbum;

$fil = [['nom' => 'Portfolio', 'url' => '/portfolio']];
$chemin = '';

foreach ($ancetres as $ancetre) {
    $chemin .= '/' . $ancetre->slug;
    $fil[] = ['nom' => $ancetre->nom, 'url' => '/portfolio' . $chemin];
}

// Sans couverture, toute ouverture illustrée laisserait un cadre vide.
$entete = $album->cover_photo !== null ? $album->entete : EnteteAlbum::Sobre;
$presentation = $album->presentation;
$aPropos = (bool)$album->description;
$aSousAlbums = count($sousAlbums) > 0;
// Une rubrique (Voyage, Shooting…) n'a souvent pas de photos à elle : ses
// séries suffisent, une grille vide n'aurait rien à dire.
$aPhotos = count($photos) > 0 || !$aSousAlbums;

if ($entete === EnteteAlbum::PleinEcran) {
    // L'en-tête du site se pose, transparent, sur l'image.
    $this->assign('entete', 'transparent');
}

if ($presentation->estScene()) {
    $this->append('script', $this->Assets->moodboard());
}
?>
<?= $this->Seo->partage([
    'titre' => $album->nom . ' — Chancel Photographie',
    // Le chapô sert d'abord ici : c'est le texte court fait pour être lu hors
    // de son contexte, dans un aperçu de partage ou un résultat de recherche.
    'description' => (string)($album->chapeau ?: $album->description ?: 'Galerie photo.'),
    'image' => $album->cover_photo,
]) ?>
<?= $this->Seo->filAriane($fil) ?>

<?php $this->start('propos'); ?>
    <?php if ($album->description) : ?>
        <?php
        // Texte d'intention, en pleine largeur de lecture : c'est le propos de
        // la série, pas une légende.
        ?>
        <div class="max-w-3xl text-xl leading-relaxed md:text-2xl md:leading-relaxed" data-anim>
            <?= nl2br(h($album->description)) ?>
        </div>
    <?php endif; ?>
<?php $this->end(); ?>

<?php if ($entete === EnteteAlbum::PleinEcran) : ?>
    <?php
    // Ouverture plein écran, comme l'accueil : elle en reprend l'animation
    // (`data-anim="heros"`), l'image se resserre et le titre monte.
    ?>
    <section data-anim="heros" class="relative h-[100svh] min-h-[32rem] overflow-hidden bg-[#111013] text-white">
        <div data-heros-image class="absolute inset-0">
            <?= $this->Photo->image($album->cover_photo, 'large', [
                'class' => 'h-full w-full object-cover',
                'sizes' => '100vw',
                'lazy' => false,
            ]) ?>
        </div>
        <div class="absolute inset-0 bg-gradient-to-t from-black/75 via-black/15 to-black/40"></div>

        <div class="conteneur absolute inset-x-0 bottom-0 pb-12 md:pb-16">
            <nav aria-label="Fil d'Ariane" class="mb-8 text-sm text-white/70" data-heros-suite>
                <a class="hover:text-white" href="<?= $this->Url->build('/portfolio') ?>">Portfolio</a>
                <span aria-hidden="true" class="mx-2">/</span>
                <span aria-current="page" class="text-white"><?= h($album->nom) ?></span>
            </nav>
            <p class="surtitre mb-6 text-white/75" data-heros-suite>Série</p>
            <h1 class="titre-page max-w-6xl">
                <span class="-mb-[0.14em] block overflow-hidden pb-[0.14em]">
                    <span class="block" data-heros-ligne><?= h($album->nom) ?></span>
                </span>
            </h1>
            <?php if ($album->chapeau) : ?>
                <p class="mt-8 max-w-2xl text-lg text-white/80" data-heros-suite><?= h($album->chapeau) ?></p>
            <?php endif; ?>
        </div>
    </section>

    <?php if ($aPropos) : ?>
        <section class="conteneur grid gap-10 py-16 md:grid-cols-[13rem_minmax(0,1fr)] md:py-24 lg:gap-20">
            <p class="surtitre" data-anim>Le propos</p>
            <div><?= $this->fetch('propos') ?></div>
        </section>
    <?php endif; ?>

<?php elseif ($entete === EnteteAlbum::Partage) : ?>
    <?php
    // Écran partagé : la couverture reste à l'écran pendant qu'on lit le
    // titre et le propos à côté. Sur mobile, les deux s'empilent.
    ?>
    <section class="conteneur grid gap-10 pb-16 pt-6 md:grid-cols-2 md:gap-16 md:pb-24 lg:gap-24">
        <div class="md:sticky md:top-24 md:self-start">
            <figure class="cadre h-[60vh] md:h-[calc(100svh-8rem)]" data-anim="image">
                <?= $this->Photo->image($album->cover_photo, 'large', [
                    'class' => 'absolute inset-0 h-full w-full object-cover',
                    'sizes' => '(min-width: 768px) 50vw, 100vw',
                    'lazy' => false,
                ]) ?>
            </figure>
        </div>
        <div class="md:flex md:min-h-[calc(100svh-8rem)] md:flex-col md:justify-center">
            <?= $this->element('entete_page', [
                'fil' => $fil,
                'surtitre' => 'Série',
                'titre' => $album->nom,
                'chapo' => $album->chapeau,
                'classe' => 'pb-10 pt-4 md:pt-0',
            ]) ?>
            <?= $this->fetch('propos') ?>
        </div>
    </section>

<?php else : ?>
    <?= $this->element('entete_page', [
        'fil' => $fil,
        'surtitre' => 'Série',
        'titre' => $album->nom,
        'chapo' => $album->chapeau,
    ]) ?>

    <?php if ($entete === EnteteAlbum::Couverture) : ?>
        <?php
        // Ouverture pleine largeur : une série se présente par une image. Elle
        // n'est pas différée, c'est elle que mesure le LCP.
        ?>
        <figure class="conteneur" data-anim="parallaxe">
            <div class="cadre h-[48vh] md:h-[78vh]">
                <?= $this->Photo->image($album->cover_photo, 'large', [
                    'class' => 'absolute inset-0 h-full w-full object-cover',
                    'sizes' => '100vw',
                    'lazy' => false,
                ]) ?>
            </div>
        </figure>
    <?php endif; ?>

    <?php if ($aPropos) : ?>
        <section class="conteneur grid gap-10 py-16 md:grid-cols-[13rem_minmax(0,1fr)] md:py-24 lg:gap-20">
            <p class="surtitre" data-anim>Le propos</p>
            <div><?= $this->fetch('propos') ?></div>
        </section>
    <?php endif; ?>
<?php endif; ?>

<?php if ($aSousAlbums) : ?>
    <section class="pb-24 md:pb-36 <?= $aPropos || $entete === EnteteAlbum::Partage ? '' : 'pt-16' ?>"
             aria-labelledby="titre-series">
        <div class="conteneur mb-14 md:mb-20">
            <p class="surtitre mb-5" data-anim><?= h($album->nom) ?></p>
            <h2 id="titre-series" class="titre-section" data-anim="mots">Séries</h2>
        </div>
        <?= $this->element('liste_series', [
            'series' => $sousAlbums,
            'presentation' => $album->presentation_series,
            'base' => '/portfolio' . $chemin,
        ]) ?>
    </section>
<?php endif; ?>

<?php if (!$aPhotos) : ?>
    <?php // Rubrique sans photos propres : ses séries tiennent lieu de contenu. ?>
<?php elseif ($presentation->estScene()) : ?>
    <?php if (count($photos) === 0) : ?>
        <div class="conteneur">
            <p class="rounded-[var(--radius-carte)] bg-fond-doux py-16 text-center text-encre-douce">
                Aucune photo pour l'instant.
            </p>
        </div>
    <?php else : ?>
        <?= $this->element('moodboard_scene', [
            'photos' => $photos,
            'theme' => $presentation->themeScene(),
            'serie' => $album->slug,
        ]) ?>
    <?php endif; ?>
<?php else : ?>
    <?php // Sans propos, un peu d'air entre l'ouverture et la première rangée. ?>
    <section class="conteneur <?= $aPropos || $aSousAlbums || $entete === EnteteAlbum::Partage ? '' : 'pt-16' ?>"
             <?= $album->filtres && $aSousAlbums ? 'aria-labelledby="titre-toutes"' : '' ?>>
        <?php if ($album->filtres && $aSousAlbums) : ?>
            <?php // Sous les séries, la grille les réunit toutes : elle se présente comme telle. ?>
            <h2 id="titre-toutes" class="titre-section mb-10 md:mb-14" data-anim="mots">Toutes les photos</h2>
        <?php endif; ?>
        <?= $this->element($album->filtres ? 'grille_filtrable' : 'grille_photos', [
            'options' => $options,
            'filtre' => $filtre,
            'photos' => $photos,
            'paginer' => $presentation->estPaginee(),
            'serie' => $album->slug,
            'presentation' => $presentation->value,
            'colonnes' => $album->colonnes,
            'survol' => $album->survol->value,
            'apparition' => $album->apparition->value,
        ]) ?>
    </section>
<?php endif; ?>

<?= $this->element('navigation_series', [
    'precedente' => $seriePrecedente,
    'suivante' => $serieSuivante,
    // Le chemin de la série, sans son dernier segment.
    'base' => '/portfolio' . substr($chemin, 0, -strlen('/' . $album->slug)),
]) ?>
