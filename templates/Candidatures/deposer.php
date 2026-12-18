<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\Candidature $candidature
 * @var string|null $erreurPhotos
 * @var array<string, string> $types
 * @var array<string, string> $experiences
 * @var int $maxPhotos
 * @var int $maxMo
 */

$texte = fn(string $libelle, array $options = []): array => $options + [
    'label' => ['text' => $libelle, 'class' => 'etiquette'],
    'class' => 'champ',
];
$choisis = explode(',', (string)$candidature->types_seance);
?>
<?= $this->Seo->partage([
    'titre' => 'Poser pour moi — Chancel Photographie',
    'description' => 'Déposer une candidature pour poser : portrait, mode, beauté, extérieur.',
]) ?>

<section class="conteneur grid gap-14 pb-8 pt-10 md:pt-16 lg:grid-cols-[minmax(0,1fr)_minmax(0,1.15fr)] lg:gap-24">
    <div class="lg:sticky lg:top-28 lg:self-start">
        <p class="surtitre mb-6" data-anim>Candidature</p>
        <h1 class="titre-page" data-anim="mots">Poser pour moi.</h1>
        <p class="chapo mt-8 max-w-md" data-anim>
            Débutant ou non, dites-moi ce que vous aimeriez faire. Les séances sont réservées aux personnes majeures.
        </p>
        <p class="mt-10 max-w-md border-t border-trait pt-8 text-encre-douce">
            Vos réponses et vos photos ne sont vues que par moi. Elles ne sont jamais publiées,
            et je les efface sur simple demande.
        </p>
    </div>

    <div class="rounded-[var(--radius-carte)] bg-fond-doux p-6 md:p-12">
        <?= $this->Form->create($candidature, ['type' => 'file', 'class' => 'space-y-6']) ?>
            <div class="grid gap-6 md:grid-cols-2">
                <?= $this->Form->control('prenom', $texte('Prénom', ['autocomplete' => 'given-name'])) ?>
                <?= $this->Form->control('nom', $texte('Nom', ['autocomplete' => 'family-name'])) ?>
                <?= $this->Form->control('email', $texte('E-mail', ['type' => 'email', 'autocomplete' => 'email'])) ?>
                <?= $this->Form->control('telephone', $texte('Téléphone (facultatif)', ['type' => 'tel', 'autocomplete' => 'tel'])) ?>
                <?= $this->Form->control('ville', $texte('Ville (facultatif)', ['autocomplete' => 'address-level2'])) ?>
                <?= $this->Form->control('instagram', $texte('Instagram (facultatif)')) ?>
            </div>

            <fieldset>
                <legend class="etiquette">Séances qui vous intéressent</legend>
                <div class="flex flex-wrap gap-x-6 gap-y-3">
                    <?php foreach ($types as $valeur => $libelle) : ?>
                        <label class="inline-flex items-center gap-2">
                            <?= $this->Form->checkbox('types_seance[]', [
                                'value' => $valeur,
                                'checked' => in_array($valeur, $choisis, true),
                                'hiddenField' => false,
                                'id' => 'type-' . $valeur,
                            ]) ?>
                            <?= h($libelle) ?>
                        </label>
                    <?php endforeach; ?>
                </div>
                <?= $this->Form->error('types_seance') ?>
            </fieldset>

            <?= $this->Form->control('experience', $texte('Votre expérience', ['type' => 'select', 'options' => $experiences])) ?>
            <?= $this->Form->control('disponibilites', $texte('Vos disponibilités (facultatif)', ['placeholder' => 'Week-ends, soirs de semaine…'])) ?>
            <?= $this->Form->control('message', $texte('Quelques mots sur vous (facultatif)', ['type' => 'textarea', 'rows' => 5])) ?>

            <div>
                <label class="etiquette" for="photos">Photos (facultatif)</label>
                <?= $this->Form->file('photos[]', [
                    'id' => 'photos',
                    'multiple' => true,
                    'accept' => 'image/jpeg,image/png,image/webp',
                    'class' => 'champ',
                    'aria-describedby' => 'aide-photos',
                ]) ?>
                <p id="aide-photos" class="mt-2 text-sm text-encre-douce">
                    <?= h(sprintf('Jusqu\'à %d photos, %d Mo chacune, sans retouche de préférence.', $maxPhotos, $maxMo)) ?>
                </p>
                <?php if ($erreurPhotos !== null) : ?>
                    <div class="error-message mt-2" role="alert"><?= h($erreurPhotos) ?></div>
                <?php endif; ?>
            </div>

            <?= $this->Form->control('majeur', [
                'type' => 'checkbox',
                'required' => true,
                'label' => ['text' => 'Je confirme avoir 18 ans ou plus, et j\'accepte que ces informations servent à étudier ma candidature.'],
            ]) ?>

            <div class="rounded-xl border border-trait bg-fond p-5 [&_label]:mb-2 [&_label]:block [&_label]:text-sm [&_label]:font-medium">
                <?= $this->Captcha->render(['placeholder' => __('Résultat'), 'class' => 'champ']) ?>
            </div>

            <?= $this->Form->button('Envoyer ma candidature →', ['class' => 'bouton w-full md:w-auto']) ?>
        <?= $this->Form->end() ?>
    </div>
</section>
