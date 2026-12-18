<?php
/**
 * Réponse à un message de contact : celle qui est partie, ou de quoi l'écrire.
 *
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\Message $message
 */
?>
<?php if ($message->repondu_le !== null) : ?>
    <div class="border-l-2 border-corail pl-4 text-sm">
        <p class="mb-2 text-gris">Votre réponse du <?= h($message->repondu_le->format('d/m/Y à H:i')) ?></p>
        <?= nl2br(h((string)$message->reponse)) ?>
    </div>
<?php else : ?>
    <?= $this->Form->create(null, [
        'url' => ['controller' => 'Messages', 'action' => 'repondre', $message->id],
        'class' => 'space-y-3',
    ]) ?>
        <?= $this->Form->control('reponse', [
            'type' => 'textarea',
            'rows' => 5,
            'id' => 'reponse-' . $message->id,
            'required' => true,
            'value' => (string)$message->reponse,
            'label' => ['text' => 'Réponse envoyée à ' . $message->email, 'class' => 'mb-2 block text-sm text-gris'],
            'class' => 'w-full border border-white/20 bg-noir-clair px-3 py-2 focus:border-corail',
        ]) ?>
        <?= $this->Form->button('Envoyer la réponse', [
            'class' => 'bg-corail px-5 py-2 text-sm text-noir hover:bg-corail-sombre',
        ]) ?>
    <?= $this->Form->end() ?>
<?php endif; ?>
