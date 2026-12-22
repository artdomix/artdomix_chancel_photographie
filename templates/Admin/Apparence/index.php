<?php
/**
 * @var \App\View\AppView $this
 * @var array<string, string> $valeurs
 * @var list<\App\Model\Enum\StyleEntete> $styles
 */

use App\Service\Site\Apparence;

$champ = 'w-full border border-white/20 bg-noir-clair px-3 py-2 focus:border-corail';
$label = fn(string $texte): array => ['text' => $texte, 'class' => 'mb-2 block text-sm text-gris'];
$case = fn(string $texte): array => ['text' => $texte, 'class' => 'flex items-center gap-3'];
$section = 'space-y-5 border border-white/10 bg-noir-carte p-6';
?>
<h1 class="mb-2 text-2xl">Apparence du site</h1>
<p class="mb-8 max-w-2xl text-sm text-gris">
    L'en-tête du site public, une annonce à mettre en avant et la fermeture temporaire du site.
</p>

<?= $this->Form->create(null, ['class' => 'max-w-3xl space-y-10']) ?>
    <section class="<?= $section ?>" aria-labelledby="titre-entete">
        <h2 id="titre-entete" class="text-lg">En-tête</h2>
        <?php // Le formulaire n'a pas d'entité : la valeur courante est cochée à la main. ?>
        <?= $this->element('choix_decrits', [
            'champ' => 'entete',
            'legende' => 'Disposition',
            'aide' => 'Sur mobile, toutes reviennent au logo et au bouton « Menu ». Les en-têtes latéraux s\'appliquent à partir des grands écrans.',
            'cas' => $styles,
            'valeur' => $valeurs[Apparence::ENTETE] ?: 'classique',
        ]) ?>
    </section>

    <section class="<?= $section ?>" aria-labelledby="titre-bandeau">
        <h2 id="titre-bandeau" class="text-lg">Bandeau d'annonce</h2>
        <p class="text-sm text-gris">
            Une pastille en bas de l'écran, sur toutes les pages publiques. Le visiteur peut la fermer ;
            elle revient si le texte change.
        </p>
        <?= $this->Form->control('bandeau_actif', [
            'type' => 'checkbox',
            'checked' => $valeurs[Apparence::BANDEAU_ACTIF] === '1',
            'label' => $case('Afficher le bandeau'),
        ]) ?>
        <?= $this->Form->control('bandeau_texte', [
            'maxlength' => 200,
            'value' => $valeurs[Apparence::BANDEAU_TEXTE],
            'placeholder' => 'Exposition « Corps et lumière » jusqu\'au 15 mars',
            'label' => $label('Texte'),
            'class' => $champ,
        ]) ?>
        <div class="grid gap-5 sm:grid-cols-2">
            <?= $this->Form->control('bandeau_lien', [
                'value' => $valeurs[Apparence::BANDEAU_LIEN],
                'placeholder' => '/expositions',
                'label' => $label('Lien (facultatif)'),
                'class' => $champ,
            ]) ?>
            <?= $this->Form->control('bandeau_bouton', [
                'maxlength' => 40,
                'value' => $valeurs[Apparence::BANDEAU_BOUTON],
                'placeholder' => 'En savoir plus',
                'label' => $label('Texte du bouton'),
                'class' => $champ,
            ]) ?>
        </div>
        <?= $this->Form->control('bandeau_fin', [
            'type' => 'date',
            'value' => $valeurs[Apparence::BANDEAU_FIN],
            'label' => $label('Dernier jour d\'affichage (facultatif) : le lendemain, il disparaît seul'),
            'class' => $champ . ' max-w-xs',
        ]) ?>
    </section>

    <section class="<?= $section ?>" aria-labelledby="titre-maintenance">
        <h2 id="titre-maintenance" class="text-lg">Maintenance</h2>
        <p class="text-sm text-gris">
            Les visiteurs voient une page « bientôt de retour » à la place du site. Vous, connecté en
            administrateur, continuez de voir le site ; l'administration reste ouverte.
        </p>
        <?= $this->Form->control('maintenance_actif', [
            'type' => 'checkbox',
            'checked' => $valeurs[Apparence::MAINTENANCE_ACTIF] === '1',
            'label' => $case('Fermer le site aux visiteurs'),
        ]) ?>
        <?= $this->Form->control('maintenance_titre', [
            'maxlength' => 120,
            'value' => $valeurs[Apparence::MAINTENANCE_TITRE],
            'placeholder' => 'Bientôt de retour',
            'label' => $label('Titre'),
            'class' => $champ,
        ]) ?>
        <?= $this->Form->control('maintenance_message', [
            'type' => 'textarea',
            'rows' => 3,
            'maxlength' => 1000,
            'value' => $valeurs[Apparence::MAINTENANCE_MESSAGE],
            'placeholder' => 'Le site fait peau neuve. Revenez dans quelques instants.',
            'label' => $label('Message'),
            'class' => $champ,
        ]) ?>
    </section>

    <?= $this->Form->button('Enregistrer', ['class' => 'bg-corail px-6 py-2 font-display text-sm uppercase tracking-titre text-noir hover:bg-corail-sombre']) ?>
<?= $this->Form->end() ?>
