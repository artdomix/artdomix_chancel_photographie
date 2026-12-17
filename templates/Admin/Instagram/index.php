<?php
/**
 * @var \App\View\AppView $this
 * @var iterable<\App\Model\Entity\InstagramPublication> $planifiees
 * @var iterable<\App\Model\Entity\InstagramPublication> $brouillons
 * @var iterable<\App\Model\Entity\InstagramPublication> $echecs
 * @var iterable<\App\Model\Entity\InstagramPublication> $enCours
 * @var iterable<\App\Model\Entity\InstagramPublication> $publiees
 * @var int $enRetard
 * @var list<string> $problemes
 * @var \DateTimeZone $fuseau
 */

$sections = [
    ['titre' => 'À venir', 'liste' => $planifiees, 'vide' => 'Aucune publication planifiée.'],
    ['titre' => 'En cours d\'envoi', 'liste' => $enCours, 'vide' => null],
    ['titre' => 'Échecs', 'liste' => $echecs, 'vide' => null],
    ['titre' => 'Brouillons', 'liste' => $brouillons, 'vide' => 'Aucun brouillon.'],
    ['titre' => 'Publiées récemment', 'liste' => $publiees, 'vide' => 'Rien n\'a encore été publié d\'ici.'],
];
?>
<div class="mb-8 flex flex-wrap items-center justify-between gap-4">
    <h1 class="text-2xl">Instagram</h1>
    <div class="flex flex-wrap items-center gap-4">
        <?= $this->Form->postLink('Vérifier la connexion', ['action' => 'verifier'], [
            'class' => 'border border-white/20 px-5 py-2 font-display text-sm uppercase tracking-titre hover:border-corail hover:text-corail',
        ]) ?>
        <a class="bg-corail px-5 py-2 font-display text-sm uppercase tracking-titre text-noir hover:bg-corail-sombre"
           href="<?= $this->Url->build(['action' => 'modifier']) ?>">Nouvelle publication</a>
    </div>
</div>

<?php if ($problemes !== []) : ?>
    <div class="mb-8 border border-amber-400/40 bg-amber-400/5 p-4 text-sm" role="status">
        <p class="mb-2 font-display uppercase tracking-titre text-amber-300">Publication impossible pour l'instant</p>
        <ul class="list-disc space-y-1 pl-5 text-gris-clair">
            <?php foreach ($problemes as $probleme) : ?>
                <li><?= h($probleme) ?></li>
            <?php endforeach; ?>
        </ul>
        <p class="mt-2 text-gris">Vous pouvez préparer et planifier dès maintenant : la publication partira une fois la configuration complète.</p>
    </div>
<?php endif; ?>

<?php if ($enRetard > 0) : ?>
    <div class="mb-8 flex flex-wrap items-center justify-between gap-4 border border-corail/50 p-4 text-sm" role="alert">
        <p>
            <?= h(sprintf('%d publication(s) auraient dû partir depuis plus de quinze minutes.', $enRetard)) ?>
            <span class="text-gris">La tâche planifiée ne semble pas tourner.</span>
        </p>
        <?= $this->Form->postLink('Publier ce qui est dû', ['action' => 'publierDues'], [
            'class' => 'bg-corail px-4 py-2 font-display text-xs uppercase tracking-titre text-noir hover:bg-corail-sombre',
            'confirm' => 'Publier maintenant toutes les publications en retard ?',
        ]) ?>
    </div>
<?php endif; ?>

<?php foreach ($sections as $section) : ?>
    <?php $nb = count($section['liste']); ?>
    <?php if ($nb === 0 && $section['vide'] === null) {
        continue;
    } ?>
    <section class="mb-10">
        <h2 class="mb-2 text-lg">
            <?= h($section['titre']) ?>
            <span class="text-sm text-gris">(<?= h((string)$nb) ?>)</span>
        </h2>
        <?php if ($nb === 0) : ?>
            <p class="text-sm text-gris"><?= h($section['vide']) ?></p>
        <?php else : ?>
            <ul>
                <?php foreach ($section['liste'] as $publication) : ?>
                    <?= $this->element('admin/ligne_instagram', compact('publication', 'fuseau')) ?>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>
<?php endforeach; ?>

<details class="mt-12 border-t border-white/10 pt-6 text-sm text-gris">
    <summary class="cursor-pointer text-blanc-casse">Comment partent les publications planifiées ?</summary>
    <p class="mt-3 max-w-2xl">
        Une tâche planifiée de l'hébergement lance la commande ci-dessous toutes les cinq à dix
        minutes ; chaque publication part au plus tard un intervalle après son heure. Sans cette
        tâche, le bouton « Publier ce qui est dû » apparaît ici dès qu'une publication prend du retard.
    </p>
    <code class="mt-3 block select-all bg-noir-clair px-3 py-2 text-blanc-casse">php <?= h(ROOT) ?>/bin/cake.php instagram publier</code>
</details>
