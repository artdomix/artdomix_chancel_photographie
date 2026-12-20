<?php
/**
 * Qui participe au moodboard, et de quoi assigner ou retirer un membre.
 *
 * Les adresses ne sont jamais affichées : un membre sans nom reste « Membre ».
 *
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\Moodboard $moodboard
 * @var bool $peutAdministrer
 * @var list<\App\Model\Entity\User> $modelesSeances
 */

use App\Model\Entity\User;
use App\Model\Enum\TypeMoodboard;

// Déjà nommé à un autre titre : inutile de le citer deux fois.
$cites = [$moodboard->user_id, $moodboard->destinataire_id, ...array_map(fn(User $m): int => $m->id, $moodboard->membres)];
$modeles = array_filter($modelesSeances, fn(User $m): bool => !in_array($m->id, $cites, true));
$nom = fn(User $compte): string => trim($compte->prenom . ' ' . $compte->nom) ?: 'Membre';
?>
<section class="mt-16 border-t border-white/10 pt-10" aria-labelledby="titre-participants">
    <h2 id="titre-participants" class="mb-2 text-xl">Participants</h2>
    <p class="mb-6 max-w-2xl text-sm text-gris">
        <?= $moodboard->type === TypeMoodboard::Preparation
            ? 'Les membres assignés peuvent ajouter et retirer des photos, modifier le moodboard et le commenter.'
            : 'Les membres assignés peuvent voir ce moodboard et le commenter.' ?>
    </p>

    <ul class="max-w-xl divide-y divide-white/10 border-y border-white/10 text-sm">
        <li class="py-3">
            <?= h($moodboard->user !== null ? $nom($moodboard->user) : 'Chancel') ?>
            <span class="text-gris">— créateur</span>
        </li>
        <?php if ($moodboard->destinataire !== null && $moodboard->destinataire_id !== $moodboard->user_id) : ?>
            <li class="py-3"><?= h($nom($moodboard->destinataire)) ?> <span class="text-gris">— destinataire</span></li>
        <?php endif; ?>
        <?php foreach ($modeles as $modele) : ?>
            <li class="py-3"><?= h($nom($modele)) ?> <span class="text-gris">— modèle de la séance</span></li>
        <?php endforeach; ?>
        <?php foreach ($moodboard->membres as $membre) : ?>
            <li class="flex items-center justify-between gap-4 py-3">
                <?= h($nom($membre)) ?>
                <?php if ($peutAdministrer) : ?>
                    <?= $this->Form->postButton('Retirer', ['action' => 'retirerMembre', $moodboard->id, $membre->id], [
                        'class' => 'text-xs text-gris underline-offset-4 hover:text-corail hover:underline',
                        'confirm' => 'Retirer cette personne du moodboard ?',
                    ]) ?>
                <?php endif; ?>
            </li>
        <?php endforeach; ?>
    </ul>

    <?php if ($peutAdministrer) : ?>
        <?= $this->Form->create(null, [
            'url' => ['action' => 'assigner', $moodboard->id],
            'class' => 'mt-6 flex max-w-xl flex-wrap items-end gap-3',
        ]) ?>
            <div class="min-w-60 flex-1">
                <?= $this->Form->control('email', [
                    'type' => 'email',
                    'required' => true,
                    'label' => ['text' => 'Adresse e-mail du membre à assigner', 'class' => 'mb-2 block text-sm text-gris'],
                    'class' => 'w-full border border-white/20 bg-noir-clair px-3 py-2 focus:border-corail',
                ]) ?>
            </div>
            <?= $this->Form->button('Assigner', [
                'class' => 'border border-corail px-5 py-2 text-sm text-corail hover:bg-corail hover:text-noir',
            ]) ?>
        <?= $this->Form->end() ?>
    <?php endif; ?>
</section>
