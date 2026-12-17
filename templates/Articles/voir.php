<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\Article $article
 * @var \App\Model\Entity\Commentaire $commentaire
 */
?>
<?= $this->Seo->partage([
    'titre' => $article->titre . ' — Chancel Photographie',
    'description' => (string)($article->chapeau ?: ''),
    'image' => $article->photo,
    'type' => 'article',
]) ?>
<?= $this->Seo->filAriane([
    ['nom' => 'Journal', 'url' => '/blog'],
    ['nom' => $article->titre, 'url' => '/blog/' . $article->slug],
]) ?>

<article>
    <header class="conteneur max-w-[64rem] pb-12 pt-10 text-center md:pb-16 md:pt-16">
        <a class="lien-fleche text-sm text-encre-douce" href="<?= $this->Url->build('/blog') ?>">
            <span class="fleche" aria-hidden="true">←</span> Journal
        </a>
        <p class="mt-10 text-encre-douce">
            <time datetime="<?= h($article->publie_le?->format('c')) ?>"><?= h($article->publie_le?->format('d/m/Y')) ?></time>
        </p>
        <h1 class="titre-page mt-4" data-anim="mots"><?= h($article->titre) ?></h1>
        <?php if ($article->chapeau) : ?>
            <p class="chapo mx-auto mt-8 max-w-2xl" data-anim><?= h($article->chapeau) ?></p>
        <?php endif; ?>
    </header>

    <?php if ($article->photo !== null) : ?>
        <div class="conteneur" data-anim="parallaxe">
            <div class="cadre h-[45vh] md:h-[75vh]">
                <?= $this->Photo->image($article->photo, 'large', [
                    'class' => 'absolute inset-0 h-full w-full object-cover',
                    'sizes' => '100vw',
                    'lazy' => false,
                ]) ?>
            </div>
        </div>
    <?php endif; ?>

    <?php
    // Le contenu vient de l'éditeur riche de l'admin, alimenté uniquement par le
    // photographe : il est volontairement rendu tel quel. Un commentaire de
    // visiteur, lui, est toujours échappé.
    ?>
    <div class="conteneur max-w-[48rem] py-16 md:py-24">
        <div class="prose-chancel">
            <?= $article->contenu ?>
        </div>
    </div>
</article>

<section class="conteneur max-w-[48rem] border-t border-trait pt-16">
    <h2 class="mb-10 text-3xl tracking-[-0.035em]">
        Commentaires<?= count($article->commentaires) > 0 ? ' (' . count($article->commentaires) . ')' : '' ?>
    </h2>

    <?php if (count($article->commentaires) === 0) : ?>
        <p class="mb-12 text-encre-douce">Aucun commentaire pour l'instant. Le premier sera relu avant publication.</p>
    <?php else : ?>
        <ul class="mb-16 space-y-8">
            <?php foreach ($article->commentaires as $c) : ?>
                <li class="flex gap-4">
                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-fond-doux font-semibold" aria-hidden="true">
                        <?= h(mb_strtoupper(mb_substr((string)($c->auteur ?: 'A'), 0, 1))) ?>
                    </span>
                    <div>
                        <p class="text-sm"><span class="font-semibold"><?= h($c->auteur ?: 'Anonyme') ?></span>
                            <span class="text-encre-douce">· <?= h($c->created?->format('d/m/Y')) ?></span></p>
                        <p class="mt-2"><?= nl2br(h($c->contenu)) ?></p>
                    </div>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>

    <div class="rounded-[var(--radius-carte)] bg-fond-doux p-6 md:p-10">
        <h3 class="mb-6 text-xl">Laisser un commentaire</h3>
        <?= $this->Form->create($commentaire, [
            'url' => ['action' => 'commenter', $article->slug],
            'class' => 'space-y-5',
        ]) ?>
            <div class="grid gap-5 md:grid-cols-2">
                <?= $this->Form->control('auteur', [
                    'label' => ['text' => 'Votre nom', 'class' => 'etiquette'],
                    'required' => true,
                    'class' => 'champ',
                ]) ?>
                <?= $this->Form->control('email', [
                    'type' => 'email',
                    'label' => ['text' => 'Votre e-mail (non publié)', 'class' => 'etiquette'],
                    'class' => 'champ',
                ]) ?>
            </div>
            <?= $this->Form->control('contenu', [
                'type' => 'textarea',
                'rows' => 5,
                'label' => ['text' => 'Votre commentaire', 'class' => 'etiquette'],
                'required' => true,
                'class' => 'champ',
            ]) ?>
            <?= $this->Form->button('Publier le commentaire', ['class' => 'bouton']) ?>
        <?= $this->Form->end() ?>
    </div>
</section>
