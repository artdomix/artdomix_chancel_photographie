<?php
/**
 * Loupe posée sur une vignette dont le clic sert déjà à choisir la photo.
 *
 * À placer à côté du bouton de choix, jamais dedans, dans un parent positionné
 * qui contient l'image : le script la cherche là.
 *
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\Photo $photo
 */
?>
<button type="button" data-agrandir aria-label="<?= h('Agrandir : ' . ($photo->titre ?? 'photo')) ?>"
        class="absolute left-1 top-1 flex h-8 w-8 items-center justify-center bg-noir/80 text-blanc-casse hover:text-corail">
    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
        <circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5M11 8v6M8 11h6"/>
    </svg>
</button>
