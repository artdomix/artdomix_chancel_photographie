<?php
/**
 * Étape de la séance, réponse du modèle, et dates à lui proposer.
 *
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\Shooting $entite
 */

use App\Service\Seance\Planification;

$champ = 'w-full border border-white/20 bg-noir-clair px-3 py-2 focus:border-corail';
$modifiable = $entite->modele_id !== null && ($entite->date_shooting === null || $entite->estAVenir());
$dates = $entite->shooting_dates ?? [];
?>
<section class="mb-8 max-w-xl border border-white/10 bg-noir-carte p-5 text-sm">
    <h2 class="text-base">Étape : <span class="text-corail"><?= h($entite->etape->label()) ?></span></h2>

    <?php if ($entite->dates_declinees_le !== null) : ?>
        <p class="mt-3 border-l-2 border-corail pl-3">
            Le modèle n'est pas disponible (réponse du <?= h($entite->dates_declinees_le->format('d/m/Y')) ?>).
            <?php if ($entite->reponse_modele) : ?>
                <br><?= nl2br(h($entite->reponse_modele)) ?>
            <?php endif; ?>
        </p>
    <?php endif; ?>

    <?php if ($dates !== []) : ?>
        <p class="mt-3 text-gris">En attente de son choix :</p>
        <ul class="mt-1 list-disc pl-5">
            <?php foreach ($dates as $date) : ?>
                <li><?= h($date->debut->format('d/m/Y à H:i')) ?></li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>

    <?php if ($modifiable) : ?>
        <details class="mt-4">
            <summary class="cursor-pointer text-gris hover:text-corail">
                <?= $dates === [] ? 'Proposer des dates au modèle' : 'Proposer d\'autres dates' ?>
            </summary>
            <?= $this->Form->create(null, ['url' => ['action' => 'proposerDates', $entite->id], 'class' => 'mt-4 space-y-3']) ?>
                <?php for ($rang = 0; $rang < Planification::MAX_DATES; $rang++) : ?>
                    <?= $this->Form->control('dates.' . $rang, [
                        'type' => 'datetime-local',
                        'label' => ['text' => 'Date ' . ($rang + 1) . ($rang > 0 ? ' (facultatif)' : ''), 'class' => 'mb-1 block text-gris'],
                        'class' => $champ,
                    ]) ?>
                <?php endfor; ?>
                <p class="text-xs text-gris">
                    Le modèle est prévenu. Les dates proposées avant, et sa réponse, sont remplacées.
                </p>
                <?= $this->Form->button('Envoyer ces dates', ['class' => 'border border-corail px-5 py-2 text-corail hover:bg-corail hover:text-noir']) ?>
            <?= $this->Form->end() ?>
        </details>
    <?php endif; ?>
</section>
