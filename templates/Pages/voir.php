<?php
/**
 * Page éditoriale (mentions légales, à propos, conditions de vente…).
 *
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\Page $page
 */
?>
<?= $this->Seo->partage([
    'titre' => $page->titre . ' — Chancel Photographie',
    'description' => (string)($page->meta_description ?? ''),
    'type' => 'article',
]) ?>

<?= $this->element('entete_page', [
    'surtitre' => 'Informations',
    'titre' => $page->titre,
]) ?>

<article class="conteneur grid gap-10 md:grid-cols-[13rem_minmax(0,1fr)] lg:gap-20">
    <aside class="text-sm text-encre-douce">
        <?php if ($page->modified !== null) : ?>
            Dernière mise à jour le <?= h($page->modified->format('d/m/Y')) ?>.
        <?php endif; ?>
    </aside>

    <?php
    // Contenu saisi en HTML depuis l'administration, donc affiché tel quel. La
    // section n'est accessible qu'aux administrateurs : c'est le photographe qui
    // écrit ces pages, pas un visiteur.
    ?>
    <div class="prose-chancel max-w-3xl">
        <?= $page->contenu ?>

        <?php if ($page->slug === 'poser-pour-moi') : ?>
            <p><a class="bouton no-underline" href="<?= $this->Url->build('/candidature') ?>">Déposer ma candidature <span aria-hidden="true">→</span></a></p>
        <?php endif; ?>
    </div>
</article>
