<?php
/**
 * @var \App\View\AppView $this
 * @var array $points
 * @var int $nbPoints
 */

// Leaflet n'est chargé que sur cette page : les 150 Ko de la bibliothèque n'ont
// rien à faire sur les autres. Le bloc « script » est rendu après `front()`,
// donc `window.L` existe avant l'exécution différée de chancel.js.
$this->append('script', $this->Assets->carte());
?>
<?= $this->Seo->partage(['titre' => 'Carte — Chancel Photographie']) ?>

<?= $this->element('entete_page', [
    'surtitre' => 'Carte',
    'titre' => 'Où les images ont été prises',
    'chapo' => sprintf('%d photo(s) géolocalisée(s), d\'après les données GPS des fichiers.', $nbPoints),
]) ?>

<section class="conteneur">
    <?php if ($nbPoints === 0) : ?>
        <p class="rounded-[var(--radius-carte)] bg-fond-doux py-16 text-center text-encre-douce">Aucune photo géolocalisée pour l'instant.</p>
    <?php else : ?>
        <?php
        // Les points sont passés en JSON dans un attribut de données plutôt que
        // dans un <script> inline : cela évite d'avoir à assouplir la CSP.
        ?>
        <div id="carte" class="z-0 h-[72vh] w-full overflow-hidden rounded-[var(--radius-carte)] border border-trait"
             data-carte='<?= h(json_encode($points, JSON_UNESCAPED_UNICODE | JSON_HEX_APOS | JSON_HEX_QUOT)) ?>'
             role="application"
             aria-label="Carte des photos géolocalisées"></div>

        <noscript>
            <ul class="mt-6 space-y-2 text-sm">
                <?php foreach ($points as $point) : ?>
                    <li>
                        <a class="lien-menu" href="<?= h($point['url']) ?>"><?= h($point['titre']) ?></a>
                        <span class="text-encre-douce">(<?= h((string)$point['lat']) ?>, <?= h((string)$point['lng']) ?>)</span>
                    </li>
                <?php endforeach; ?>
            </ul>
        </noscript>
    <?php endif; ?>
</section>
