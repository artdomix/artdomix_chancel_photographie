<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\Galerie $galerie
 * @var \App\Model\Entity\User $client
 * @var string $lien
 */

use App\Model\Enum\EtapeGalerie;

$epreuves = $galerie->etape === EtapeGalerie::Epreuves;
$gris = '#9a9a9a';
$corail = '#e85356';
?>
<h1 style="margin:0 0 20px 0;font-size:20px;font-weight:300;letter-spacing:0.12em;text-transform:uppercase;">
    <?= $epreuves ? 'Vos épreuves sont à choisir' : 'Vos photos sont prêtes' ?>
</h1>

<p style="margin:0 0 16px 0;">Bonjour<?= $client->prenom ? ' ' . h($client->prenom) : '' ?>,</p>

<p style="margin:0 0 16px 0;">
    La galerie <strong><?= h($galerie->nom) ?></strong> vous attend dans votre espace.
</p>

<?php if ($epreuves) : ?>
    <p style="margin:0 0 16px 0;">Retenez les photos que vous souhaitez, puis validez votre sélection.</p>
<?php endif; ?>

<?php if ($galerie->quota_favoris > 0) : ?>
    <p style="margin:0 0 16px 0;">
        Vous pouvez y choisir jusqu'à <strong><?= h((string)$galerie->quota_favoris) ?> photos</strong>
        en les marquant comme favorites.
    </p>
<?php endif; ?>

<?php if ($galerie->expires_at !== null) : ?>
    <p style="margin:0 0 16px 0;">
        Elle reste en ligne jusqu'au <strong><?= h($galerie->expires_at->format('d/m/Y')) ?></strong>.
    </p>
<?php endif; ?>

<p style="margin:8px 0 24px 0;">
    <a href="<?= h($lien) ?>"
       style="display:inline-block;padding:12px 24px;background-color:<?= $corail ?>;color:#0d0d0d;
              text-decoration:none;font-size:13px;letter-spacing:0.12em;text-transform:uppercase;">
        Voir ma galerie
    </a>
</p>

<?php // Le lien est répété en clair : certains clients de messagerie n'affichent pas les boutons. ?>
<p style="margin:0 0 24px 0;font-size:12px;color:<?= $gris ?>;word-break:break-all;">
    Si le bouton ne fonctionne pas, copiez cette adresse dans votre navigateur :<br>
    <?= h($lien) ?>
</p>

<p style="margin:0;font-size:13px;color:<?= $gris ?>;">
    Vous vous connectez avec votre adresse e-mail et votre mot de passe habituels.
</p>
