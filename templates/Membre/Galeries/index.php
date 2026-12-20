<?php
/**
 * @var \App\View\AppView $this
 * @var list<\App\Model\Entity\Galerie> $accessibles
 * @var list<\App\Model\Entity\Galerie> $expirees
 */

use App\Model\Enum\EtapeGalerie;
?>
<h1 class="mb-8 text-2xl">Mes galeries</h1>

<?php if ($accessibles === []) : ?>
    <p class="text-sm text-gris">
        <?= $expirees === []
            ? 'Aucune galerie ne vous a encore été livrée.'
            : "Aucune galerie n'est accessible en ce moment." ?>
    </p>
<?php else : ?>
    <ul class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
        <?php foreach ($accessibles as $galerie) : ?>
            <?php
            $couverture = $galerie->photos[0] ?? null;
            $total = count($galerie->photos);
            $retenues = count($galerie->galerie_favoris);
            ?>
            <li>
                <a class="flex h-full flex-col border border-white/10 bg-noir-carte hover:border-corail"
                   href="<?= $this->Url->build(['action' => 'voir', $galerie->id]) ?>">
                    <?php if ($couverture !== null) : ?>
                        <img src="<?= h($this->Photo->url($couverture, 'grid', 'jpeg')) ?>" alt=""
                             width="640" height="427" loading="lazy" class="aspect-3/2 w-full object-cover">
                    <?php else : ?>
                        <span class="flex aspect-3/2 w-full items-center justify-center bg-noir-clair text-sm text-gris">
                            Photos à venir
                        </span>
                    <?php endif; ?>
                    <span class="block p-5">
                        <span class="block font-display uppercase tracking-titre"><?= h($galerie->nom) ?></span>
                        <span class="mt-2 block text-sm text-gris">
                            <?= h(implode(' · ', array_filter([
                                $total . ($total > 1 ? ' photos' : ' photo'),
                                $galerie->date_livraison !== null
                                    ? 'livrée le ' . $galerie->date_livraison->format('d/m/Y')
                                    : null,
                            ]))) ?>
                        </span>
                        <?php if ($galerie->etape === EtapeGalerie::Epreuves) : ?>
                            <span class="mt-1 block text-sm <?= $galerie->selectionFigee() ? 'text-gris' : 'text-corail' ?>">
                                <?= $galerie->selectionFigee() ? 'Épreuves : sélection validée' : 'Épreuves à choisir' ?>
                            </span>
                        <?php endif; ?>
                        <?php if ($galerie->quota_favoris > 0 || $retenues > 0) : ?>
                            <span class="mt-1 block text-sm text-gris">
                                <?= h($galerie->quota_favoris > 0
                                    ? sprintf('Sélection : %d sur %d', $retenues, $galerie->quota_favoris)
                                    : sprintf('Sélection : %d', $retenues)) ?>
                            </span>
                        <?php endif; ?>
                        <?php if ($galerie->expires_at !== null) : ?>
                            <span class="mt-1 block text-sm text-corail">
                                Accessible jusqu'au <?= h($galerie->expires_at->format('d/m/Y')) ?>
                            </span>
                        <?php endif; ?>
                    </span>
                </a>
            </li>
        <?php endforeach; ?>
    </ul>
<?php endif; ?>

<?php if ($expirees !== []) : ?>
    <section class="mt-12" aria-labelledby="titre-expirees">
        <h2 id="titre-expirees" class="mb-2 text-lg">Expirées</h2>
        <p class="mb-4 text-sm text-gris">
            Ces galeries ne sont plus consultables. Contactez le photographe pour les rouvrir.
        </p>
        <ul class="space-y-2 text-sm text-gris">
            <?php foreach ($expirees as $galerie) : ?>
                <?php // Sans lien : `GaleriePolicy` répondrait par un refus. ?>
                <li><?= h($galerie->nom) ?> — expirée le <?= h($galerie->expires_at->format('d/m/Y')) ?></li>
            <?php endforeach; ?>
        </ul>
    </section>
<?php endif; ?>
