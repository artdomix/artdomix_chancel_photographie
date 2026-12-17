<?php
/**
 * Séances photo mises en ligne depuis l'administration.
 *
 * @var \App\View\AppView $this
 * @var iterable<\App\Model\Entity\Shooting> $seances
 */
?>
<?= $this->Seo->partage([
    'titre' => 'Séances — Chancel Photographie',
    'description' => 'Séances photo : portraits, mises en scène et prises de vue en extérieur.',
]) ?>

<?= $this->element('entete_page', [
    'surtitre' => 'Prises de vue',
    'titre' => 'Séances',
    'chapo' => 'Une date, un lieu, une rencontre : le récit de chaque séance et les images qui en sont restées.',
]) ?>

<section class="conteneur">
    <?php if (count($seances) === 0) : ?>
        <p class="rounded-[var(--radius-carte)] bg-fond-doux py-16 text-center text-encre-douce">Aucune séance publiée pour l'instant.</p>
    <?php else : ?>
        <div data-anim="grille" class="grid gap-x-8 gap-y-16 md:grid-cols-2 xl:grid-cols-3">
            <?php foreach ($seances as $rang => $seance) : ?>
                <article data-anim-item class="group">
                    <a href="<?= $this->Url->build('/seances/' . $seance->slug) ?>" class="block" data-curseur="Ouvrir">
                        <div class="cadre aspect-[4/5]">
                            <?php if ($seance->photo !== null) : ?>
                                <?= $this->Photo->image($seance->photo, 'content', [
                                    'class' => 'absolute inset-0 h-full w-full object-cover',
                                    'sizes' => '(min-width: 1280px) 30vw, (min-width: 768px) 45vw, 100vw',
                                ]) ?>
                            <?php else : ?>
                                <span class="absolute inset-0 flex items-center justify-center text-7xl font-semibold tracking-[-0.05em] text-encre/10" aria-hidden="true">
                                    <?= sprintf('%02d', $rang + 1) ?>
                                </span>
                            <?php endif; ?>
                        </div>
                        <div class="mt-5">
                            <p class="text-sm text-encre-douce">
                                <?= h(implode(' · ', array_filter([
                                    $seance->date_shooting?->format('d/m/Y'),
                                    $seance->lieu,
                                ]))) ?>
                            </p>
                            <h2 class="mt-1 text-2xl transition-colors group-hover:text-accent-fort"><?= h($seance->titre) ?></h2>
                            <?php if ($seance->modele !== null) : ?>
                                <p class="mt-1 text-encre-douce">avec <?= h($seance->modele->nom) ?></p>
                            <?php endif; ?>
                        </div>
                    </a>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
