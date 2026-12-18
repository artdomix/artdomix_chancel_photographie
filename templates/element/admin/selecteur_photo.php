<?php
/**
 * Champ « photo » (illustration, vignette…) choisi dans la photothèque, par une
 * fenêtre qui permet de voir les photos et de les chercher.
 *
 * La liste déroulante reste dans le formulaire : c'est elle qui porte la valeur
 * envoyée, et elle suffit si le JavaScript manque. Le script la masque et la
 * pilote : choisir une photo dans la fenêtre l'y ajoute si besoin, puis la
 * sélectionne. FormProtection ne verrouille que les noms des champs d'une liste,
 * pas leurs valeurs : changer la sélection ne casse pas le jeton.
 *
 * @var \App\View\AppView $this
 * @var string $nom Nom du champ.
 * @var array<string, mixed> $options Options du champ, pour le FormHelper.
 * @var \App\Model\Entity\Photo|null $photo Photo actuellement choisie.
 */

use App\Model\Entity\Photo;

$etiquette = $options['label'] ?? $nom;
$libelle = is_array($etiquette) ? (string)($etiquette['text'] ?? $nom) : (string)$etiquette;
$options['label'] = false;
$options['id'] = $options['id'] ?? 'champ-' . str_replace('_', '-', $nom);

$choisie = $photo instanceof Photo;
$vignette = $choisie ? $this->Photo->url($photo, 'thumb') : '';
$titre = $choisie ? (string)$photo->titre : '';
$masque = $choisie ? '' : ' hidden';

// Sans option vide, la photo est obligatoire (un tirage, par exemple) : pas de
// bouton « Retirer », qui viderait une liste où le vide n'est pas une valeur.
$facultative = ($options['empty'] ?? false) !== false;
?>
<div data-selecteur-photo
     data-url="<?= $this->Url->build(['prefix' => 'Admin', 'controller' => 'Photos', 'action' => 'choisir']) ?>">
    <label for="<?= h($options['id']) ?>" class="mb-2 block text-sm text-gris"><?= h($libelle) ?></label>

    <div data-selecteur-apercu
         class="mb-3 flex items-center gap-4 border border-white/10 bg-noir-clair p-3<?= $masque ?>">
        <img data-selecteur-image alt="" src="<?= h($vignette) ?>" class="h-20 w-28 shrink-0 object-cover">
        <div class="min-w-0">
            <p data-selecteur-titre class="truncate text-blanc-casse"><?= h($titre) ?></p>
            <p class="mt-1 text-xs text-gris">Photo de la photothèque</p>
        </div>
    </div>

    <div data-selecteur-boutons class="hidden flex-wrap items-center gap-4">
        <button type="button" data-selecteur-choisir
                class="border border-corail px-4 py-2 text-sm text-corail hover:bg-corail hover:text-noir">
            <?= $choisie ? 'Changer de photo…' : 'Choisir dans la photothèque…' ?>
        </button>
        <?php if ($facultative) : ?>
            <button type="button" data-selecteur-retirer
                    class="text-sm text-gris hover:text-corail<?= $masque ?>">
                Retirer
            </button>
        <?php endif; ?>
    </div>

    <div data-selecteur-liste>
        <?= $this->Form->control($nom, $options) ?>
    </div>
</div>
