<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\User $utilisateur
 * @var string $lien
 * @var int $jours
 */
?>
VOTRE ACCÈS

Bonjour<?= $utilisateur->prenom ? ' ' . $utilisateur->prenom : '' ?>,

Un accès à l'espace Chancel Photographie a été préparé pour vous, avec
l'adresse <?= $utilisateur->email ?>. Pour vous connecter, choisissez
d'abord votre mot de passe en suivant ce lien, valable <?= $jours ?> jours et
utilisable une fois :

<?= $lien ?>


Votre espace réunit vos galeries, vos sélections et vos retours sur les images.

--
Chancel Photographie
