<?php
/**
 * En-tête du site public, dans l'une des huit dispositions d'Ohio
 * (`StyleEntete`, réglée dans Administration → Apparence).
 *
 * Trois pièces se recombinent : le logo, les rubriques essentielles et les
 * outils (recherche, mode sombre, bouton Menu). Sur mobile, chaque style se
 * réduit au logo et au bouton Menu : le menu plein écran porte le reste.
 *
 * @var \App\View\AppView $this
 * @var \App\Model\Enum\StyleEntete $style
 */

use App\Model\Enum\StyleEntete;

$rond = 'h-11 w-11 items-center justify-center rounded-full transition-colors hover:bg-encre/5';
$vertical = $style->estLateral();

$accueil = $this->Url->build('/');
$logo = static function (string $classe = '') use ($accueil): string {
    return sprintf(
        '<a href="%s" class="group flex items-baseline gap-1 text-[1.45rem] font-semibold tracking-[-0.04em] %s" '
        . 'aria-label="Chancel Photographie — accueil">Chancel<span class="h-1.5 w-1.5 rounded-full bg-accent '
        . 'transition-transform duration-500 group-hover:scale-150"></span></a>',
        h($accueil),
        $classe,
    );
};
?>
<?php $this->start('entete_rubriques'); ?>
    <nav aria-label="Rubriques" class="entete-rubriques hidden lg:block">
        <ul class="flex items-center gap-9 text-[0.95rem] font-medium">
            <?php foreach ($this->Navigation->essentiel() as $entree) : ?>
                <li>
                    <a class="lien-menu<?= $entree['actif'] ? ' est-actif' : '' ?>" <?= $this->Navigation->ouverture($entree) ?>
                       href="<?= $this->Url->build($entree['chemin']) ?>"><?= h($entree['libelle']) ?></a>
                </li>
            <?php endforeach; ?>
        </ul>
    </nav>
<?php $this->end(); ?>

<?php $this->start('entete_outils'); ?>
    <?php if ($style !== StyleEntete::Minimal) : ?>
        <a href="<?= $this->Url->build('/recherche') ?>" aria-label="Rechercher" class="entete-outil hidden <?= $rond ?> sm:flex">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                <circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>
            </svg>
        </a>
        <button type="button" data-theme-bascule aria-pressed="false" aria-label="Activer le mode sombre"
                class="entete-outil hidden <?= $rond ?> sm:flex">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                <path d="M20.5 14.5A8.5 8.5 0 0 1 9.5 3.5a8.5 8.5 0 1 0 11 11Z"/>
            </svg>
        </button>
    <?php endif; ?>
    <button type="button" data-menu-bascule aria-expanded="false" aria-controls="menu-plein"
            class="entete-menu group ml-1 flex h-11 items-center gap-3 rounded-full pl-4 pr-3 text-[0.95rem] font-medium transition-colors hover:bg-encre/5">
        <span class="entete-menu-libelle">Menu</span>
        <span class="flex w-6 flex-col items-end gap-[5px]" aria-hidden="true">
            <span class="block h-[1.5px] w-6 bg-current transition-all duration-500 group-hover:w-4"></span>
            <span class="block h-[1.5px] w-4 bg-current transition-all duration-500 group-hover:w-6"></span>
        </span>
    </button>
<?php $this->end(); ?>

<header data-barre data-style-entete="<?= h($style->value) ?>"
        class="entete entete--<?= h($style->value) ?> fixed inset-x-0 top-0 z-40">
    <?php if ($style === StyleEntete::LogoAuCentre) : ?>
        <div class="conteneur grid h-full grid-cols-[1fr_auto_1fr] items-center gap-6">
            <div><?= $this->fetch('entete_rubriques') ?></div>
            <?= $logo() ?>
            <div class="flex items-center justify-end gap-1 sm:gap-2"><?= $this->fetch('entete_outils') ?></div>
        </div>

    <?php elseif ($style === StyleEntete::DeuxEtages) : ?>
        <div class="conteneur flex h-full flex-col justify-center">
            <div class="grid grid-cols-[1fr_auto_1fr] items-center">
                <span></span>
                <?= $logo() ?>
                <div class="flex items-center justify-end gap-1 sm:gap-2"><?= $this->fetch('entete_outils') ?></div>
            </div>
            <div class="entete-etage flex justify-center"><?= $this->fetch('entete_rubriques') ?></div>
        </div>

    <?php elseif ($vertical) : ?>
        <?php // Sous les grands écrans, la colonne redevient une barre : logo à gauche, outils à droite. ?>
        <div class="entete-colonne conteneur flex h-full items-center justify-between gap-6">
            <?= $logo('entete-logo') ?>
            <?php if ($style === StyleEntete::Lateral) : ?>
                <?= $this->fetch('entete_rubriques') ?>
            <?php endif; ?>
            <div class="entete-pied flex items-center gap-1 sm:gap-2"><?= $this->fetch('entete_outils') ?></div>
        </div>

    <?php else : ?>
        <?php
        // Classique, rubriques à droite ou à gauche, minimal : une seule rangée,
        // que seules la place des rubriques et leur présence distinguent.
        $groupeDroit = $style === StyleEntete::RubriquesADroite;
        ?>
        <div class="conteneur flex h-full items-center justify-between gap-6">
            <div class="flex items-center gap-12">
                <?= $logo() ?>
                <?php if ($style === StyleEntete::RubriquesAGauche) : ?>
                    <?= $this->fetch('entete_rubriques') ?>
                <?php endif; ?>
            </div>
            <?php if ($style === StyleEntete::Classique) : ?>
                <?= $this->fetch('entete_rubriques') ?>
            <?php endif; ?>
            <div class="flex items-center gap-1 sm:gap-2">
                <?php if ($groupeDroit) : ?>
                    <div class="mr-6"><?= $this->fetch('entete_rubriques') ?></div>
                <?php endif; ?>
                <?= $this->fetch('entete_outils') ?>
            </div>
        </div>
    <?php endif; ?>
</header>
