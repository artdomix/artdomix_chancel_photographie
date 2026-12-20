<?php
/**
 * Signale les photos que leur modèle n'a pas acceptées. N'affiche rien si tout
 * est en ordre, ou si aucune photo ne relève d'une séance.
 *
 * @var \App\View\AppView $this
 * @var array<int, \App\Model\Enum\EtatDiffusion> $etats
 * @var string $usage Usage concerné, en clair.
 */

use App\Model\Enum\EtatDiffusion;

$refusees = count(array_filter($etats, fn(EtatDiffusion $e): bool => $e === EtatDiffusion::Refuse));
$manquantes = count(array_filter($etats, fn(EtatDiffusion $e): bool => $e === EtatDiffusion::Manquant));

if ($refusees + $manquantes === 0) {
    return;
}
?>
<div class="mb-8 max-w-2xl border p-4 text-sm <?= $refusees > 0 ? 'border-red-400 text-red-300' : 'border-corail' ?>" role="status">
    <p>Accord du modèle pour <?= h($usage) ?> :</p>
    <ul class="mt-2 list-disc pl-5">
        <?php if ($refusees > 0) : ?>
            <li><?= h(sprintf('%d photo(s) refusée(s), à ne pas diffuser', $refusees)) ?></li>
        <?php endif; ?>
        <?php if ($manquantes > 0) : ?>
            <li><?= h(sprintf('%d photo(s) sans accord pour l\'instant', $manquantes)) ?></li>
        <?php endif; ?>
    </ul>
    <p class="mt-2"><a class="lien-souligne" href="<?= $this->Url->build(['prefix' => 'Admin', 'controller' => 'Diffusions', 'action' => 'index']) ?>">Voir les accords de diffusion</a></p>
</div>
