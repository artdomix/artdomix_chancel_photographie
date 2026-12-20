<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\Galerie $galerie
 * @var \App\Model\Entity\GalerieCommentaire $retour
 * @var \App\Model\Entity\User $auteur
 * @var string $lien
 */
?>
RETOUR SUR UNE GALERIE

<?= $auteur->nom_complet ?> a écrit sous « <?= $galerie->nom ?> » :

<?= $retour->contenu ?>


Lire et répondre :
<?= $lien ?>


--
Chancel Photographie
