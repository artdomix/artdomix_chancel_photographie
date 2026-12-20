<?php
/**
 * @var \App\View\AppView $this
 * @var int $nbPhotos
 * @var int $nbAlbums
 * @var int $nbMoodboards
 * @var int $nbMessagesNonLus
 * @var iterable<\App\Model\Entity\Message> $messagesNonLus
 * @var int $nbSansAlbum
 * @var iterable<\App\Model\Entity\Photo> $photosSansAlbum
 * @var array<string, int> $aTraiter
 * @var iterable<\App\Model\Entity\MoodboardCommentaire> $derniersRetours
 * @var iterable $dernieresPhotos
 * @var iterable<\App\Model\Entity\InstagramPublication> $prochainesInstagram
 * @var int $nbEchecsInstagram
 * @var \DateTimeZone $fuseau
 */

$raccourcis = [
    'Importer des photos' => ['controller' => 'Photos', 'action' => 'ajouter'],
    'Nouvel album' => ['controller' => 'Albums', 'action' => 'modifier'],
    'Nouveau moodboard' => ['controller' => 'Moodboards', 'action' => 'modifier'],
    'Nouvelle séance' => ['controller' => 'Shootings', 'action' => 'modifier'],
    'Nouvel article' => ['controller' => 'Articles', 'action' => 'modifier'],
    'Nouveau compte' => ['controller' => 'Users', 'action' => 'modifier'],
];
?>
<h1 class="mb-6 text-2xl">Tableau de bord</h1>

<nav class="mb-8 flex flex-wrap gap-3 text-sm" aria-label="Raccourcis">
    <?php foreach ($raccourcis as $libelle => $cible) : ?>
        <a class="border border-white/20 px-4 py-2 hover:border-corail hover:text-corail"
           href="<?= $this->Url->build($cible) ?>"><?= h($libelle) ?></a>
    <?php endforeach; ?>
</nav>

<div class="grid grid-cols-2 gap-4 md:grid-cols-4">
    <?php foreach (
    [
        'Photos' => $nbPhotos,
        'Albums' => $nbAlbums,
        'Moodboards' => $nbMoodboards,
        'Messages non lus' => $nbMessagesNonLus,
    ] as $libelle => $valeur
) : ?>
        <div class="border border-white/10 bg-noir-carte p-5">
            <div class="font-display text-3xl text-corail"><?= h((string)$valeur) ?></div>
            <div class="mt-1 text-sm text-gris"><?= h($libelle) ?></div>
        </div>
    <?php endforeach; ?>
</div>

<?php if ($aTraiter !== []) : ?>
    <?php
    $libelles = [
        'Candidatures' => 'Candidatures à étudier',
        'Retours' => 'Retours à relire',
        'RetoursGaleries' => 'Retours de galerie à lire',
        'Modeles' => 'Fiches modèles à valider',
        'Diffusions' => 'Photos refusées encore en ligne',
    ];
    ?>
    <section class="mt-10">
        <h2 class="mb-4 text-lg">À traiter</h2>
        <ul class="flex flex-wrap gap-3 text-sm">
            <?php foreach ($aTraiter as $controleur => $nombre) : ?>
                <li>
                    <a class="block border border-corail px-4 py-2 text-corail hover:bg-corail hover:text-noir"
                       href="<?= $this->Url->build(['controller' => $controleur, 'action' => 'index']) ?>">
                        <?= h($libelles[$controleur] . ' : ' . $nombre) ?>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    </section>
<?php endif; ?>

<?php if (count($messagesNonLus) > 0) : ?>
    <section class="mt-10">
        <div class="mb-4 flex flex-wrap items-baseline justify-between gap-4">
            <h2 class="text-lg">Messages non lus</h2>
            <a class="lien-souligne text-sm text-gris"
               href="<?= $this->Url->build(['controller' => 'Messages', 'action' => 'index']) ?>">Tous les messages →</a>
        </div>
        <ul class="divide-y divide-white/10 border-y border-white/10">
            <?php foreach ($messagesNonLus as $message) : ?>
                <li>
                    <?php // Marqué lu à la première ouverture ; il reste affiché jusqu'au prochain chargement. ?>
                    <details hx-post="<?= h($this->Url->build(['controller' => 'Messages', 'action' => 'marquerLu', $message->id])) ?>"
                             hx-trigger="toggle once" hx-swap="none"
                             hx-headers='{"X-CSRF-Token": "<?= h($this->getRequest()->getAttribute('csrfToken')) ?>"}'>
                        <summary class="flex cursor-pointer flex-wrap justify-between gap-x-6 gap-y-1 py-3 text-sm hover:text-corail">
                            <span>
                                <span class="font-semibold"><?= h($message->nom) ?></span>
                                — <?= h($message->sujet ?: $message->demande->nom ?? 'Sans objet') ?>
                            </span>
                            <span class="text-gris"><?= h($message->created->format('d/m/Y H:i')) ?></span>
                        </summary>
                        <div class="max-w-2xl space-y-5 pb-6 pt-2">
                            <p class="leading-relaxed"><?= nl2br(h($message->contenu)) ?></p>
                            <?php if ($message->telephone) : ?>
                                <p class="text-sm text-gris">Téléphone : <?= h($message->telephone) ?></p>
                            <?php endif; ?>
                            <?= $this->element('admin/reponse_message', ['message' => $message]) ?>
                        </div>
                    </details>
                </li>
            <?php endforeach; ?>
        </ul>
    </section>
