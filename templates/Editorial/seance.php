<?php
/**
 * Une séance : son récit, son modèle, et les images des albums associés.
 *
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\Shooting $seance
 */

$modele = $seance->modele;
$details = array_filter([
    'Date' => $seance->date_shooting?->format('d/m/Y'),
    'Lieu' => $seance->lieu,
    'Modèle' => $modele?->nom,
]);
?>
<?= $this->Seo->partage([
    'titre' => $seance->titre . ' — Chancel Photographie',
    'description' => (string)($seance->description ?? ''),
    'image' => $seance->photo,
    'type' => 'article',
]) ?>

<?= $this->element('entete_page', [
    'fil' => [['nom' => 'Séances', 'url' => '/seances'], ['nom' => $seance->titre, 'url' => '/seances/' . $seance->slug]],
    'surtitre' => 'Séance',
    'titre' => $seance->titre,
]) ?>

<section class="conteneur grid gap-12 lg:grid-cols-[minmax(0,1fr)_22rem] lg:gap-20">
    <div>
        <?php if ($seance->photo !== null) : ?>
            <div class="cadre" data-anim="image">
                <?= $this->Photo->image($seance->photo, 'large', [
                    'class' => 'block h-auto w-full',
                    'sizes' => '(min-width: 1024px) 66vw, 100vw',
                    'lazy' => false,
                ]) ?>
            </div>
        <?php endif; ?>

        <?php if ($seance->description) : ?>
            <div class="mt-12 max-w-3xl text-xl leading-relaxed" data-anim><?= nl2br(h($seance->description)) ?></div>
        <?php endif; ?>
    </div>

    <aside class="lg:sticky lg:top-28 lg:self-start">
        <?php if ($details !== []) : ?>
            <dl class="divide-y divide-trait border-y border-trait">
                <?php foreach ($details as $libelle => $valeur) : ?>
                    <div class="flex justify-between gap-6 py-3">
                        <dt class="text-encre-douce"><?= h($libelle) ?></dt>
                        <dd class="text-right font-medium"><?= h((string)$valeur) ?></dd>
                    </div>
                <?php endforeach; ?>
            </dl>
        <?php endif; ?>

        <?php if ($modele !== null) : ?>
            <div class="mt-10">
                <p class="surtitre mb-4">Devant l'objectif</p>
                <div class="flex items-center gap-4">
                    <?php if ($modele->photo !== null) : ?>
                        <span class="cadre block h-16 w-16 shrink-0 rounded-full">
                            <img src="<?= h($this->Photo->url($modele->photo, 'thumb', 'jpeg')) ?>" alt=""
                                 width="64" height="64" loading="lazy" class="h-full w-full object-cover">
                        </span>
                    <?php endif; ?>
                    <div>
                        <p class="text-xl font-semibold tracking-[-0.02em]">
                            <?php if ($modele->page_publique) : ?>
                                <a class="lien-menu" href="<?= $this->Url->build('/modeles/' . $modele->slug) ?>"><?= h($modele->nom) ?></a>
                            <?php else : ?>
                                <?= h($modele->nom) ?>
                            <?php endif; ?>
                        </p>
                        <p class="mt-1 flex flex-wrap gap-x-4 text-sm">
                            <?php if ($modele->lienInstagram() !== null) : ?>
                                <a class="lien-menu" href="<?= h($modele->lienInstagram()) ?>" target="_blank" rel="noopener nofollow">Instagram</a>
                            <?php endif; ?>
                            <?php if ($modele->lienSite() !== null) : ?>
                                <a class="lien-menu" href="<?= h($modele->lienSite()) ?>" target="_blank" rel="noopener nofollow">Site</a>
                            <?php endif; ?>
                        </p>
                    </div>
                </div>
                <?php if ($modele->description) : ?>
                    <p class="mt-4 text-encre-douce"><?= h($modele->description) ?></p>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <a class="bouton mt-10" href="<?= h($this->Url->build('/contact', ['?' => [
            'demande' => 'shooting-portrait',
            'sujet' => 'Séance photo',
        ]])) ?>">Réserver une séance <span aria-hidden="true">→</span></a>
    </aside>
</section>

<?php foreach ($seance->albums as $album) : ?>
    <?php
    if ($album->photos === []) {
        continue;
    }
    ?>
    <section class="conteneur mt-24 md:mt-32">
        <div class="mb-12 flex flex-wrap items-end justify-between gap-6">
            <div>
                <p class="surtitre mb-5">Les images</p>
                <h2 class="titre-section" data-anim="mots"><?= h($album->nom) ?></h2>
            </div>
            <a class="lien-fleche" href="<?= $this->Url->build('/portfolio/' . $album->slug) ?>">
                Toute la série <span class="fleche" aria-hidden="true">→</span>
            </a>
        </div>
        <?= $this->element('grille_photos', ['photos' => $album->photos, 'serie' => $album->slug]) ?>
    </section>
<?php endforeach; ?>
