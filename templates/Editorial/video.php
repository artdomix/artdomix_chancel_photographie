<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\Video $video
 */

use App\Model\Enum\Plateforme;
?>
<?= $this->Seo->partage([
    'titre' => $video->titre . ' — Chancel Photographie',
    'description' => (string)($video->description ?? ''),
    'image' => $video->photo,
    'type' => 'video.other',
]) ?>

<?= $this->element('entete_page', [
    'fil' => [['nom' => 'Vidéos', 'url' => '/videos'], ['nom' => $video->titre, 'url' => '/videos/' . $video->slug]],
    'surtitre' => $video->typevideo->nom ?? $video->plateforme->label(),
    'titre' => $video->titre,
]) ?>

<section class="conteneur">
    <?php
    // L'URL est composée par l'enum à partir de la seule référence : rien de ce
    // qui est saisi en admin n'atterrit tel quel dans l'attribut `src`.
    // `youtube-nocookie` côté YouTube, et pas d'autoplay — la lecture reste un
    // choix du visiteur.
    ?>
    <div class="cadre aspect-video w-full bg-[#111013]">
        <?php if ($video->plateforme === Plateforme::Fichier) : ?>
            <?php
            // Vidéo hébergée ici : le lecteur du navigateur. `preload="metadata"`
            // ne charge que l'en-tête du fichier tant que le visiteur ne lance
            // pas la lecture, pas les dizaines de mégaoctets de la vidéo.
            ?>
            <video class="absolute inset-0 h-full w-full"
                   src="<?= h($this->Url->build(
                       $video->plateforme->urlEmbed($video->video_ref),
                       ['escape' => false],
                   )) ?>"
                   <?php if ($video->photo !== null) : ?>
                       poster="<?= h($this->Photo->url($video->photo, 'large')) ?>"
                   <?php endif; ?>
                   title="<?= h($video->titre) ?>"
                   controls playsinline preload="metadata"></video>
        <?php else : ?>
            <iframe class="absolute inset-0 h-full w-full"
                    src="<?= h($video->plateforme->urlEmbed($video->video_ref)) ?>"
                    title="<?= h($video->titre) ?>"
                    loading="lazy"
                    referrerpolicy="strict-origin-when-cross-origin"
                    allow="accelerometer; clipboard-write; encrypted-media; picture-in-picture"
                    allowfullscreen></iframe>
        <?php endif; ?>
    </div>

    <div class="mt-12 grid gap-10 md:grid-cols-[13rem_minmax(0,1fr)] lg:gap-20">
        <p class="text-encre-douce">
            <?= h($video->plateforme->label()) ?>
            <?php if ($video->duree !== null) : ?>
                · <?= h(sprintf('%d min', (int)ceil($video->duree / 60))) ?>
            <?php endif; ?>
        </p>
        <?php if ($video->description) : ?>
            <div class="max-w-3xl text-xl leading-relaxed" data-anim><?= nl2br(h($video->description)) ?></div>
        <?php endif; ?>
    </div>
</section>
