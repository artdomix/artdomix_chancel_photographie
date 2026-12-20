<?php
/**
 * Série précédente et suivante, en bas d'un album, dans l'ordre choisi par le
 * photographe : la fin d'une série mène à une autre plutôt qu'à une impasse.
 *
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\Album|null $precedente
 * @var \App\Model\Entity\Album|null $suivante
 * @var string $base Adresse de l'album parent, commune aux séries voisines.
 */

if ($precedente === null && $suivante === null) {
    return;
}

$cotes = [
    ['serie' => $precedente, 'rel' => 'prev', 'intitule' => '← Série précédente', 'classe' => 'md:pr-10'],
    [
        'serie' => $suivante,
        'rel' => 'next',
        'intitule' => 'Série suivante →',
        'classe' => 'justify-end text-right md:border-l md:pl-10' . ($precedente !== null ? ' max-md:border-t' : ''),
    ],
];
?>
<nav aria-label="Autres séries" class="conteneur mt-20 md:mt-28">
    <div class="grid border-y border-trait md:grid-cols-2">
        <?php foreach ($cotes as $cote) : ?>
            <?php if ($cote['serie'] === null) : ?>
                <span class="hidden md:block"></span>
                <?php continue; ?>
            <?php endif; ?>
            <a class="group flex items-center gap-6 border-trait py-8 <?= $cote['classe'] ?>" rel="<?= $cote['rel'] ?>"
               href="<?= $this->Url->build($base . '/' . $cote['serie']->slug) ?>">
                <?php if ($cote['serie']->cover_photo !== null) : ?>
                    <span class="cadre hidden h-24 w-32 shrink-0 sm:block <?= $cote['rel'] === 'next' ? 'order-2' : '' ?>">
                        <img src="<?= h($this->Photo->url($cote['serie']->cover_photo, 'thumb', 'jpeg')) ?>" alt=""
                             width="160" height="120" loading="lazy" class="h-full w-full object-cover">
                    </span>
                <?php endif; ?>
                <span>
                    <span class="block text-sm text-encre-douce"><?= h($cote['intitule']) ?></span>
                    <span class="mt-1 block text-2xl font-semibold tracking-[-0.03em] transition-colors group-hover:text-accent-fort md:text-3xl">
                        <?= h($cote['serie']->nom) ?>
                    </span>
                </span>
            </a>
        <?php endforeach; ?>
    </div>
</nav>
