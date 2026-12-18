<?php
/**
 * Moodboard vu depuis le compte du destinataire.
 *
 * La mise en page reprend celle du partage public, mais sans le mot de passe :
 * le compte a déjà tranché. Les photos passent par le même élément
 * `moodboard_scene` : c'est le même moodboard, il doit se présenter de la même
 * façon.
 *
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\Moodboard $moodboard
 * @var \App\Model\Entity\MoodboardCommentaire $commentaire
 * @var bool $peutCommenter
 * @var bool $peutGererPhotos
 * @var int $maxPhotosMembre
 * @var bool $peutMettreEnFavori
 * @var list<int> $favoris
 */

$champ = 'w-full border border-white/20 bg-noir-clair px-4 py-3 focus:border-corail';

$this->append('script', $this->Assets->moodboard());
?>
<nav class="mb-8 text-sm text-gris" aria-label="Fil d'Ariane">
    <a class="lien-souligne"
       href="<?= $this->Url->build(['prefix' => 'Membre', 'controller' => 'Tableau', 'action' => 'index']) ?>">
        Mon espace
    </a>
    <span class="mx-2">/</span>
    <span aria-current="page" class="text-blanc-casse"><?= h($moodboard->titre) ?></span>
</nav>

<h1 class="text-2xl md:text-4xl"><?= h($moodboard->titre) ?></h1>
<?php if ($moodboard->description) : ?>
    <p class="mt-3 max-w-2xl text-gris"><?= h($moodboard->description) ?></p>
<?php endif; ?>

<?php if (count($moodboard->photos) === 0) : ?>
    <p class="py-20 text-center text-gris">Cette sélection est encore vide.</p>
<?php else : ?>
    <?= $this->element('moodboard_scene', [
        'moodboard' => $moodboard,
        'espaceMembre' => true,
        'classe' => 'mt-10',
    ]) ?>
<?php endif; ?>

<?php if ($peutGererPhotos) : ?>
    <?= $this->element('membre/gerer_photos_moodboard', [
        'moodboard' => $moodboard,
        'maxPhotosMembre' => $maxPhotosMembre,
    ]) ?>
<?php endif; ?>

<?php if (count($moodboard->photos) > 0 && ($peutGererPhotos || $peutMettreEnFavori)) : ?>
    <?= $this->element('membre/photos_moodboard', [
        'moodboard' => $moodboard,
        'favoris' => $favoris,
        'peutGererPhotos' => $peutGererPhotos,
        'peutMettreEnFavori' => $peutMettreEnFavori,
    ]) ?>
<?php endif; ?>

<?php if ($moodboard->commentaires_actifs) : ?>
    <section class="mt-16 max-w-2xl border-t border-white/10 pt-10">
        <h2 class="mb-6 text-xl">Vos retours</h2>

        <?php if (count($moodboard->moodboard_commentaires) > 0) : ?>
            <ul class="mb-10 space-y-6">
                <?php foreach ($moodboard->moodboard_commentaires as $retour) : ?>
                    <li class="border-l-2 border-white/10 pl-4">
                        <p class="text-sm text-gris">
                            <?= h($retour->auteur ?: 'Anonyme') ?>
                            — <?= h($retour->created?->format('d/m/Y')) ?>
                        </p>
                        <p class="mt-2"><?= nl2br(h($retour->contenu)) ?></p>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>

        <?php if ($peutCommenter) : ?>
            <?= $this->Form->create($commentaire, [
                'url' => ['action' => 'commenter', $moodboard->id],
                'class' => 'space-y-4',
            ]) ?>
                <?= $this->Form->control('auteur', [
                    'label' => ['text' => 'Votre nom', 'class' => 'mb-2 block text-sm text-gris'],
                    'required' => true,
                    'class' => $champ,
                ]) ?>
                <?= $this->Form->control('contenu', [
                    'type' => 'textarea',
                    'rows' => 4,
                    'label' => ['text' => 'Votre retour', 'class' => 'mb-2 block text-sm text-gris'],
                    'required' => true,
                    'class' => $champ,
                ]) ?>
                <?= $this->Form->button('Envoyer', [
                    'class' => 'border border-corail px-6 py-3 font-display text-sm uppercase tracking-titre text-corail hover:bg-corail hover:text-noir',
                ]) ?>
            <?= $this->Form->end() ?>
        <?php endif; ?>
    </section>
<?php endif; ?>
