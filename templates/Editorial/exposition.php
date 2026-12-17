<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\Exposition $exposition
 */

$periode = match (true) {
    $exposition->date_debut === null => '',
    $exposition->date_fin === null => $exposition->date_debut->format('d/m/Y'),
    default => sprintf(
        'du %s au %s',
        $exposition->date_debut->format('d/m/Y'),
        $exposition->date_fin->format('d/m/Y'),
    ),
};
?>
<?= $this->Seo->partage([
    'titre' => $exposition->titre . ' — Chancel Photographie',
    'description' => (string)($exposition->description ?? ''),
    'image' => $exposition->photo,
    'type' => 'article',
]) ?>

<?= $this->element('entete_page', [
    'fil' => [['nom' => 'Expositions', 'url' => '/expositions'], ['nom' => $exposition->titre, 'url' => '/expositions/' . $exposition->slug]],
    'surtitre' => 'Exposition',
    'titre' => $exposition->titre,
]) ?>

<section class="conteneur">
    <dl class="grid gap-6 border-y border-trait py-8 sm:grid-cols-2 md:grid-cols-3">
        <?php if ($exposition->lieu) : ?>
            <div>
                <dt class="text-sm text-encre-douce">Lieu</dt>
                <dd class="mt-1 text-xl font-medium"><?= h($exposition->lieu) ?></dd>
            </div>
        <?php endif; ?>
        <?php if ($periode !== '') : ?>
            <div>
                <dt class="text-sm text-encre-douce">Dates</dt>
                <dd class="mt-1 text-xl font-medium"><?= h($periode) ?></dd>
            </div>
        <?php endif; ?>
    </dl>

    <?php if ($exposition->photo !== null) : ?>
        <div class="cadre mt-12" data-anim="image">
            <?= $this->Photo->image($exposition->photo, 'large', [
                'class' => 'block h-auto w-full',
                'sizes' => '100vw',
            ]) ?>
        </div>
    <?php endif; ?>

    <?php if ($exposition->description) : ?>
        <div class="mt-14 grid gap-10 md:grid-cols-[13rem_minmax(0,1fr)] lg:gap-20">
            <p class="surtitre">Le propos</p>
            <div class="max-w-3xl text-xl leading-relaxed" data-anim><?= nl2br(h($exposition->description)) ?></div>
        </div>
    <?php endif; ?>
</section>
