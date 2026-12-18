<?php
/**
 * Première vidéo d'un moodboard, en grand.
 *
 * Elle démarre seule et sans le son. Le lecteur est posé par
 * `chancel-moodboard.js`, qui le laisse à l'arrêt pour qui a demandé moins
 * d'animations ; sans JavaScript, il est à l'arrêt aussi.
 *
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\MoodboardVideo $video
 * @var string $titre Titre du moodboard.
 */

// `Url->build()` ajoute le sous-dossier d'installation au chemin d'un fichier,
// et laisse telle quelle une adresse complète.
$adresse = fn(string $url): string => h($this->Url->build($url, ['escape' => false]));
$nom = 'Vidéo du moodboard « ' . $titre . ' »';
?>
<div class="relative aspect-video w-full overflow-hidden bg-black"
     data-video-vedette
     data-src-auto="<?= $adresse($video->urlLectureMuette()) ?>"
     data-src-arret="<?= $adresse($video->urlLecteur()) ?>"
     <?= $video->estFichier() ? 'data-fichier' : '' ?>
     data-titre="<?= h($nom) ?>">
    <noscript>
        <?php if ($video->estFichier()) : ?>
        <video class="absolute inset-0 h-full w-full" src="<?= $adresse($video->urlLecteur()) ?>"
               title="<?= h($nom) ?>" controls playsinline preload="metadata"></video>
        <?php else : ?>
        <iframe class="absolute inset-0 h-full w-full"
                src="<?= $adresse($video->urlLecteur()) ?>"
                title="<?= h($nom) ?>"
                referrerpolicy="strict-origin-when-cross-origin"
                allow="encrypted-media; picture-in-picture"
                allowfullscreen></iframe>
        <?php endif; ?>
    </noscript>
</div>
