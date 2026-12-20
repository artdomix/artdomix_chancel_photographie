<?php
/**
 * Layout du front public, dans l'esprit du thème Ohio.
 *
 * Un en-tête fixe qui s'efface en descendant et revient en remontant, un menu
 * plein écran qui donne toutes les rubriques, des éléments latéraux discrets
 * (réseaux à gauche, retour en haut à droite) et un pied de page qui se termine
 * sur le nom du photographe en très grand.
 *
 * Une page qui s'ouvre sur une grande image le signale par
 * `$this->assign('entete', 'transparent')` : l'en-tête se pose alors dessus,
 * en blanc, au lieu de repousser le contenu.
 *
 * @var \App\View\AppView $this
 */

$titre = $this->fetch('title') ?: 'Chancel Photographie';
$description = $this->fetch('meta_description')
    ?: 'Photographe en Seine-et-Marne. Portrait, voyage, automobile.';
$entete = $this->fetch('entete') === 'transparent' ? 'transparent' : 'plein';
$reseaux = $this->Navigation->reseaux();
$pagesPied = $this->Navigation->pages();
$flash = $this->Flash->render();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <?= $this->Html->charset() ?>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= h($titre) ?></title>
    <meta name="description" content="<?= h($description) ?>">
    <?= $this->Assets->icones() ?>
    <link rel="alternate" type="application/rss+xml" title="Journal — Chancel Photographie"
          href="<?= $this->Url->build('/rss') ?>">
    <?php // Canonique : evite que /portfolio/japon et /portfolio/voyage/japon soient vus comme deux pages distinctes. ?>
    <link rel="canonical" href="<?= h($this->Url->build($this->getRequest()->getPath(), ['fullBase' => true])) ?>">

    <?= $this->Assets->site() ?>
    <?= $this->Assets->base() ?>
    <?= $this->Assets->front() ?>

    <?= $this->fetch('meta') ?>
    <?= $this->fetch('css') ?>
    <?= $this->fetch('script') ?>
