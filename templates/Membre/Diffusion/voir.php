<?php
/**
 * Autorisation de diffusion d'une séance, et choix photo par photo.
 *
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\Shooting $seance
 * @var \App\Model\Entity\Autorisation|null $autorisation Dernière signature.
 * @var \App\Model\Entity\Autorisation $saisie Formulaire en cours.
 * @var list<\App\Model\Entity\Photo> $photos
 * @var array<int, \App\Model\Enum\AccordPhoto> $choix
 * @var string $clauses
 * @var string $empreinte
 * @var array<string, string> $usages
 * @var list<int> $durees
 */

use App\Model\Enum\UsageDiffusion;

$champ = 'w-full border border-white/20 bg-noir-clair px-3 py-2 focus:border-corail';
$label = fn(string $texte): array => ['text' => $texte, 'class' => 'mb-2 block text-sm text-gris'];
$bouton = 'border border-corail px-5 py-3 font-display text-sm uppercase tracking-titre text-corail hover:bg-corail hover:text-noir';
$active = $autorisation !== null && $autorisation->estActive();
$restantes = array_values(array_filter($photos, fn($photo): bool => !isset($choix[$photo->id])));

// Après un envoi refusé, la saisie ; sinon les choix de la dernière signature.
$recus = $this->getRequest()->getData('usages');
$coches = $this->getRequest()->is('post')
    ? array_filter((array)$recus, 'is_string')
    : array_map(fn(UsageDiffusion $u): string => $u->value, $autorisation?->listeUsages() ?? []);
?>
<a class="lien-souligne text-sm text-gris" href="<?= $this->Url->build(['controller' => 'Seances', 'action' => 'voir', $seance->id]) ?>">← <?= h($seance->titre) ?></a>
<h1 class="mt-2 text-2xl md:text-4xl">Diffusion des photos</h1>
<p class="mt-3 max-w-2xl text-gris">
    Vous décidez où vos photos peuvent paraître, puis vous acceptez ou refusez chacune d'elles.
    Vous pouvez changer d'avis à tout moment.
</p>

