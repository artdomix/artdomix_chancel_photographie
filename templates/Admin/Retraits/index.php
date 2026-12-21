<?php
/**
 * @var \App\View\AppView $this
 * @var iterable<\App\Model\Entity\DemandeRetrait> $demandes
 */

use App\Model\Enum\LieuParution;
use App\Model\Enum\StatutRetrait;

$liens = [
    LieuParution::Album->value => fn(int $id): array => ['controller' => 'Albums', 'action' => 'modifier', $id],
    LieuParution::Article->value => fn(int $id): array => ['controller' => 'Articles', 'action' => 'modifier', $id],
    LieuParution::Instagram->value => fn(int $id): array => ['controller' => 'Instagram', 'action' => 'modifier', $id],
];
$bouton = 'px-4 py-2 text-sm';
?>
<h1 class="mb-2 text-2xl">Demandes de retrait</h1>
<p class="mb-8 max-w-2xl text-sm text-gris">
    Photos qu'un modèle demande de retirer d'un endroit précis, depuis « Où sont mes photos ? ».
    Pour un album, le retrait se fait d'ici ; un article ou une publication Instagram se retouche
    à la main avant de clore la demande. Le modèle est prévenu de la suite.
</p>

<?php if (count($demandes) === 0) : ?>
    <p class="py-16 text-center text-gris">Aucune demande pour l'instant.</p>
<?php else : ?>
    <ul class="max-w-3xl space-y-6">
        <?php foreach ($demandes as $demande) : ?>
            <?php $ouverte = $demande->statut === StatutRetrait::EnAttente; ?>
            <li class="border <?= $ouverte ? 'border-corail' : 'border-white/10' ?> bg-noir-carte p-5">
                <div class="flex gap-4">
                    <?php if ($demande->photo !== null) : ?>
                        <img src="<?= h($this->Photo->url($demande->photo, 'thumb', 'jpeg')) ?>"
                             alt="<?= h('Photo : ' . ($demande->photo->titre ?: 'sans titre')) ?>"
                             width="96" height="96" loading="lazy" class="h-24 w-24 shrink-0 object-cover">
                    <?php endif; ?>
                    <div class="text-sm">
                        <p>
                            <span class="text-blanc-casse"><?= h($demande->modele->nom ?? 'Modèle supprimé') ?></span>
                            <span class="text-gris">le <?= h($demande->created->format('d/m/Y')) ?></span>
                        </p>
                        <p class="mt-1 text-gris">
                            <?= h($demande->lieu->label()) ?> :
                            <a class="lien-souligne" href="<?= $this->Url->build($liens[$demande->lieu->value]($demande->lieu_id)) ?>"><?= h($demande->lieu_nom) ?></a>
                            · photo <a class="lien-souligne" href="<?= $this->Url->build(['controller' => 'Photos', 'action' => 'modifier', $demande->photo_id]) ?>"><?= h($demande->photo?->titre ?: '#' . $demande->photo_id) ?></a>
                        </p>
                        <p class="mt-1 <?= $ouverte ? 'text-corail' : 'text-gris' ?>">
                            <?= h($demande->statut->label()) ?>
                            <?= $demande->traitee_le !== null ? h(' le ' . $demande->traitee_le->format('d/m/Y')) : '' ?>
                        </p>
                    </div>
                </div>

                <?php if ((string)$demande->motif !== '') : ?>
                    <p class="mt-4 border-l-2 border-corail pl-3"><?= nl2br(h($demande->motif)) ?></p>
                <?php endif; ?>
                <?php if ((string)$demande->reponse !== '') : ?>
                    <p class="mt-3 text-sm text-gris">Réponse : <?= nl2br(h($demande->reponse)) ?></p>
                <?php endif; ?>

                <?php if ($ouverte) : ?>
                    <?= $this->Form->create(null, ['url' => ['action' => 'traiter', $demande->id], 'class' => 'mt-5 space-y-3']) ?>
                        <?= $this->Form->control('reponse', [
                            'type' => 'textarea',
                            'rows' => 2,
                            'id' => 'reponse-' . $demande->id,
                            'label' => ['text' => 'Mot pour le modèle (facultatif)', 'class' => 'mb-1 block text-sm text-gris'],
                            'class' => 'w-full border border-white/20 bg-noir-clair px-3 py-2 focus:border-corail',
                        ]) ?>
                        <?php if ($demande->lieu === LieuParution::Album) : ?>
                            <?= $this->Form->control('retirer', [
                                'type' => 'checkbox',
                                'checked' => true,
                                'id' => 'retirer-' . $demande->id,
                                'label' => ['text' => 'Retirer la photo de cet album', 'class' => 'flex items-center gap-3 text-sm'],
                            ]) ?>
                        <?php endif; ?>
                        <div class="flex flex-wrap gap-3">
                            <?= $this->Form->button('Photo retirée', [
                                'name' => 'statut', 'value' => StatutRetrait::Traitee->value,
                                'class' => $bouton . ' bg-corail text-noir hover:bg-corail-sombre',
                            ]) ?>
                            <?= $this->Form->button('Refuser la demande', [
                                'name' => 'statut', 'value' => StatutRetrait::Refusee->value,
                                'class' => $bouton . ' border border-white/20 text-gris hover:border-red-400 hover:text-red-400',
                            ]) ?>
                        </div>
                    <?= $this->Form->end() ?>
                <?php endif; ?>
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
