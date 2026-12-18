<?php
/**
 * Vidéos d'un moodboard après la première : des vignettes, ouvertes dans la
 * fenêtre vidéo du site (`initVideos` dans chancel.js). Un lecteur par vidéo
 * chargerait autant de fois YouTube ou Vimeo.
 *
 * @var \App\View\AppView $this
 * @var list<\App\Model\Entity\MoodboardVideo> $videos
 * @var string $classe Classes de la section.
 */
?>
<section class="<?= h($classe) ?>" aria-label="Autres vidéos">
    <ul class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
        <?php foreach ($videos as $i => $video) : ?>
            <?php
            $nom = sprintf('Vidéo %d — %s', $i + 2, $video->plateforme->label());
            $apercu = $video->apercu();
            $page = $this->Url->build($video->lien(), ['escape' => false]);
            $lecture = $this->Url->build($video->urlLecture(), ['escape' => false]);
            ?>
            <li>
                <a class="group relative block aspect-video overflow-hidden bg-[#1b1a1e]"
                   href="<?= h($page) ?>" target="_blank" rel="noopener"
                   data-video-popup
                   data-video-src="<?= h($lecture) ?>"
                   data-video-titre="<?= h($nom) ?>"
                   aria-label="<?= h('Lire : ' . $nom) ?>">
                    <?php if ($apercu !== null) : ?>
                        <img src="<?= h($apercu) ?>" alt="" width="480" height="360" loading="lazy"
                             referrerpolicy="no-referrer"
                             class="absolute inset-0 h-full w-full object-cover">
                    <?php endif; ?>
                    <span class="absolute inset-0 flex items-center justify-center" aria-hidden="true">
                        <span class="flex h-16 w-16 items-center justify-center rounded-full bg-white/90 text-[#111013] transition-transform duration-500 group-hover:scale-110 motion-reduce:transition-none">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor"><path d="M8 5.5v13l11-6.5z"/></svg>
                        </span>
                    </span>
                </a>
            </li>
        <?php endforeach; ?>
    </ul>
</section>
