<?php
/**
 * Galerie client vue par son lien de partage.
 *
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\Galerie $galerie
 * @var list<int> $favoris
 */

$nombre = count($galerie->photos);

// Compteurs et actions sous le titre : ce que le client vient faire ici,
// choisir et récupérer ses images, doit se voir avant la première photo.
$suite = '<div class="mt-8 flex flex-wrap items-center gap-3 text-sm">';
$suite .= '<span class="puce">' . h($nombre === 1 ? '1 photo' : $nombre . ' photos') . '</span>';

if ($galerie->quota_favoris > 0) {
    $suite .= sprintf(
        '<span class="puce" role="status">%d / %d retenues</span>',
        count($favoris),
        $galerie->quota_favoris,
    );
}

if ($galerie->expires_at !== null) {
    $suite .= '<span class="text-encre-douce">Accessible jusqu\'au '
        . h($galerie->expires_at->format('d/m/Y')) . '</span>';
}

$suite .= '</div>';

if ($galerie->telechargeable()) {
    $suite .= sprintf(
        '<p class="mt-8"><a class="bouton-contour" href="%s">'
        . '<span aria-hidden="true">↓</span> Télécharger la sélection (ZIP)</a></p>',
        h($this->Url->build('/g/telecharger/' . $galerie->share_token)),
    );
}
?>
<?= $this->element('entete_page', [
    'surtitre' => 'Galerie client',
    'titre' => $galerie->nom,
    'chapo' => $galerie->description ?: null,
    'suite' => $suite,
]) ?>

<section class="conteneur">
    <?php if ($nombre === 0) : ?>
        <p class="rounded-[var(--radius-carte)] bg-fond-doux py-16 text-center text-encre-douce">
            Cette galerie est encore vide.
        </p>
    <?php else : ?>
        <?php
        // Mosaïque en colonnes, comme les séries du portfolio : une livraison
        // mêle portraits et paysages, aucun ne doit être recadré pour tenir
        // dans une case. Le bouton « Retenir » est posé sur la photo, d'où le
        // `relative` de chaque case.
        ?>
        <div data-anim="grille" data-galerie
             class="columns-2 gap-3 *:mb-3 *:break-inside-avoid md:columns-3 md:gap-5 md:*:mb-5 xl:columns-4">
            <?php foreach ($galerie->photos as $photo) : ?>
                <div data-anim-item class="relative">
                    <?= $this->Photo->vignette($photo, [
                        'sizes' => '(min-width: 1280px) 25vw, (min-width: 768px) 33vw, 50vw',
                    ]) ?>
                    <?php if ($galerie->choixOuvert()) : ?>
                        <?= $this->element('bouton_favori', [
                            'galerie' => $galerie,
                            'photo' => $photo,
                            'actif' => in_array($photo->id, $favoris, true),
                        ]) ?>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
