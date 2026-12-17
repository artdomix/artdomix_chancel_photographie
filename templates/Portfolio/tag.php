<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\Tag $tag
 * @var iterable $photos
 */
?>
<?= $this->Seo->partage(['titre' => $tag->nom . ' — Chancel Photographie']) ?>

<?= $this->element('entete_page', [
    'fil' => [['nom' => 'Portfolio', 'url' => '/portfolio'], ['nom' => $tag->nom, 'url' => '/tag/' . $tag->slug]],
    'surtitre' => $tag->type->label(),
    'titre' => $tag->nom,
]) ?>

<section class="conteneur">
    <?= $this->element('grille_photos', ['photos' => $photos, 'paginer' => true]) ?>
</section>
