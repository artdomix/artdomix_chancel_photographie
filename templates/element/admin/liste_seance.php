<?php
/**
 * Où en est le modèle dans la préparation de la séance.
 *
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\Shooting $entite
 */

echo $this->element('admin/planification_seance', ['entite' => $entite]);

if ($entite->modele_id !== null) : ?>
    <p class="mb-8 text-sm">
        <a class="lien-souligne text-corail" href="<?= $this->Url->build(['controller' => 'Diffusions', 'action' => 'voir', $entite->id]) ?>">Accords de diffusion de cette séance</a>
    </p>
<?php endif;

if (empty($entite->shooting_taches)) {
    return;
}

$faites = count(array_filter($entite->shooting_taches, fn($tache): bool => $tache->faite));
?>
<section class="mb-10 max-w-xl border border-white/10 bg-noir-carte p-5">
    <h2 class="mb-3 text-sm text-gris">
        <?= h(sprintf('Préparation du modèle : %d sur %d', $faites, count($entite->shooting_taches))) ?>
    </h2>
    <ul class="space-y-1 text-sm">
        <?php foreach ($entite->shooting_taches as $tache) : ?>
            <li class="<?= $tache->faite ? 'text-gris' : '' ?>">
                <span aria-hidden="true"><?= $tache->faite ? '☑' : '☐' ?></span>
                <span class="sr-only"><?= $tache->faite ? 'Fait :' : 'À faire :' ?></span>
                <?= h($tache->libelle) ?>
            </li>
        <?php endforeach; ?>
    </ul>
</section>
