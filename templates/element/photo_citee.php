<?php
/**
 * Photo citée par un commentaire.
 *
 * Cherchée parmi les photos du moodboard : si elle en a été retirée depuis, rien
 * ne s'affiche, une photo privée ne doit pas rester visible par ce détour.
 *
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\Moodboard $moodboard
 * @var \App\Model\Entity\MoodboardCommentaire $commentaire
 */

$photo = $commentaire->photo_id === null ? null : $moodboard->photo($commentaire->photo_id);

if ($photo === null) {
    return;
}
?>
<div class="mt-3 w-28" data-galerie>
    <button type="button" data-lightbox data-lightbox-legende="<?= h((string)$photo->titre) ?>" class="block w-full"
            aria-label="<?= h('Agrandir la photo citée : ' . ($photo->titre ?: 'sans titre')) ?>">
        <?= $this->Photo->image($photo, 'thumb', [
            'class' => 'aspect-square w-full object-cover',
            'lightbox' => true,
        ]) ?>
    </button>
</div>
