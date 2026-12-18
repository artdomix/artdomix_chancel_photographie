<?php
/**
 * Poses favorites, à garder sous la main pendant une séance : deux colonnes sur
 * téléphone, et chaque photo s'ouvre en grand.
 *
 * @var \App\View\AppView $this
 * @var list<\App\Model\Entity\MoodboardFavori> $poses
 */
?>
<h1 class="mb-2 text-2xl">Mes poses favorites</h1>
<p class="mb-8 max-w-2xl text-sm text-gris">
    Les photos que vous avez mises en favori, tous moodboards réunis. Touchez une
    photo pour l'agrandir.
</p>

<?php if ($poses === []) : ?>
    <p class="py-16 text-center text-gris">
        Aucun favori pour l'instant. Ouvrez un moodboard et touchez l'étoile d'une photo.
    </p>
<?php else : ?>
    <ul class="grid grid-cols-2 gap-3 md:grid-cols-4" data-galerie>
        <?php foreach ($poses as $pose) : ?>
            <li>
                <div class="relative">
                    <button type="button" data-lightbox data-lightbox-legende="<?= h((string)$pose->photo->titre) ?>"
                            class="block w-full" aria-label="<?= h('Agrandir : ' . ($pose->photo->titre ?: 'photo')) ?>">
                        <?= $this->Photo->image($pose->photo, 'grid', [
                            'class' => 'aspect-[3/4] w-full object-cover',
                            'sizes' => '(min-width: 768px) 25vw, 50vw',
                            'lightbox' => true,
                        ]) ?>
                    </button>
                    <?= $this->element('membre/favori_moodboard', [
                        'moodboard' => $pose->moodboard,
                        'photo' => $pose->photo,
                        'actif' => true,
                    ]) ?>
                </div>
                <a class="mt-1 block truncate text-xs text-gris hover:text-corail"
                   href="<?= $this->Url->build(['controller' => 'Moodboards', 'action' => 'voir', $pose->moodboard->id]) ?>"><?= h($pose->moodboard->titre) ?></a>
            </li>
        <?php endforeach; ?>
    </ul>
<?php endif; ?>
