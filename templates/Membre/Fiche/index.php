<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\Modele $modele
 * @var array<string, string> $valeurs
 */

$champ = 'w-full border border-white/20 bg-noir-clair px-3 py-2 focus:border-corail';
$label = ['class' => 'mb-2 block text-sm text-gris'];
$visible = $modele->page_publique && $modele->actif;
?>
<h1 class="mb-8 text-2xl">Ma fiche</h1>

<section class="mb-12 max-w-2xl border border-white/10 bg-noir-carte p-5" aria-labelledby="titre-page">
    <h2 id="titre-page" class="text-lg">Ma page sur le site</h2>
    <p class="mt-2 text-sm text-gris">
        Elle présente votre portrait, votre texte, vos liens, et les séances et
        photos déjà publiées. Elle n'existe qu'avec votre accord, que vous pouvez
        retirer à tout moment.
    </p>
    <p class="mt-4">
        <?php if ($visible) : ?>
            Votre page est en ligne :
            <a class="lien-souligne" href="<?= $this->Url->build('/modeles/' . $modele->slug) ?>">la voir</a>.
        <?php elseif ($modele->page_publique) : ?>
            Votre accord est enregistré. La page paraîtra quand le photographe la mettra en ligne.
        <?php else : ?>
            Vous n'avez pas de page publique.
        <?php endif; ?>
    </p>
    <div class="mt-4">
        <?= $this->Form->postButton($modele->page_publique ? 'Retirer mon accord' : 'Donner mon accord', ['action' => 'pagePublique'], [
            'class' => 'border border-corail px-5 py-2 font-display text-sm uppercase tracking-titre text-corail hover:bg-corail hover:text-noir',
        ]) ?>
    </div>
</section>

<section class="max-w-2xl" aria-labelledby="titre-infos">
    <h2 id="titre-infos" class="text-lg">Mes informations</h2>
    <p class="mb-6 mt-2 text-sm <?= $modele->aUneProposition() ? 'text-corail' : 'text-gris' ?>">
        <?= $modele->aUneProposition()
            ? h('Vos changements du ' . $modele->proposition_le->format('d/m/Y') . ' attendent la validation du photographe.')
            : 'Vos changements paraîtront sur le site une fois validés par le photographe.' ?>
    </p>

    <?= $this->Form->create(null, ['class' => 'space-y-5']) ?>
        <?= $this->Form->control('description', [
            'type' => 'textarea',
            'rows' => 6,
            'value' => $valeurs['description'],
            'label' => ['text' => 'Présentation'] + $label,
            'class' => $champ,
        ]) ?>
        <?= $this->Form->control('instagram', [
            'value' => $valeurs['instagram'],
            'maxlength' => 100,
            'label' => ['text' => 'Compte Instagram'] + $label,
            'class' => $champ,
        ]) ?>
        <?= $this->Form->control('site', [
            'type' => 'url',
            'value' => $valeurs['site'],
            'maxlength' => 255,
            'placeholder' => 'https://',
            'label' => ['text' => 'Site web'] + $label,
            'class' => $champ,
        ]) ?>
        <?= $this->Form->button('Envoyer', [
            'class' => 'bg-corail px-6 py-2 font-display text-sm uppercase tracking-titre text-noir hover:bg-corail-sombre',
        ]) ?>
    <?= $this->Form->end() ?>
</section>
