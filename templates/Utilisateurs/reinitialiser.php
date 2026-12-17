<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\User $utilisateur
 */

$this->assign('title', 'Nouveau mot de passe');
?>
<p class="surtitre mb-4">Espace privé</p>
<h1 class="mb-10 text-4xl tracking-[-0.04em]">Nouveau mot de passe</h1>

<?= $this->Form->create($utilisateur, ['class' => 'space-y-5']) ?>
    <?= $this->Form->control('password', [
        'type' => 'password',
        'label' => ['text' => 'Mot de passe (12 caractères minimum)', 'class' => 'etiquette'],
        'required' => true,
        'autofocus' => true,
        'autocomplete' => 'new-password',
        'value' => '',
        'class' => 'champ',
    ]) ?>
    <?= $this->Form->button('Enregistrer', ['class' => 'bouton w-full']) ?>
<?= $this->Form->end() ?>
