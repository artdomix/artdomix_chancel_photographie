<?php
/**
 * @var \App\View\AppView $this
 * @var iterable<\App\Model\Entity\MoodboardCommentaire> $retours
 */
?>
<h1 class="mb-2 text-2xl">Retours sur les moodboards</h1>
<p class="mb-8 max-w-2xl text-sm text-gris">
    Ce qui est écrit sous les moodboards. Les participants publient directement ;
    les autres retours restent masqués tant que vous ne les affichez pas ou n'y
    répondez pas.
</p>

<?php if (count($retours) === 0) : ?>
    <p class="py-16 text-center text-gris">Aucun retour pour l'instant.</p>
<?php else : ?>
    <ul class="max-w-3xl space-y-6">
        <?php foreach ($retours as $retour) : ?>
            <li class="border border-white/10 bg-noir-carte p-5">
                <p class="text-sm text-gris">
                    <span class="text-blanc-casse"><?= h($retour->auteur ?: $retour->user->email ?? 'Anonyme') ?></span>
                    sur
                    <a class="lien-souligne" href="<?= $this->Url->build(['controller' => 'Moodboards', 'action' => 'modifier', $retour->moodboard->id]) ?>"><?= h($retour->moodboard->titre) ?></a>,
                    le <?= h($retour->created->format('d/m/Y')) ?>
                    <?php if (!$retour->valide) : ?>
                        <span class="ml-2 text-corail">Masqué</span>
                    <?php endif; ?>
                </p>
                <?php if ($retour->photo !== null) : ?>
                    <img src="<?= h($this->Photo->url($retour->photo, 'thumb', 'jpeg')) ?>"
                         alt="<?= h('Photo citée : ' . ($retour->photo->titre ?: 'sans titre')) ?>"
                         width="96" height="96" loading="lazy" class="mt-3 h-24 w-24 object-cover">
                <?php endif; ?>
                <p class="mt-3"><?= nl2br(h($retour->contenu)) ?></p>

                <details class="mt-4">
                    <summary class="cursor-pointer text-sm text-gris hover:text-corail">Répondre</summary>
                    <?= $this->Form->create(null, ['url' => ['action' => 'repondre', $retour->id], 'class' => 'mt-3 space-y-3']) ?>
                        <?= $this->Form->control('contenu', [
                            'type' => 'textarea',
                            'rows' => 3,
                            'id' => 'reponse-' . $retour->id,
                            'required' => true,
                            'label' => ['text' => 'Votre réponse', 'class' => 'sr-only'],
                            'class' => 'w-full border border-white/20 bg-noir-clair px-3 py-2 focus:border-corail',
                        ]) ?>
                        <?= $this->Form->button('Publier la réponse', ['class' => 'bg-corail px-5 py-2 text-sm text-noir hover:bg-corail-sombre']) ?>
                    <?= $this->Form->end() ?>
                </details>

                <p class="mt-4 flex gap-4 text-sm">
                    <?= $this->Form->postLink($retour->valide ? 'Masquer' : 'Afficher', ['action' => 'basculer', $retour->id], ['class' => 'text-gris hover:text-corail']) ?>
                    <?= $this->Form->postLink('Supprimer', ['action' => 'supprimer', $retour->id], [
                        'class' => 'text-gris hover:text-red-400',
                        'confirm' => 'Ce retour sera définitivement supprimé. Continuer ?',
                    ]) ?>
                </p>
            </li>
        <?php endforeach; ?>
    </ul>

    <?php if ($this->Paginator->hasNext() || $this->Paginator->hasPrev()) : ?>
        <nav class="mt-8 flex gap-3 text-sm" aria-label="Pagination">
            <?= $this->Paginator->prev('← Précédent') ?>
            <?= $this->Paginator->next('Suivant →') ?>
        </nav>
    <?php endif; ?>
<?php endif; ?>
