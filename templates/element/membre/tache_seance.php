<?php
/**
 * Point de la liste à cocher, remplacé sur place par htmx.
 *
 * Un bouton et non une vraie case : sans htmx, il envoie le formulaire et la
 * page se recharge.
 *
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\Shooting $seance
 * @var \App\Model\Entity\ShootingTache $tache
 * @var bool $peutCocher
 */

$url = $this->Url->build([
    'prefix' => 'Membre',
    'controller' => 'Seances',
    'action' => 'cocher',
    $seance->id,
    $tache->id,
]);
$csrf = h($this->getRequest()->getAttribute('csrfToken'));
?>
<li id="tache-<?= h((string)$tache->id) ?>" class="border-b border-white/10">
    <form method="post" action="<?= h($url) ?>"
          hx-post="<?= h($url) ?>"
          hx-target="#tache-<?= h((string)$tache->id) ?>"
          hx-swap="outerHTML"
          hx-headers='{"X-CSRF-Token": "<?= $csrf ?>"}'>
        <input type="hidden" name="_csrfToken" value="<?= $csrf ?>">
        <button type="submit" role="checkbox" aria-checked="<?= $tache->faite ? 'true' : 'false' ?>"
                <?= $peutCocher ? '' : 'disabled' ?>
                class="flex min-h-12 w-full items-center gap-3 py-2 text-left <?= $tache->faite ? 'text-gris line-through' : '' ?>">
            <span aria-hidden="true"
                  class="flex h-6 w-6 shrink-0 items-center justify-center border <?= $tache->faite
                      ? 'border-corail bg-corail text-noir'
                      : 'border-white/40' ?>"><?= $tache->faite ? '✓' : '' ?></span>
            <?= h($tache->libelle) ?>
        </button>
    </form>
</li>
