<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\Galerie $galerie
 * @var \App\Model\Entity\GalerieCommentaire $commentaire
 * @var list<int> $favoris
 * @var bool $peutTelecharger
 * @var bool $peutChoisir
 * @var bool $peutDecider
 * @var bool $peutValider
 * @var bool $peutTelechargerHd
 */

use App\Model\Enum\EtapeGalerie;

$champ = 'w-full border border-white/20 bg-noir-clair px-4 py-3 focus:border-corail';
?>
<nav class="mb-8 text-sm text-gris" aria-label="Fil d'Ariane">
    <a class="lien-souligne"
       href="<?= $this->Url->build(['prefix' => 'Membre', 'controller' => 'Tableau', 'action' => 'index']) ?>">
        Mon espace
    </a>
    <span class="mx-2">/</span>
    <a class="lien-souligne" href="<?= $this->Url->build(['action' => 'index']) ?>">Mes galeries</a>
    <span class="mx-2">/</span>
    <span aria-current="page" class="text-blanc-casse"><?= h($galerie->nom) ?></span>
</nav>

<h1 class="text-2xl md:text-4xl"><?= h($galerie->nom) ?></h1>
<?php if ($galerie->description) : ?>
    <p class="mt-3 max-w-2xl text-gris"><?= h($galerie->description) ?></p>
<?php endif; ?>

<div class="mt-6 flex flex-wrap items-center gap-6 text-sm text-gris">
    <span><?= h((string)count($galerie->photos)) ?> photos</span>
    <?php if ($galerie->quota_favoris > 0) : ?>
        <span role="status">
            <?= h((string)count($favoris)) ?> / <?= h((string)$galerie->quota_favoris) ?> retenues
        </span>
    <?php endif; ?>
    <?php if ($peutTelecharger) : ?>
        <?php
        // L'URL reste dans l'espace membre : le compte suffit à autoriser, il
        // n'y a pas de mot de passe de galerie à franchir ici.
        ?>
        <a class="lien-souligne text-corail"
           href="<?= $this->Url->build([
               'prefix' => 'Membre',
               'controller' => 'Galeries',
               'action' => 'telecharger',
               $galerie->id,
           ]) ?>">
            <?= $galerie->etape === EtapeGalerie::Finales ? 'Télécharger toutes les photos (ZIP)' : 'Télécharger la sélection (ZIP)' ?>
        </a>
    <?php endif; ?>
</div>

<?php if ($galerie->etape === EtapeGalerie::Epreuves) : ?>
    <div class="mt-6 max-w-2xl border-l-2 border-corail bg-noir-carte p-4 text-sm">
        <?php if ($galerie->selectionFigee()) : ?>
            <p>
                Votre sélection est validée depuis le <?= h($galerie->selection_validee_le->format('d/m/Y')) ?>.
                Vous serez prévenu quand les photos finales seront prêtes. Pour changer un choix,
                écrivez au photographe au bas de cette page.
            </p>
        <?php else : ?>
            <p>Ce sont des épreuves, avant retouche. Retenez vos photos, puis validez votre sélection.</p>
            <?php if ($peutValider) : ?>
                <div class="mt-4">
                    <?= $this->Form->postButton('Valider ma sélection', ['action' => 'valider', $galerie->id], [
                        'class' => 'border border-corail px-5 py-3 font-display uppercase tracking-titre text-corail hover:bg-corail hover:text-noir',
                        'confirm' => 'Vous ne pourrez plus changer vos photos ensuite. Continuer ?',
                    ]) ?>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
<?php endif; ?>

<?php if ($peutDecider) : ?>
    <p class="mt-6 max-w-2xl border-l-2 border-corail bg-noir-carte p-4 text-sm">
        Ces photos viennent de votre séance « <?= h($galerie->shooting->titre) ?> ».
        <a class="lien-souligne text-corail"
           href="<?= $this->Url->build(['controller' => 'Diffusion', 'action' => 'voir', $galerie->shooting_id]) ?>">Choisir celles qui peuvent être diffusées</a>
    </p>
<?php endif; ?>

<?php if ($galerie->expires_at !== null) : ?>
    <p class="mt-4 text-sm text-gris">
        Cette galerie reste accessible jusqu'au <?= h($galerie->expires_at->format('d/m/Y')) ?>.
    </p>
<?php endif; ?>

<div data-anim="grille" data-galerie
     class="mt-10 grid grid-cols-2 gap-4 md:grid-cols-3 lg:grid-cols-4">
    <?php foreach ($galerie->photos as $photo) : ?>
        <?php // `relative` : le bouton « Retenir » est posé sur la photo. ?>
        <div data-anim-item class="relative">
            <?= $this->Photo->vignette($photo, [
                'sizes' => '(min-width: 1024px) 25vw, (min-width: 768px) 33vw, 50vw',
            ]) ?>
            <?php if ($peutChoisir) : ?>
                <?= $this->element('bouton_favori', [
                    'galerie' => $galerie,
                    'photo' => $photo,
                    'actif' => in_array($photo->id, $favoris, true),
                    'url' => [
                        'prefix' => 'Membre',
                        'controller' => 'Galeries',
                        'action' => 'favori',
                        $galerie->id,
                        $photo->id,
                    ],
                ]) ?>
            <?php elseif (in_array($photo->id, $favoris, true)) : ?>
                <span class="absolute right-3 top-3 z-10 rounded-full bg-corail-sombre px-3.5 py-2 text-xs font-semibold text-white">★ Retenue</span>
            <?php endif; ?>
            <?php if ($peutTelechargerHd) : ?>
                <a class="lien-souligne mt-2 inline-block text-xs text-gris"
                   href="<?= $this->Url->build(['action' => 'telechargerHd', $galerie->id, $photo->id]) ?>"
                   aria-label="<?= h('Haute définition : ' . ($photo->titre ?: 'photo ' . $photo->id)) ?>">Haute définition</a>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>
</div>

<section class="mt-16 max-w-2xl border-t border-white/10 pt-10">
    <h2 class="mb-6 text-xl">Échanges avec le photographe</h2>

    <?php if (count($galerie->galerie_commentaires) > 0) : ?>
        <ul class="mb-10 space-y-6">
            <?php foreach ($galerie->galerie_commentaires as $retour) : ?>
                <li class="border-l-2 border-white/10 pl-4">
                    <p class="text-sm text-gris">
                        <?= h($retour->auteur ?: ($retour->user->nom_complet ?? 'Anonyme')) ?>
                        — <?= h($retour->created?->format('d/m/Y à H:i')) ?>
                    </p>
                    <p class="mt-2"><?= nl2br(h($retour->contenu)) ?></p>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php else : ?>
        <p class="mb-10 text-sm text-gris">
            Aucun échange pour l'instant. Utilisez ce formulaire pour signaler une
            retouche ou poser une question sur la livraison.
        </p>
    <?php endif; ?>

    <?= $this->Form->create($commentaire, [
        'url' => ['action' => 'commenter', $galerie->id],
        'class' => 'space-y-4',
    ]) ?>
        <?= $this->Form->control('contenu', [
            'type' => 'textarea',
            'rows' => 4,
            'label' => ['text' => 'Votre message', 'class' => 'mb-2 block text-sm text-gris'],
            'required' => true,
            'class' => $champ,
        ]) ?>
        <?= $this->Form->button('Envoyer', [
            'class' => 'border border-corail px-6 py-3 font-display text-sm uppercase tracking-titre text-corail hover:bg-corail hover:text-noir',
        ]) ?>
    <?= $this->Form->end() ?>
</section>
