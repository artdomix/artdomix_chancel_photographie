<?php
/**
 * Autorisation telle que signée, repliée.
 *
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\Autorisation $autorisation
 */
?>
<details class="mb-3 border border-white/10 bg-noir-carte p-4 text-sm">
    <summary class="cursor-pointer">
        <?= h(sprintf('%s, le %s', $autorisation->signataire, $autorisation->signee_le->format('d/m/Y'))) ?>
        <span class="text-gris">— <?= h($autorisation->libelleEtat()) ?></span>
    </summary>
    <p class="mt-4 leading-relaxed"><?= nl2br(h($autorisation->texte)) ?></p>
    <?php if ($autorisation->ip) : ?>
        <p class="mt-3 text-xs text-gris">Adresse IP : <?= h($autorisation->ip) ?></p>
    <?php endif; ?>
</details>
