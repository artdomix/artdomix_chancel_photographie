<?php
/**
 * Changements proposés par le modèle, à côté de ce qui est publié.
 *
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\Modele $entite
 */

use App\Model\Entity\Modele;

if (!$entite->aUneProposition()) {
    return;
}

$libelles = ['description' => 'Présentation', 'instagram' => 'Instagram', 'site' => 'Site web'];
?>
<section class="mb-10 max-w-3xl border border-corail p-5" aria-labelledby="titre-proposition">
    <h2 id="titre-proposition" class="text-lg">Changements proposés</h2>
    <p class="mb-5 mt-1 text-sm text-gris">
        Demandés le <?= h($entite->proposition_le->format('d/m/Y')) ?>.
        Tranchez avant de modifier la fiche : accepter remplace les valeurs publiées.
    </p>

    <table class="w-full text-left text-sm">
        <thead class="text-gris">
            <tr>
                <th scope="col" class="py-2 pr-4"></th>
                <th scope="col" class="py-2 pr-4">Publié</th>
                <th scope="col" class="py-2">Proposé</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach (Modele::CHAMPS_PROPOSABLES as $champ) : ?>
                <?php
                $publie = (string)$entite->get($champ);
                $propose = (string)$entite->get('proposition_' . $champ);
                ?>
                <?php if ($publie !== $propose) : ?>
                    <tr class="border-t border-white/10 align-top">
                        <th scope="row" class="py-2 pr-4 font-normal text-gris"><?= h($libelles[$champ]) ?></th>
                        <td class="py-2 pr-4 text-gris"><?= $publie === '' ? '—' : nl2br(h($publie)) ?></td>
                        <td class="py-2"><?= $propose === '' ? 'Effacer' : nl2br(h($propose)) ?></td>
                    </tr>
                <?php endif; ?>
            <?php endforeach; ?>
        </tbody>
    </table>

    <div class="mt-5 flex gap-4">
        <?= $this->Form->postButton('Accepter', ['action' => 'accepterProposition', $entite->id], [
            'class' => 'bg-corail px-5 py-2 text-sm text-noir hover:bg-corail-sombre',
        ]) ?>
        <?= $this->Form->postButton('Écarter', ['action' => 'refuserProposition', $entite->id], [
            'class' => 'border border-white/20 px-5 py-2 text-sm hover:border-corail hover:text-corail',
        ]) ?>
    </div>
</section>
