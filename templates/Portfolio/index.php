<?php
/**
 * @var \App\View\AppView $this
 * @var iterable $albums
 */
?>
<?= $this->Seo->partage(['titre' => 'Portfolio — Chancel Photographie']) ?>

<?= $this->element('entete_page', [
    'surtitre' => 'Portfolio',
    'titre' => 'Séries',
    'chapo' => 'Chaque série rassemble des images pensées ensemble : un lieu, une personne, une lumière.',
]) ?>

<section class="conteneur pb-8">
    <?php if (count($albums) === 0) : ?>
        <p class="rounded-[var(--radius-carte)] bg-fond-doux py-16 text-center text-encre-douce">Aucune série publiée pour l'instant.</p>
    <?php else : ?>
        <div data-anim="grille" class="grid gap-x-10 gap-y-16 md:grid-cols-2 lg:gap-x-20">
            <?php foreach ($albums as $rang => $album) : ?>
                <?= $this->element('carte_serie', compact('album', 'rang')) ?>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
