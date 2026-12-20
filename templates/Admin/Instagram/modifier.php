<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\InstagramPublication $publication
 * @var list<\App\Model\Entity\Photo> $photos
 * @var array<int, \App\Model\Enum\EtatDiffusion> $etatsDiffusion
 * @var float $ratio
 * @var array<string, string> $cadrages
 * @var list<string> $problemes
 * @var string|null $planifieeLocale
 * @var \DateTimeZone $fuseau
 * @var int $legendeMax
 * @var int $hashtagsMax
 * @var int $photosMax
 */

use App\Model\Enum\StatutPublication;

$champ = 'w-full border border-white/20 bg-noir-clair px-3 py-2 focus:border-corail';
$label = ['class' => 'mb-2 block text-sm text-gris'];
$statut = $publication->statutCourant();

// Mots-dièse et mentions mis en valeur dans l'aperçu, comme Instagram le fait.
$legendeApercu = preg_replace(
    '/(?<![\p{L}\p{N}_])([#@][\p{L}\p{N}_.]+)/u',
    '<span class="text-sky-300">$1</span>',
    h((string)$publication->legende),
);
?>
<div class="mb-8">
    <a class="lien-souligne text-sm text-gris" href="<?= $this->Url->build(['action' => 'index']) ?>">← Instagram</a>
    <h1 class="mt-2 text-2xl">
        <?= $publication->isNew() ? 'Nouvelle publication' : 'Publication Instagram' ?>
        <?php if (!$publication->isNew()) : ?>
            <span class="ml-2 align-middle text-xs uppercase tracking-titre <?= $statut === StatutPublication::Echec ? 'text-red-400' : 'text-corail' ?>">
                <?= h($statut->label()) ?>
            </span>
        <?php endif; ?>
    </h1>
</div>

<?php if ($statut === StatutPublication::Echec && $publication->erreur) : ?>
    <p class="mb-6 max-w-3xl border border-red-400/40 p-4 text-sm text-red-300" role="alert">
        Dernier essai : <?= h($publication->erreur) ?>
    </p>
<?php endif; ?>

<?= $this->element('admin/alerte_diffusion', ['etats' => $etatsDiffusion, 'usage' => 'les réseaux sociaux']) ?>

