<?php
/**
 * Bouton de sélection d'une photo, remplacé sur place par htmx.
 *
 * L'URL de bascule est passée par l'appelant : une galerie s'atteint par deux
 * chemins — le lien de partage et l'espace membre — qui n'ont ni la même route
 * ni les mêmes conditions d'entrée. Coder l'une des deux ici casserait l'autre.
 *
 * Le bouton est posé sur la photo — le parent doit être `relative` — et ses
 * couleurs sont fixes plutôt que tirées du thème. Il sert sur les pages de
 * partage, au thème du site (clair ou sombre), et dans l'espace membre, resté
 * sombre : sur l'image, il se lit de la même façon partout.
 *
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\Galerie $galerie
 * @var \App\Model\Entity\Photo $photo
 * @var bool $actif
 * @var array<string, mixed>|string|null $url
 */

// Par défaut, la route du lien de partage : c'est par là qu'arrive un client
// sans compte, donc le cas le plus fréquent.
$url ??= '/g/favori/' . $galerie->share_token . '/' . $photo->id;
?>
<button type="button"
        id="favori-<?= h((string)$photo->id) ?>"
        hx-post="<?= h($this->Url->build($url)) ?>"
        hx-target="this"
        hx-swap="outerHTML"
        hx-headers='{"X-CSRF-Token": "<?= h($this->getRequest()->getAttribute('csrfToken')) ?>"}'
        aria-pressed="<?= $actif ? 'true' : 'false' ?>"
        class="absolute right-3 top-3 z-10 inline-flex min-h-9 items-center gap-1.5 rounded-full px-3.5 text-[0.8125rem] font-semibold normal-case tracking-normal shadow-[0_4px_16px_rgba(0,0,0,0.2)] backdrop-blur-sm transition-colors <?= $actif
            ? 'bg-corail-sombre text-white'
            : 'bg-white/90 text-[#111013] hover:bg-white' ?>">
    <span aria-hidden="true"><?= $actif ? '★' : '☆' ?></span>
    <?= $actif ? 'Retenue' : 'Retenir' ?>
</button>
