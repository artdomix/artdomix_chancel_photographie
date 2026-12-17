<?php
/**
 * Carte d'une série (album), dans la grille de projets de l'accueil et du
 * portfolio.
 *
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\Album $album
 * @var int $rang Position dans la grille, à partir de 0.
 * @var string|null $url Adresse de la série, quand elle est rangée dans une
 *   rubrique (`/portfolio/voyage/japon`) ; à défaut, `/portfolio/{slug}`.
 */

$url = $this->Url->build($url ?? '/portfolio/' . $album->slug);
?>
<article data-anim-item class="group<?= $rang % 2 === 1 ? ' md:mt-32' : '' ?>">
    <a href="<?= h($url) ?>" class="block" data-curseur="Ouvrir">
        <div class="cadre aspect-[4/5]">
            <?php if ($album->cover_photo !== null) : ?>
                <?= $this->Photo->image($album->cover_photo, 'content', [
                    'class' => 'absolute inset-0 h-full w-full object-cover',
                    'sizes' => '(min-width: 768px) 45vw, 100vw',
                ]) ?>
            <?php else : ?>
                <?php // Série sans couverture : son nom en très grand plutôt qu'un cadre vide. ?>
                <span class="absolute inset-0 flex items-end p-8 text-[clamp(3rem,7vw,6rem)] font-semibold leading-[0.9] tracking-[-0.05em] text-encre/10" aria-hidden="true">
                    <?= h($album->nom) ?>
                </span>
            <?php endif; ?>
        </div>

        <div class="mt-6 flex items-start justify-between gap-6">
            <div>
                <p class="text-sm text-encre-douce"><?= sprintf('%02d', $rang + 1) ?></p>
                <h3 class="mt-1 text-2xl md:text-3xl"><?= h($album->nom) ?></h3>
                <?php if ($album->chapeau || $album->description) : ?>
                    <p class="mt-2 max-w-md text-encre-douce">
                        <?= h(mb_strimwidth((string)($album->chapeau ?: $album->description), 0, 140, '…')) ?>
                    </p>
                <?php endif; ?>
            </div>
            <span class="lien-fleche mt-6 shrink-0" aria-hidden="true">
                <span class="flex h-12 w-12 items-center justify-center rounded-full border border-trait transition-colors duration-500 group-hover:border-encre group-hover:bg-encre group-hover:text-fond">
                    <span class="fleche">→</span>
                </span>
            </span>
        </div>
    </a>
</article>
