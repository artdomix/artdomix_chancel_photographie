<?php
/**
 * Carte d'un article du journal, sur l'accueil et dans la liste du journal.
 *
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\Article $article
 */

$url = $this->Url->build('/blog/' . $article->slug);
?>
<article data-anim-item class="group">
    <a href="<?= h($url) ?>" class="block" data-curseur="Lire">
        <div class="cadre aspect-[3/2]">
            <?php if ($article->photo !== null) : ?>
                <?= $this->Photo->image($article->photo, 'content', [
                    'class' => 'absolute inset-0 h-full w-full object-cover',
                    'sizes' => '(min-width: 768px) 45vw, 100vw',
                ]) ?>
            <?php else : ?>
                <span class="absolute inset-0 flex items-center justify-center text-6xl font-semibold tracking-[-0.05em] text-encre/10" aria-hidden="true">Journal</span>
            <?php endif; ?>
        </div>
        <div class="mt-6">
            <time class="text-sm text-encre-douce" datetime="<?= h($article->publie_le?->format('c')) ?>">
                <?= h($article->publie_le?->format('d/m/Y')) ?>
            </time>
            <h3 class="mt-2 text-2xl transition-colors duration-300 group-hover:text-accent-fort md:text-[1.75rem]"><?= h($article->titre) ?></h3>
            <?php if ($article->chapeau) : ?>
                <p class="mt-3 max-w-xl text-encre-douce"><?= h($article->chapeau) ?></p>
            <?php endif; ?>
            <span class="lien-fleche mt-5 text-sm">Lire l'article <span class="fleche" aria-hidden="true">→</span></span>
        </div>
    </a>
</article>
