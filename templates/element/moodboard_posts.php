<?php
/**
 * Posts Instagram, Facebook et TikTok d'un moodboard.
 *
 * Rien n'est demandé aux réseaux avant le clic : leurs intégrations suivent les
 * visiteurs, il leur faut un accord. Sans JavaScript, il reste les liens.
 *
 * @var \App\View\AppView $this
 * @var list<\App\Model\Entity\MoodboardPost> $posts
 * @var string $classe Classes de la section.
 */

$reseaux = array_unique(array_map(fn($post): string => $post->reseau->label(), $posts));
?>
<section class="<?= h($classe) ?>" aria-label="Posts" data-posts>
    <?php // Le style masque le bloc, et non l'attribut `hidden` : `flex` l'emporterait sur lui. ?>
    <div data-posts-accord style="display: none" class="mb-6 flex flex-wrap items-center gap-x-6 gap-y-3 text-sm">
        <button type="button" data-posts-afficher
                class="rounded-full border border-current px-5 py-2.5 transition-opacity hover:opacity-70">
            <?= count($posts) === 1 ? 'Afficher le post' : 'Afficher les posts' ?>
        </button>
        <p class="opacity-70">
            Contenu chargé depuis <?= h(implode(', ', $reseaux)) ?> : des cookies peuvent être déposés.
        </p>
    </div>
    <ul class="grid items-start gap-6 sm:grid-cols-2 xl:grid-cols-3">
        <?php foreach ($posts as $i => $post) : ?>
            <?php $nom = sprintf('Post %d — %s', $i + 1, $post->reseau->label()); ?>
            <li class="min-w-0 overflow-hidden rounded-xl border border-current/15">
                <div data-post="<?= h($post->reseau->value) ?>"
                     data-src="<?= h((string)$post->urlIntegration()) ?>"
                     data-titre="<?= h($nom) ?>"></div>
                <p class="flex items-center justify-between gap-4 px-4 py-3 text-sm">
                    <span><?= h($post->reseau->label()) ?></span>
                    <a class="underline" href="<?= h($post->adresse) ?>" target="_blank" rel="noopener nofollow"
                       aria-label="<?= h('Ouvrir le post : ' . $nom) ?>">Ouvrir le post</a>
                </p>
            </li>
        <?php endforeach; ?>
    </ul>
</section>
