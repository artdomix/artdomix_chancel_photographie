<?php
/**
 * Création et modification d'un moodboard par un membre.
 *
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\Moodboard $moodboard
 * @var bool $peutAdministrer
 */

use App\Model\Enum\ThemeMoodboard;
use App\Model\Enum\TypeMoodboard;

$champ = 'w-full border border-white/20 bg-noir-clair px-3 py-2 focus:border-corail';
$label = ['class' => 'mb-2 block text-sm text-gris'];
$themes = [];

foreach (ThemeMoodboard::cases() as $theme) {
    $themes[$theme->value] = $theme->label();
}

$retour = $moodboard->isNew()
    ? ['controller' => 'Tableau', 'action' => 'index']
    : ['action' => 'voir', $moodboard->id];
?>
<h1 class="mb-8 text-2xl"><?= $moodboard->isNew() ? 'Nouveau moodboard' : 'Modifier le moodboard' ?></h1>

<?= $this->Form->create($moodboard, ['class' => 'max-w-2xl space-y-5']) ?>
    <?= $this->Form->control('titre', ['label' => $label, 'class' => $champ]) ?>
    <?= $this->Form->control('description', [
        'type' => 'textarea',
        'rows' => 3,
        'label' => ['text' => 'Description (facultatif)'] + $label,
        'class' => $champ,
    ]) ?>
    <?= $this->element('champ_videos_moodboard') ?>
    <?= $this->element('champ_posts_moodboard') ?>
    <?php if ($peutAdministrer) : ?>
        <?= $this->element('choix_decrits', [
            'champ' => 'type',
            'legende' => 'Type de moodboard',
            'cas' => TypeMoodboard::cases(),
        ]) ?>
    <?php endif; ?>
    <?= $this->Form->control('theme', [
        'type' => 'select',
        'options' => $themes,
        'label' => ['text' => 'Présentation des photos'] + $label,
        'class' => $champ,
    ]) ?>

    <div class="flex items-center gap-6 pt-2">
        <?= $this->Form->button($moodboard->isNew() ? 'Créer' : 'Enregistrer', [
            'class' => 'bg-corail px-6 py-2 font-display text-sm uppercase tracking-titre text-noir hover:bg-corail-sombre',
        ]) ?>
        <a class="text-sm text-gris hover:text-corail" href="<?= $this->Url->build($retour) ?>">Annuler</a>
    </div>
<?= $this->Form->end() ?>