<?php endif; ?>

<?php if ($nbSansAlbum > 0) : ?>
    <section class="mt-10">
        <div class="mb-4 flex flex-wrap items-baseline justify-between gap-4">
            <h2 class="text-lg">Mes photos sans album (<?= h((string)$nbSansAlbum) ?>)</h2>
            <a class="lien-souligne text-sm text-gris"
               href="<?= $this->Url->build(['controller' => 'Photos', 'action' => 'index', '?' => ['filtre' => 'sans-album']]) ?>">Les ranger →</a>
        </div>
        <ul class="grid grid-cols-3 gap-4 sm:grid-cols-6">
            <?php foreach ($photosSansAlbum as $photo) : ?>
                <li>
                    <img src="<?= h($this->Photo->url($photo, 'thumb', 'jpeg')) ?>" alt="<?= h((string)$photo->titre) ?>"
                         width="320" height="213" loading="lazy" class="aspect-[3/2] w-full object-cover">
                </li>
            <?php endforeach; ?>
        </ul>
    </section>
<?php endif; ?>

<section class="mt-10">
    <div class="mb-4 flex flex-wrap items-baseline justify-between gap-4">
        <h2 class="text-lg">Instagram</h2>
        <a class="lien-souligne text-sm text-gris" href="<?= $this->Url->build(['controller' => 'Instagram', 'action' => 'index']) ?>">
            Toutes les publications →
        </a>
    </div>

    <?php if ($nbEchecsInstagram > 0) : ?>
        <p class="mb-4 border border-red-400/40 px-4 py-3 text-sm text-red-300" role="alert">
            <?= h(sprintf('%d publication(s) en échec : ouvrez la section Instagram pour voir pourquoi.', $nbEchecsInstagram)) ?>
        </p>
    <?php endif; ?>

    <?php if (count($prochainesInstagram) === 0) : ?>
        <p class="text-sm text-gris">Aucune publication planifiée.</p>
    <?php else : ?>
        <ul class="space-y-2 text-sm">
            <?php foreach ($prochainesInstagram as $publication) : ?>
                <li class="flex justify-between gap-4 border-b border-white/5 py-2">
                    <span class="truncate"><?= h($publication->intitule()) ?></span>
                    <span class="shrink-0 text-gris">
                        <?= h($publication->planifiee_le?->setTimezone($fuseau)->format('d/m/Y à H:i') ?? '—') ?>
                    </span>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</section>

<?php if (count($derniersRetours) > 0) : ?>
    <section class="mt-10">
        <div class="mb-4 flex flex-wrap items-baseline justify-between gap-4">
            <h2 class="text-lg">Derniers commentaires des membres</h2>
            <a class="lien-souligne text-sm text-gris" href="<?= $this->Url->build(['controller' => 'Retours', 'action' => 'index']) ?>">Tous les retours →</a>
        </div>
        <ul class="space-y-2 text-sm">
            <?php foreach ($derniersRetours as $retour) : ?>
                <li class="flex justify-between gap-4 border-b border-white/5 py-2">
                    <span class="truncate"><?= h(($retour->auteur ?: 'Membre') . ' : ' . $retour->contenu) ?></span>
                    <span class="shrink-0 text-gris"><?= h($retour->moodboard->titre) ?></span>
                </li>
            <?php endforeach; ?>
        </ul>
    </section>
<?php endif; ?>

<h2 class="mb-4 mt-10 text-lg">Dernières photos</h2>
<?php // La vignette « thumb » suffit à reconnaître une photo : le tableau de
// bord ne doit pas charger les déclinaisons plus lourdes. ?>
<ul class="grid grid-cols-2 gap-4 text-sm sm:grid-cols-3 lg:grid-cols-6">
    <?php foreach ($dernieresPhotos as $photo) : ?>
        <li>
            <a class="group block" href="<?= $this->Url->build([
                'controller' => 'Photos',
                'action' => 'modifier',
                $photo->id,
            ]) ?>">
                <img src="<?= h($this->Photo->url($photo, 'thumb', 'jpeg')) ?>" alt=""
                     width="320" height="213" loading="lazy"
                     class="aspect-[3/2] w-full object-cover opacity-90 group-hover:opacity-100">
                <span class="mt-2 block truncate group-hover:text-corail">
                    <?= h($photo->titre ?? $photo->fichier) ?>
                </span>
                <span class="block text-xs text-gris">
                    <?= h($photo->exif?->date_capture?->format('d/m/Y') ?? '—') ?>
                </span>
            </a>
        </li>
    <?php endforeach; ?>
</ul>
