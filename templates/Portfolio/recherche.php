<?php
/**
 * @var \App\View\AppView $this
 * @var string $terme
 * @var iterable $photos
 * @var int $total
 * @var iterable $tags
 */
?>
<?= $this->Seo->partage(['titre' => 'Recherche — Chancel Photographie']) ?>

<header class="conteneur pb-12 pt-10 md:pb-16 md:pt-16">
    <p class="surtitre mb-6" data-anim>Recherche</p>

    <?php
    // `hx-trigger` avec un délai : on attend une pause dans la frappe plutôt que
    // d'envoyer une requête par caractère.
    ?>
    <form role="search"
          hx-get="<?= $this->Url->build('/recherche') ?>"
          hx-trigger="input changed delay:350ms from:find input, submit"
          hx-target="#resultats"
          hx-select="#resultats"
          hx-swap="outerHTML"
          hx-push-url="true">
        <label class="sr-only" for="q">Mot-clé, lieu, boîtier…</label>
        <div class="flex items-center gap-4 border-b-2 border-encre pb-3">
            <input id="q" name="q" type="search" value="<?= h($terme) ?>" autocomplete="off"
                   placeholder="Un lieu, un sujet, un boîtier…"
                   class="titre-page w-full min-w-0 bg-transparent placeholder:text-encre/20 focus:outline-none">
            <button type="submit" class="flex h-14 w-14 shrink-0 items-center justify-center rounded-full bg-encre text-fond transition-colors hover:bg-accent" aria-label="Rechercher">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                    <circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>
                </svg>
            </button>
        </div>
    </form>

    <?php if (count($tags) > 0) : ?>
        <nav aria-label="Tags" class="mt-8 flex flex-wrap gap-2">
            <?php foreach ($tags as $tag) : ?>
                <a class="puce" href="<?= $this->Url->build('/tag/' . $tag->slug) ?>">#<?= h($tag->nom) ?></a>
            <?php endforeach; ?>
        </nav>
    <?php endif; ?>
</header>

<section class="conteneur">
    <?= $this->element('resultats_recherche', ['terme' => $terme, 'photos' => $photos, 'total' => $total]) ?>
</section>
