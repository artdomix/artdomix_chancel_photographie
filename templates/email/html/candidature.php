<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\Candidature $candidature
 * @var string $lien
 */

$gris = '#9a9a9a';
$corail = '#e85356';
?>
<h1 style="margin:0 0 20px 0;font-size:20px;font-weight:300;letter-spacing:0.12em;text-transform:uppercase;">
    Nouvelle candidature
</h1>

<p style="margin:0 0 16px 0;"><strong><?= h($candidature->nom_complet) ?></strong><?= $candidature->ville ? ', ' . h($candidature->ville) : '' ?></p>

<p style="margin:0 0 16px 0;"><?= h(implode(', ', $candidature->libellesTypes())) ?><br>
    <?= h($candidature->experience->label()) ?></p>

<?php if ($candidature->message) : ?>
    <p style="margin:0 0 16px 0;"><?= nl2br(h($candidature->message)) ?></p>
<?php endif; ?>

<p style="margin:8px 0 24px 0;">
    <a href="<?= h($lien) ?>"
       style="display:inline-block;padding:12px 24px;background-color:<?= $corail ?>;color:#0d0d0d;
              text-decoration:none;font-size:13px;letter-spacing:0.12em;text-transform:uppercase;">
        Voir la candidature
    </a>
</p>

<?php // Le lien est répété en clair : certains clients de messagerie n'affichent pas les boutons. ?>
<p style="margin:0 0 24px 0;font-size:12px;color:<?= $gris ?>;word-break:break-all;">
    Si le bouton ne fonctionne pas, copiez cette adresse dans votre navigateur :<br>
    <?= h($lien) ?>
</p>
