<?php
/**
 * « Où sont mes photos ? » : albums, articles et Instagram, avec une demande
 * de retrait pour chaque photo.
 *
 * @var \App\View\AppView $this
 * @var list<array{lieu: \App\Model\Enum\LieuParution, id: int, nom: string, url: string|null, date: \Cake\I18n\DateTime|null, prevue: bool, photos: list<\App\Model\Entity\Photo>}> $parutions
 * @var array<string, \App\Model\Entity\DemandeRetrait> $enAttente
 * @var array<int, \App\Model\Enum\AccordPhoto> $choix
 * @var list<\App\Model\Entity\DemandeRetrait> $historique
 */

use App\Model\Enum\AccordPhoto;
use App\Model\Enum\LieuParution;
use App\Model\Enum\StatutRetrait;
use App\Model\Table\DemandesRetraitTable;

$titres = [
    LieuParution::Album->value => 'Dans les albums',
    LieuParution::Article->value => 'Dans les articles',
    LieuParution::Instagram->value => 'Sur Instagram',
];
$parLieu = array_fill_keys(array_keys($titres), []);

foreach ($parutions as $parution) {
    $parLieu[$parution['lieu']->value][] = $parution;
}

$champ = 'w-full border border-white/20 bg-noir-clair px-3 py-2 text-sm focus:border-corail';
?>
<h1 class="text-2xl md:text-4xl">Où sont mes photos ?</h1>
<p class="mt-3 max-w-2xl text-gris">
    Les photos de vos séances visibles aujourd'hui sur le site, et celles parues ou prévues sur Instagram.
    Pour chacune, vous pouvez demander qu'elle soit retirée de cet endroit précis.
</p>

<?php if ($parutions === []) : ?>
    <p class="mt-10 max-w-2xl border border-white/10 bg-noir-carte p-5 text-sm text-gris">
        Aucune photo de vos séances n'est en ligne pour l'instant.
    </p>
<?php endif; ?>

<nav class="mt-8 flex flex-wrap gap-3 text-sm" aria-label="Endroits">
    <?php foreach ($titres as $cle => $titre) : ?>
        <a class="border border-white/20 px-3 py-1.5 hover:border-corail hover:text-corail" href="#lieu-<?= h($cle) ?>">
            <?= h($titre) ?> (<?= count($parLieu[$cle]) ?>)
        </a>
    <?php endforeach; ?>
</nav>

<?php foreach ($titres as $cle => $titre) : ?>
    <section id="lieu-<?= h($cle) ?>" class="mt-14 scroll-mt-8" aria-labelledby="titre-lieu-<?= h($cle) ?>">
        <h2 id="titre-lieu-<?= h($cle) ?>" class="mb-4 text-xl"><?= h($titre) ?></h2>

        <?php if ($parLieu[$cle] === []) : ?>
            <p class="text-sm text-gris">Aucune photo de vous ici.</p>
        <?php endif; ?>

        <?php foreach ($parLieu[$cle] as $parution) : ?>
            <article id="<?= h($cle . '-' . $parution['id']) ?>" class="mt-8 scroll-mt-8 border-t border-white/10 pt-5">
                <h3 class="text-lg">
                    <?php if ($parution['url'] !== null) : ?>
                        <a class="lien-souligne" href="<?= h($parution['url']) ?>" <?= $parution['lieu'] === LieuParution::Instagram ? 'target="_blank" rel="noopener"' : '' ?>>
                            <?= h($parution['nom']) ?>
                        </a>
                    <?php else : ?>
                        <?= h($parution['nom']) ?>
                    <?php endif; ?>
                </h3>
                <p class="mt-1 text-sm text-gris">
                    <?= h(sprintf('%d photo(s) de vous', count($parution['photos']))) ?>
                    <?php if ($parution['date'] !== null) : ?>
                        · <?= h(($parution['prevue'] ? 'prévue le ' : 'parue le ') . $parution['date']->format('d/m/Y')) ?>
                    <?php endif; ?>
                </p>

                <ul class="mt-5 grid grid-cols-2 gap-x-4 gap-y-8 md:grid-cols-3 lg:grid-cols-4">
                    <?php foreach ($parution['photos'] as $photo) : ?>
                        <?php $demande = $enAttente[DemandesRetraitTable::cle($parution['lieu'], $parution['id'], $photo->id)] ?? null; ?>
                        <li>
                            <?= $this->Photo->vignette($photo, ['sizes' => '(min-width: 1024px) 25vw, (min-width: 768px) 33vw, 50vw']) ?>
                            <?php if (($choix[$photo->id] ?? null) === AccordPhoto::Refuse) : ?>
                                <p class="mt-2 text-xs text-corail">Vous avez refusé cette photo.</p>
                            <?php endif; ?>
                            <?php if ($demande !== null) : ?>
                                <p class="mt-2 text-sm text-gris">Retrait demandé le <?= h($demande->created->format('d/m/Y')) ?>.</p>
                            <?php else : ?>
                                <details class="mt-2">
                                    <summary class="cursor-pointer text-sm text-gris hover:text-corail">Demander le retrait</summary>
                                    <?= $this->Form->create(null, ['url' => ['action' => 'demanderRetrait'], 'class' => 'mt-3 space-y-3']) ?>
                                        <?= $this->Form->hidden('lieu', ['value' => $parution['lieu']->value]) ?>
                                        <?= $this->Form->hidden('lieu_id', ['value' => $parution['id']]) ?>
                                        <?= $this->Form->hidden('photo_id', ['value' => $photo->id]) ?>
                                        <?= $this->Form->control('motif', [
                                            'type' => 'textarea',
                                            'rows' => 2,
                                            'maxlength' => 2000,
                                            'id' => 'motif-' . $cle . '-' . $parution['id'] . '-' . $photo->id,
                                            'label' => ['text' => 'Motif (facultatif)', 'class' => 'mb-1 block text-xs text-gris'],
                                            'class' => $champ,
                                        ]) ?>
                                        <?= $this->Form->button('Envoyer la demande', [
                                            'class' => 'border border-corail px-3 py-2 text-sm text-corail hover:bg-corail hover:text-noir',
                                        ]) ?>
                                    <?= $this->Form->end() ?>
                                </details>
                            <?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </article>
        <?php endforeach; ?>
    </section>
<?php endforeach; ?>

<?php if ($historique !== []) : ?>
    <section class="mt-16 max-w-3xl" aria-labelledby="titre-historique">
        <h2 id="titre-historique" class="mb-4 text-xl">Suite de vos demandes</h2>
        <ul class="divide-y divide-white/10 border-y border-white/10 text-sm">
            <?php foreach ($historique as $demande) : ?>
                <li class="py-3">
                    <p>
                        <?= h($demande->photo?->titre ?: 'Photo ' . $demande->photo_id) ?>
                        — <?= h(mb_strtolower($demande->lieu->label())) ?> « <?= h($demande->lieu_nom) ?> » :
                        <span class="<?= $demande->statut === StatutRetrait::Traitee ? 'text-emerald-400' : 'text-corail' ?>">
                            <?= h(mb_strtolower($demande->statut->label())) ?>
                        </span>
                        <?php if ($demande->traitee_le !== null) : ?>
                            <span class="text-gris">le <?= h($demande->traitee_le->format('d/m/Y')) ?></span>
                        <?php endif; ?>
                    </p>
                    <?php if ((string)$demande->reponse !== '') : ?>
                        <p class="mt-1 text-gris"><?= nl2br(h($demande->reponse)) ?></p>
                    <?php endif; ?>
                </li>
            <?php endforeach; ?>
        </ul>
    </section>
<?php endif; ?>
