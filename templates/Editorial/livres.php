<?php
/**
 * @var \App\View\AppView $this
 * @var iterable $livres
 */
?>
<?= $this->Seo->partage([
    'titre' => 'Livres — Chancel Photographie',
    'description' => 'Ouvrages et publications du photographe Chancel.',
]) ?>

<?= $this->element('entete_page', [
    'surtitre' => 'Éditions',
    'titre' => 'Livres',
    'chapo' => 'Les séries au long cours, mises en pages et imprimées.',
]) ?>

<section class="conteneur">
    <?php if (count($livres) === 0) : ?>
        <p class="rounded-[var(--radius-carte)] bg-fond-doux py-16 text-center text-encre-douce">Aucun ouvrage publié pour l'instant.</p>
    <?php else : ?>
        <div data-anim="grille" class="grid gap-x-8 gap-y-16 sm:grid-cols-2 lg:grid-cols-3">
            <?php foreach ($livres as $livre) : ?>
                <article data-anim-item class="group">
                    <a href="<?= $this->Url->build('/livres/' . $livre->slug) ?>" class="block" data-curseur="Feuilleter">
                        <div class="cadre flex aspect-[4/5] items-center justify-center p-10 md:p-14">
                            <?php if ($livre->photo !== null) : ?>
                                <?= $this->Photo->image($livre->photo, 'grid', [
                                    'class' => 'max-h-full w-auto rounded-sm shadow-[0_24px_50px_-12px_rgba(0,0,0,0.35)]',
                                    'sizes' => '(min-width: 1024px) 25vw, (min-width: 640px) 40vw, 80vw',
                                ]) ?>
                            <?php endif; ?>
                        </div>
                        <div class="mt-5 flex items-baseline justify-between gap-4">
                            <h2 class="text-2xl transition-colors group-hover:text-accent-fort"><?= h($livre->titre) ?></h2>
                            <?php if ($livre->prix !== null) : ?>
                                <span class="shrink-0 font-medium"><?= h(number_format((float)$livre->prix, 2, ',', ' ')) ?> €</span>
                            <?php endif; ?>
                        </div>
                        <p class="mt-1 text-encre-douce">
                            <?= $livre->date_parution !== null ? h($livre->date_parution->format('Y')) : 'À paraître' ?>
                        </p>
                    </a>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
