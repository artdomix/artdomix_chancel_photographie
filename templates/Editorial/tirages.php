<?php
/**
 * @var \App\View\AppView $this
 * @var iterable $tirages
 */
?>
<?= $this->Seo->partage([
    'titre' => 'Tirages — Chancel Photographie',
    'description' => 'Tirages d\'art signés, formats et papiers disponibles.',
]) ?>

<?= $this->element('entete_page', [
    'surtitre' => 'Tirages d\'art',
    'titre' => 'Tirages',
    'chapo' => 'Chaque photographie du portfolio peut être tirée sur commande. Les formats et papiers ci-dessous '
        . 'sont ceux tenus en stock ; pour un autre format, il suffit de le demander.',
    'suite' => '<p class="mt-8"><a class="lien-fleche" href="' . h($this->Url->build('/contact', ['?' => ['demande' => 'achat-tirage']]))
        . '">Demander un autre format <span class="fleche" aria-hidden="true">→</span></a></p>',
]) ?>

<section class="conteneur">
    <?php if (count($tirages) === 0) : ?>
        <p class="rounded-[var(--radius-carte)] bg-fond-doux py-16 text-center text-encre-douce">Aucun tirage proposé pour l'instant.</p>
    <?php else : ?>
        <div data-anim="grille" class="grid gap-x-8 gap-y-14 md:grid-cols-2 lg:grid-cols-3">
            <?php foreach ($tirages as $tirage) : ?>
                <article data-anim-item class="group flex flex-col">
                    <?php if ($tirage->photo !== null) : ?>
                        <a href="<?= $this->Url->build('/photo/' . $tirage->photo->slug) ?>" class="block" data-curseur="Voir">
                            <div class="cadre aspect-[4/5]">
                                <?= $this->Photo->image($tirage->photo, 'grid', [
                                    'class' => 'absolute inset-0 h-full w-full object-cover',
                                    'sizes' => '(min-width: 1024px) 30vw, (min-width: 768px) 45vw, 100vw',
                                ]) ?>
                            </div>
                        </a>
                    <?php endif; ?>

                    <div class="mt-6 flex flex-1 flex-col">
                        <div class="flex items-baseline justify-between gap-4">
                            <h2 class="text-2xl"><?= h($tirage->photo->titre ?? 'Tirage') ?></h2>
                            <?php if ($tirage->prix !== null) : ?>
                                <p class="shrink-0 text-xl font-semibold tracking-[-0.02em]"><?= h(number_format((float)$tirage->prix, 2, ',', ' ')) ?> €</p>
                            <?php endif; ?>
                        </div>

                        <dl class="mt-4 divide-y divide-trait border-y border-trait text-[0.95rem]">
                            <?php foreach (
                                [
                                    'Type' => $tirage->typetirage?->nom,
                                    'Format' => $tirage->format,
                                    'Papier' => $tirage->papier,
                                    'Édition' => $tirage->tirage_limite !== null
                                        ? sprintf('limitée à %d exemplaires', $tirage->tirage_limite)
                                        : null,
                                ] as $libelle => $valeur
                            ) : ?>
                                <?php if ($valeur) : ?>
                                    <div class="flex justify-between gap-6 py-2.5">
                                        <dt class="text-encre-douce"><?= h($libelle) ?></dt>
                                        <dd class="text-right font-medium"><?= h($valeur) ?></dd>
                                    </div>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </dl>

                        <?php
                        // La commande arrive au formulaire de contact avec la
                        // nature de la demande et la référence du tirage déjà
                        // remplies : le visiteur n'a plus qu'à se présenter.
                        ?>
                        <a class="bouton mt-6 self-start"
                           href="<?= h($this->Url->build('/contact', ['?' => [
                               'demande' => 'achat-tirage',
                               'sujet' => $tirage->reference(),
                           ]])) ?>">Commander ce tirage <span aria-hidden="true">→</span></a>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
