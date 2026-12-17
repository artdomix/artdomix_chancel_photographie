<?php
/**
 * @var \App\View\AppView $this
 */

$this->assign('title', 'Mot de passe oublié');
?>
<p class="surtitre mb-4">Espace privé</p>
<h1 class="mb-6 text-4xl tracking-[-0.04em]">Mot de passe oublié</h1>

<p class="mb-8 text-encre-douce">
    Indiquez votre adresse : si un compte y correspond, vous recevrez un lien de
    réinitialisation valable deux heures.
</p>

<?= $this->Form->create(null, ['class' => 'space-y-5']) ?>
    <?= $this->Form->control('email', [
        'type' => 'email',
        'label' => ['text' => 'Adresse e-mail', 'class' => 'etiquette'],
        'required' => true,
        'autofocus' => true,
        'class' => 'champ',
    ]) ?>
    <?= $this->Form->button('Envoyer le lien', ['class' => 'bouton w-full']) ?>
<?= $this->Form->end() ?>

<p class="mt-6 text-center text-sm">
    <a class="lien-menu text-encre-douce" href="<?= $this->Url->build('/connexion') ?>">Retour à la connexion</a>
</p>
