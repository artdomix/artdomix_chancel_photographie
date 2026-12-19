<?php
/**
 * Liens des posts d'un moodboard, un par ligne. Commun à l'administration et à
 * l'espace membre.
 *
 * @var \App\View\AppView $this
 */
?>
<div>
    <?= $this->Form->control('liens_posts', [
        'type' => 'textarea',
        'rows' => 3,
        'label' => [
            'text' => 'Posts Instagram, Facebook, TikTok (facultatif)',
            'class' => 'mb-2 block text-sm text-gris',
        ],
        'placeholder' => 'https://www.instagram.com/p/…',
        'class' => 'w-full border border-white/20 bg-noir-clair px-3 py-2 focus:border-corail',
    ]) ?>
    <p class="mt-1 text-xs text-gris">
        Un lien par ligne. Seuls les posts publics peuvent s'afficher.
    </p>
</div>
