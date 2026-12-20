<?php
/**
 * @var \App\View\AppView $this
 * @var list<\App\Model\Entity\Shooting> $aVenir
 * @var list<\App\Model\Entity\Shooting> $passees
 */

$sections = [
    'À venir' => [$aVenir, "Aucune séance prévue pour l'instant."],
    'Passées' => [$passees, 'Vos séances passées apparaîtront ici.'],
];
?>
<h1 class="mb-8 text-2xl">Mes séances</h1>

<?php foreach ($sections as $intitule => [$seances, $vide]) : ?>
    <section class="mb-12">
        <h2 class="mb-4 text-lg"><?= h($intitule) ?></h2>
        <?php if ($seances === []) : ?>
            <p class="text-sm text-gris"><?= h($vide) ?></p>
        <?php else : ?>
            <ul class="grid gap-4 md:grid-cols-2">
                <?php foreach ($seances as $seance) : ?>
                    <li>
                        <a class="flex h-full gap-4 border border-white/10 bg-noir-carte p-4 hover:border-corail"
                           href="<?= $this->Url->build(['action' => 'voir', $seance->id]) ?>">
                            <?php if ($seance->photo !== null) : ?>
                                <img src="<?= h($this->Photo->url($seance->photo, 'thumb', 'jpeg')) ?>" alt=""
                                     width="80" height="80" loading="lazy" class="h-20 w-20 shrink-0 object-cover">
                            <?php endif; ?>
                            <span>
                                <span class="font-display uppercase tracking-titre"><?= h($seance->titre) ?></span>
                                <span class="mt-1 block text-sm text-gris">
                                    <?= h(implode(' · ', array_filter([
                                        $seance->date_shooting?->format('d/m/Y') ?? 'Date à fixer',
                                        $seance->lieu,
                                    ]))) ?>
                                </span>
                                <span class="mt-1 block text-sm text-corail"><?= h($seance->etape->label()) ?></span>
                                <?php
                                $total = count($seance->shooting_taches);
                                $faites = count(array_filter($seance->shooting_taches, fn($t): bool => $t->faite));
                                ?>
                                <?php if ($total > 0 && $intitule === 'À venir') : ?>
                                    <span class="mt-1 block text-sm <?= $faites === $total ? 'text-gris' : 'text-corail' ?>">
                                        <?= h(sprintf('Préparation : %d sur %d', $faites, $total)) ?>
                                    </span>
                                <?php endif; ?>
                            </span>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>
<?php endforeach; ?>
