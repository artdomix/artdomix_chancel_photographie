<?php
/**
 * Fiche d'un compte : identité, état, ce qui lui est adressé, et les actions.
 *
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\User $compte
 * @var bool $soiMeme
 * @var iterable<\App\Model\Entity\Galerie> $galeries
 * @var iterable<\App\Model\Entity\Moodboard> $moodboards
 * @var \App\Model\Entity\Modele|null $fiche
 * @var int $nbFavoris
 * @var int $nbRetours
 * @var bool $lienEnCours
 * @var string|null $lienConnexion Lien qui vient d'être créé.
 * @var bool $lienConnexionActif
 */

use App\Model\Enum\Role;
use App\Service\Compte\LienConnexion;

$bouton = 'border border-white/20 px-4 py-2 text-sm hover:border-corail hover:text-corail';
$date = fn($valeur): string => $valeur ? $valeur->format('d/m/Y à H:i') : '—';
?>
<div class="mb-8">
    <a class="lien-souligne text-sm text-gris" href="<?= $this->Url->build(['action' => 'index']) ?>">← Comptes</a>
    <div class="mt-2 flex flex-wrap items-baseline gap-x-4 gap-y-1">
        <h1 class="text-2xl"><?= h($compte->nom_complet ?: $compte->email) ?></h1>
        <?php $couleurRole = $compte->role === Role::Admin ? 'text-corail' : 'text-gris'; ?>
        <span class="text-sm <?= $couleurRole ?>"><?= h($compte->role->label()) ?></span>
        <?php if (!$compte->actif) : ?>
            <span class="border border-white/20 px-2 py-0.5 text-xs text-gris">Désactivé</span>
        <?php endif; ?>
        <?php if ($soiMeme) : ?>
            <span class="text-xs text-gris">(votre compte)</span>
        <?php endif; ?>
    </div>
</div>

<?php if ($lienConnexion !== null) : ?>
    <section class="mb-10 max-w-3xl border border-corail p-5" aria-labelledby="titre-lien">
        <h2 id="titre-lien" class="text-lg">Lien de connexion à transmettre</h2>
        <p class="mb-4 mt-1 text-sm text-gris">
            Il ouvre ce compte sans mot de passe pendant <?= LienConnexion::JOURS ?> jours. Chaque session dure
            <?= LienConnexion::HEURES ?> heures. Copiez-le maintenant, il ne sera plus affiché.
        </p>
        <div class="flex flex-wrap gap-3" data-lien>
            <input type="text" readonly value="<?= h($lienConnexion) ?>" aria-label="Lien de connexion" data-lien-adresse
                   class="min-w-60 flex-1 border border-white/20 bg-noir-clair px-3 py-2 text-sm">
            <button type="button" data-lien-copier
                    class="bg-corail px-5 py-2 text-sm text-noir hover:bg-corail-sombre">Copier</button>
            <button type="button" data-lien-partager hidden class="<?= $bouton ?>">Partager</button>
        </div>
        <p class="sr-only" role="status" data-lien-etat></p>
    </section>
<?php endif; ?>

