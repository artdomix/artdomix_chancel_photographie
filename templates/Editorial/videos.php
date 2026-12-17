<?php
/**
 * @var \App\View\AppView $this
 * @var iterable $videos
 */
?>
<?= $this->Seo->partage([
    'titre' => 'Vidéos — Chancel Photographie',
    'description' => 'Films et making-of du photographe Chancel.',
]) ?>

<?= $this->element('entete_page', [
    'surtitre' => 'En mouvement',
    'titre' => 'Vidéos',
    'chapo' => 'Films, making-of et coulisses des prises de vue.',
]) ?>

<section class="conteneur">
    <?php if (count($videos) === 0) : ?>
        <p class="rounded-[var(--radius-carte)] bg-fond-doux py-16 text-center text-encre-douce">Aucune vidéo publiée pour l'instant.</p>
    <?php else : ?>
        <?php
        // Les vignettes renvoient vers une fiche plutôt que d'embarquer une
        // douzaine d'iframes : chacune chargerait le lecteur de la plateforme et
        // ses traceurs, sur une page que le visiteur ne fait que parcourir.
        ?>
        <div data-anim="grille" class="grid gap-x-8 gap-y-14 md:grid-cols-2">
            <?php foreach ($videos as $video) : ?>
                <article data-anim-item class="group">
                    <a href="<?= $this->Url->build('/videos/' . $video->slug) ?>" class="block" data-curseur="Lire">
                        <div class="cadre aspect-video">
                            <?php if ($video->photo !== null) : ?>
                                <?= $this->Photo->image($video->photo, 'content', [
                                    'class' => 'absolute inset-0 h-full w-full object-cover',
                                    'sizes' => '(min-width: 768px) 45vw, 100vw',
                                ]) ?>
                            <?php endif; ?>
                            <span class="absolute inset-0 flex items-center justify-center" aria-hidden="true">
                                <span class="flex h-20 w-20 items-center justify-center rounded-full bg-white/90 text-[#111013] transition-transform duration-500 group-hover:scale-110">
                                    <svg width="22" height="22" viewBox="0 0 24 24" fill="currentColor"><path d="M8 5.5v13l11-6.5z"/></svg>
                                </span>
                            </span>
                        </div>
                        <div class="mt-5 flex items-baseline justify-between gap-4">
                            <h2 class="text-2xl transition-colors group-hover:text-accent-fort"><?= h($video->titre) ?></h2>
                            <p class="shrink-0 text-sm text-encre-douce">
                                <?= h($video->typevideo->nom ?? $video->plateforme->label()) ?>
                                <?php if ($video->duree !== null) : ?>
                                    · <?= h(sprintf('%d min', (int)ceil($video->duree / 60))) ?>
                                <?php endif; ?>
                            </p>
                        </div>
                    </a>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
