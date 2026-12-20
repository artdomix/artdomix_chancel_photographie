<?php
/**
 * Ajout et retrait de posts Instagram, Facebook et TikTok.
 *
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\Moodboard $moodboard
 * @var string $saisiePosts Liens refusés à l'envoi précédent.
 */

use App\Model\Table\MoodboardsTable;

$posts = $moodboard->moodboard_posts;
?>
<section class="mt-16 border-t border-white/10 pt-10" aria-labelledby="titre-gerer-posts">
    <h2 id="titre-gerer-posts" class="mb-2 text-xl">Ajouter des posts</h2>
    <p class="mb-6 max-w-2xl text-sm text-gris">
        Une pose ou une ambiance repérée sur Instagram, Facebook ou TikTok : collez le lien du post.
        Seuls les posts publics peuvent s'afficher.
        <span class="tabular-nums">(<?= count($posts) ?> / <?= MoodboardsTable::MAX_POSTS ?>)</span>
    </p>

    <?php if (count($posts) >= MoodboardsTable::MAX_POSTS) : ?>
        <p class="text-sm text-gris">La limite est atteinte : retirez un post pour en ajouter un autre.</p>
    <?php else : ?>
        <?= $this->Form->create(null, ['url' => ['action' => 'ajouterPosts', $moodboard->id], 'class' => 'max-w-2xl space-y-4']) ?>
            <?= $this->Form->control('liens_posts', [
                'type' => 'textarea',
                'rows' => 3,
                'required' => true,
                'value' => $saisiePosts,
                'label' => ['text' => 'Liens des posts, un par ligne', 'class' => 'mb-2 block text-sm text-gris'],
                'placeholder' => 'https://www.instagram.com/p/…',
                'class' => 'w-full border border-white/20 bg-noir-clair px-4 py-3 focus:border-corail',
            ]) ?>
            <?= $this->Form->button('Ajouter', [
                'class' => 'border border-corail px-6 py-3 font-display text-sm uppercase tracking-titre text-corail hover:bg-corail hover:text-noir',
            ]) ?>
        <?= $this->Form->end() ?>
    <?php endif; ?>

    <?php if ($posts !== []) : ?>
        <ul class="mt-8 max-w-2xl divide-y divide-white/10 border-y border-white/10 text-sm">
            <?php foreach ($posts as $i => $post) : ?>
                <li class="flex items-center justify-between gap-4 py-3">
                    <a class="lien-souligne min-w-0 truncate" href="<?= h($post->adresse) ?>" target="_blank" rel="noopener nofollow">
                        <?= h($post->reseau->label() . ' — ' . preg_replace('#^https://www\.[a-z]+\.com/#', '', $post->adresse)) ?>
                    </a>
                    <?= $this->Form->postButton('Retirer', ['action' => 'retirerPost', $moodboard->id, $post->id], [
                        'class' => 'text-xs text-gris underline-offset-4 hover:text-corail hover:underline',
                        'aria-label' => sprintf('Retirer le post %d, %s', $i + 1, $post->reseau->label()),
                        'confirm' => 'Retirer ce post du moodboard ?',
                    ]) ?>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</section>
