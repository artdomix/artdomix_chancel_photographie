<?php
/**
 * Accepter ou refuser une photo, remplacé sur place par htmx.
 *
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\Shooting $seance
 * @var \App\Model\Entity\Photo $photo
 * @var \App\Model\Enum\AccordPhoto|null $accord
 */

use App\Model\Enum\AccordPhoto;

$url = $this->Url->build([
    'prefix' => 'Membre',
    'controller' => 'Diffusion',
    'action' => 'decider',
    $seance->id,
    $photo->id,
]);
$csrf = h($this->getRequest()->getAttribute('csrfToken'));
$cible = 'choix-' . $photo->id;
$boutons = [
    [AccordPhoto::Accepte, 'J\'accepte', 'border-emerald-400 bg-emerald-400 text-noir'],
    [AccordPhoto::Refuse, 'Je refuse', 'border-red-400 bg-red-400 text-noir'],
];
?>
<form id="<?= h($cible) ?>" method="post" action="<?= h($url) ?>"
      hx-post="<?= h($url) ?>" hx-target="#<?= h($cible) ?>" hx-swap="outerHTML"
      hx-headers='{"X-CSRF-Token": "<?= $csrf ?>"}'
      class="mt-2 grid grid-cols-2 gap-2">
    <input type="hidden" name="_csrfToken" value="<?= $csrf ?>">
    <?php foreach ($boutons as [$cas, $libelle, $actif]) : ?>
        <button type="submit" name="accord" value="<?= h($cas->value) ?>"
                aria-pressed="<?= $accord === $cas ? 'true' : 'false' ?>"
                aria-label="<?= h($libelle . ' : ' . ($photo->titre ?: 'photo ' . $photo->id)) ?>"
                class="min-h-11 border px-2 text-sm <?= $accord === $cas ? $actif : 'border-white/20 text-gris hover:border-corail hover:text-corail' ?>">
            <?= h($libelle) ?>
        </button>
    <?php endforeach; ?>
</form>
