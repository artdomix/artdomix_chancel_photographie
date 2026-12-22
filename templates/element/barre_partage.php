<?php
/**
 * « Partager » : copier le lien, Pinterest (si une image est donnée),
 * Facebook, LinkedIn et e-mail. Des liens simples, sans script de réseau
 * social : rien n'est chargé chez eux tant qu'on ne clique pas.
 *
 * @var \App\View\AppView $this
 * @var string $adresse Adresse complète de la page.
 * @var string $titre Titre à proposer.
 * @var string|null $image Adresse complète de l'image, pour Pinterest.
 */

$image = $image ?? null;
$partages = [];

if ($image !== null) {
    $partages['Pinterest'] = 'https://www.pinterest.com/pin/create/button/?' . http_build_query([
        'url' => $adresse,
        'media' => $image,
        'description' => $titre,
    ]);
}

$partages += [
    'Facebook' => 'https://www.facebook.com/sharer/sharer.php?' . http_build_query(['u' => $adresse]),
    'LinkedIn' => 'https://www.linkedin.com/sharing/share-offsite/?' . http_build_query(['url' => $adresse]),
    'E-mail' => 'mailto:?' . http_build_query(['subject' => $titre, 'body' => $adresse], '', '&', PHP_QUERY_RFC3986),
];
?>
<div>
    <p class="surtitre mb-4">Partager</p>
    <ul class="flex flex-wrap items-center gap-x-5 gap-y-2 text-sm font-medium">
        <li>
            <button type="button" class="lien-menu" data-copier="<?= h($adresse) ?>">
                <span data-copier-etat>Copier le lien</span>
            </button>
        </li>
        <?php foreach ($partages as $reseau => $url) : ?>
            <li>
                <a class="lien-menu" href="<?= h($url) ?>"
                   <?= $reseau === 'E-mail' ? '' : 'target="_blank" rel="noopener nofollow"' ?>><?= h($reseau) ?></a>
            </li>
        <?php endforeach; ?>
    </ul>
</div>
