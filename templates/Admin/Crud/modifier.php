<?php
/**
 * Formulaire générique d'une section du back-office.
 *
 * Les champs viennent de `CrudController::champs()`. Le type n'est presque
 * jamais déclaré : le FormHelper le déduit du schéma de la table, ce qui évite
 * de tenir à jour une seconde description des colonnes à côté des migrations.
 *
 * @var \App\View\AppView $this
 * @var \Cake\Datasource\EntityInterface $entite
 * @var array<string, array<string, mixed>> $champs
 * @var string $sectionTitre
 * @var string $sectionSingulier
 * @var string|null $encart
 */

$champ = 'w-full border border-white/20 bg-noir-clair px-3 py-2 focus:border-corail';
$label = ['class' => 'mb-2 block text-sm text-gris'];

// L'éditeur de texte (Summernote et jQuery) n'est chargé que si un champ le
// demande : les autres formulaires n'ont pas à porter ses 300 Ko.
$editeur = array_filter($champs, fn(array $options): bool => !empty($options['editeur'])) !== [];

if ($editeur) {
    $this->append('script', $this->Assets->editeur());
}
?>
<div class="mb-8">
    <a class="lien-souligne text-sm text-gris"
       href="<?= $this->Url->build(['action' => 'index']) ?>">← <?= h($sectionTitre) ?></a>
    <h1 class="mt-2 text-2xl">
        <?= $entite->isNew()
            ? h('Nouveau : ' . $sectionSingulier)
            : h('Modifier : ' . $sectionSingulier) ?>
    </h1>
</div>

<?php if ($encart !== null) : ?>
    <?= $this->element($encart, ['entite' => $entite]) ?>
<?php endif; ?>

<?= $this->Form->create($entite, ['class' => ($editeur ? 'max-w-4xl' : 'max-w-xl') . ' space-y-5']) ?>
    <?php foreach ($champs as $nom => $options) : ?>
        <?php
        // Une case à cocher ne prend ni la bordure ni la largeur d'un champ
        // texte : lui appliquer le style commun la rendrait démesurée. Le type a
        // été résolu par le contrôleur, qui a le schéma sous la main.
        $defauts = ($options['type'] ?? null) === 'checkbox'
            ? ['label' => ['class' => 'text-sm text-gris']]
            : ['label' => $label, 'class' => $champ];

        // Liste à cocher : dans un cadre défilant, pour que quelques dizaines de
        // choix ne repoussent pas la suite du formulaire hors de l'écran.
        if (($options['multiple'] ?? null) === 'checkbox') {
            $defauts = ['label' => $label, 'templates' => [
                'checkboxWrapper' => '<div class="text-sm">{{label}}</div>',
                'multicheckboxWrapper' => '<fieldset class="max-h-72 space-y-1 overflow-y-auto border '
                    . 'border-white/20 bg-noir-clair p-3">{{content}}</fieldset>',
            ]];
        }

        // Les options déclarées par le contrôleur priment sur les valeurs par
        // défaut, y compris pour le libellé.
        $options += $defauts;

        if (isset($options['label']) && is_string($options['label'])) {
            $options['label'] = ['text' => $options['label']] + $defauts['label'];
        }

        $aide = $options['aide'] ?? null;
        $selecteurPhoto = !empty($options['selecteurPhoto']);
        $photoActuelle = $options['photoActuelle'] ?? null;

        if (!empty($options['editeur'])) {
            // Repéré par `chancel-admin.js`, qui y installe Summernote ; la
            // valeur est l'adresse de la photothèque, pour le bouton « Photo ».
            // Sans le script, c'est un champ de saisie ordinaire, HTML compris.
            $options['data-editeur'] = $this->Url->build([
                'prefix' => 'Admin',
                'controller' => 'Photos',
                'action' => 'choisir',
            ]);
        }

        unset($options['aide'], $options['editeur'], $options['selecteurPhoto'], $options['photoActuelle']);
        ?>
        <div>
            <?php if ($selecteurPhoto) : ?>
                <?= $this->element('admin/selecteur_photo', [
                    'nom' => $nom,
                    'options' => $options,
                    'photo' => $photoActuelle,
                ]) ?>
            <?php else : ?>
                <?= $this->Form->control($nom, $options) ?>
            <?php endif; ?>
            <?php if ($aide !== null) : ?>
                <p class="mt-1 text-xs text-gris"><?= h($aide) ?></p>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>

    <div class="flex items-center gap-6 pt-2">
        <?= $this->Form->button('Enregistrer', [
            'class' => 'bg-corail px-6 py-2 font-display text-sm uppercase tracking-titre text-noir hover:bg-corail-sombre',
        ]) ?>
        <a class="text-sm text-gris hover:text-corail"
           href="<?= $this->Url->build(['action' => 'index']) ?>">Annuler</a>
    </div>
<?= $this->Form->end() ?>

<?php if (!$entite->isNew()) : ?>
    <div class="mt-10 border-t border-white/10 pt-6">
        <?= $this->Form->postLink('Supprimer définitivement', ['action' => 'supprimer', $entite->id], [
            'class' => 'text-sm text-gris hover:text-red-400',
            'confirm' => 'Cet élément sera définitivement supprimé. Continuer ?',
        ]) ?>
    </div>
<?php endif; ?>
