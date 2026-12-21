<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\DemandeRetrait $demande
 * @var string $lien
 */
?>
DEMANDE DE RETRAIT


<?= $demande->modele->nom ?> demande le retrait d'une photo (<?= $demande->photo?->titre ?: 'photo ' . $demande->photo_id ?>) — <?= mb_strtolower($demande->lieu->label()) ?> « <?= $demande->lieu_nom ?> ».

<?php if ((string)$demande->motif !== '') : ?>
Motif : <?= $demande->motif ?>

<?php endif; ?>


<?= $lien ?>


--
Chancel Photographie
