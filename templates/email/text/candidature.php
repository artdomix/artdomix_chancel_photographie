<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\Candidature $candidature
 * @var string $lien
 */
?>
NOUVELLE CANDIDATURE

<?= $candidature->nom_complet ?><?= $candidature->ville ? ', ' . $candidature->ville : '' ?>

<?= implode(', ', $candidature->libellesTypes()) ?>

<?= $candidature->experience->label() ?>

<?= $candidature->message ?>


<?= $lien ?>


--
Chancel Photographie
