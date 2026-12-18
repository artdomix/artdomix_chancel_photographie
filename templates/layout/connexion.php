<?php
/**
 * Layout des pages de compte (connexion, mot de passe oublié).
 *
 * Même habillage que le site public, en deux panneaux : une image à gauche
 * sur les grands écrans, le formulaire à droite.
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
    <title><?= h($this->fetch('title') ?: 'Connexion') ?> — Chancel Photographie</title>
    <?= $this->Html->meta('csrfToken', $this->request->getAttribute('csrfToken')) ?>
    <?= $this->Assets->icones() ?>
    <?= $this->Assets->site() ?>
    <?= $this->Assets->base() ?>
    <?= $this->Assets->front() ?>
</head>
<body class="site grid min-h-screen lg:grid-cols-2">
    <div class="relative hidden overflow-hidden bg-[#111013] text-white lg:block">
        <div class="absolute inset-0 bg-[radial-gradient(circle_at_30%_20%,rgba(232,83,86,0.35),transparent_55%),radial-gradient(circle_at_80%_90%,rgba(255,255,255,0.08),transparent_50%)]"></div>
        <div class="relative flex h-full flex-col justify-between p-14">
            <a href="<?= $this->Url->build('/') ?>" class="flex items-baseline gap-1 text-[1.45rem] font-semibold tracking-[-0.04em]">
                Chancel<span class="h-1.5 w-1.5 rounded-full bg-accent"></span>
            </a>
            <p class="max-w-md text-4xl font-semibold leading-tight tracking-[-0.04em]">
                Votre espace : galeries livrées, sélections, et retours sur les images.
            </p>
        </div>
    </div>

    <main class="flex items-center justify-center px-6 py-16">
        <div class="w-full max-w-sm">
            <a href="<?= $this->Url->build('/') ?>" class="mb-12 flex items-baseline justify-center gap-1 text-2xl font-semibold tracking-[-0.04em] lg:hidden">
                Chancel<span class="h-1.5 w-1.5 rounded-full bg-accent"></span>
            </a>
            <?= $this->Flash->render() ?>
            <?= $this->fetch('content') ?>
            <p class="mt-10 text-center text-sm">
                <a class="lien-fleche text-encre-douce" href="<?= $this->Url->build('/') ?>">
                    <span class="fleche" aria-hidden="true">←</span> Retour au site
                </a>
            </p>
        </div>
    </main>
</body>
</html>
