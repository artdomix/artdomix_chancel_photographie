<?php
/**
 * @var \App\View\AppView $this
 * @var array $courantes
 * @var array $passees
 */
?>
<?= $this->Seo->partage([
    'titre' => 'Expositions — Chancel Photographie',
    'description' => 'Expositions en cours et passées du photographe Chancel.',
]) ?>

<?= $this->element('entete_page', [
    'surtitre' => 'Accrochages',
    'titre' => 'Expositions',
    'chapo' => 'Les images aussi se regardent aux murs : voici où les voir, et où elles ont été montrées.',
]) ?>

<section class="conteneur">
    <?php if ($courantes === [] && $passees === []) : ?>
        <p class="rounded-[var(--radius-carte)] bg-fond-doux py-16 text-center text-encre-douce">Aucune exposition annoncée pour l'instant.</p>
    <?php endif; ?>

    <?php if ($courantes !== []) : ?>
        <h2 class="surtitre mb-4">En cours et à venir</h2>
        <div data-anim="grille" class="border-t border-trait">
            <?php foreach ($courantes as $exposition) : ?>
                <?= $this->element('carte_exposition', compact('exposition')) ?>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <?php if ($passees !== []) : ?>
        <h2 class="surtitre mb-4 <?= $courantes !== [] ? 'mt-20' : '' ?>">Passées</h2>
        <div data-anim="grille" class="border-t border-trait opacity-80">
            <?php foreach ($passees as $exposition) : ?>
                <?= $this->element('carte_exposition', compact('exposition')) ?>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