<section class="mt-10 max-w-2xl" aria-labelledby="titre-autorisation">
    <h2 id="titre-autorisation" class="mb-4 text-xl">1. Votre autorisation</h2>

    <?php if ($autorisation !== null) : ?>
        <div class="border <?= $active ? 'border-white/10' : 'border-corail' ?> bg-noir-carte p-5">
            <p class="<?= $active ? 'text-blanc-casse' : 'text-corail' ?>">
                Signée le <?= h($autorisation->signee_le->format('d/m/Y')) ?>. <?= h($autorisation->libelleEtat()) ?>.
            </p>
            <details class="mt-3">
                <summary class="cursor-pointer text-sm text-gris hover:text-corail">Relire ce que vous avez signé</summary>
                <p class="mt-3 text-sm leading-relaxed"><?= nl2br(h($autorisation->texte)) ?></p>
            </details>
            <?php if (!$autorisation->estRetiree()) : ?>
                <div class="mt-4">
                    <?= $this->Form->postButton('Retirer mon autorisation', ['action' => 'retirer', $seance->id], [
                        'class' => 'text-sm text-gris underline underline-offset-4 hover:text-red-400',
                        'confirm' => 'Le photographe devra retirer les photos en ligne. Continuer ?',
                    ]) ?>
                </div>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <details class="mt-4" <?= $active && !$saisie->hasErrors() ? '' : 'open' ?>>
        <summary class="cursor-pointer text-sm text-gris hover:text-corail">
            <?= $active ? 'Changer mes choix et signer de nouveau' : 'Lire et signer' ?>
        </summary>

        <div class="mt-4 max-h-96 overflow-y-auto border border-white/10 bg-noir-carte p-5 text-sm leading-relaxed" tabindex="0" role="region" aria-label="Texte de l'autorisation">
            <?= nl2br(h($clauses)) ?>
        </div>

        <?= $this->Form->create($saisie, ['url' => ['action' => 'signer', $seance->id], 'class' => 'mt-6 space-y-6']) ?>
            <?= $this->Form->hidden('empreinte', ['value' => $empreinte]) ?>
            <fieldset>
                <legend class="mb-2 text-sm text-gris">J'autorise ces usages</legend>
                <div class="space-y-3">
                    <?php foreach ($usages as $valeur => $libelle) : ?>
                        <label class="flex items-center gap-3">
                            <?= $this->Form->checkbox('usages[]', [
                                'value' => $valeur,
                                'checked' => in_array($valeur, $coches, true),
                                'hiddenField' => false,
                                'id' => 'usage-' . $valeur,
                            ]) ?>
                            <?= h($libelle) ?>
                        </label>
                    <?php endforeach; ?>
                </div>
                <?= $this->Form->error('usages') ?>
            </fieldset>

            <?= $this->Form->control('duree_annees', [
                'type' => 'select',
                'options' => array_combine($durees, array_map(fn(int $d): string => $d === 1 ? '1 an' : $d . ' ans', $durees)),
                'empty' => '— Choisir —',
                'label' => $label('Pendant'),
                'class' => $champ,
            ]) ?>
            <?= $this->Form->control('nom_affiche', [
                'label' => $label('Nom à afficher avec les photos (laissez vide pour ne pas être nommé)'),
                'class' => $champ,
            ]) ?>
            <?= $this->Form->control('signataire', [
                'label' => $label('Vos prénom et nom, qui valent signature'),
                'autocomplete' => 'name',
                'required' => true,
                'class' => $champ,
            ]) ?>
            <?= $this->Form->control('accord', [
                'type' => 'checkbox',
                'required' => true,
                'label' => ['text' => 'J\'ai lu ce texte et je l\'accepte.', 'class' => 'flex items-center gap-3'],
            ]) ?>
            <p class="text-xs text-gris">
                La date et l'adresse IP de la signature sont conservées avec le texte, comme preuve de votre accord.
            </p>
            <?= $this->Form->button('Signer l\'autorisation', ['class' => $bouton]) ?>
        <?= $this->Form->end() ?>
    </details>
</section>

<section class="mt-16" aria-labelledby="titre-photos">
    <h2 id="titre-photos" class="mb-2 text-xl">2. Vos photos</h2>

    <?php if ($photos === []) : ?>
        <p class="max-w-2xl text-sm text-gris">Aucune photo à regarder pour l'instant. Vous serez prévenu à la livraison.</p>
    <?php else : ?>
        <p class="mb-6 max-w-2xl text-sm text-gris">
            <?= h(sprintf('%d photo(s), dont %d sans réponse à l\'ouverture de cette page.', count($photos), count($restantes))) ?>
        </p>
        <?php if ($restantes !== []) : ?>
            <?= $this->Form->create(null, ['url' => ['action' => 'toutAccepter', $seance->id], 'class' => 'mb-8']) ?>
                <?= $this->Form->hidden('photos', ['value' => implode(',', array_map(fn($photo): int => $photo->id, $restantes))]) ?>
                <?= $this->Form->button('Accepter toutes les photos sans réponse', ['class' => $bouton]) ?>
            <?= $this->Form->end() ?>
        <?php endif; ?>

        <ul class="grid grid-cols-2 gap-x-4 gap-y-8 md:grid-cols-3 lg:grid-cols-4" data-galerie>
            <?php foreach ($photos as $photo) : ?>
                <li>
                    <?= $this->Photo->vignette($photo, ['sizes' => '(min-width: 1024px) 25vw, (min-width: 768px) 33vw, 50vw']) ?>
                    <?= $this->element('membre/choix_photo', [
                        'seance' => $seance,
                        'photo' => $photo,
                        'accord' => $choix[$photo->id] ?? null,
                    ]) ?>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</section>
