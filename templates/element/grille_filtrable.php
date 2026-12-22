<?php
/**
 * Barre de filtres et grille d'un album, remplacées ensemble par htmx.
 *
 * Chaque bouton est un vrai lien (`?filtre=…`) : sans JS, il recharge la page
 * filtrée ; avec htmx, il ne remplace que ce bloc et met l'adresse à jour,
 * pour qu'un filtre se partage et survive au retour arrière.
 *
 * @var \App\View\AppView $this
 * @var list<array{cle: string, libelle: string, nombre: int, famille: string}> $options
 * @var string $filtre Filtre actif, vide pour tout.
 * @var iterable $photos
 * @var bool $paginer
 * @var string $serie
 * @var string $presentation
 * @var int $colonnes
 * @var string $survol
 * @var string $apparition
 */

$chemin = $this->getRequest()->getPath();
$boutons = array_merge([['cle' => '', 'libelle' => 'Toutes', 'nombre' => null, 'famille' => '']], $options);
$familles = ['serie' => 'Séries', 'tag' => 'Thèmes'];
$derniere = '';
?>
<div id="grille-filtrable">
    <?php if ($options !== []) : ?>
        <nav aria-label="Filtrer les photos" class="mb-10 flex flex-wrap items-center gap-2 md:mb-14">
            <?php foreach ($boutons as $bouton) : ?>
                <?php if ($bouton['famille'] !== '' && $bouton['famille'] !== $derniere) : ?>
                    <?php $derniere = $bouton['famille']; ?>
                    <span class="ml-3 mr-1 text-xs font-semibold uppercase tracking-[0.14em] text-encre-douce"><?= h($familles[$bouton['famille']]) ?></span>
                <?php endif; ?>
                <?php
                $actif = $bouton['cle'] === $filtre;
                $url = $chemin . ($bouton['cle'] !== '' ? '?filtre=' . rawurlencode($bouton['cle']) : '');
                ?>
                <a href="<?= h($url) ?>"
                   hx-get="<?= h($url) ?>" hx-target="#grille-filtrable" hx-swap="outerHTML" hx-push-url="true"
                   <?= $actif ? 'aria-current="true"' : '' ?>
                   class="puce gap-2">
                    <?= h($bouton['libelle']) ?>
                    <?php if ($bouton['nombre'] !== null) : ?>
                        <span class="opacity-60"><?= (int)$bouton['nombre'] ?></span>
                    <?php endif; ?>
                </a>
            <?php endforeach; ?>
        </nav>
    <?php endif; ?>

    <?= $this->element('grille_photos', compact(
        'photos',
        'paginer',
        'serie',
        'presentation',
        'colonnes',
        'survol',
        'apparition',
    )) ?>
</div>
