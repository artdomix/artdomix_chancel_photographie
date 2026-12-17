<?php
/**
 * Une exposition dans la liste, sous forme de ligne : date, titre, lieu, et la
 * vignette en bout de ligne.
 *
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\Exposition $exposition
 */

$url = $this->Url->build('/expositions/' . $exposition->slug);

// Une exposition sans date de fin est une date unique, pas une période ouverte :
// afficher « du … au … » avec une moitié vide serait trompeur.
$periode = match (true) {
    $exposition->date_debut === null => '',
    $exposition->date_fin === null => $exposition->date_debut->format('d/m/Y'),
    default => sprintf(
        'du %s au %s',
        $exposition->date_debut->format('d/m/Y'),
        $exposition->date_fin->format('d/m/Y'),
    ),
};
?>
<article data-anim-item class="group border-b border-trait">
    <a href="<?= h($url) ?>"
       class="grid items-center gap-6 py-8 md:grid-cols-[12rem_minmax(0,1fr)_10rem] md:gap-10 md:py-10">
        <p class="text-encre-douce"><?= h($periode !== '' ? $periode : 'Date à venir') ?></p>
        <div>
            <h3 class="text-3xl tracking-[-0.035em] transition-transform duration-500 group-hover:translate-x-2 md:text-4xl">
                <?= h($exposition->titre) ?>
            </h3>
            <?php if ($exposition->lieu) : ?>
                <p class="mt-2 text-encre-douce"><?= h($exposition->lieu) ?></p>
            <?php endif; ?>
        </div>
        <?php if ($exposition->photo !== null) : ?>
            <div class="cadre aspect-[4/3] w-40">
                <?= $this->Photo->image($exposition->photo, 'thumb', [
                    'class' => 'absolute inset-0 h-full w-full object-cover',
                    'sizes' => '160px',
                ]) ?>
            </div>
        <?php endif; ?>
    </a>
</article>
