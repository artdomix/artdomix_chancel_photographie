<?php
/**
 * Où en est la séance, et réponse du modèle aux dates.
 *
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\Shooting $seance
 * @var bool $peutRepondre
 * @var string $bouton Classes des boutons de la page.
 */

use App\Model\Enum\EtapeSeance;

$rang = $seance->etape->rang();
$dates = $seance->shooting_dates;
?>
<ol class="mt-8 grid grid-cols-3 gap-2 text-xs sm:grid-cols-6" aria-label="Étapes de la séance">
    <?php foreach (EtapeSeance::parcours() as $position => $libelle) : ?>
        <li <?= $position === $rang ? 'aria-current="step"' : '' ?>
            class="border-t-2 pt-2 <?= $position <= $rang ? 'border-corail' : 'border-white/10 text-gris' ?>">
            <?= h($libelle) ?>
        </li>
    <?php endforeach; ?>
</ol>

<?php if ($peutRepondre && ($dates !== [] || $seance->date_shooting !== null)) : ?>
    <section class="mt-8 max-w-2xl border-l-2 border-corail bg-noir-carte p-5" aria-labelledby="titre-dates">
        <?php if ($dates !== []) : ?>
            <h2 id="titre-dates" class="mb-4 text-lg">Choisissez votre date</h2>
            <div class="flex flex-wrap gap-3">
                <?php foreach ($dates as $date) : ?>
                    <?= $this->Form->postButton($date->debut->format('d/m/Y à H:i'), ['action' => 'choisirDate', $seance->id, $date->id], ['class' => $bouton]) ?>
                <?php endforeach; ?>
            </div>
        <?php elseif ($seance->dates_declinees_le !== null) : ?>
            <h2 id="titre-dates" class="text-lg">Vous avez signalé ne pas être disponible</h2>
            <p class="mt-2 text-sm text-gris">Le photographe vous proposera une autre date.</p>
        <?php elseif ($seance->confirmee_le === null) : ?>
            <h2 id="titre-dates" class="mb-4 text-lg">Cette date vous convient ?</h2>
            <?= $this->Form->postButton('Je confirme ma présence', ['action' => 'confirmer', $seance->id], ['class' => $bouton]) ?>
        <?php else : ?>
            <h2 id="titre-dates" class="text-lg">Votre présence est confirmée</h2>
        <?php endif; ?>

        <?php if ($seance->dates_declinees_le === null) : ?>
            <details class="mt-4">
                <summary class="cursor-pointer text-sm text-gris hover:text-corail">
                    <?= $dates !== [] ? 'Aucune date ne me convient' : 'J\'ai un empêchement' ?>
                </summary>
                <?= $this->Form->create(null, ['url' => ['action' => 'decliner', $seance->id], 'class' => 'mt-3 space-y-3']) ?>
                    <?= $this->Form->control('message', [
                        'type' => 'textarea',
                        'rows' => 3,
                        'maxlength' => 500,
                        'label' => ['text' => 'Vos disponibilités (facultatif)', 'class' => 'mb-2 block text-sm text-gris'],
                        'class' => 'w-full border border-white/20 bg-noir-clair px-3 py-2 focus:border-corail',
                    ]) ?>
                    <?= $this->Form->button('Prévenir le photographe', ['class' => $bouton]) ?>
                <?= $this->Form->end() ?>
            </details>
        <?php endif; ?>
    </section>
<?php endif; ?>
