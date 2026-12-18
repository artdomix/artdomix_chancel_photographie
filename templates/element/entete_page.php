<?php
/**
 * En-tête de page commun : fil d'Ariane, surtitre, grand titre, chapô.
 *
 * C'est le « page headline » d'Ohio : un titre très grand, serré, qui donne à
 * chaque rubrique la même entrée en matière.
 *
 * @var \App\View\AppView $this
 * @var string $titre
 * @var string|null $surtitre
 * @var string|null $chapo
 * @var bool|null $chapoLibre Chapô saisi librement : retours à la ligne gardés, adresses cliquables.
 * @var list<array{nom: string, url: string}>|null $fil
 * @var string|null $suite Contenu HTML ajouté sous le chapô (boutons, compteurs…).
 * @var string|null $classe Classes de l'en-tête, pour le poser ailleurs que
 *   dans la largeur du site (une colonne d'écran partagé, par exemple).
 */

$surtitre = $surtitre ?? null;
$chapo = $chapo ?? null;
$fil = $fil ?? [];
$suite = $suite ?? '';
$classe = $classe ?? 'conteneur pb-12 pt-10 md:pb-16 md:pt-16';
?>
<header class="<?= h($classe) ?>">
    <?php if ($fil !== []) : ?>
        <nav aria-label="Fil d'Ariane" class="mb-10 text-sm text-encre-douce">
            <ol class="flex flex-wrap items-center gap-x-2 gap-y-1">
                <li><a class="lien-menu" href="<?= $this->Url->build('/') ?>">Accueil</a></li>
                <?php foreach ($fil as $i => $etape) : ?>
                    <li aria-hidden="true">/</li>
                    <li>
                        <?php if ($i === count($fil) - 1) : ?>
                            <span aria-current="page" class="text-encre"><?= h($etape['nom']) ?></span>
                        <?php else : ?>
                            <a class="lien-menu" href="<?= $this->Url->build($etape['url']) ?>"><?= h($etape['nom']) ?></a>
                        <?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ol>
        </nav>
    <?php endif; ?>

    <?php if ($surtitre) : ?>
        <p class="surtitre mb-6" data-anim><?= h($surtitre) ?></p>
    <?php endif; ?>

    <h1 class="titre-page max-w-6xl" data-anim="mots"><?= h($titre) ?></h1>

    <?php if ($chapo) : ?>
        <?php if ($chapoLibre ?? false) : ?>
            <p class="chapo mt-8 max-w-2xl whitespace-pre-line break-words [&_a]:underline" data-anim><?= $this->Text->autoLinkUrls($chapo, [
                'target' => '_blank',
                'rel' => 'noopener nofollow',
            ]) ?></p>
        <?php else : ?>
            <p class="chapo mt-8 max-w-2xl" data-anim><?= h($chapo) ?></p>
        <?php endif; ?>
    <?php endif; ?>

    <?= $suite ?>
</header>
