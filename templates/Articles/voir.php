<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\Article $article
 * @var \App\Model\Entity\Commentaire $commentaire
 * @var \App\Model\Entity\Article|null $precedent Plus ancien.
 * @var \App\Model\Entity\Article|null $suivant Plus récent.
 * @var list<\App\Model\Entity\Article> $aLireAussi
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

        <div class="mt-16 border-t border-trait pt-8">
            <?= $this->element('barre_partage', [
                'adresse' => $this->Url->build('/blog/' . $article->slug, ['fullBase' => true]),
                'titre' => $article->titre,
                'image' => $article->photo !== null
                    ? $this->Url->build($this->Photo->url($article->photo, 'large', 'jpeg'), ['fullBase' => true])
                    : null,
            ]) ?>
        </div>
    </div>
</article>

<?php if ($precedent !== null || $suivant !== null) : ?>
    <?php // Plus ancien à gauche, plus récent à droite : l'ordre d'une lecture chronologique. ?>
    <nav aria-label="Autres articles" class="conteneur mb-20 md:mb-28">
        <div class="grid border-y border-trait md:grid-cols-2">
            <?php
            $cotes = [
                ['article' => $precedent, 'rel' => 'prev', 'intitule' => '← Article précédent', 'classe' => 'md:pr-10'],
                [
                    'article' => $suivant,
                    'rel' => 'next',
                    'intitule' => 'Article suivant →',
                    'classe' => 'justify-end text-right md:border-l md:pl-10' . ($precedent !== null ? ' max-md:border-t' : ''),
                ],
            ];
            ?>
            <?php foreach ($cotes as $cote) : ?>
                <?php if ($cote['article'] === null) : ?>
                    <span class="hidden md:block"></span>
                    <?php continue; ?>
                <?php endif; ?>
                <a class="group flex items-center gap-6 border-trait py-8 <?= $cote['classe'] ?>" rel="<?= $cote['rel'] ?>"
                   href="<?= $this->Url->build('/blog/' . $cote['article']->slug) ?>">
                    <?php if ($cote['article']->photo !== null) : ?>
                        <span class="cadre hidden h-24 w-32 shrink-0 sm:block <?= $cote['rel'] === 'next' ? 'order-2' : '' ?>">
                            <img src="<?= h($this->Photo->url($cote['article']->photo, 'thumb', 'jpeg')) ?>" alt=""
                                 width="160" height="120" loading="lazy" class="h-full w-full object-cover">
                        </span>
                    <?php endif; ?>
                    <span>
                        <span class="block text-sm text-encre-douce"><?= h($cote['intitule']) ?></span>
                        <span class="mt-1 block text-xl font-semibold tracking-[-0.03em] transition-colors group-hover:text-accent-fort md:text-2xl">
                            <?= h($cote['article']->titre) ?>
                        </span>
                    </span>
                </a>
            <?php endforeach; ?>
        </div>
    </nav>
<?php endif; ?>

<?php if ($aLireAussi !== []) : ?>
    <section class="conteneur mb-20 md:mb-28" aria-labelledby="titre-a-lire">
        <h2 id="titre-a-lire" class="titre-section mb-10 md:mb-14" data-anim="mots">À lire aussi</h2>
        <div class="grid gap-12 md:grid-cols-3 md:gap-8" data-anim="grille">
            <?php foreach ($aLireAussi as $autre) : ?>
                <?= $this->element('carte_article', ['article' => $autre]) ?>
            <?php endforeach; ?>
        </div>
    </section>
<?php endif; ?>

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