<div class="grid gap-12 lg:grid-cols-[minmax(0,1fr)_22rem]">
    <div>
        <?php if (!$publication->isNew()) : ?>
            <section class="mb-8">
                <div class="mb-3 flex flex-wrap items-center justify-between gap-4">
                    <h2 class="text-lg">
                        Photos
                        <span class="text-sm text-gris"><?= h((string)count($photos)) ?> sur <?= h((string)$photosMax) ?> au plus</span>
                    </h2>
                    <a class="border border-corail px-4 py-2 font-display text-xs uppercase tracking-titre text-corail hover:bg-corail hover:text-noir"
                       href="<?= $this->Url->build([
                           'controller' => 'SelectionPhotos',
                           'action' => 'index',
                           'instagram',
                           $publication->id,
                       ]) ?>">
                        <?= $photos === [] ? 'Choisir les photos' : 'Changer ou réordonner' ?>
                    </a>
                </div>
                <?php if ($photos === []) : ?>
                    <p class="border border-dashed border-white/15 py-8 text-center text-sm text-gris">
                        Aucune photo pour l'instant.
                    </p>
                <?php else : ?>
                    <ol class="grid grid-cols-3 gap-2 sm:grid-cols-5">
                        <?php foreach ($photos as $rang => $photo) : ?>
                            <li class="relative">
                                <img src="<?= h($this->Photo->url($photo, 'thumb', 'jpeg')) ?>"
                                     alt="<?= h((string)($photo->titre ?? '')) ?>"
                                     width="320" height="320" loading="lazy" class="aspect-square w-full object-cover">
                                <span class="absolute left-1 top-1 bg-noir/80 px-1.5 text-xs"><?= $rang + 1 ?></span>
                            </li>
                        <?php endforeach; ?>
                    </ol>
                <?php endif; ?>
            </section>
        <?php endif; ?>

        <?= $this->Form->create($publication, ['class' => 'max-w-2xl space-y-6']) ?>
            <div>
                <?= $this->Form->control('legende', [
                    'type' => 'textarea',
                    'rows' => 9,
                    'label' => ['text' => 'Légende'] + $label,
                    'class' => $champ,
                    'maxlength' => $legendeMax,
                    'data-compteur-legende' => true,
                    'data-legende-max' => $legendeMax,
                    'data-hashtags-max' => $hashtagsMax,
                ]) ?>
                <p class="mt-1 text-xs text-gris" data-compteur-sortie aria-live="polite">
                    <?= h(sprintf('%d caractères au plus, %d mots-dièse au plus.', $legendeMax, $hashtagsMax)) ?>
                </p>
            </div>

            <?= $this->Form->control('cadrage', [
                'type' => 'select',
                'options' => $cadrages,
                'value' => $publication->cadrageCourant()->value,
                'label' => ['text' => 'Format de l\'image'] + $label,
                'class' => $champ,
            ]) ?>
            <p class="-mt-4 text-xs text-gris">
                Instagram accepte des images entre 4:5 (portrait) et 1,91:1 (paysage). Les images d'un
                carrousel prennent toutes le format de la première.
            </p>

            <div>
                <?= $this->Form->control('planifiee_le', [
                    'type' => 'datetime-local',
                    'value' => $planifieeLocale,
                    'label' => ['text' => 'Date et heure de publication'] + $label,
                    'class' => $champ,
                ]) ?>
                <p class="mt-1 text-xs text-gris">
                    Heure de <?= h($fuseau->getName()) ?>. Laissez vide pour un simple brouillon.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-4">
                <?= $this->Form->button('Enregistrer le brouillon', [
                    'name' => 'intention',
                    'value' => 'brouillon',
                    'class' => 'border border-white/20 px-6 py-2 font-display text-sm uppercase tracking-titre hover:border-corail hover:text-corail',
                ]) ?>
                <?php if (!$publication->isNew()) : ?>
                    <?= $this->Form->button('Planifier', [
                        'name' => 'intention',
                        'value' => 'planifier',
                        'class' => 'bg-corail px-6 py-2 font-display text-sm uppercase tracking-titre text-noir hover:bg-corail-sombre',
                    ]) ?>
                <?php endif; ?>
            </div>
        <?= $this->Form->end() ?>

        <?php if (!$publication->isNew() && $photos !== []) : ?>
            <div class="mt-10 max-w-2xl border-t border-white/10 pt-6">
                <h2 class="mb-2 text-lg">Publier tout de suite</h2>
                <p class="mb-4 text-sm text-gris">
                    Enregistrez d'abord vos dernières modifications : c'est la version enregistrée qui part.
                </p>
                <?= $this->Form->postLink('Publier maintenant sur Instagram', ['action' => 'publier', $publication->id], [
                    'class' => 'inline-block bg-corail px-6 py-2 font-display text-sm uppercase tracking-titre text-noir hover:bg-corail-sombre',
                    'confirm' => 'Publier tout de suite sur Instagram ?',
                ]) ?>
            </div>
        <?php endif; ?>

        <?php if ($problemes !== []) : ?>
            <ul class="mt-8 max-w-2xl list-disc space-y-1 border border-amber-400/40 p-4 pl-8 text-sm text-gris-clair" role="status">
                <?php foreach ($problemes as $probleme) : ?>
                    <li><?= h($probleme) ?></li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>

    <aside aria-label="Aperçu" class="lg:sticky lg:top-8 lg:self-start">
        <p class="mb-3 text-xs uppercase tracking-titre text-gris">Aperçu</p>
        <div class="overflow-hidden rounded-lg border border-white/10 bg-white text-[#111013]">
            <div class="flex items-center gap-3 px-3 py-2.5">
                <span class="h-8 w-8 rounded-full bg-gradient-to-tr from-amber-400 via-rose-500 to-fuchsia-600 p-[2px]">
                    <span class="block h-full w-full rounded-full border-2 border-white bg-neutral-200"></span>
                </span>
                <span class="text-sm font-semibold">votre compte</span>
            </div>
            <div class="relative bg-neutral-100" style="aspect-ratio: <?= h(sprintf('%.4F', $ratio)) ?>">
                <?php if ($photos !== []) : ?>
                    <?php
                    // L'aperçu suit le cadrage choisi : recadrage = la photo
                    // remplit le cadre, marges = elle y tient entière.
                    $ajustement = $publication->cadrageCourant()->value === 'recadrage' ? 'object-cover' : 'object-contain';
                    ?>
                    <img src="<?= h($this->Photo->url($photos[0], 'grid', 'jpeg')) ?>" alt=""
                         class="absolute inset-0 h-full w-full <?= $ajustement ?>">
                    <?php if (count($photos) > 1) : ?>
                        <span class="absolute right-2 top-2 rounded-full bg-black/60 px-2 py-0.5 text-xs text-white">
                            1/<?= count($photos) ?>
                        </span>
                    <?php endif; ?>
                <?php else : ?>
                    <span class="absolute inset-0 flex items-center justify-center text-sm text-neutral-400">Aucune photo</span>
                <?php endif; ?>
            </div>
            <?php if (count($photos) > 1) : ?>
                <div class="flex justify-center gap-1 pt-2" aria-hidden="true">
                    <?php foreach ($photos as $rang => $photo) : ?>
                        <span class="h-1.5 w-1.5 rounded-full <?= $rang === 0 ? 'bg-sky-500' : 'bg-neutral-300' ?>"></span>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            <p class="whitespace-pre-line break-words px-3 py-3 text-sm leading-snug">
                <span class="font-semibold">votre compte</span>
                <?= $legendeApercu !== '' ? $legendeApercu : '<span class="text-neutral-400">Pas encore de légende.</span>' ?>
            </p>
        </div>
    </aside>
</div>
