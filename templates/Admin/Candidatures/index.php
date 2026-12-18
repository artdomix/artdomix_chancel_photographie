<?php
/**
 * @var \App\View\AppView $this
 * @var iterable<\App\Model\Entity\Candidature> $candidatures
 * @var \App\Model\Enum\StatutCandidature|null $statut
 */

use App\Model\Enum\StatutCandidature;

$onglets = ['' => 'Toutes'];

foreach (StatutCandidature::cases() as $cas) {
    $onglets[$cas->value] = $cas->label();
}
?>
<h1 class="mb-6 text-2xl">Candidatures</h1>

<nav class="mb-8 flex gap-6 text-sm" aria-label="Filtrer les candidatures">
    <?php foreach ($onglets as $cle => $libelle) : ?>
        <?php $actif = ($statut->value ?? '') === $cle; ?>
        <a class="<?= $actif ? 'text-corail' : 'lien-souligne text-gris' ?>"
           <?= $actif ? 'aria-current="page"' : '' ?>
           href="<?= $this->Url->build(['action' => 'index', '?' => $cle === '' ? [] : ['statut' => $cle]]) ?>"><?= h($libelle) ?></a>
    <?php endforeach; ?>
</nav>

<?php if (count($candidatures) === 0) : ?>
    <p class="py-16 text-center text-gris">Aucune candidature ici.</p>
<?php else : ?>
    <table class="w-full text-sm">
        <caption class="sr-only">Candidatures reçues</caption>
        <thead class="border-b border-white/10 text-left text-gris">
            <tr>
                <th scope="col" class="py-2 pr-4">Reçue le</th>
                <th scope="col" class="py-2 pr-4">Nom</th>
                <th scope="col" class="py-2 pr-4">Séances</th>
                <th scope="col" class="py-2 pr-4">Photos</th>
                <th scope="col" class="py-2 pr-4">État</th>
                <th scope="col" class="py-2 text-right">Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($candidatures as $candidature) : ?>
                <?php $nouvelle = $candidature->statut === StatutCandidature::Nouvelle; ?>
                <tr class="border-b border-white/5">
                    <td class="py-2 pr-4 text-gris"><?= h($candidature->created->format('d/m/Y')) ?></td>
                    <td class="py-2 pr-4">
                        <?= h($candidature->nom_complet) ?>
                        <span class="block text-xs text-gris"><?= h((string)$candidature->ville) ?></span>
                    </td>
                    <td class="py-2 pr-4 text-gris"><?= h(implode(', ', $candidature->libellesTypes())) ?></td>
                    <td class="py-2 pr-4 text-gris"><?= count($candidature->candidature_photos) ?></td>
                    <td class="py-2 pr-4 <?= $nouvelle ? 'text-corail' : 'text-gris' ?>"><?= h($candidature->statut->label()) ?></td>
                    <td class="py-2 text-right">
                        <a class="lien-souligne" href="<?= $this->Url->build(['action' => 'voir', $candidature->id]) ?>">Ouvrir</a>
                    </td>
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
