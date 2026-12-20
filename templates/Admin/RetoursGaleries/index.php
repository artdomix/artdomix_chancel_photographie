<?php
/**
 * @var \App\View\AppView $this
 * @var iterable<\App\Model\Entity\GalerieCommentaire> $retours
 */

use App\Model\Enum\Role;
?>
<h1 class="mb-2 text-2xl">Retours sur les galeries</h1>
<p class="mb-8 max-w-2xl text-sm text-gris">
    Ce que les clients et les modèles écrivent sous leurs photos livrées. L'échange
    n'est visible que d'eux et de vous.
</p>

<?php if (count($retours) === 0) : ?>
    <p class="py-16 text-center text-gris">Aucun retour pour l'instant.</p>
<?php else : ?>
    <ul class="max-w-3xl space-y-6">
        <?php foreach ($retours as $retour) : ?>
            <?php $duPhotographe = $retour->user?->role === Role::Admin; ?>
            <li class="border <?= $retour->lu ? 'border-white/10' : 'border-corail' ?> bg-noir-carte p-5">
                <p class="text-sm text-gris">
                    <span class="text-blanc-casse"><?= h($retour->auteur ?: ($retour->user->nom_complet ?? 'Anonyme')) ?></span>
                    sur
                    <a class="lien-souligne" href="<?= $this->Url->build(['controller' => 'Galeries', 'action' => 'modifier', $retour->galerie->id]) ?>"><?= h($retour->galerie->nom) ?></a>,
                    le <?= h($retour->created->format('d/m/Y')) ?>
                    <?php if (!$retour->lu) : ?>
                        <span class="ml-2 text-corail">À lire</span>
                    <?php endif; ?>
                </p>
                <?php if ($retour->photo !== null) : ?>
                    <img src="<?= h($this->Photo->url($retour->photo, 'thumb', 'jpeg')) ?>"
                         alt="<?= h('Photo citée : ' . ($retour->photo->titre ?: 'sans titre')) ?>"
                         width="96" height="96" loading="lazy" class="mt-3 h-24 w-24 object-cover">
                <?php endif; ?>
                <p class="mt-3"><?= nl2br(h($retour->contenu)) ?></p>

                <?php if (!$duPhotographe) : ?>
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
                            <?= $this->Form->button('Envoyer la réponse', ['class' => 'bg-corail px-5 py-2 text-sm text-noir hover:bg-corail-sombre']) ?>
                        <?= $this->Form->end() ?>
                    </details>
                <?php endif; ?>

                <p class="mt-4 flex gap-4 text-sm">
                    <?php if (!$duPhotographe) : ?>
                        <?= $this->Form->postLink($retour->lu ? 'Marquer à lire' : 'Marquer comme lu', ['action' => 'basculer', $retour->id], ['class' => 'text-gris hover:text-corail']) ?>
                    <?php endif; ?>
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
