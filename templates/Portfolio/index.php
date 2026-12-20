<?php
/**
 * @var \App\View\AppView $this
 * @var iterable $albums
 * @var \App\Model\Enum\PresentationSeries $presentation
 */
?>
<?= $this->Seo->partage(['titre' => 'Portfolio — Chancel Photographie']) ?>

<?= $this->element('entete_page', [
    'surtitre' => 'Portfolio',
    'titre' => 'Séries',
    'chapo' => 'Chaque série rassemble des images pensées ensemble : un lieu, une personne, une lumière.',
]) ?>

<section class="pb-8">
    <?php if (count($albums) === 0) : ?>
        <div class="conteneur">
            <p class="rounded-[var(--radius-carte)] bg-fond-doux py-16 text-center text-encre-douce">Aucune série publiée pour l'instant.</p>
        </div>
    <?php else : ?>
        <?= $this->element('liste_series', [
            'series' => $albums,
            'presentation' => $presentation,
            'base' => '/portfolio',
        ]) ?>
    <?php endif; ?>
</section>
