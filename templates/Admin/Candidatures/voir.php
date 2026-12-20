<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\Candidature $candidature
 * @var bool $compteExistant
 */

use App\Model\Enum\StatutCandidature;

$bouton = 'border border-white/20 px-5 py-2 text-sm hover:border-corail hover:text-corail';
$details = array_filter([
    'État' => $candidature->statut->label(),
    'Reçue le' => $candidature->created->format('d/m/Y à H:i'),
    'Téléphone' => $candidature->telephone,
    'Ville' => $candidature->ville,
    'Instagram' => $candidature->instagram,
    'Séances souhaitées' => implode(', ', $candidature->libellesTypes()),
    'Expérience' => $candidature->experience->label(),
    'Disponibilités' => $candidature->disponibilites,
    'Majorité' => $candidature->majeur ? 'Confirmée sur l\'honneur' : 'Non confirmée',
]);
?>
<div class="mb-8">
    <a class="lien-souligne text-sm text-gris" href="<?= $this->Url->build(['action' => 'index']) ?>">← Candidatures</a>
    <h1 class="mt-2 text-2xl"><?= h($candidature->nom_complet) ?></h1>
</div>

<dl class="grid max-w-2xl gap-y-2 text-sm sm:grid-cols-[11rem_1fr]">
    <dt class="text-gris">Courriel</dt>
    <dd><a class="lien-souligne" href="mailto:<?= h($candidature->email) ?>"><?= h($candidature->email) ?></a></dd>
    <?php foreach ($details as $libelle => $valeur) : ?>
        <dt class="text-gris"><?= h($libelle) ?></dt>
        <dd><?= h($valeur) ?></dd>
    <?php endforeach; ?>
</dl>

<?php if ($candidature->message) : ?>
    <div class="mt-8 max-w-2xl border-l-2 border-white/10 pl-6 leading-relaxed"><?= nl2br(h($candidature->message)) ?></div>
<?php endif; ?>

<?php if ($candidature->candidature_photos !== []) : ?>
    <ul class="mt-8 grid max-w-4xl grid-cols-2 gap-4 md:grid-cols-5">
        <?php foreach ($candidature->candidature_photos as $rang => $photo) : ?>
            <?php $adresse = $this->Url->build(['action' => 'photo', $photo->id]); ?>
            <li>
                <a href="<?= h($adresse) ?>" target="_blank" rel="noopener">
                    <img src="<?= h($adresse) ?>" alt="<?= h('Photo ' . ($rang + 1) . ' de ' . $candidature->prenom) ?>"
                         loading="lazy" class="aspect-[3/4] w-full object-cover">
                </a>
            </li>
        <?php endforeach; ?>
    </ul>
<?php endif; ?>

<div class="mt-10 flex flex-wrap items-center gap-4">
    <?php if ($candidature->statut === StatutCandidature::Acceptee) : ?>
        <?php if ($candidature->user !== null) : ?>
            <a class="<?= $bouton ?>" href="<?= $this->Url->build(['controller' => 'Users', 'action' => 'voir', $candidature->user->id]) ?>">Voir son compte</a>
        <?php endif; ?>
        <?php if ($candidature->shooting_id !== null) : ?>
            <a class="<?= $bouton ?>" href="<?= $this->Url->build(['controller' => 'Shootings', 'action' => 'modifier', $candidature->shooting_id]) ?>">Ouvrir la séance</a>
        <?php else : ?>
            <?= $this->Form->postButton('Créer la séance', ['action' => 'creerSeance', $candidature->id], [
                'class' => 'bg-corail px-5 py-2 text-sm text-noir hover:bg-corail-sombre',
            ]) ?>
        <?php endif; ?>
    <?php else : ?>
        <?= $this->Form->postButton('Accepter', ['action' => 'accepter', $candidature->id], [
            'class' => 'bg-corail px-5 py-2 text-sm text-noir hover:bg-corail-sombre',
            'confirm' => $compteExistant
                ? 'Relier cette candidature au compte existant et prévenir la personne ?'
                : 'Créer le compte et envoyer à la personne un lien de connexion ?',
        ]) ?>
        <?php if ($candidature->statut === StatutCandidature::Nouvelle) : ?>
            <?= $this->Form->postButton('Refuser', ['action' => 'refuser', $candidature->id], ['class' => $bouton]) ?>
        <?php endif; ?>
    <?php endif; ?>
    <a class="<?= $bouton ?>"
       href="mailto:<?= h($candidature->email) ?>?subject=<?= h(rawurlencode('Votre candidature')) ?>">Écrire</a>
    <?= $this->Form->postLink('Supprimer', ['action' => 'supprimer', $candidature->id], [
        'class' => 'text-sm text-gris hover:text-red-400',
        'confirm' => 'La candidature et ses photos seront définitivement effacées. Continuer ?',
    ]) ?>
</div>
<?php if ($candidature->statut !== StatutCandidature::Acceptee) : ?>
    <p class="mt-4 max-w-2xl text-xs text-gris">
        Accepter <?= $compteExistant ? 'relie le compte existant' : 'crée un compte membre' ?> et une fiche
        modèle hors ligne. Refuser n'envoie aucun message.
    </p>
<?php endif; ?>
