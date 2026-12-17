<?php
/**
 * Bloc « blog vidéo » de l'accueil, repris du bouton vidéo d'Ohio : une grande
 * couverture et son bouton de lecture, à côté du propos de la vidéo et des
 * vidéos suivantes.
 *
 * La vidéo principale se choisit dans l'administration des vidéos (case
 * « Vidéo principale de l'accueil »). Le lecteur ne se charge qu'au clic, dans
 * une fenêtre : aucune requête vers YouTube ou Vimeo tant que le visiteur n'a
 * rien demandé. Sans JavaScript, le lien mène à la page de la vidéo.
 *
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\Video $video
 * @var iterable<\App\Model\Entity\Video> $autresVideos
 * @var \App\Model\Entity\Photo|null $couverture Photo de couverture à défaut de vignette.
 */

$couverture = $video->photo ?? $couverture ?? null;
$lien = $this->Url->build('/videos/' . $video->slug);
$duree = static fn(?int $secondes): string => $secondes === null
    ? ''
    : sprintf('%d:%02d', intdiv($secondes, 60), $secondes % 60);
?>
<section class="conteneur py-24 md:py-36" aria-labelledby="titre-video">
    <div class="mb-14 flex flex-wrap items-end justify-between gap-6 md:mb-20">
        <div>
            <p class="surtitre mb-5" data-anim>Blog vidéo</p>
            <h2 id="titre-video" class="titre-section" data-anim="mots">Vidéo</h2>
        </div>
        <a class="lien-fleche" href="<?= $this->Url->build('/videos') ?>">
            Toutes les vidéos <span class="fleche" aria-hidden="true">→</span>
        </a>
    </div>

    <div class="grid gap-10 lg:grid-cols-[minmax(0,7fr)_minmax(0,4fr)] lg:gap-16">
        <a href="<?= $lien ?>" class="group block" data-curseur="Lire"
           data-video-popup
           data-video-src="<?= h($this->Url->build(
               $video->plateforme->urlLecture($video->video_ref),
               ['escape' => false],
           )) ?>"
           data-video-titre="<?= h($video->titre) ?>"
           aria-label="<?= h('Lire la vidéo : ' . $video->titre) ?>">
            <span class="cadre flex aspect-[4/3] items-center justify-center bg-[#111013] text-white md:aspect-[16/10]"
                  data-anim="image">
                <?php if ($couverture !== null) : ?>
                    <?= $this->Photo->image($couverture, 'large', [
                        'class' => 'absolute inset-0 h-full w-full object-cover',
                        'sizes' => '(min-width: 1024px) 60vw, 100vw',
                    ]) ?>
                <?php endif; ?>
                <span class="absolute inset-0 bg-gradient-to-t from-black/65 via-black/15 to-black/35"></span>

                <span class="relative flex flex-col items-center gap-6">
                    <span class="flex h-20 w-20 items-center justify-center rounded-full bg-white text-[#111013] shadow-[0_10px_40px_rgba(0,0,0,0.35)] transition-transform duration-500 group-hover:scale-110 md:h-24 md:w-24">
                        <svg class="ml-1" width="18" height="26" viewBox="0 0 13 20" fill="currentColor" aria-hidden="true">
                            <path d="M0 20L13 10L0 0V20Z"/>
                        </svg>
                    </span>
                    <span class="px-6 text-center text-sm font-semibold uppercase tracking-[0.2em]">
                        <?= h($video->titre) ?>
                    </span>
                </span>

                <?php if ($video->duree !== null) : ?>
                    <span class="absolute bottom-5 left-5 rounded-full bg-black/45 px-3 py-1 text-xs tabular-nums backdrop-blur-sm">
                        <?= h($duree($video->duree)) ?>
                    </span>
                <?php endif; ?>
            </span>
        </a>

        <div class="flex flex-col justify-between gap-12">
            <div data-anim>
                <p class="text-sm text-encre-douce">
                    <?= h(implode(' · ', array_filter([
                        $video->typevideo->nom ?? null,
                        $video->plateforme->label(),
                        $duree($video->duree),
                    ]))) ?>
                </p>
                <h3 class="mt-4 text-3xl font-semibold tracking-[-0.03em] md:text-4xl"><?= h($video->titre) ?></h3>
                <?php if ($video->description) : ?>
                    <p class="mt-5 leading-relaxed text-encre-douce">
                        <?= h($this->Text->truncate((string)$video->description, 240, ['exact' => false])) ?>
                    </p>
                <?php endif; ?>
                <a class="lien-fleche mt-8" href="<?= $lien ?>">
                    Voir la vidéo <span class="fleche" aria-hidden="true">→</span>
                </a>
            </div>

            <?php if (count($autresVideos) > 0) : ?>
                <div>
                    <p class="surtitre mb-4">À voir aussi</p>
                    <ul class="border-t border-trait" data-anim="grille">
                        <?php foreach ($autresVideos as $autre) : ?>
                            <li data-anim-item class="border-b border-trait">
                                <a class="group flex items-center justify-between gap-6 py-5"
                                   href="<?= $this->Url->build('/videos/' . $autre->slug) ?>">
                                    <span class="font-medium transition-transform duration-500 group-hover:translate-x-1.5">
                                        <?= h($autre->titre) ?>
                                    </span>
                                    <span class="shrink-0 text-sm text-encre-douce tabular-nums">
                                        <?= h($duree($autre->duree) ?: ($autre->typevideo->nom ?? '')) ?>
                                    </span>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>