<div class="grid gap-10 lg:grid-cols-[minmax(0,1fr)_20rem]">
    <div class="space-y-10">
        <section aria-labelledby="titre-identite">
            <h2 id="titre-identite" class="mb-4 font-display text-sm uppercase tracking-titre text-gris">Identité</h2>
            <dl class="grid gap-x-8 gap-y-3 text-sm sm:grid-cols-[10rem_minmax(0,1fr)]">
                <dt class="text-gris">Adresse</dt>
                <dd><a class="lien-souligne" href="mailto:<?= h($compte->email) ?>"><?= h($compte->email) ?></a></dd>
                <dt class="text-gris">Société</dt>
                <dd><?= h($compte->societe ?: '—') ?></dd>
                <dt class="text-gris">Téléphone</dt>
                <dd><?= h($compte->telephone ?: '—') ?></dd>
                <dt class="text-gris">Fiche modèle</dt>
                <dd>
                    <?php if ($fiche !== null) : ?>
                        <a class="lien-souligne"
                           href="<?= $this->Url->build(['controller' => 'Modeles', 'action' => 'modifier', $fiche->id]) ?>"><?= h($fiche->nom) ?></a>
                    <?php else : ?>
                        —
                    <?php endif; ?>
                </dd>
                <dt class="text-gris">Créé le</dt>
                <dd><?= h($date($compte->created)) ?></dd>
                <dt class="text-gris">Dernière connexion</dt>
                <dd><?= $compte->derniere_connexion ? h($date($compte->derniere_connexion)) : 'Jamais' ?></dd>
                <dt class="text-gris">Lien d'accès</dt>
                <dd>
                    <?= $lienEnCours
                        ? h('Envoyé, valable jusqu\'au ' . $date($compte->token_expire))
                        : 'Aucun en cours' ?>
                </dd>
            </dl>
        </section>

        <section aria-labelledby="titre-galeries">
            <h2 id="titre-galeries" class="mb-4 font-display text-sm uppercase tracking-titre text-gris">
                Galeries client (<?= h((string)count($galeries)) ?>)
            </h2>
            <?php if (count($galeries) === 0) : ?>
                <p class="text-sm text-gris">Aucune galerie adressée à ce compte.</p>
            <?php else : ?>
                <ul class="divide-y divide-white/5 border-y border-white/5 text-sm">
                    <?php foreach ($galeries as $galerie) : ?>
                        <li class="flex items-center justify-between gap-4 py-2">
                            <a class="lien-souligne"
                               href="<?= $this->Url->build(['controller' => 'Galeries', 'action' => 'modifier', $galerie->id]) ?>">
                                <?= h($galerie->nom) ?>
                            </a>
                            <span class="text-xs text-gris">
                                <?= $galerie->actif ? 'en ligne' : 'hors ligne' ?>
                                <?= $galerie->expires_at ? h(' · jusqu\'au ' . $galerie->expires_at->format('d/m/Y')) : '' ?>
                            </span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </section>

        <section aria-labelledby="titre-moodboards">
            <h2 id="titre-moodboards" class="mb-4 font-display text-sm uppercase tracking-titre text-gris">
                Moodboards (<?= h((string)count($moodboards)) ?>)
            </h2>
            <?php if (count($moodboards) === 0) : ?>
                <p class="text-sm text-gris">Aucun moodboard adressé à ce compte.</p>
            <?php else : ?>
                <ul class="divide-y divide-white/5 border-y border-white/5 text-sm">
                    <?php foreach ($moodboards as $moodboard) : ?>
                        <li class="flex items-center justify-between gap-4 py-2">
                            <a class="lien-souligne"
                               href="<?= $this->Url->build([
                                   'controller' => 'Moodboards',
                                   'action' => 'modifier',
                                   $moodboard->id,
                               ]) ?>">
                                <?= h($moodboard->titre) ?>
                            </a>
                            <span class="text-xs text-gris"><?= h($moodboard->theme->label()) ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
            <p class="mt-4 text-xs text-gris">
                <?= h(sprintf('%d photo(s) retenue(s) dans les galeries, %d retour(s) laissé(s).', $nbFavoris, $nbRetours)) ?>
            </p>
        </section>
    </div>

    <aside class="space-y-3" aria-label="Actions">
        <a class="block text-center <?= $bouton ?>" href="<?= $this->Url->build(['action' => 'modifier', $compte->id]) ?>">
            Modifier le compte
        </a>

        <?php if ($compte->actif && $compte->role === Role::Membre) : ?>
            <?= $this->Form->postButton('Créer un lien de connexion', ['action' => 'creerLienConnexion', $compte->id], [
                'class' => 'w-full bg-corail px-4 py-2 text-sm text-noir hover:bg-corail-sombre',
            ] + ($lienConnexionActif ? ['confirm' => 'Le lien actuel cessera de fonctionner. Continuer ?'] : [])) ?>
            <p class="text-xs text-gris">
                <?= $lienConnexionActif
                    ? h('Un lien est valable jusqu\'au ' . $date($compte->lien_connexion_expire) . '.')
                    : h(sprintf('Sans mot de passe, à transmettre vous-même. Valable %d jours.', LienConnexion::JOURS)) ?>
            </p>
            <?php if ($compte->lien_connexion !== null) : ?>
                <?= $this->Form->postButton('Révoquer le lien de connexion', ['action' => 'revoquerLienConnexion', $compte->id], [
                    'class' => 'w-full ' . $bouton,
                    'confirm' => 'Le lien et les sessions ouvertes avec lui seront fermés. Continuer ?',
                ]) ?>
            <?php endif; ?>
        <?php endif; ?>

        <?php if ($compte->actif) : ?>
            <?= $this->Form->postButton($lienEnCours ? 'Renvoyer un lien d\'accès' : 'Envoyer un lien d\'accès', [
                'action' => 'envoyerLien', $compte->id,
            ], ['class' => 'w-full ' . $bouton]) ?>
            <p class="text-xs text-gris">
                Le titulaire reçoit par courriel un lien où choisir son mot de passe, valable 7 jours.
            </p>
        <?php endif; ?>

        <?php if (!$soiMeme) : ?>
            <?= $this->Form->postButton($compte->actif ? 'Désactiver le compte' : 'Activer le compte', [
                'action' => 'basculer', $compte->id,
            ], ['class' => 'w-full ' . $bouton]) ?>

            <div class="pt-6">
                <?= $this->Form->postLink('Supprimer définitivement', ['action' => 'supprimer', $compte->id], [
                    'class' => 'text-sm text-gris hover:text-red-400',
                    'confirm' => 'Ce compte sera définitivement supprimé. '
                        . 'Ses galeries et moodboards resteront, sans destinataire. Continuer ?',
                ]) ?>
            </div>
        <?php endif; ?>
    </aside>
</div>
