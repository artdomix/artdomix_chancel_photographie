<?php
/**
 * Une publication Instagram dans le tableau de l'administration.
 *
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\InstagramPublication $publication
 * @var \DateTimeZone $fuseau
 */

use App\Model\Enum\StatutPublication;

$statut = $publication->statutCourant();
$photos = $publication->photos ?? [];
$date = match ($statut) {
    StatutPublication::Publiee => $publication->publiee_le,
    StatutPublication::Planifiee => $publication->planifiee_le,
    default => $publication->modified,
};
?>
<li class="flex flex-wrap items-center gap-4 border-b border-white/5 py-3">
    <div class="flex shrink-0 -space-x-6">
        <?php foreach (array_slice($photos, 0, 3) as $photo) : ?>
            <img src="<?= h($this->Photo->url($photo, 'thumb', 'jpeg')) ?>" alt=""
                 width="64" height="64" loading="lazy"
                 class="h-16 w-16 border-2 border-noir object-cover">
        <?php endforeach; ?>
        <?php if ($photos === []) : ?>
            <span class="flex h-16 w-16 items-center justify-center border border-dashed border-white/20 text-xs text-gris">
                vide
            </span>
        <?php endif; ?>
    </div>

    <div class="min-w-0 flex-1">
        <p class="truncate"><?= h($publication->intitule()) ?></p>
        <p class="text-sm text-gris">
            <?= h(count($photos) > 1 ? sprintf('Carrousel de %d photos', count($photos)) : (count($photos) === 1 ? 'Photo seule' : 'Aucune photo')) ?>
            <?php if ($date !== null) : ?>
                · <?= h($statut === StatutPublication::Planifiee ? 'prévue le ' : ($statut === StatutPublication::Publiee ? 'publiée le ' : 'modifiée le ')) ?>
                <time datetime="<?= h($date->toIso8601String()) ?>">
                    <?= h($date->setTimezone($fuseau)->format('d/m/Y à H:i')) ?>
                </time>
            <?php endif; ?>
        </p>
        <?php if ($statut === StatutPublication::Echec && $publication->erreur) : ?>
            <p class="mt-1 text-sm text-red-400"><?= h($publication->erreur) ?></p>
        <?php endif; ?>
    </div>

    <div class="flex flex-wrap items-center justify-end gap-3 text-sm">
        <?php if ($statut === StatutPublication::Publiee && $publication->permalien) : ?>
            <a class="lien-souligne text-corail" href="<?= h($publication->permalien) ?>" target="_blank" rel="noopener">
                Voir sur Instagram
            </a>
        <?php endif; ?>

        <?php if ($statut->estModifiable()) : ?>
            <a class="lien-souligne" href="<?= $this->Url->build(['action' => 'modifier', $publication->id]) ?>">Modifier</a>
        <?php endif; ?>

        <?php if ($statut->estPubliable() && $photos !== []) : ?>
            <?= $this->Form->postLink('Publier maintenant', ['action' => 'publier', $publication->id], [
                'class' => 'lien-souligne text-corail',
                'confirm' => 'Publier tout de suite sur Instagram ?',
            ]) ?>
        <?php endif; ?>

        <?php if ($statut === StatutPublication::Planifiee) : ?>
            <?= $this->Form->postLink('Annuler la planification', ['action' => 'annuler', $publication->id], [
                'class' => 'text-gris hover:text-corail',
            ]) ?>
        <?php endif; ?>

        <?php if ($statut !== StatutPublication::EnCours) : ?>
            <?= $this->Form->postLink('Supprimer', ['action' => 'supprimer', $publication->id], [
                'class' => 'text-gris hover:text-red-400',
                'confirm' => $statut === StatutPublication::Publiee
                    ? 'Retirer cette publication du back-office ? Le post restera en ligne sur Instagram.'
                    : 'Supprimer cette publication ? Les photos, elles, sont conservées.',
            ]) ?>
        <?php endif; ?>
    </div>
</li>
