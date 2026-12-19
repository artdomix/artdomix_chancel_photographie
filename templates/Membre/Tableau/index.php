<?php
/**
 * @var \App\View\AppView $this
 * @var iterable $galeries
 * @var array<string, array<\App\Model\Entity\Moodboard>> $moodboards Rangés par type.
 * @var iterable<\App\Model\Entity\Notification> $nouveautes
 * @var \App\Model\Entity\Shooting|null $prochaine
 */

use App\Model\Enum\TypeMoodboard;
?>
<h1 class="mb-8 text-2xl">Mon espace</h1>

<?php if (count($nouveautes) > 0) : ?>
    <section class="mb-12 border-l-2 border-corail bg-noir-carte p-5" aria-labelledby="titre-nouveautes">
        <div class="mb-3 flex flex-wrap items-baseline justify-between gap-3">
            <h2 id="titre-nouveautes" class="text-lg">Nouveautés</h2>
            <?= $this->Form->postButton('Tout marquer comme lu', ['controller' => 'Nouveautes', 'action' => 'toutLire'], [
                'class' => 'text-xs text-gris underline-offset-4 hover:text-corail hover:underline',
            ]) ?>
        </div>
        <ul class="space-y-2">
            <?php foreach ($nouveautes as $nouveaute) : ?>
                <li class="flex flex-wrap items-baseline justify-between gap-x-6">
                    <a class="lien-souligne"
                       href="<?= $this->Url->build(['controller' => 'Nouveautes', 'action' => 'ouvrir', $nouveaute->id]) ?>"><?= h($nouveaute->message) ?></a>
                    <span class="text-xs text-gris"><?= h($nouveaute->created->format('d/m/Y')) ?></span>
                </li>
            <?php endforeach; ?>
        </ul>
    </section>
<?php endif; ?>

<?php if ($prochaine !== null) : ?>
    <section class="mb-12">
        <h2 class="mb-4 text-lg">Ma prochaine séance</h2>
        <a class="block border border-white/10 bg-noir-carte p-5 hover:border-corail"
           href="<?= $this->Url->build(['controller' => 'Seances', 'action' => 'voir', $prochaine->id]) ?>">
            <span class="font-display uppercase tracking-titre"><?= h($prochaine->titre) ?></span>
            <span class="mt-2 block text-sm text-gris">
                Le <?= h($prochaine->date_shooting->format('d/m/Y')) ?><?= $prochaine->heure_rdv !== null ? ' à ' . h($prochaine->heure_rdv->format('H:i')) : '' ?>
            </span>
        </a>
    </section>
<?php endif; ?>

<section class="mb-12">
    <h2 class="mb-4 text-lg">Mes galeries</h2>
    <?php if (count($galeries) === 0) : ?>
        <p class="text-sm text-gris">Aucune galerie ne vous a encore été livrée.</p>
    <?php else : ?>
        <ul class="grid gap-4 md:grid-cols-2">
            <?php foreach ($galeries as $galerie) : ?>
                <li class="border border-white/10 bg-noir-carte p-5">
                    <?php if ($galerie->estExpire()) : ?>
                        <?php // Sans lien : `GaleriePolicy` répondrait par un refus. ?>
                        <span class="font-display uppercase tracking-titre text-gris"><?= h($galerie->nom) ?></span>
                        <p class="mt-2 text-sm text-gris">
                            Expirée le <?= h($galerie->expires_at->format('d/m/Y')) ?>
                        </p>
                    <?php else : ?>
                        <a class="lien-souligne font-display uppercase tracking-titre"
                           href="<?= $this->Url->build(['prefix' => 'Membre', 'controller' => 'Galeries', 'action' => 'voir', $galerie->id]) ?>">
                            <?= h($galerie->nom) ?>
                        </a>
                        <p class="mt-2 text-sm text-gris">
                            Livrée le <?= h($galerie->date_livraison?->format('d/m/Y') ?? '—') ?>
                        </p>
                    <?php endif; ?>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</section>

<section>
    <div class="mb-4 flex flex-wrap items-center justify-between gap-4">
        <h2 class="text-lg">Mes moodboards</h2>
        <a class="border border-corail px-4 py-2 text-sm text-corail hover:bg-corail hover:text-noir"
           href="<?= $this->Url->build(['controller' => 'Moodboards', 'action' => 'creer']) ?>">Créer un moodboard</a>
    </div>
    <?php if ($moodboards === []) : ?>
        <p class="text-sm text-gris">Aucun moodboard pour l'instant.</p>
    <?php endif; ?>

    <?php foreach (TypeMoodboard::cases() as $type) : ?>
        <?php if (!empty($moodboards[$type->value])) : ?>
            <h3 class="mb-3 mt-6 text-sm text-gris"><?= h($type->label()) ?></h3>
            <ul class="grid gap-4 md:grid-cols-2">
                <?php foreach ($moodboards[$type->value] as $moodboard) : ?>
                    <li class="border border-white/10 bg-noir-carte p-5">
                        <?php
                        // Lien interne, et non `/m/{jeton}` : le chemin public
                        // redemanderait le mot de passe d'un moodboard privé, alors
                        // que le membre est déjà identifié par son compte.
                        ?>
                        <a class="lien-souligne font-display uppercase tracking-titre"
                           href="<?= $this->Url->build(['controller' => 'Moodboards', 'action' => 'voir', $moodboard->id]) ?>"><?= h($moodboard->titre) ?></a>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    <?php endforeach; ?>
</section>
