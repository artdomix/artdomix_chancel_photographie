<?php
/**
 * @var \App\View\AppView $this
 * @var iterable $articles
 */
?>
<?= $this->Seo->partage(['titre' => 'Journal — Chancel Photographie']) ?>

<?= $this->element('entete_page', [
    'surtitre' => 'Journal',
    'titre' => 'Carnets de route',
    'chapo' => 'Récits de voyage, coulisses des séances et notes sur le métier.',
]) ?>

<section class="conteneur">
    <?php if (count($articles) === 0) : ?>
        <p class="rounded-[var(--radius-carte)] bg-fond-doux py-16 text-center text-encre-douce">Aucun article publié pour l'instant.</p>
    <?php else : ?>
        <div data-anim="grille" class="grid gap-x-12 gap-y-16 md:grid-cols-2">
            <?php foreach ($articles as $article) : ?>
                <?= $this->element('carte_article', compact('article')) ?>
            <?php endforeach; ?>
        </div>

        <?php if ($this->Paginator->hasPrev() || $this->Paginator->hasNext()) : ?>
            <nav class="mt-20 flex items-center justify-between border-t border-trait pt-8" aria-label="Pagination">
                <?= $this->Paginator->prev('← Articles plus récents', ['class' => 'lien-menu']) ?>
                <?= $this->Paginator->next('Articles plus anciens →', ['class' => 'lien-menu']) ?>
            </nav>
        <?php endif; ?>
    <?php endif; ?>
</section>
