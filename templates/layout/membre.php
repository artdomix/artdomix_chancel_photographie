<?php
/**
 * Layout de l'espace membre (clients).
 *
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\Modele|null $ficheModele
 */

$identite = $this->getRequest()->getAttribute('identity');
$liens = ['Tableau' => 'Mon espace', 'Galeries' => 'Mes galeries'];

if (($ficheModele ?? null) !== null) {
    $liens += ['Seances' => 'Mes séances', 'Parutions' => 'Où sont mes photos ?', 'Fiche' => 'Ma fiche'];
}

$liens += [
    'Poses' => 'Mes poses',
    'Compte' => $identite !== null ? (string)$identite->getOriginalData()->nom_complet : 'Mon compte',
];
$courant = $this->getRequest()->getParam('controller');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <?= $this->Html->charset() ?>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title><?= h($this->fetch('title') ?: 'Mon espace') ?> — Chancel Photographie</title>
    <?= $this->Assets->icones() ?>
    <?= $this->Assets->base() ?>
    <?= $this->Assets->front() ?>
    <?= $this->fetch('script') ?>
</head>
<body class="flex min-h-screen flex-col">
    <header class="border-b border-white/10">
        <div class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-x-8 gap-y-3 px-6 py-5">
            <a href="<?= $this->Url->build(['prefix' => 'Membre', 'controller' => 'Tableau', 'action' => 'index']) ?>"
               class="font-display text-xl uppercase tracking-titre">
                Chancel
            </a>
            <nav class="flex flex-wrap items-center gap-x-6 gap-y-2 text-sm" aria-label="Navigation de l'espace membre">
                <?php foreach ($liens as $controleur => $libelle) : ?>
                    <a class="lien-souligne" <?= $courant === $controleur ? 'aria-current="page"' : '' ?>
                       href="<?= $this->Url->build(['prefix' => 'Membre', 'controller' => $controleur, 'action' => 'index']) ?>"><?= h($libelle) ?></a>
                <?php endforeach; ?>
                <a class="lien-souligne" href="<?= $this->Url->build('/deconnexion') ?>">Déconnexion</a>
            </nav>
        </div>
    </header>

    <?php // Le fond va d'un bord à l'autre de l'écran, le contenu garde sa largeur de lecture. ?>
    <main class="fond-bois flex-1">
        <div class="mx-auto w-full max-w-6xl px-6 py-10">
            <?= $this->Flash->render() ?>
            <?= $this->fetch('content') ?>
        </div>
    </main>

    <footer class="border-t border-white/10 py-6 text-center text-sm text-gris">
        &copy; <?= date('Y') ?> Chancel Photographie
    </footer>
</body>
</html>
