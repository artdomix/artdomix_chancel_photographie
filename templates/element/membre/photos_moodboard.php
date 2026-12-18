<?php
/**
 * Liste des photos du moodboard, avec favoris, citation et retrait.
 *
 * Séparée de la scène animée plutôt que greffée dessus : chacun des huit
 * thèmes place, recadre et anime ses vignettes à sa façon, et un bouton posé
 * sur l'image serait tantôt hors champ, tantôt en mouvement. Ici, la liste
 * reste stable et se lit au clavier.
 *
 * Les photos arrivent déjà triées par le contrôleur : favoris du membre
 * d'abord, puis l'ordre du photographe.
 *
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\Moodboard $moodboard
 * @var list<int> $favoris
 * @var bool $peutGererPhotos
 * @var bool $peutMettreEnFavori
 */

$identite = $this->getRequest()->getAttribute('identity');
$moi = $identite !== null ? (int)$identite->getIdentifier() : null;
?>
<section class="mt-16 border-t border-white/10 pt-10" aria-labelledby="titre-photos-moodboard">
    <h2 id="titre-photos-moodboard" class="mb-2 text-xl">Photos du moodboard</h2>
    <?php if ($peutMettreEnFavori) : ?>
        <p class="mb-6 max-w-2xl text-sm text-gris">
            Mettez vos photos préférées en favori : elles passent en tête du
            moodboard. Ce classement n'est visible que par vous.
        </p>
    <?php endif; ?>

    <ul class="grid grid-cols-2 gap-4 sm:grid-cols-3 md:grid-cols-4">
        <?php foreach ($moodboard->photos as $photo) : ?>
            <li class="flex flex-col border border-white/10 bg-noir-carte">
                <div class="relative">
                    <?= $this->Photo->image($photo, 'thumb', [
                        'class' => 'aspect-square w-full object-cover',
                    ]) ?>
                    <?php if ($peutMettreEnFavori) : ?>
                        <?= $this->element('membre/favori_moodboard', [
                            'moodboard' => $moodboard,
                            'photo' => $photo,
                            'actif' => in_array($photo->id, $favoris, true),
                        ]) ?>
                    <?php endif; ?>
                </div>
                <div class="flex flex-1 flex-col gap-2 p-3 text-sm">
                    <span class="truncate" title="<?= h($photo->titre) ?>">
                        <?= h($photo->titre ?: 'Sans titre') ?>
                    </span>
                    <span class="text-xs text-gris">
                        <?php if ($photo->user_id === null) : ?>
                            Choisie par le photographe
                        <?php elseif ($photo->user_id === $moi) : ?>
                            Ajoutée par vous
                        <?php else : ?>
                            Ajoutée par un membre
                        <?php endif; ?>
                    </span>
                    <?php // Révélé par le script : sans lui, la photo se choisit dans le formulaire. ?>
                    <?php if ($moodboard->commentaires_actifs) : ?>
                        <button type="button" hidden data-citer="<?= h((string)$photo->id) ?>"
                                class="mt-auto self-start text-xs text-gris underline-offset-4 hover:text-corail hover:underline">
                            Commenter cette photo
                        </button>
                    <?php endif; ?>
                    <?php if ($peutGererPhotos) : ?>
                        <?= $this->Form->postButton('Retirer', [
                            'action' => 'retirerPhoto',
                            $moodboard->id,
                            $photo->id,
                        ], [
                            'confirm' => 'Retirer cette photo du moodboard ?',
                            'class' => 'mt-auto self-start text-xs uppercase tracking-titre text-gris '
                                . 'underline-offset-4 hover:text-corail hover:underline',
                            'aria-label' => 'Retirer ' . ($photo->titre ?: 'cette photo'),
                        ]) ?>
                    <?php endif; ?>
                </div>
            </li>
        <?php endforeach; ?>
    </ul>
</section>
