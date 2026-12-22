<?php
/**
 * Choix exclusif présenté en cartes : le libellé de chaque option et, dessous,
 * sa description. Pour les réglages dont le nom seul ne dit pas l'effet, comme
 * les thèmes d'animation ou les mises en page.
 *
 * Passe par `FormHelper::radio()` : le champ est ainsi déclaré au jeton de
 * FormProtection, ce que des `<input>` écrits à la main ne feraient pas.
 *
 * @var \App\View\AppView $this
 * @var string $champ Nom du champ.
 * @var string $legende Intitulé du groupe.
 * @var array<\BackedEnum> $cas Options : des enums qui exposent `label()` et `description()`.
 * @var string|null $aide Phrase affichée sous l'intitulé.
 * @var string|null $valeur Option cochée, pour un formulaire sans entité.
 */

$options = [];

foreach ($cas as $option) {
    $options[] = [
        'value' => $option->value,
        'text' => sprintf(
            '<span class="block text-sm text-blanc-casse">%s</span>'
            . '<span class="mt-1 block text-xs text-gris">%s</span>',
            h($option->label()),
            h($option->description()),
        ),
        'class' => 'mt-1 shrink-0 accent-corail',
    ];
}
?>
<fieldset>
    <legend class="mb-2 block text-sm text-gris"><?= h($legende) ?></legend>
    <?php if (!empty($aide)) : ?>
        <p class="-mt-1 mb-3 text-xs text-gris"><?= h($aide) ?></p>
    <?php endif; ?>
    <div class="grid gap-2 sm:grid-cols-2">
        <?= $this->Form->radio($champ, $options, [
            'escape' => false,
            'hiddenField' => false,
        ] + (isset($valeur) ? ['value' => $valeur] : []) + [
            'label' => [
                'class' => 'flex cursor-pointer gap-3 border border-white/20 p-3 '
                    . 'hover:border-white/40 has-[:checked]:border-corail',
            ],
        ]) ?>
    </div>
    <?= $this->Form->error($champ) ?>
</fieldset>
