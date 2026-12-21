<?php
/**
 * Fiche de préparation d'une séance, pensée pour un téléphone.
 *
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\Shooting $seance
 * @var \App\Model\Entity\Moodboard|null $moodboard
 * @var bool $enLigne
 * @var bool $peutCocher
 * @var bool $peutDecider
 * @var bool $peutRepondre
 */

$adresse = $seance->adresse_rdv ?: $seance->lieu;
$textes = array_filter([
    'Tenue' => $seance->tenue,
    'Maquillage et coiffure' => $seance->maquillage,
    'À savoir' => $seance->consignes,
]);
$bouton = 'inline-block border border-corail px-5 py-3 font-display text-sm uppercase tracking-titre text-corail hover:bg-corail hover:text-noir';
?>
<a class="lien-souligne text-sm text-gris" href="<?= $this->Url->build(['action' => 'index']) ?>">← Mes séances</a>
<h1 class="mt-2 text-2xl md:text-4xl"><?= h($seance->titre) ?></h1>

<?= $this->element('membre/suivi_seance', compact('seance', 'peutRepondre', 'bouton')) ?>

<dl class="mt-8 grid gap-4 sm:grid-cols-2">
    <div class="border border-white/10 bg-noir-carte p-5">
        <dt class="text-sm text-gris">Quand</dt>
        <dd class="mt-1 text-lg">
            <?= h($seance->date_shooting?->format('d/m/Y') ?? 'Date à fixer') ?><?= $seance->heure_rdv !== null ? ' à ' . h($seance->heure_rdv->format('H:i')) : '' ?>
            <?php if ($seance->estAVenir()) : ?>
                <a class="lien-souligne mt-1 block text-sm" href="<?= $this->Url->build(['action' => 'agenda', $seance->id]) ?>">Ajouter à mon agenda</a>
            <?php endif; ?>
        </dd>
    </div>
    <div class="border border-white/10 bg-noir-carte p-5">
        <dt class="text-sm text-gris">Où</dt>
        <dd class="mt-1 text-lg">
            <?= h($adresse ?: 'Lieu à préciser') ?>
            <?php if ($seance->adresse_rdv && $seance->estAVenir()) : ?>
                <a class="lien-souligne mt-1 block text-sm" target="_blank" rel="noopener noreferrer"
                   href="<?= h('https://www.openstreetmap.org/search?' . http_build_query(['query' => $seance->adresse_rdv])) ?>">Voir sur la carte</a>
            <?php endif; ?>
        </dd>
    </div>
</dl>

<?php if ($seance->shooting_taches !== []) : ?>
    <section class="mt-10 max-w-2xl">
        <h2 class="mb-3 text-lg">À préparer</h2>
        <ul class="border-t border-white/10">
            <?php foreach ($seance->shooting_taches as $tache) : ?>
                <?= $this->element('membre/tache_seance', compact('seance', 'tache', 'peutCocher')) ?>
            <?php endforeach; ?>
        </ul>
    </section>
<?php endif; ?>

<?php foreach ($textes as $intitule => $texte) : ?>
    <section class="mt-10 max-w-2xl">
        <h2 class="mb-3 text-lg"><?= h($intitule) ?></h2>
        <p class="leading-relaxed"><?= nl2br(h($texte)) ?></p>
    </section>
<?php endforeach; ?>

<div class="mt-10 flex flex-wrap gap-3">
    <?php if ($peutDecider) : ?>
        <a class="<?= $bouton ?>" href="<?= $this->Url->build(['controller' => 'Diffusion', 'action' => 'voir', $seance->id]) ?>">Diffusion de mes photos</a>
    <?php endif; ?>
    <?php if ($moodboard !== null) : ?>
        <a class="<?= $bouton ?>" href="<?= $this->Url->build(['controller' => 'Moodboards', 'action' => 'voir', $moodboard->id]) ?>">Voir le moodboard</a>
    <?php endif; ?>
    <?php foreach ($seance->albums as $album) : ?>
        <a class="<?= $bouton ?>" href="<?= $this->Url->build('/portfolio/' . $album->slug) ?>"><?=
            // Le nom n'est utile que pour choisir entre plusieurs albums.
            h(count($seance->albums) > 1 ? 'Photos : ' . $album->nom : 'Voir les photos')
        ?></a>
        <?php if ($peutDecider) : ?>
            <a class="self-center text-sm text-gris underline underline-offset-4 hover:text-corail"
               href="<?= $this->Url->build(['controller' => 'Diffusion', 'action' => 'voir', $seance->id, '#' => 'album-' . $album->id]) ?>"><?=
                h(count($seance->albums) > 1 ? 'Accepter ou refuser celles de « ' . $album->nom . ' »' : 'Accepter ou refuser chaque photo')
            ?></a>
        <?php endif; ?>
    <?php endforeach; ?>
    <?php if ($enLigne) : ?>
        <a class="<?= $bouton ?>" href="<?= $this->Url->build('/seances/' . $seance->slug) ?>">Page sur le site</a>
    <?php endif; ?>
</div>
