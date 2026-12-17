<?php
/**
 * Mot de passe d'une galerie client protégée. Rien de la galerie n'est montré
 * ici, pas même son nom : le lien a pu circuler plus loin que prévu.
 *
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\Galerie $galerie
 */
?>
<section class="conteneur flex min-h-[62vh] items-center justify-center py-16">
    <div class="w-full max-w-sm">
        <p class="surtitre mb-4">Accès protégé</p>
        <h1 class="mb-4 text-4xl tracking-[-0.04em]">Galerie protégée</h1>
        <p class="mb-10 text-encre-douce">
            Saisissez le mot de passe qui vous a été communiqué avec le lien.
        </p>

        <?= $this->Form->create(null, [
            'url' => ['action' => 'deverrouiller', $galerie->share_token],
            'class' => 'space-y-5',
        ]) ?>
            <?= $this->Form->control('password', [
                'type' => 'password',
                'label' => ['text' => 'Mot de passe', 'class' => 'etiquette'],
                'required' => true,
                'autofocus' => true,
                'autocomplete' => 'current-password',
                'class' => 'champ',
            ]) ?>
            <?= $this->Form->button('Accéder à la galerie', ['class' => 'bouton w-full']) ?>
        <?= $this->Form->end() ?>
    </div>
</section>
