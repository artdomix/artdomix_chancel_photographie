<?php
/**
 * Choix de la photo citée dans un commentaire de moodboard.
 *
 * Passe par `FormHelper::radio()`, pour que le champ soit connu du jeton de
 * FormProtection. Replié au départ : la plupart des commentaires n'en citent pas.
 *
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\Moodboard $moodboard
 */

if ($moodboard->photos === []) {
    return;
}

$options = [['value' => '', 'text' => '<span class="flex h-20 w-20 items-center justify-center text-sm">Aucune</span>']];

foreach ($moodboard->photos as $rang => $photo) {
    $options[] = [
        'value' => $photo->id,
        'text' => sprintf(
            '<img src="%s" alt="%s" width="80" height="80" loading="lazy" class="h-20 w-20 object-cover">',
            h($this->Photo->url($photo, 'thumb', 'jpeg')),
            h(($photo->titre ?: 'Photo') . ' (' . ($rang + 1) . ')'),
        ),
    ];
}
?>
<details data-citation>
    <summary class="cursor-pointer text-sm">Citer une photo du moodboard</summary>
    <fieldset class="mt-3">
        <legend class="sr-only">Photo citée</legend>
        <div class="flex max-h-64 flex-wrap gap-2 overflow-y-auto p-1">
            <?= $this->Form->radio('photo_id', $options, [
                'escape' => false,
                'hiddenField' => false,
                'value' => '',
                'class' => 'sr-only',
                'label' => [
                    'class' => 'cursor-pointer outline outline-1 outline-current/20 '
                        . 'has-[:checked]:outline-4 has-[:checked]:outline-[#e85356] '
                        . 'has-[:focus-visible]:outline-4',
                ],
            ]) ?>
        </div>
    </fieldset>
</details>
