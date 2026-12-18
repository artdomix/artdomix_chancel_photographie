<?php
/**
 * Photothèque affichée dans la fenêtre de choix d'une photo.
 *
 * Chaque vignette porte dans ses attributs `data-` ce dont le formulaire a
 * besoin : l'identifiant pour un champ photo, l'adresse et les dimensions de la
 * déclinaison « content » pour une photo insérée dans un texte. Le choix se fait
 * côté navigateur (`chancel-admin.js`), sans autre requête.
 *
 * La suite de la grille se charge quand son bloc devient visible : `intersect`
 * plutôt que `revealed`, qui ne suit que le défilement de la page et non celui
 * de la grille, dans la fenêtre.
 *
 * @var \App\View\AppView $this
 * @var iterable<\App\Model\Entity\Photo> $photos
 * @var string $recherche
 * @var bool $suite Vrai pour la page suivante : seulement les vignettes.
 */

use App\Service\Image\VarianteImage;

$largeurTexte = VarianteImage::toutes()['content']->largeurMax;
$adresse = fn(array $requete): string => $this->Url->build([
    'prefix' => 'Admin',
    'controller' => 'Photos',
    'action' => 'choisir',
    '?' => $requete,
], ['escape' => false]);
$total = (int)$this->Paginator->param('count');
?>
<?php if (!$suite) : ?>
<div data-choix-photos class="flex min-h-0 flex-1 flex-col">
    <?php // Seuls les résultats sont remplacés : le champ garde son curseur pendant la frappe. ?>
    <form role="search" class="mb-3"
          hx-get="<?= h($adresse([])) ?>"
          hx-target="next [data-choix-photos-resultats]"
          hx-select="[data-choix-photos-resultats]"
          hx-swap="outerHTML"
          hx-trigger="input changed delay:300ms from:find input, submit">
        <label class="sr-only" for="choix-photos-recherche">Rechercher une photo</label>
        <input id="choix-photos-recherche" type="search" name="q" value="<?= h($recherche) ?>" autocomplete="off"
               placeholder="Rechercher par titre ou description…"
               class="w-full border border-white/20 bg-noir px-3 py-2 focus:border-corail">
    </form>
    <div data-choix-photos-resultats class="flex min-h-0 flex-1 flex-col">
    <p class="mb-3 text-xs text-gris" role="status">
        <?= h($total === 1 ? '1 photo' : $total . ' photos') ?>
        <?= $recherche !== '' ? h(' pour « ' . $recherche . ' »') : '' ?>
    </p>

    <?php if ($total === 0) : ?>
        <p class="py-12 text-center text-gris">Aucune photo ne correspond.</p>
    <?php endif; ?>

    <ul class="grid min-h-0 flex-1 auto-rows-min grid-cols-3 gap-3 overflow-y-auto pr-1 sm:grid-cols-4 lg:grid-cols-6">
<?php endif; ?>
        <?php foreach ($photos as $photo) : ?>
            <?php
            $titre = (string)($photo->titre ?? '');
            $ratio = $this->Photo->ratio($photo);
            ?>
            <li class="relative">
                <button type="button" data-choix-photo
                        data-id="<?= h((string)$photo->id) ?>"
                        data-titre="<?= h($titre) ?>"
                        data-alt="<?= h((string)($photo->alt ?: $titre)) ?>"
                        data-vignette="<?= h($this->Photo->url($photo, 'thumb')) ?>"
                        data-image="<?= h($this->Photo->url($photo, 'content')) ?>"
                        data-largeur="<?= h((string)$largeurTexte) ?>"
                        data-hauteur="<?= h((string)(int)round($largeurTexte / $ratio)) ?>"
                        class="group block w-full text-left">
                    <span class="relative block">
                        <img src="<?= h($this->Photo->url($photo, 'thumb')) ?>" alt="" loading="lazy"
                             class="aspect-square w-full object-cover transition-opacity group-hover:opacity-75">
                        <?php if (!$photo->actif) : ?>
                            <span class="absolute right-1 top-1 bg-noir/80 px-1.5 py-0.5 text-[0.65rem] text-gris">hors ligne</span>
                        <?php endif; ?>
                    </span>
                    <span class="mt-1 block truncate text-xs text-gris group-hover:text-corail"><?= h($titre) ?></span>
                </button>
                <?= $this->element('admin/loupe', ['photo' => $photo]) ?>
            </li>
        <?php endforeach; ?>

        <?php if ($this->Paginator->hasNext()) : ?>
            <li class="col-span-full py-4 text-center text-xs text-gris"
                hx-get="<?= h($adresse([
                    'q' => $recherche,
                    'page' => $this->Paginator->current() + 1,
                    'suite' => 1,
                ])) ?>"
                hx-trigger="intersect once"
                hx-swap="outerHTML">
                Chargement…
            </li>
        <?php endif; ?>
<?php if (!$suite) : ?>
    </ul>
    </div>
</div>
<?php endif; ?>
