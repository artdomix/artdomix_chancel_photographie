<?php
/**
 * Page d'un modèle, en ligne avec son accord.
 *
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\Modele $modele
 * @var iterable<\App\Model\Entity\Shooting> $seances
 * @var iterable<\App\Model\Entity\Photo> $photos
 */

$liens = array_filter([
    'Instagram' => $modele->lienInstagram(),
    'Site' => $modele->lienSite(),
]);
?>
<?= $this->Seo->partage([
    'titre' => $modele->nom . ' — Chancel Photographie',
    'description' => (string)($modele->description ?? ''),
    'image' => $modele->photo,
    'type' => 'article',
]) ?>

<?= $this->element('entete_page', [
    'fil' => [['nom' => 'Séances', 'url' => '/seances'], ['nom' => $modele->nom, 'url' => '/modeles/' . $modele->slug]],
    'surtitre' => "Devant l'objectif",
    'titre' => $modele->nom,
]) ?>

<?php if ($modele->photo !== null || $modele->description || $liens !== []) : ?>
    <section class="conteneur grid items-start gap-12 md:grid-cols-2 lg:gap-20">
        <?php if ($modele->photo !== null) : ?>
            <div class="cadre" data-anim="image">
                <?= $this->Photo->image($modele->photo, 'content', [
                    'class' => 'block h-auto w-full',
                    'sizes' => '(min-width: 768px) 50vw, 100vw',
                    'lazy' => false,
                ]) ?>
            </div>
        <?php endif; ?>
        <div>
            <?php if ($modele->description) : ?>
                <p class="text-xl leading-relaxed" data-anim><?= nl2br(h($modele->description)) ?></p>
            <?php endif; ?>
            <?php if ($liens !== []) : ?>
                <p class="mt-8 flex flex-wrap gap-6">
                    <?php foreach ($liens as $libelle => $url) : ?>
                        <a class="lien-fleche" href="<?= h($url) ?>" target="_blank" rel="noopener nofollow"><?= h($libelle) ?> <span class="fleche" aria-hidden="true">↗</span></a>
                    <?php endforeach; ?>
                </p>
            <?php endif; ?>
        </div>
    </section>
<?php endif; ?>

<?php if (count($seances) > 0) : ?>
    <section class="conteneur mt-24">
        <h2 class="titre-section mb-10">Séances</h2>
        <ul class="divide-y divide-trait border-y border-trait">
            <?php foreach ($seances as $seance) : ?>
                <li>
                    <a class="group flex flex-wrap items-baseline justify-between gap-x-8 gap-y-1 py-5" href="<?= $this->Url->build('/seances/' . $seance->slug) ?>">
                        <span class="text-2xl transition-colors group-hover:text-accent-fort"><?= h($seance->titre) ?></span>
                        <span class="text-encre-douce"><?= h(implode(' · ', array_filter([
                            $seance->date_shooting?->format('d/m/Y'),
                            $seance->lieu,
                        ]))) ?></span>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    </section>
<?php endif; ?>

<?php if (count($photos) > 0) : ?>
    <section class="conteneur mt-24">
        <h2 class="titre-section mb-10">Photos</h2>
        <?= $this->element('grille_photos', ['photos' => $photos]) ?>
    </section>
<?php endif; ?>
