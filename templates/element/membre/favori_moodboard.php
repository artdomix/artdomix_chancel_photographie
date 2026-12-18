<?php
/**
 * Bouton favori d'une photo de moodboard, remplacé sur place par htmx.
 *
 * Même facture que `bouton_favori` (galeries) : posé sur l'image, couleurs
 * fixes, lisible sur n'importe quelle photo. Sans htmx, le bouton reste dans
 * un formulaire POST classique et la page se recharge.
 *
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\Moodboard $moodboard
 * @var \App\Model\Entity\Photo $photo
 * @var bool $actif
 */

$url = $this->Url->build([
    'prefix' => 'Membre',
    'controller' => 'Moodboards',
    'action' => 'favori',
    $moodboard->id,
    $photo->id,
]);
$titre = (string)($photo->titre ?: __('cette photo'));
?>
<form method="post" action="<?= h($url) ?>" id="favori-moodboard-<?= h((string)$photo->id) ?>"
      class="absolute right-2 top-2 z-10"
      hx-post="<?= h($url) ?>"
      hx-target="this"
      hx-swap="outerHTML"
      hx-headers='{"X-CSRF-Token": "<?= h($this->getRequest()->getAttribute('csrfToken')) ?>"}'>
    <input type="hidden" name="_csrfToken" value="<?= h($this->getRequest()->getAttribute('csrfToken')) ?>">
    <button type="submit"
            aria-pressed="<?= $actif ? 'true' : 'false' ?>"
            aria-label="<?= h($actif ? __('Retirer {0} des favoris', $titre) : __('Mettre {0} en favori', $titre)) ?>"
            class="inline-flex min-h-9 items-center gap-1.5 rounded-full px-3 text-[0.8125rem] font-semibold
                   shadow-[0_4px_16px_rgba(0,0,0,0.2)] backdrop-blur-sm transition-colors <?= $actif
                    ? 'bg-corail-sombre text-white'
                    : 'bg-white/90 text-[#111013] hover:bg-white' ?>">
        <span aria-hidden="true"><?= $actif ? '★' : '☆' ?></span>
        Favori
    </button>
</form>
