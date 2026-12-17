<?php
/**
 * Layout des pages accessibles par lien de partage (moodboards, galeries).
 *
 * Même habillage que le site public : c'est souvent par une de ces pages qu'un
 * client découvre le travail du photographe, elle doit lui ressembler. Mais
 * l'en-tête est dépouillé, sans menu des rubriques : le destinataire arrive par
 * un lien direct pour voir une sélection, pas pour naviguer dans le portfolio.
 * Un lien discret y mène tout de même.
 *
 * @var \App\View\AppView $this
 */

$flash = $this->Flash->render();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <?= $this->Html->charset() ?>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <?php // Un lien de partage n'a rien à faire dans un moteur de recherche. ?>
    <meta name="robots" content="noindex, nofollow, noarchive">
    <title><?= h($this->fetch('title') ?: 'Sélection') ?> — Chancel Photographie</title>
    <?= $this->Html->meta('icon') ?>
    <?= $this->Assets->site() ?>
    <?= $this->Assets->base() ?>
    <?= $this->Assets->front() ?>
    <?= $this->fetch('script') ?>
</head>
<body class="site flex min-h-screen flex-col" data-entete="plein">
    <a href="#contenu"
       class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-[90] focus:rounded-lg focus:bg-encre focus:px-4 focus:py-2 focus:text-fond">
        Aller au contenu
    </a>

    <header data-barre class="entete fixed inset-x-0 top-0 z-40">
        <div class="conteneur flex h-full items-center justify-between gap-6">
            <a href="<?= $this->Url->build('/') ?>" class="group flex items-baseline gap-1 text-[1.45rem] font-semibold tracking-[-0.04em]"
               aria-label="Chancel Photographie — accueil du site">
                Chancel<span class="h-1.5 w-1.5 rounded-full bg-accent transition-transform duration-500 group-hover:scale-150"></span>
            </a>

            <div class="flex items-center gap-1 sm:gap-2">
                <?php
                // Visible sur mobile aussi : sans menu plein écran, ce bouton
                // n'a pas d'autre endroit où se trouver.
                ?>
                <button type="button" data-theme-bascule aria-pressed="false" aria-label="Activer le mode sombre"
                        class="flex h-11 w-11 items-center justify-center rounded-full transition-colors hover:bg-encre/5">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <path d="M20.5 14.5A8.5 8.5 0 0 1 9.5 3.5a8.5 8.5 0 1 0 11 11Z"/>
                    </svg>
                </button>
                <a class="lien-fleche h-11 rounded-full px-4 text-[0.95rem] transition-colors hover:bg-encre/5"
                   href="<?= $this->Url->build('/') ?>">
                    Voir le site <span class="fleche" aria-hidden="true">→</span>
                </a>
            </div>
        </div>
    </header>

    <button type="button" data-haut aria-label="Revenir en haut de la page"
            class="fixed bottom-6 right-6 z-30 flex h-12 w-12 translate-y-4 items-center justify-center rounded-full bg-fond text-encre opacity-0 shadow-[0_6px_24px_rgba(0,0,0,0.12)] transition-all duration-500 data-[visible]:translate-y-0 data-[visible]:opacity-100">
        <svg class="absolute inset-0 -rotate-90" viewBox="0 0 48 48" aria-hidden="true">
            <circle cx="24" cy="24" r="22" fill="none" stroke="currentColor" stroke-opacity="0.12" stroke-width="1.5"/>
            <circle data-haut-progression class="progression-anneau" cx="24" cy="24" r="22" fill="none"
                    stroke="var(--color-accent)" stroke-width="1.5" stroke-dasharray="138.23" stroke-dashoffset="138.23"/>
        </svg>
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
            <path d="M12 19V5M5 12l7-7 7 7"/>
        </svg>
    </button>

    <?php if ($flash !== '') : ?>
        <?php // Messages flottants, comme sur le site : ils ne décalent pas la page. ?>
        <div class="pointer-events-none fixed inset-x-4 top-24 z-[60] flex justify-end md:inset-x-auto md:right-6" role="status">
            <div class="pointer-events-auto w-full max-w-md rounded-xl bg-fond shadow-[0_20px_50px_-12px_rgba(0,0,0,0.3)] [&_.message]:mb-0">
                <?= $flash ?>
            </div>
        </div>
    <?php endif; ?>

    <main id="contenu" class="apres-entete flex-1">
        <?= $this->fetch('content') ?>
    </main>

    <footer class="mt-24 border-t border-trait py-10 md:mt-32">
        <?php // `pr-20` : place laissée au bouton de retour en haut, fixé en bas à droite. ?>
        <div class="conteneur flex flex-col gap-2 pr-20 text-sm text-encre-douce md:flex-row md:items-center md:justify-between md:pr-24">
            <p>&copy; <?= date('Y') ?> Chancel Photographie</p>
            <p>Sélection privée, merci de ne pas la diffuser.</p>
        </div>
    </footer>
</body>
</html>
