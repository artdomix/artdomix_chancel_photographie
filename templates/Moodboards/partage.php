<?php
/**
 * Rendu public d'un moodboard.
 *
 * La mise en page des photos dépend du thème choisi dans l'admin ; elle est
 * décrite dans l'élément `moodboard_scene`, commun avec l'espace membre.
 *
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\Moodboard $moodboard
 * @var \App\Model\Entity\MoodboardCommentaire $commentaire
 */

$photos = $moodboard->photos;
$nombre = count($photos);

// Les thèmes d'animation ne sont chargés que sur cette page.
$this->append('script', $this->Assets->moodboard());
?>
<?= $this->element('entete_page', [
    'surtitre' => 'Sélection privée',
    'titre' => $moodboard->titre,
    'chapo' => $moodboard->description ?: null,
    'suite' => $nombre > 0
        ? '<p class="mt-8"><span class="puce">' . h($nombre === 1 ? '1 photo' : $nombre . ' photos') . '</span></p>'
        : '',
]) ?>

<?php if ($nombre === 0) : ?>
    <div class="conteneur">
        <p class="rounded-[var(--radius-carte)] bg-fond-doux py-16 text-center text-encre-douce">
            Cette sélection est encore vide.
        </p>
    </div>
<?php else : ?>
    <?= $this->element('moodboard_scene', ['moodboard' => $moodboard]) ?>
<?php endif; ?>

<?php if ($moodboard->commentaires_actifs) : ?>
    <section class="conteneur mt-24 md:mt-32" aria-labelledby="retours">
        <div class="mx-auto max-w-3xl border-t border-trait pt-14 md:pt-20">
            <p class="surtitre mb-5">Vos retours</p>
            <h2 id="retours" class="titre-section mb-10">Qu'en pensez-vous ?</h2>

            <?php if (count($moodboard->moodboard_commentaires) > 0) : ?>
                <ul class="mb-14 space-y-4">
                    <?php foreach ($moodboard->moodboard_commentaires as $c) : ?>
                        <li class="rounded-2xl bg-fond-doux p-6">
                            <p class="text-sm text-encre-douce">
                                <span class="font-medium text-encre"><?= h($c->auteur ?: 'Anonyme') ?></span>
                                — <?= h($c->created?->format('d/m/Y')) ?>
                            </p>
                            <?= $this->element('photo_citee', ['moodboard' => $moodboard, 'commentaire' => $c]) ?>
                            <p class="mt-3"><?= nl2br(h($c->contenu)) ?></p>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>

            <?= $this->Form->create($commentaire, [
                'url' => ['action' => 'commenter', $moodboard->share_token],
                'class' => 'space-y-5',
            ]) ?>
                <?= $this->Form->control('auteur', [
                    'label' => ['text' => 'Votre nom', 'class' => 'etiquette'],
                    'required' => true,
                    'autocomplete' => 'name',
                    'class' => 'champ',
                ]) ?>
                <?= $this->Form->control('contenu', [
                    'type' => 'textarea',
                    'rows' => 5,
                    'label' => ['text' => 'Votre retour', 'class' => 'etiquette'],
                    'required' => true,
                    'class' => 'champ',
                ]) ?>
                <?= $this->element('citer_photo', ['moodboard' => $moodboard]) ?>
                <?= $this->Form->button('Envoyer mon retour <span aria-hidden="true">→</span>', [
                    'class' => 'bouton',
                    'escapeTitle' => false,
                ]) ?>
            <?= $this->Form->end() ?>
        </div>
    </section>
<?php endif; ?>
