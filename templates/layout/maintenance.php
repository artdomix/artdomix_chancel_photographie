<?php
/**
 * Layout de la page de maintenance : l'habillage du site, sans menu ni script.
 *
 * @var \App\View\AppView $this
 */
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <?= $this->Html->charset() ?>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title><?= h($this->fetch('title') ?: 'Bientôt de retour') ?> — Chancel Photographie</title>
    <?= $this->Assets->icones() ?>
    <?= $this->Assets->site() ?>
    <?= $this->Assets->base() ?>
</head>
<body class="site flex min-h-screen flex-col">
    <header class="conteneur flex h-[6.25rem] items-center">
        <span class="flex items-baseline gap-1 text-[1.45rem] font-semibold tracking-[-0.04em]">
            Chancel<span class="h-1.5 w-1.5 rounded-full bg-accent"></span>
        </span>
    </header>

    <main class="conteneur flex flex-1 flex-col justify-center py-16">
        <?= $this->fetch('content') ?>
    </main>

    <footer class="conteneur border-t border-trait py-8 text-sm text-encre-douce">
        <p>&copy; <?= date('Y') ?> Chancel Photographie</p>
    </footer>
</body>
</html>