</head>
<body class="site flex min-h-screen flex-col" data-entete="<?= h($entete) ?>">
    <a href="#contenu"
       class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-[90] focus:rounded-lg focus:bg-encre focus:px-4 focus:py-2 focus:text-fond">
        Aller au contenu
    </a>

    <header data-barre class="entete fixed inset-x-0 top-0 z-40">
        <div class="conteneur flex h-full items-center justify-between gap-6">
            <a href="<?= $this->Url->build('/') ?>" class="group flex items-baseline gap-1 text-[1.45rem] font-semibold tracking-[-0.04em]"
               aria-label="Chancel Photographie — accueil">
                Chancel<span class="h-1.5 w-1.5 rounded-full bg-accent transition-transform duration-500 group-hover:scale-150"></span>
            </a>

            <nav aria-label="Rubriques" class="hidden lg:block">
                <ul class="flex items-center gap-9 text-[0.95rem] font-medium">
                    <?php foreach ($this->Navigation->essentiel() as $entree) : ?>
                        <li>
                            <a class="lien-menu<?= $entree['actif'] ? ' est-actif' : '' ?>" <?= $this->Navigation->ouverture($entree) ?>
                               href="<?= $this->Url->build($entree['chemin']) ?>"><?= h($entree['libelle']) ?></a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </nav>

            <div class="flex items-center gap-1 sm:gap-2">
                <a href="<?= $this->Url->build('/recherche') ?>" aria-label="Rechercher"
                   class="hidden h-11 w-11 items-center justify-center rounded-full transition-colors hover:bg-encre/5 sm:flex">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>
                    </svg>
                </a>
                <button type="button" data-theme-bascule aria-pressed="false" aria-label="Activer le mode sombre"
                        class="hidden h-11 w-11 items-center justify-center rounded-full transition-colors hover:bg-encre/5 sm:flex">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <path d="M20.5 14.5A8.5 8.5 0 0 1 9.5 3.5a8.5 8.5 0 1 0 11 11Z"/>
                    </svg>
                </button>
                <button type="button" data-menu-bascule aria-expanded="false" aria-controls="menu-plein"
                        class="group ml-1 flex h-11 items-center gap-3 rounded-full pl-4 pr-3 text-[0.95rem] font-medium transition-colors hover:bg-encre/5">
                    <span>Menu</span>
                    <span class="flex w-6 flex-col items-end gap-[5px]" aria-hidden="true">
                        <span class="block h-[1.5px] w-6 bg-current transition-all duration-500 group-hover:w-4"></span>
                        <span class="block h-[1.5px] w-4 bg-current transition-all duration-500 group-hover:w-6"></span>
                    </span>
                </button>
            </div>
        </div>
    </header>

    <?php
    // Menu plein écran. Il porte toutes les rubriques, l'entrée de compte et
    // les pages éditoriales : c'est lui, et non la barre d'en-tête, que
    // parcourt un lecteur d'écran ou un visiteur sur mobile.
    ?>
    <div id="menu-plein" data-menu-panneau hidden role="dialog" aria-modal="true" aria-label="Menu"
         class="fixed inset-0 z-50 overflow-y-auto bg-fond text-encre">
        <div class="conteneur flex h-[6.25rem] items-center justify-between">
            <a href="<?= $this->Url->build('/') ?>" class="flex items-baseline gap-1 text-[1.45rem] font-semibold tracking-[-0.04em]">
                Chancel<span class="h-1.5 w-1.5 rounded-full bg-accent"></span>
            </a>
            <button type="button" data-menu-fermer
                    class="flex h-11 items-center gap-3 rounded-full pl-4 pr-3 text-[0.95rem] font-medium transition-colors hover:bg-encre/5">
                Fermer
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                    <path d="M6 6l12 12M18 6 6 18"/>
                </svg>
            </button>
        </div>

        <div class="conteneur grid gap-14 pb-16 pt-6 lg:grid-cols-[minmax(0,1fr)_20rem] lg:gap-24 lg:pt-10">
            <nav id="menu-principal" aria-label="Navigation principale">
                <ul class="space-y-1 md:space-y-2">
                    <?php foreach ($this->Navigation->principal() as $rang => $entree) : ?>
                        <li data-menu-item>
                            <a class="lien-plein" <?= $entree['actif'] ? 'aria-current="page"' : '' ?> <?= $this->Navigation->ouverture($entree) ?>
                               href="<?= $this->Url->build($entree['chemin']) ?>">
                                <span class="numero"><?= sprintf('%02d', $rang + 1) ?></span>
                                <?= h($entree['libelle']) ?>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>

                <?php
                // Séparé des rubriques : « Connexion » n'est pas une page du
                // site mais l'entrée d'un espace privé. Sans ce lien, un client
                // détenteur d'un compte devait connaître l'URL.
                ?>
                <ul class="mt-10 flex flex-wrap gap-3 border-t border-trait pt-8" data-menu-item>
                    <?php foreach ($this->Navigation->compte() as $entree) : ?>
                        <li>
                            <a class="puce" href="<?= $this->Url->build($entree['chemin']) ?>"><?= h($entree['libelle']) ?></a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </nav>

            <aside class="space-y-10 text-sm lg:pt-4" data-menu-item>
                <div>
                    <p class="surtitre mb-4">Un projet ?</p>
                    <p class="mb-5 text-xl font-medium leading-snug tracking-[-0.02em]">
                        Portrait, reportage, tirage d'art : parlons-en.
                    </p>
                    <a class="bouton" href="<?= $this->Url->build('/contact') ?>">
                        Écrire un message <span aria-hidden="true">→</span>
                    </a>
                </div>

                <?php if ($reseaux !== []) : ?>
                    <div>
                        <p class="surtitre mb-4">Suivre</p>
                        <ul class="space-y-2">
                            <?php foreach ($reseaux as $libelle => $url) : ?>
                                <li><a class="lien-fleche" href="<?= h($url) ?>" target="_blank" rel="noopener me"><?= h($libelle) ?> <span class="fleche" aria-hidden="true">↗</span></a></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <?php if ($pagesPied !== []) : ?>
                    <div>
                        <p class="surtitre mb-4">Informations</p>
                        <ul class="space-y-2">
                            <?php foreach ($pagesPied as $slug => $titrePage) : ?>
                                <li><a class="lien-menu" href="<?= $this->Url->build('/page/' . $slug) ?>"><?= h($titrePage) ?></a></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <div>
                    <p class="surtitre mb-4">Affichage</p>
                    <button type="button" data-theme-bascule aria-pressed="false" class="bouton-contour">
                        <span data-theme-libelle>Mode sombre</span>
                    </button>
                </div>
            </aside>
        </div>
    </div>

    <?php // Éléments latéraux des grands écrans : ils ne prennent aucune place dans la mise en page. ?>
    <div class="pointer-events-none fixed bottom-8 left-6 z-30 hidden 2xl:block" aria-hidden="<?= $reseaux === [] ? 'true' : 'false' ?>">
        <div class="texte-vertical pointer-events-auto flex items-center gap-6 text-xs font-medium tracking-[0.12em] text-encre-douce">
            <?php if ($reseaux === []) : ?>
                <span>Chancel — Photographie</span>
            <?php else : ?>
                <span class="uppercase">Suivre</span>
                <span class="h-px w-8 bg-current"></span>
                <?php foreach ($reseaux as $libelle => $url) : ?>
                    <a class="transition-colors hover:text-encre" href="<?= h($url) ?>" target="_blank" rel="noopener me"><?= h($libelle) ?></a>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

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
        <?php
        // Les messages flottent sous l'en-tête plutôt que de pousser la page :
        // sur une page qui s'ouvre par une grande image, un bandeau inséré
        // au-dessus la décalerait tout entière.
        ?>
        <div class="pointer-events-none fixed inset-x-4 top-24 z-[60] flex justify-end md:inset-x-auto md:right-6" role="status">
            <div class="pointer-events-auto w-full max-w-md rounded-xl bg-fond shadow-[0_20px_50px_-12px_rgba(0,0,0,0.3)] [&_.message]:mb-0">
                <?= $flash ?>
            </div>
        </div>
    <?php endif; ?>

    <main id="contenu" class="apres-entete flex-1">
        <?= $this->fetch('content') ?>
    </main>

    <footer class="mt-24 border-t border-trait pt-20 md:mt-32 md:pt-28">
        <div class="conteneur">
            <div class="grid gap-10 md:grid-cols-[minmax(0,1fr)_auto] md:items-end">
                <div>
                    <p class="surtitre mb-6">Un projet en tête ?</p>
                    <p class="titre-section max-w-3xl">Parlons de vos images, de leur lumière et de leur histoire.</p>
                </div>
                <a class="bouton self-start md:self-end" href="<?= $this->Url->build('/contact') ?>">
                    Prendre contact <span aria-hidden="true">→</span>
                </a>
            </div>

            <div class="mt-20 grid gap-10 border-t border-trait pt-12 text-[0.95rem] sm:grid-cols-2 lg:grid-cols-4">
                <div>
                    <p class="mb-4 font-semibold">Chancel Photographie</p>
                    <p class="max-w-xs text-encre-douce">Portrait, voyage et automobile, depuis la Seine-et-Marne.</p>
                </div>

                <div>
                    <p class="surtitre mb-4">Explorer</p>
                    <ul class="space-y-2">
                        <?php foreach (array_slice($this->Navigation->principal(), 0, 5) as $entree) : ?>
                            <li><a class="lien-menu" <?= $this->Navigation->ouverture($entree) ?> href="<?= $this->Url->build($entree['chemin']) ?>"><?= h($entree['libelle']) ?></a></li>
                        <?php endforeach; ?>
                    </ul>
                </div>

                <div>
                    <p class="surtitre mb-4">Découvrir</p>
                    <ul class="space-y-2">
                        <?php foreach (array_slice($this->Navigation->principal(), 5) as $entree) : ?>
                            <li><a class="lien-menu" <?= $this->Navigation->ouverture($entree) ?> href="<?= $this->Url->build($entree['chemin']) ?>"><?= h($entree['libelle']) ?></a></li>
                        <?php endforeach; ?>
                    </ul>
                </div>

                <div>
                    <p class="surtitre mb-4">Informations</p>
                    <ul class="space-y-2">
                        <?php
                        // Les pages éditoriales sont listées ici : sans ce lien, les
                        // mentions légales saisies en administration n'auraient aucun
                        // point d'entrée.
                        ?>
                        <?php foreach ($pagesPied as $slug => $titrePage) : ?>
                            <li><a class="lien-menu" href="<?= $this->Url->build('/page/' . $slug) ?>"><?= h($titrePage) ?></a></li>
                        <?php endforeach; ?>
                        <?php foreach ($reseaux as $libelle => $url) : ?>
                            <li><a class="lien-menu" href="<?= h($url) ?>" target="_blank" rel="noopener me"><?= h($libelle) ?></a></li>
                        <?php endforeach; ?>
                        <li><a class="lien-menu" href="<?= $this->Url->build('/rss') ?>">Flux RSS</a></li>
                    </ul>
                </div>
            </div>
        </div>

        <div class="conteneur mt-20 overflow-hidden" aria-hidden="true">
            <div class="nom-geant select-none text-encre" data-anim="nom">
                <span>Chancel</span>
            </div>
        </div>

        <div class="conteneur flex flex-wrap items-center justify-between gap-4 border-t border-trait py-8 pr-24 text-sm text-encre-douce">
            <p>&copy; <?= date('Y') ?> Chancel Photographie. Tous droits réservés.</p>
            <p>Seine-et-Marne, France</p>
        </div>
    </footer>
</body>
</html>
