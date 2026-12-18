<?php
/**
 * Liens des vidéos d'un moodboard, un par ligne. Commun à l'administration et à
 * l'espace membre.
 *
 * Une zone de texte plutôt qu'une liste de champs à ajouter : on colle, on
 * réordonne et on supprime des lignes, sans script.
 *
 * @var \App\View\AppView $this
 */
?>
<div>
    <?= $this->Form->control('liens_videos', [
        'type' => 'textarea',
        'rows' => 3,
        'label' => ['text' => 'Vidéos (facultatif)', 'class' => 'mb-2 block text-sm text-gris'],
        'placeholder' => 'https://www.youtube.com/watch?v=…',
        'class' => 'w-full border border-white/20 bg-noir-clair px-3 py-2 focus:border-corail',
    ]) ?>
    <p class="mt-1 text-xs text-gris">
        Un lien YouTube ou Vimeo par ligne, ou le chemin d'un fichier déposé sur le site
        (« /media/videos/film.mp4 »). La première vidéo est mise en valeur en tête du moodboard.
    </p>
</div>
