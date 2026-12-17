<?php
/**
 * Layout des pages d'erreur (404, 500).
 *
 * Le squelette CakePHP renvoyait ici vers `normalize.min` / `milligram.min` /
 * `cake`, feuilles absentes de ce projet : une erreur s'affichait donc sans
 * aucun style. On reprend l'habillage du site, sans le menu — une page
 * d'erreur n'a pas à charger GSAP ni htmx.
 *
 * @var \App\View\AppView $this
 */
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <?= $this->Html->charset() ?>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title><?= h($this->fetch('title') ?: 'Erreur') ?> — Chancel Photographie</title>
    <?= $this->Html->meta('icon') ?>
    <?= $this->Assets->site() ?>
    <?= $this->Assets->base() ?>

    <?= $this->fetch('meta') ?>
    <?= $this->fetch('css') ?>
    <?= $this->fetch('script') ?>
</head>
<body class="site flex min-h-screen flex-col">
    <header class="conteneur flex h-[6.25rem] items-center">
        <a href="<?= $this->Url->build('/') ?>" class="flex items-baseline gap-1 text-[1.45rem] font-semibold tracking-[-0.04em]">
            Chancel<span class="h-1.5 w-1.5 rounded-full bg-accent"></span>
        </a>
    </header>

    <main class="conteneur flex flex-1 flex-col justify-center py-16">
        <?= $this->Flash->render() ?>
        <?= $this->fetch('content') ?>

        <p class="mt-12 flex flex-wrap gap-4">
            <a class="bouton" href="<?= $this->Url->build('/') ?>">Retour à l'accueil</a>
            <a class="bouton-contour" href="<?= $this->Url->build('/portfolio') ?>">Voir le portfolio</a>
        </p>
    </main>
</body>
</html>
