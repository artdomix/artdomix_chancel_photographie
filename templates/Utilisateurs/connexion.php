<?php
/**
 * @var \App\View\AppView $this
 */

$this->assign('title', 'Connexion');
?>
<p class="surtitre mb-4">Espace privé</p>
<h1 class="mb-10 text-4xl tracking-[-0.04em]">Connexion</h1>

<?= $this->Form->create(null, ['class' => 'space-y-5']) ?>
    <?= $this->Form->control('email', [
        'type' => 'email',
        'label' => ['text' => 'Adresse e-mail', 'class' => 'etiquette'],
        'required' => true,
        'autofocus' => true,
        'autocomplete' => 'username',
        'class' => 'champ',
    ]) ?>
    <?= $this->Form->control('password', [
        'type' => 'password',
        'label' => ['text' => 'Mot de passe', 'class' => 'etiquette'],
        'required' => true,
        'autocomplete' => 'current-password',
        'class' => 'champ',
    ]) ?>
    <?= $this->Form->button('Se connecter', ['class' => 'bouton w-full']) ?>
<?= $this->Form->end() ?>

<p class="mt-6 text-center text-sm">
    <a class="lien-menu text-encre-douce" href="<?= $this->Url->build('/mot-de-passe-oublie') ?>">
        Mot de passe oublié ?
    </a>
</p>
