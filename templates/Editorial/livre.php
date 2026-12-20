<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\Livre $livre
 */
?>
<?= $this->Seo->partage([
    'titre' => $livre->titre . ' — Chancel Photographie',
    'description' => (string)($livre->description ?? ''),
    'image' => $livre->photo,
    'type' => 'book',
]) ?>

<section class="conteneur grid gap-12 pt-10 md:pt-16 lg:grid-cols-2 lg:gap-20">
    <?php if ($livre->photo !== null) : ?>
        <div class="cadre flex items-center justify-center p-10 md:p-20" data-anim="image">
            <?= $this->Photo->image($livre->photo, 'content', [
                'class' => 'max-h-[70vh] w-auto rounded-sm shadow-[0_30px_60px_-15px_rgba(0,0,0,0.4)]',
                'sizes' => '(min-width: 1024px) 40vw, 90vw',
            ]) ?>
        </div>
    <?php endif; ?>

    <div class="<?= $livre->photo !== null ? 'lg:sticky lg:top-28 lg:self-start' : 'lg:col-span-2 max-w-3xl' ?>">
        <a class="lien-fleche text-sm text-encre-douce" href="<?= $this->Url->build('/livres') ?>">
            <span class="fleche" aria-hidden="true">←</span> Livres
        </a>
        <p class="surtitre mb-4 mt-10">
            <?= $livre->date_parution !== null ? 'Paru en ' . h($livre->date_parution->format('Y')) : 'À paraître' ?>
        </p>
        <h1 class="titre-section" data-anim="mots"><?= h($livre->titre) ?></h1>

        <?php if ($livre->description) : ?>
            <div class="mt-8 text-lg leading-relaxed text-encre-douce" data-anim><?= nl2br(h($livre->description)) ?></div>
        <?php endif; ?>

        <div class="mt-10 flex flex-wrap items-center gap-6 border-t border-trait pt-8">
            <?php if ($livre->prix !== null) : ?>
                <p class="text-3xl font-semibold tracking-[-0.03em]"><?= h(number_format((float)$livre->prix, 2, ',', ' ')) ?> €</p>
            <?php endif; ?>

            <?php if ($livre->lien_lecteur) : ?>
                <?php // Rien n'est demandé à Yumpu avant le clic. Sans JavaScript, le lien ouvre le lecteur à part. ?>
                <a class="bouton-contour" href="<?= h($livre->lien_lecteur) ?>" target="_blank" rel="noopener nofollow"
                   data-video-popup
                   data-video-src="<?= h($livre->lien_lecteur) ?>"
                   data-video-titre="<?= h($livre->titre) ?>">
                    Feuilleter le livre
                </a>
            <?php endif; ?>

            <?php if ($livre->lien_achat) : ?>
                <?php // `noopener` obligatoire avec `target="_blank"` : sans lui, la page ouverte garde la main sur celle-ci. ?>
                <a class="bouton" href="<?= h($livre->lien_achat) ?>" target="_blank" rel="noopener nofollow">
                    Commander <span aria-hidden="true">↗</span>
                </a>
            <?php else : ?>
                <a class="bouton" href="<?= h($this->Url->build('/contact', ['?' => ['sujet' => 'Livre : ' . $livre->titre]])) ?>">
                    Se renseigner <span aria-hidden="true">→</span>
                </a>
            <?php endif; ?>
        </div>
    </div>
</section>
