<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\User $membre
 * @var string $texte
 * @var string $lien
 */

$gris = '#9a9a9a';
$corail = '#e85356';
?>
<h1 style="margin:0 0 20px 0;font-size:20px;font-weight:300;letter-spacing:0.12em;text-transform:uppercase;">
    Du nouveau dans votre espace
</h1>

<p style="margin:0 0 16px 0;">Bonjour<?= $membre->prenom ? ' ' . h($membre->prenom) : '' ?>,</p>

<p style="margin:0 0 16px 0;"><?= h($texte) ?></p>

<p style="margin:8px 0 24px 0;">
    <a href="<?= h($lien) ?>"
       style="display:inline-block;padding:12px 24px;background-color:<?= $corail ?>;color:#0d0d0d;
              text-decoration:none;font-size:13px;letter-spacing:0.12em;text-transform:uppercase;">
        Ouvrir mon espace
    </a>
</p>

<?php // Le lien est répété en clair : certains clients de messagerie n'affichent pas les boutons. ?>
<p style="margin:0 0 24px 0;font-size:12px;color:<?= $gris ?>;word-break:break-all;">
    Si le bouton ne fonctionne pas, copiez cette adresse dans votre navigateur :<br>
    <?= h($lien) ?>
</p>

<p style="margin:0;font-size:13px;color:<?= $gris ?>;">
    Vous pouvez couper ces alertes dans votre espace, rubrique « Mon compte ».
</p>
