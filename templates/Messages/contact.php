<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\Message $message
 * @var array $demandes
 */
?>
<?= $this->Seo->partage([
    'titre' => 'Contact — Chancel Photographie',
    'description' => 'Prendre contact pour un shooting, un tirage ou un projet.',
]) ?>

<section class="conteneur grid gap-14 pb-8 pt-10 md:pt-16 lg:grid-cols-[minmax(0,1fr)_minmax(0,1.15fr)] lg:gap-24">
    <div class="lg:sticky lg:top-28 lg:self-start">
        <p class="surtitre mb-6" data-anim>Contact</p>
        <h1 class="titre-page" data-anim="mots">Parlons de votre projet.</h1>
        <p class="chapo mt-8 max-w-md" data-anim>
            Shooting, tirage, exposition ou simple question : quelques lignes suffisent pour commencer.
        </p>

        <ul class="mt-12 space-y-5 border-t border-trait pt-8">
            <li class="flex gap-4">
                <span class="mt-1 h-2 w-2 shrink-0 rounded-full bg-accent"></span>
                <span><span class="font-medium">Séances</span> — portrait, mode, automobile, en studio ou en extérieur.</span>
            </li>
            <li class="flex gap-4">
                <span class="mt-1 h-2 w-2 shrink-0 rounded-full bg-accent"></span>
                <span><span class="font-medium">Tirages</span> — sur papier d'art, au format de votre choix.</span>
            </li>
            <li class="flex gap-4">
                <span class="mt-1 h-2 w-2 shrink-0 rounded-full bg-accent"></span>
                <span><span class="font-medium">Presse et partenariats</span> — expositions, publications, collaborations.</span>
            </li>
        </ul>
    </div>

    <div class="rounded-[var(--radius-carte)] bg-fond-doux p-6 md:p-12">
        <?= $this->Form->create($message, ['class' => 'space-y-6']) ?>
            <?= $this->Form->control('demande_id', [
                'type' => 'select',
                'options' => $demandes,
                'empty' => 'Choisir…',
                'label' => ['text' => 'Nature de la demande', 'class' => 'etiquette'],
                'class' => 'champ',
            ]) ?>

            <div class="grid gap-6 md:grid-cols-2">
                <?= $this->Form->control('nom', [
                    'label' => ['text' => 'Votre nom', 'class' => 'etiquette'],
                    'required' => true,
                    'autocomplete' => 'name',
                    'class' => 'champ',
                ]) ?>
                <?= $this->Form->control('email', [
                    'type' => 'email',
                    'label' => ['text' => 'Votre e-mail', 'class' => 'etiquette'],
                    'required' => true,
                    'autocomplete' => 'email',
                    'class' => 'champ',
                ]) ?>
            </div>

            <div class="grid gap-6 md:grid-cols-2">
                <?= $this->Form->control('telephone', [
                    'label' => ['text' => 'Téléphone (facultatif)', 'class' => 'etiquette'],
                    'autocomplete' => 'tel',
                    'class' => 'champ',
                ]) ?>
                <?= $this->Form->control('sujet', [
                    'label' => ['text' => 'Sujet', 'class' => 'etiquette'],
                    'class' => 'champ',
                ]) ?>
            </div>

            <?= $this->Form->control('contenu', [
                'type' => 'textarea',
                'rows' => 7,
                'label' => ['text' => 'Votre message', 'class' => 'etiquette'],
                'required' => true,
                'class' => 'champ',
            ]) ?>

            <?php
            // Captcha mathématique + piège à robots. Pas de service tiers : rien ne
            // part chez Google, donc rien à déclarer côté RGPD.
            ?>
            <div class="rounded-xl border border-trait bg-fond p-5 [&_label]:mb-2 [&_label]:block [&_label]:text-sm [&_label]:font-medium">
                <?= $this->Captcha->render([
                    'placeholder' => __('Résultat'),
                    'class' => 'champ',
                ]) ?>
            </div>

            <?= $this->Form->button('Envoyer le message →', ['class' => 'bouton w-full md:w-auto']) ?>
        <?= $this->Form->end() ?>
    </div>
</section>
