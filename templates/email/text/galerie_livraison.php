<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\Galerie $galerie
 * @var \App\Model\Entity\User $client
 * @var string $lien
 */

use App\Model\Enum\EtapeGalerie;

$epreuves = $galerie->etape === EtapeGalerie::Epreuves;
?>
<?= $epreuves ? 'VOS ÉPREUVES SONT À CHOISIR' : 'VOS PHOTOS SONT PRÊTES' ?>


Bonjour<?= $client->prenom ? ' ' . $client->prenom : '' ?>,

La galerie « <?= $galerie->nom ?> » vous attend dans votre espace.
<?php if ($epreuves) : ?>
Retenez les photos que vous souhaitez, puis validez votre sélection.
<?php endif; ?>
<?php if ($galerie->quota_favoris > 0) : ?>
Vous pouvez y choisir jusqu'à <?= $galerie->quota_favoris ?> photos en les marquant comme favorites.
<?php endif; ?>
<?php if ($galerie->expires_at !== null) : ?>
Elle reste en ligne jusqu'au <?= $galerie->expires_at->format('d/m/Y') ?>.
<?php endif; ?>

<?= $lien ?>


Vous vous connectez avec votre adresse e-mail et votre mot de passe habituels.

--
Chancel Photographie
