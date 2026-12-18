<?php
/**
 * Envoi de photos par le destinataire du moodboard.
 *
 * Le retrait et les favoris sont dans `membre/photos_moodboard`, qui sert
 * aussi aux membres qui ne sont pas destinataires.
 *
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\Moodboard $moodboard
 * @var int $maxPhotosMembre
 */

$envoyees = count(array_filter(
    $moodboard->photos,
    fn($photo): bool => $photo->user_id !== null,
));
$complet = $envoyees >= $maxPhotosMembre;
?>
<section class="mt-16 border-t border-white/10 pt-10" aria-labelledby="titre-gerer-photos">
    <h2 id="titre-gerer-photos" class="mb-2 text-xl">Ajouter vos photos</h2>
    <p class="mb-6 max-w-2xl text-sm text-gris">
        Versez ici vos images d'inspiration : poses, lumières, lieux, tenues.
        Elles restent privées — elles ne paraissent que dans ce moodboard, jamais
        dans le portfolio.
        <span class="tabular-nums">(<?= $envoyees ?> / <?= $maxPhotosMembre ?>)</span>
    </p>

    <?php if ($complet) : ?>
        <p class="text-sm text-gris">
            La limite de photos envoyées est atteinte : retirez-en pour en ajouter d'autres.
        </p>
    <?php else : ?>
        <?= $this->Form->create(null, [
            'type' => 'file',
            'url' => ['action' => 'ajouterPhoto', $moodboard->id],
            'data-depot-moodboard' => true,
            'data-csrf' => $this->getRequest()->getAttribute('csrfToken'),
            'class' => 'max-w-2xl',
        ]) ?>
            <label class="flex min-h-40 cursor-pointer flex-col items-center justify-center gap-2 border-2 border-dashed border-white/20 p-8 text-center transition-colors hover:border-corail focus-within:border-corail"
                   data-depot-zone>
                <span class="font-display uppercase tracking-titre">Glissez vos photos ici</span>
                <span class="text-sm text-gris">ou cliquez pour choisir des fichiers (JPEG, PNG, WebP)</span>
                <input type="file" name="fichier" accept="image/jpeg,image/png,image/webp" multiple required
                       data-depot-input class="sr-only">
            </label>

            <?php // Sans script, le formulaire part tel quel ; le script le remplace par des envois un à un. ?>
            <noscript>
                <button type="submit"
                        class="mt-4 border border-corail px-6 py-3 font-display text-sm uppercase tracking-titre text-corail hover:bg-corail hover:text-noir">
                    Envoyer
                </button>
            </noscript>

            <div data-depot-progression class="mt-4 hidden">
                <div class="h-1 w-full bg-white/10">
                    <div data-depot-barre class="h-1 w-0 bg-corail transition-all"></div>
                </div>
                <p data-depot-etat class="mt-2 text-sm text-gris" role="status" aria-live="polite"></p>
            </div>
            <ul data-depot-resultats class="mt-2"></ul>
        <?= $this->Form->end() ?>
    <?php endif; ?>
</section>
