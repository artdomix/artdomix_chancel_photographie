<?php

use App\Model\Enum\ApparitionPhoto;
use App\Model\Enum\EnteteAlbum;
use App\Model\Enum\PresentationAlbum;
use App\Model\Enum\PresentationSeries;
use App\Model\Enum\SurvolPhoto;
use App\Model\Enum\VisibiliteAlbum;

/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\Album $album
 * @var array $parents
 * @var array<int, \App\Model\Enum\EtatDiffusion> $etatsDiffusion
 * @var bool $aEnfants L'album a-t-il des albums enfants ?
 */

$champ = 'w-full border border-white/20 bg-noir-clair px-3 py-2 focus:border-corail';
?>
<div class="mb-8 flex max-w-xl items-start justify-between gap-6">
    <h1 class="text-2xl">
        <?= $album->isNew() ? 'Nouvel album' : 'Modifier « ' . h($album->nom) . ' »' ?>
    </h1>
    <?php
    // L'état enregistré, pas la saisie : après un enregistrement refusé, la
    // page publique est encore l'ancienne.
    ?>
    <?php if ($album->isNew()) : ?>
        <?php // Rien à voir avant le premier enregistrement. ?>
    <?php elseif ($album->getOriginal('actif') && $album->getOriginal('visibilite') === VisibiliteAlbum::Public) : ?>
        <a class="lien-souligne shrink-0 text-sm" target="_blank" rel="noopener"
           href="<?= $this->Url->build('/portfolio/' . $album->getOriginal('slug')) ?>">Voir l'album</a>
    <?php else : ?>
        <span class="shrink-0 text-sm text-gris">Pas visible sur le site</span>
    <?php endif; ?>
</div>

<?= $this->element('admin/alerte_diffusion', ['etats' => $etatsDiffusion, 'usage' => 'le site']) ?>

<?= $this->Form->create($album, ['class' => 'max-w-xl space-y-5']) ?>
    <?= $this->Form->control('nom', ['label' => ['class' => 'mb-2 block text-sm text-gris'], 'class' => $champ]) ?>
    <div>
        <?= $this->Form->control('chapeau', [
            'label' => ['text' => 'Chapô', 'class' => 'mb-2 block text-sm text-gris'],
            'maxlength' => 255,
            'class' => $champ,
        ]) ?>
        <p class="mt-1 text-xs text-gris">
            Une phrase, affichée sous le titre de la série et dans les aperçus de
            partage. C'est le texte que lira quelqu'un qui ne connaît pas la série.
        </p>
    </div>

    <div>
        <?= $this->Form->control('description', [
            'type' => 'textarea',
            'rows' => 6,
            'label' => ['text' => "Texte d'intention", 'class' => 'mb-2 block text-sm text-gris'],
            'class' => $champ,
        ]) ?>
        <p class="mt-1 text-xs text-gris">
            Le propos de la série, affiché en pleine largeur de lecture avant les photos.
        </p>
    </div>
    <?= $this->Form->control('parent_id', ['type' => 'select', 'options' => $parents, 'empty' => '— Racine —', 'label' => ['text' => 'Album parent', 'class' => 'mb-2 block text-sm text-gris'], 'class' => $champ]) ?>
    <?= $this->Form->control('visibilite', ['type' => 'select', 'options' => VisibiliteAlbum::options(), 'label' => ['class' => 'mb-2 block text-sm text-gris'], 'class' => $champ]) ?>
    <?= $this->Form->control('actif', ['label' => ['text' => 'En ligne', 'class' => 'text-sm text-gris']]) ?>

    <?php
    // Présentation de la page publique, à la manière des réglages de
    // portfolio d'Ohio. Les valeurs par défaut reproduisent l'ancienne page.
    ?>
    <div class="space-y-5 border-t border-white/10 pt-6">
        <h2 class="font-display text-sm uppercase tracking-titre text-blanc-casse">Présentation</h2>

        <?= $this->element('choix_decrits', [
            'champ' => 'entete',
            'legende' => 'Ouverture de la page',
            'aide' => 'Sans photo de couverture, la page s\'ouvre toujours en version sobre.',
            'cas' => EnteteAlbum::cases(),
        ]) ?>

        <?php if ($aEnfants) : ?>
            <?= $this->element('choix_decrits', [
                'champ' => 'presentation_series',
                'legende' => 'Liste des albums enfants',
                'aide' => 'Seuls les albums enfants publics et en ligne y paraissent.',
                'cas' => PresentationSeries::cases(),
            ]) ?>
        <?php endif; ?>

        <?= $this->element('choix_decrits', [
            'champ' => 'presentation',
            'legende' => 'Mise en page des photos',
            'cas' => PresentationAlbum::cases(),
        ]) ?>

        <div class="grid gap-5 sm:grid-cols-3">
            <?= $this->Form->control('colonnes', [
                'type' => 'select',
                'options' => [2 => '2', 3 => '3', 4 => '4', 5 => '5'],
                'label' => ['text' => 'Colonnes', 'class' => 'mb-2 block text-sm text-gris'],
                'class' => $champ,
            ]) ?>
            <?= $this->Form->control('survol', [
                'type' => 'select',
                'options' => SurvolPhoto::options(),
                'label' => ['text' => 'Effet au survol', 'class' => 'mb-2 block text-sm text-gris'],
                'class' => $champ,
            ]) ?>
            <?= $this->Form->control('apparition', [
                'type' => 'select',
                'options' => ApparitionPhoto::options(),
                'label' => ['text' => 'Apparition', 'class' => 'mb-2 block text-sm text-gris'],
                'class' => $champ,
            ]) ?>
        </div>
        <p class="-mt-2 text-xs text-gris">
            Colonnes, survol et apparition s'appliquent aux grilles ; la liste, le
            carrousel et les trois scènes ont leur propre mise en page. Sur mobile,
            les grilles gardent deux colonnes.
        </p>

        <?= $this->Form->control('filtres', [
            'type' => 'checkbox',
            'label' => [
                'text' => 'Filtres au-dessus de la grille : par série (albums enfants) et par tag',
                'class' => 'flex items-center gap-3 text-sm',
            ],
        ]) ?>
        <p class="-mt-2 text-xs text-gris">
            Un album qui a des séries montre alors, sous elles, la grille de toutes leurs
            photos, à trier d'un clic sans recharger la page. Sans effet sur les scènes.
        </p>
    </div>
    <?= $this->Form->button('Enregistrer', ['class' => 'bg-corail px-6 py-2 font-display text-sm uppercase tracking-titre text-noir hover:bg-corail-sombre']) ?>
<?= $this->Form->end() ?>

<?php
// Le rattachement et l'ordre des photos sont pris en charge par le module de
// sélection, commun aux albums, moodboards et galeries : les dupliquer ici
// ferait diverger deux écrans qui rendent le même service.
?>
<?php if (!$album->isNew()) : ?>
    <div class="mt-10 border-t border-white/10 pt-6">
        <p class="mb-4 text-sm text-gris">
            <?= h((string)count($album->photos)) ?> photo(s) dans cet album.
        </p>
        <a class="inline-block border border-corail px-5 py-2 font-display text-sm uppercase tracking-titre text-corail hover:bg-corail hover:text-noir"
           href="<?= $this->Url->build([
               'prefix' => 'Admin',
               'controller' => 'SelectionPhotos',
               'action' => 'index',
               'album',
               $album->id,
           ]) ?>">
            Choisir les photos
        </a>
    </div>
<?php endif; ?>
