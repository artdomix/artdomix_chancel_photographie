<?php
/**
 * Comptes : recherche, filtre par rôle, accès à la fiche de chacun.
 *
 * @var \App\View\AppView $this
 * @var iterable<\App\Model\Entity\User> $comptes
 * @var string $recherche
 * @var \App\Model\Enum\Role|null $role
 * @var array<string, int> $compteurs
 */

use App\Model\Enum\Role;

$onglets = ['' => ['Tous', $compteurs['tous']]];

foreach (Role::cases() as $cas) {
    $onglets[$cas->value] = [$cas === Role::Admin ? 'Administrateurs' : 'Membres', $compteurs[$cas->value]];
}

$adresse = fn(array $requete): string => $this->Url->build(['action' => 'index', '?' => array_filter($requete)]);
?>
<div class="mb-8 flex items-center justify-between gap-6">
    <h1 class="text-2xl">Comptes</h1>
    <a class="bg-corail px-5 py-2 font-display text-sm uppercase tracking-titre text-noir hover:bg-corail-sombre"
       href="<?= $this->Url->build(['action' => 'modifier']) ?>">
        Ajouter un compte
    </a>
</div>

<form method="get" role="search" class="mb-6 flex max-w-xl gap-3">
    <?php if ($role !== null) : ?>
        <input type="hidden" name="role" value="<?= h($role->value) ?>">
    <?php endif; ?>
    <label class="sr-only" for="recherche-comptes">Rechercher un compte</label>
    <input id="recherche-comptes" type="search" name="q" value="<?= h($recherche) ?>"
           placeholder="Nom, adresse, société…"
           class="w-full border border-white/20 bg-noir-clair px-3 py-2 focus:border-corail">
    <button type="submit" class="border border-white/20 px-4 text-sm hover:border-corail hover:text-corail">Chercher</button>
</form>

<nav aria-label="Filtrer par rôle" class="mb-6 flex flex-wrap gap-2 text-sm">
    <?php foreach ($onglets as $valeur => [$libelle, $nombre]) : ?>
        <?php $actif = ($role?->value ?? '') === $valeur; ?>
        <a href="<?= h($adresse(['q' => $recherche, 'role' => $valeur])) ?>"
           <?= $actif ? 'aria-current="page"' : '' ?>
           class="border px-3 py-1.5 <?= $actif ? 'border-corail text-corail' : 'border-white/10 text-gris hover:text-blanc-casse' ?>">
            <?= h($libelle) ?> <span class="text-gris">(<?= h((string)$nombre) ?>)</span>
        </a>
    <?php endforeach; ?>
</nav>

<?php if (count($comptes) === 0) : ?>
    <p class="py-16 text-center text-gris">
        <?= $recherche !== ''
            ? h('Aucun compte ne correspond à « ' . $recherche . ' ».')
            : 'Aucun compte pour l\'instant.' ?>
    </p>
<?php else : ?>
    <table class="w-full text-sm">
        <caption class="sr-only">Comptes</caption>
        <thead class="border-b border-white/10 text-left text-gris">
            <tr>
                <th scope="col" class="py-2 pr-4">Nom</th>
                <th scope="col" class="py-2 pr-4">Adresse</th>
                <th scope="col" class="py-2 pr-4">Rôle</th>
                <th scope="col" class="py-2 pr-4">Dernière connexion</th>
                <th scope="col" class="py-2 pr-4">État</th>
                <th scope="col" class="py-2 text-right">Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($comptes as $compte) : ?>
                <tr class="border-b border-white/5">
                    <td class="py-2 pr-4">
                        <a class="lien-souligne text-blanc-casse"
                           href="<?= $this->Url->build(['action' => 'voir', $compte->id]) ?>">
                            <?= h($compte->nom_complet ?: '—') ?>
                        </a>
                        <?php if ($compte->societe) : ?>
                            <span class="block text-xs text-gris"><?= h($compte->societe) ?></span>
                        <?php endif; ?>
                    </td>
                    <td class="py-2 pr-4"><?= h($compte->email) ?></td>
                    <td class="py-2 pr-4">
                        <?php $couleurRole = $compte->role === Role::Admin ? 'text-corail' : 'text-gris'; ?>
                        <span class="<?= $couleurRole ?>"><?= h($compte->role->label()) ?></span>
                    </td>
                    <td class="py-2 pr-4 text-gris">
                        <?= $compte->derniere_connexion
                            ? h($compte->derniere_connexion->format('d/m/Y H:i'))
                            : 'Jamais' ?>
                    </td>
                    <td class="py-2 pr-4"><?= $compte->actif ? 'Actif' : '<span class="text-gris">Désactivé</span>' ?></td>
                    <td class="py-2 text-right">
                        <span class="flex justify-end gap-3">
                            <?php if ($compte->role === Role::Membre && $compte->actif) : ?>
                                <?= $this->Form->postLink('Lien de connexion', ['action' => 'creerLienConnexion', $compte->id], [
                                    'class' => 'text-gris hover:text-corail',
                                ] + ($compte->lien_connexion_expire?->isFuture() ? [
                                    'confirm' => 'Un lien est déjà valable : en créer un nouveau l\'annule. Continuer ?',
                                ] : [])) ?>
                            <?php endif; ?>
                            <a class="lien-souligne"
                               href="<?= $this->Url->build(['action' => 'voir', $compte->id]) ?>">Fiche</a>
                            <a class="lien-souligne"
                               href="<?= $this->Url->build(['action' => 'modifier', $compte->id]) ?>">Modifier</a>
                        </span>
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
