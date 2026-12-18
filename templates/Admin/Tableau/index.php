<?php
/**
 * @var \App\View\AppView $this
 * @var int $nbPhotos
 * @var int $nbAlbums
 * @var int $nbMoodboards
 * @var int $nbMessagesNonLus
 * @var iterable $dernieresPhotos
 * @var iterable<\App\Model\Entity\InstagramPublication> $prochainesInstagram
 * @var int $nbEchecsInstagram
 * @var \DateTimeZone $fuseau
 */
?>
<h1 class="mb-8 text-2xl">Tableau de bord</h1>

<div class="grid grid-cols-2 gap-4 md:grid-cols-4">
    <?php foreach (
    [
        'Photos' => $nbPhotos,
        'Albums' => $nbAlbums,
        'Moodboards' => $nbMoodboards,
        'Messages non lus' => $nbMessagesNonLus,
    ] as $libelle => $valeur
) : ?>
        <div class="border border-white/10 bg-noir-carte p-5">
            <div class="font-display text-3xl text-corail"><?= h((string)$valeur) ?></div>
            <div class="mt-1 text-sm text-gris"><?= h($libelle) ?></div>
        </div>
    <?php endforeach; ?>
</div>

<section class="mt-10">
    <div class="mb-4 flex flex-wrap items-baseline justify-between gap-4">
        <h2 class="text-lg">Instagram</h2>
        <a class="lien-souligne text-sm text-gris" href="<?= $this->Url->build(['controller' => 'Instagram', 'action' => 'index']) ?>">
            Toutes les publications →
        </a>
    </div>

    <?php if ($nbEchecsInstagram > 0) : ?>
        <p class="mb-4 border border-red-400/40 px-4 py-3 text-sm text-red-300" role="alert">
            <?= h(sprintf('%d publication(s) en échec : ouvrez la section Instagram pour voir pourquoi.', $nbEchecsInstagram)) ?>
        </p>
    <?php endif; ?>

    <?php if (count($prochainesInstagram) === 0) : ?>
        <p class="text-sm text-gris">Aucune publication planifiée.</p>
    <?php else : ?>
        <ul class="space-y-2 text-sm">
            <?php foreach ($prochainesInstagram as $publication) : ?>
                <li class="flex justify-between gap-4 border-b border-white/5 py-2">
                    <span class="truncate"><?= h($publication->intitule()) ?></span>
                    <span class="shrink-0 text-gris">
                        <?= h($publication->planifiee_le?->setTimezone($fuseau)->format('d/m/Y à H:i') ?? '—') ?>
                    </span>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</section>

<h2 class="mb-4 mt-10 text-lg">Dernières photos</h2>
<?php // La vignette « thumb » suffit à reconnaître une photo : le tableau de
// bord ne doit pas charger les déclinaisons plus lourdes. ?>
<ul class="grid grid-cols-2 gap-4 text-sm sm:grid-cols-3 lg:grid-cols-6">
    <?php foreach ($dernieresPhotos as $photo) : ?>
        <li>
            <a class="group block" href="<?= $this->Url->build([
                'controller' => 'Photos',
                'action' => 'modifier',
                $photo->id,
            ]) ?>">
                <img src="<?= h($this->Photo->url($photo, 'thumb', 'jpeg')) ?>" alt=""
                     width="320" height="213" loading="lazy"
                     class="aspect-[3/2] w-full object-cover opacity-90 group-hover:opacity-100">
                <span class="mt-2 block truncate group-hover:text-corail">
                    <?= h($photo->titre ?? $photo->fichier) ?>
                </span>
                <span class="block text-xs text-gris">
                    <?= h($photo->exif?->date_capture?->format('d/m/Y') ?? '—') ?>
                </span>
            </a>
        </li>
    <?php endforeach; ?>
</ul>
