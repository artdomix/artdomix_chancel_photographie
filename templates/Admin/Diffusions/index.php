<?php
/**
 * @var \App\View\AppView $this
 * @var iterable<\App\Model\Entity\Shooting> $seances
 * @var array<int, array{autorisation: \App\Model\Entity\Autorisation|null, photos: array<string, int>, aRetirer: int}> $bilans
 * @var iterable<\App\Model\Entity\Autorisation> $orphelines
 * @var bool $provisoire
 * @var string $cleTexte
 */
?>
<h1 class="mb-2 text-2xl">Accords de diffusion</h1>
<p class="mb-8 max-w-2xl text-sm text-gris">
    Ce que chaque modèle autorise pour les photos de sa séance. Les photos viennent des galeries
    et des albums reliés à la séance.
</p>

<?php if ($provisoire) : ?>
    <p class="mb-8 max-w-2xl border border-corail p-4 text-sm" role="status">
        Le texte proposé à la signature est provisoire : faites-le relire par un juriste avant de
        l'utiliser. Pour mettre le vôtre, créez dans
        <a class="lien-souligne text-corail" href="<?= $this->Url->build(['controller' => 'Config', 'action' => 'modifier']) ?>">Réglages</a>
        la clé <code><?= h($cleTexte) ?></code>. Les autorisations déjà signées gardent leur texte.
    </p>
<?php endif; ?>

<?php if (count($seances) === 0) : ?>
    <p class="py-16 text-center text-gris">Aucune séance avec un modèle pour l'instant.</p>
<?php else : ?>
    <table class="w-full text-sm">
        <caption class="sr-only">Accords par séance</caption>
        <thead class="border-b border-white/10 text-left text-gris">
            <tr>
                <th scope="col" class="py-2 pr-4">Séance</th>
                <th scope="col" class="py-2 pr-4">Modèle</th>
                <th scope="col" class="py-2 pr-4">Autorisation</th>
                <th scope="col" class="py-2 pr-4">Photos pour le site</th>
                <th scope="col" class="py-2 text-right">Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($seances as $seance) : ?>
                <?php ['autorisation' => $autorisation, 'photos' => $photos, 'aRetirer' => $aRetirer] = $bilans[$seance->id]; ?>
                <tr class="border-b border-white/5">
                    <td class="py-2 pr-4">
                        <?= h($seance->titre) ?>
                        <span class="block text-xs text-gris"><?= h($seance->date_shooting?->format('d/m/Y') ?? 'Date à fixer') ?></span>
                    </td>
                    <td class="py-2 pr-4 text-gris"><?= h($seance->modele->nom) ?></td>
                    <td class="py-2 pr-4 <?= $autorisation?->estActive() ? 'text-gris' : 'text-corail' ?>"><?= h($autorisation?->libelleEtat() ?? 'Pas signée') ?></td>
                    <td class="py-2 pr-4 text-gris">
                        <?= h(sprintf('%d accordée(s), %d en attente, %d refusée(s)', $photos['accorde'], $photos['manquant'], $photos['refuse'])) ?>
                        <?php if ($aRetirer > 0) : ?>
                            <span class="block text-red-400"><?= h(sprintf('%d refusée(s) encore en ligne', $aRetirer)) ?></span>
                        <?php endif; ?>
                    </td>
                    <td class="py-2 text-right"><a class="lien-souligne" href="<?= $this->Url->build(['action' => 'voir', $seance->id]) ?>">Ouvrir</a></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <?php if ($this->Paginator->hasNext() || $this->Paginator->hasPrev()) : ?>
        <nav class="mt-8 flex gap-3 text-sm" aria-label="Pagination">
            <?= $this->Paginator->prev('← Précédent') ?>
            <?= $this->Paginator->next('Suivant →') ?>
        </nav>
    <?php endif; ?>
<?php endif; ?>

<?php if (count($orphelines) > 0) : ?>
    <section class="mt-12 max-w-3xl">
        <h2 class="mb-4 text-lg">Séances ou fiches supprimées</h2>
        <?php foreach ($orphelines as $autorisation) : ?>
            <?= $this->element('admin/autorisation_signee', compact('autorisation')) ?>
        <?php endforeach; ?>
    </section>
<?php endif; ?>
