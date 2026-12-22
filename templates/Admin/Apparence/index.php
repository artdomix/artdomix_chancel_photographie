<?php
/**
 * @var \App\View\AppView $this
 * @var array<string, string> $valeurs
 * @var list<\App\Model\Enum\StyleEntete> $styles
 * @var array<int, string> $albums Arbre des albums, pour le diaporama.
 * @var int $nbDiapos Photos en ligne de l'album du diaporama.
 */

use App\Service\Site\Apparence;

$champ = 'w-full border border-white/20 bg-noir-clair px-3 py-2 focus:border-corail';
$label = fn(string $texte): array => ['text' => $texte, 'class' => 'mb-2 block text-sm text-gris'];
$case = fn(string $texte): array => ['text' => $texte, 'class' => 'flex items-center gap-3'];
$section = 'space-y-5 border border-white/10 bg-noir-carte p-6';
?>
<h1 class="mb-2 text-2xl">Apparence du site</h1>
<p class="mb-8 max-w-2xl text-sm text-gris">
    L'en-tête du site public, le diaporama de l'accueil, une annonce à mettre en avant et la fermeture temporaire du site.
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

    <section class="<?= $section ?>" aria-labelledby="titre-diaporama">
        <h2 id="titre-diaporama" class="text-lg">Diaporama de l'accueil</h2>
        <p class="text-sm text-gris">
            Les photos d'un album défilent en ouverture de l'accueil, chacune avec un lent zoom
            (effet Ken Burns) et un fondu vers la suivante. L'album peut être privé : il ne sert qu'à
            ranger les photos, dans l'ordre où elles passeront. Sans album, l'accueil garde la
            photo la plus récente.
        </p>
        <?php $albumChoisi = (int)$valeurs[Apparence::DIAPORAMA_ALBUM]; ?>
        <?= $this->Form->control('diaporama_album', [
            'type' => 'select',
            'options' => $albums,
            'empty' => '— Aucun : photo la plus récente —',
            'value' => $albumChoisi ?: '',
            'label' => $label('Album'),
            'class' => $champ,
        ]) ?>
        <?php if ($albumChoisi > 0) : ?>
            <p class="-mt-2 text-sm text-gris">
                <?= h(sprintf('%d photo(s) en ligne dans cet album.', $nbDiapos)) ?>
                <a class="text-corail underline underline-offset-4"
                   href="<?= $this->Url->build(['controller' => 'SelectionPhotos', 'action' => 'index', 'album', $albumChoisi]) ?>">Choisir et ordonner ses photos</a>
            </p>
        <?php endif; ?>
        <div class="grid gap-5 sm:grid-cols-3">
            <?= $this->Form->control('diaporama_intervalle', [
                'type' => 'number',
                'min' => Apparence::INTERVALLE[0],
                'max' => Apparence::INTERVALLE[1],
                'value' => $valeurs[Apparence::DIAPORAMA_INTERVALLE] ?: Apparence::INTERVALLE[2],
                'label' => $label('Durée par photo (s)'),
                'class' => $champ,
            ]) ?>
            <?= $this->Form->control('diaporama_transition', [
                'type' => 'number',
                'min' => Apparence::TRANSITION[0],
                'max' => Apparence::TRANSITION[1],
                'step' => 100,
                'value' => $valeurs[Apparence::DIAPORAMA_TRANSITION] ?: Apparence::TRANSITION[2],
                'label' => $label('Fondu (ms)'),
                'class' => $champ,
            ]) ?>
            <?= $this->Form->control('diaporama_echelle', [
                'type' => 'number',
                'min' => Apparence::ECHELLE[0],
                'max' => Apparence::ECHELLE[1],
                'step' => 0.05,
                'value' => $valeurs[Apparence::DIAPORAMA_ECHELLE] ?: Apparence::ECHELLE[2],
                'label' => $label('Zoom (1 = aucun)'),
                'class' => $champ,
            ]) ?>
        </div>
        <p class="-mt-2 text-xs text-gris">
            Pour un visiteur qui a demandé moins d'animations, seule la première photo s'affiche, fixe.
        </p>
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
