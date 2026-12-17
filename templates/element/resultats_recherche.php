<?php
/**
 * Fragment des résultats de recherche, rafraîchi par htmx à chaque frappe.
 *
 * @var \App\View\AppView $this
 * @var string $terme
 * @var iterable $photos
 * @var int|null $total Nombre de photos trouvées, toutes pages confondues.
 */

$total = $total ?? count($photos);
?>
<div id="resultats">
    <?php if ($terme === '') : ?>
        <p class="rounded-[var(--radius-carte)] bg-fond-doux py-16 text-center text-encre-douce">
            Saisissez un mot-clé, un lieu, un boîtier…
        </p>
    <?php elseif (count($photos) === 0) : ?>
        <p class="rounded-[var(--radius-carte)] bg-fond-doux py-16 text-center text-encre-douce">
            Aucun résultat pour « <?= h($terme) ?> ».
        </p>
    <?php else : ?>
        <p class="mb-8 text-encre-douce" role="status">
            <?= h($total === 1 ? '1 résultat' : $total . ' résultats') ?>
            pour « <span class="text-encre"><?= h($terme) ?></span> »
        </p>
        <?= $this->element('grille_photos', ['photos' => $photos, 'paginer' => true]) ?>
    <?php endif; ?>
</div>
