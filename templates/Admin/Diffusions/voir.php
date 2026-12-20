<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\Shooting $seance
 * @var list<\App\Model\Entity\Autorisation> $autorisations
 * @var \App\Model\Entity\Autorisation|null $courante
 * @var list<\App\Model\Entity\Photo> $photos
 * @var array{site: array<int, \App\Model\Enum\EtatDiffusion>, reseaux: array<int, \App\Model\Enum\EtatDiffusion>} $etats
 * @var list<int> $aRetirer
 * @var array<string, int> $bilan
 */

use App\Model\Enum\EtapeGalerie;
use App\Model\Enum\EtatDiffusion;

$bouton = 'border border-corail px-5 py-2 text-sm text-corail hover:bg-corail hover:text-noir';
$couleurs = [
    EtatDiffusion::Accorde->value => 'text-emerald-400',
    EtatDiffusion::Manquant->value => 'text-gris',
    EtatDiffusion::Refuse->value => 'text-red-400',
];
// Le modèle ne voit que ce qui lui est livré : sans galerie, il ne peut pas
// répondre avant la mise en ligne.
$galerieLivree = array_filter($seance->galeries, fn($g): bool => $g->actif && $g->etape !== EtapeGalerie::Epreuves
    && $g->client_id !== null && $g->client_id === $seance->modele->user_id) !== [];
?>
<a class="lien-souligne text-sm text-gris" href="<?= $this->Url->build(['action' => 'index']) ?>">← Accords de diffusion</a>
<h1 class="mt-2 text-2xl"><?= h($seance->titre) ?></h1>
<p class="mt-2 text-sm text-gris">
    <?= h($seance->modele->nom) ?> —
    <a class="lien-souligne" href="<?= $this->Url->build(['controller' => 'Shootings', 'action' => 'modifier', $seance->id]) ?>">Ouvrir la séance</a>
</p>

<?php if ($seance->modele->user === null) : ?>
    <p class="mt-6 max-w-2xl border border-corail p-4 text-sm">
        Cette fiche modèle n'est pas reliée à un compte membre : la personne ne peut ni signer ni choisir ses photos en ligne.
    </p>
<?php else : ?>
    <?php if (!$galerieLivree) : ?>
        <p class="mt-6 max-w-2xl border border-white/20 p-4 text-sm text-gris">
            Aucune galerie en ligne (hors épreuves) n'est reliée à cette séance et adressée à ce modèle. Il ne peut se
            prononcer que sur les photos déjà publiques.
            <a class="lien-souligne" href="<?= $this->Url->build(['controller' => 'Galeries', 'action' => 'index']) ?>">Relier une galerie</a>
        </p>
    <?php endif; ?>
    <div class="mt-6">
        <?= $this->Form->postButton('Demander son accord au modèle', ['action' => 'demander', $seance->id], ['class' => $bouton]) ?>
    </div>
<?php endif; ?>

<?php if ($aRetirer !== []) : ?>
    <div class="mt-8 max-w-2xl border border-red-400 p-4 text-sm">
        <p class="mb-4 text-red-300"><?= h(sprintf('%d photo(s) refusée(s) encore visible(s) sur le site.', count($aRetirer))) ?></p>
        <?= $this->Form->postButton('Les retirer du site', ['action' => 'retirerRefusees', $seance->id], [
            'class' => $bouton,
            'confirm' => 'Ces photos seront mises hors ligne partout sur le site. Elles restent dans la photothèque. Continuer ?',
        ]) ?>
    </div>
<?php endif; ?>

<section class="mt-10 max-w-3xl">
    <h2 class="mb-4 text-lg">Autorisation</h2>
    <?php if ($autorisations === []) : ?>
        <p class="text-sm text-gris">Rien n'est signé pour cette séance.</p>
    <?php endif; ?>
    <?php if ($courante !== null) : ?>
        <p class="mb-4 text-sm">
            <?= h($courante->libelleEtat()) ?>.
            Nom à afficher : <?= h($courante->nom_affiche ?: 'aucun, ne pas nommer la personne') ?>.
        </p>
    <?php endif; ?>
    <?php foreach ($autorisations as $autorisation) : ?>
        <?= $this->element('admin/autorisation_signee', compact('autorisation')) ?>
    <?php endforeach; ?>
</section>

<section class="mt-10">
    <h2 class="mb-2 text-lg">Photos</h2>
    <?php if ($photos === []) : ?>
        <p class="text-sm text-gris">Aucune photo : reliez une galerie ou un album à la séance.</p>
    <?php else : ?>
        <p class="mb-6 text-sm text-gris">
            <?= h(sprintf('Pour le site : %d accordée(s), %d en attente, %d refusée(s).', $bilan['accorde'], $bilan['manquant'], $bilan['refuse'])) ?>
        </p>
        <ul class="grid grid-cols-2 gap-4 md:grid-cols-4 lg:grid-cols-6">
            <?php foreach ($photos as $photo) : ?>
                <li class="text-xs">
                    <a class="block" href="<?= $this->Url->build(['controller' => 'Photos', 'action' => 'modifier', $photo->id]) ?>">
                        <img src="<?= h($this->Photo->url($photo, 'thumb', 'jpeg')) ?>"
                             alt="<?= h($photo->titre ?: 'Photo ' . $photo->id) ?>" width="320" height="213" loading="lazy" class="w-full object-cover">
                    </a>
                    <?php foreach (['site' => 'Site', 'reseaux' => 'Réseaux'] as $usage => $libelle) : ?>
                        <?php $etat = $etats[$usage][$photo->id]; ?>
                        <span class="mt-1 block <?= $couleurs[$etat->value] ?>"><?= h($libelle . ' : ' . $etat->label()) ?></span>
                    <?php endforeach; ?>
                    <?php if (in_array($photo->id, $aRetirer, true)) : ?>
                        <span class="mt-1 block font-medium text-red-400">Encore en ligne</span>
                    <?php endif; ?>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</section>
