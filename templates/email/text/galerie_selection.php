<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\Galerie $galerie
 * @var \App\Model\Entity\User $client
 * @var int $nombre
 * @var string $lien
 */
?>
SÉLECTION VALIDÉE

<?= $client->nom_complet ?> a validé sa sélection dans « <?= $galerie->nom ?> » :
<?= $nombre ?> photo(s) retenue(s).

Voir la sélection :
<?= $lien ?>


--
Chancel Photographie
