<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\Moodboard $moodboard
 * @var array<\App\Model\Enum\TypeMoodboard> $types
 * @var array<\App\Model\Enum\ThemeMoodboard> $themes
 * @var array<string, string> $visibilites
 * @var array $membres
 * @var array<int, string> $categories
 */

$champ = 'w-full border border-white/20 bg-noir-clair px-3 py-2 focus:border-corail';
$label = ['class' => 'mb-2 block text-sm text-gris'];
?>
<h1 class="mb-8 text-2xl"><?= $moodboard->isNew() ? 'Nouveau moodboard' : 'Modifier le moodboard' ?></h1>

<?= $this->Form->create($moodboard, ['class' => 'max-w-xl space-y-5']) ?>
    <?= $this->Form->control('titre', ['label' => $label, 'class' => $champ]) ?>
    <?= $this->Form->control('description', ['type' => 'textarea', 'rows' => 3, 'label' => $label, 'class' => $champ]) ?>
    <?= $this->element('champ_videos_moodboard') ?>
    <?= $this->element('champ_posts_moodboard') ?>
    <?= $this->element('choix_decrits', [
        'champ' => 'type',
        'legende' => 'Type de moodboard',
        'cas' => $types,
    ]) ?>
    <?= $this->element('choix_decrits', [
        'champ' => 'theme',
        'legende' => "Thème d'animation",
        'cas' => $themes,
    ]) ?>
    <?php if ($categories !== []) : ?>
        <?= $this->Form->control('categories._ids', [
            'type' => 'select',
            'multiple' => 'checkbox',
            'options' => $categories,
            'label' => ['text' => 'Catégories'] + $label,
            'templates' => [
                'checkboxWrapper' => '<div class="inline-flex items-center gap-2 text-sm">{{label}}</div>',
                'multicheckboxWrapper' => '<fieldset class="flex flex-wrap gap-x-5 gap-y-2">{{content}}</fieldset>',
            ],
        ]) ?>
    <?php endif; ?>
    <?= $this->Form->control('visibilite', [
        'type' => 'select',
        'options' => $visibilites,
        'label' => $label,
        'class' => $champ,
    ]) ?>
    <?= $this->Form->control('destinataire_id', ['type' => 'select', 'options' => $membres, 'empty' => '— Aucun —', 'label' => ['text' => 'Membre destinataire'] + $label, 'class' => $champ]) ?>
    <?php if ($membres !== []) : ?>
        <div>
            <?= $this->Form->control('membres._ids', [
                'type' => 'select',
                'multiple' => 'checkbox',
                'options' => $membres,
                'label' => ['text' => 'Membres assignés'] + $label,
                'templates' => [
                    'checkboxWrapper' => '<div class="inline-flex items-center gap-2 text-sm">{{label}}</div>',
                    'multicheckboxWrapper' => '<fieldset class="flex flex-wrap gap-x-5 gap-y-2">{{content}}</fieldset>',
                ],
            ]) ?>
            <p class="mt-1 text-xs text-gris">
                Ils modifient un moodboard de préparation ; ils consultent et commentent les autres.
            </p>
        </div>
    <?php endif; ?>

    <div>
        <?= $this->Form->control('password', [
            'type' => 'password',
            'value' => '',
            'label' => ['text' => 'Mot de passe'] + $label,
            'class' => $champ,
        ]) ?>
        <p class="mt-1 text-xs text-gris">
            <?= $moodboard->estProtege()
                ? 'Un mot de passe est déjà défini. Laissez vide pour le conserver.'
                : 'Laissez vide pour ne pas protéger ce moodboard.' ?>
        </p>
    </div>

    <?= $this->Form->control('expires_at', ['type' => 'datetime-local', 'empty' => true, 'label' => ['text' => 'Expire le (facultatif)'] + $label, 'class' => $champ]) ?>
    <?= $this->Form->control('commentaires_actifs', ['label' => ['text' => 'Autoriser les retours', 'class' => 'text-sm text-gris']]) ?>

    <?= $this->Form->button('Enregistrer', ['class' => 'bg-corail px-6 py-2 font-display text-sm uppercase tracking-titre text-noir hover:bg-corail-sombre']) ?>
<?= $this->Form->end() ?>


<?php if (!$moodboard->isNew()) : ?>
    <p class="mt-8">
        <a class="inline-block border border-corail px-5 py-2 font-display text-sm uppercase tracking-titre text-corail hover:bg-corail hover:text-noir"
           href="<?= $this->Url->build([
               'prefix' => 'Admin',
               'controller' => 'SelectionPhotos',
               'action' => 'index',
               'moodboard',
               $moodboard->id,
           ]) ?>">
            Choisir les photos
        </a>
    </p>
<?php endif; ?>

<?php if (!$moodboard->isNew()) : ?>
    <p class="mt-8 text-sm text-gris">
        Lien de partage :
        <code class="select-all break-all text-blanc-casse">
            <?= h($this->Url->build('/m/' . $moodboard->share_token, ['fullBase' => true])) ?>
        </code>
    </p>
<?php endif; ?>
