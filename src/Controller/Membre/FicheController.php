<?php
declare(strict_types=1);

namespace App\Controller\Membre;

use App\Mailer\ModeleMailer;
use App\Model\Entity\Modele;
use App\Service\Notification\Notifieur;
use Cake\Http\Exception\NotFoundException;
use Cake\Http\Response;
use Cake\I18n\DateTime;
use Cake\Routing\Router;

/**
 * Fiche du modèle connecté.
 *
 * Les textes et les liens passent par une validation du photographe, puisqu'ils
 * paraissent sur son site. L'accord pour la page publique, lui, n'appartient
 * qu'au modèle : il s'applique aussitôt.
 */
class FicheController extends AppController
{
    /**
     * @return \Cake\Http\Response|null
     */
    public function index(): ?Response
    {
        $modele = $this->maFiche();
        $this->Authorization->authorize($modele, 'proposer');

        // Le formulaire reprend la proposition en attente, sinon la fiche.
        $valeurs = [];

        foreach (Modele::CHAMPS_PROPOSABLES as $champ) {
            $valeurs[$champ] = (string)$modele->get(($modele->aUneProposition() ? 'proposition_' : '') . $champ);
        }

        if ($this->request->is(['post', 'put', 'patch'])) {
            foreach (Modele::CHAMPS_PROPOSABLES as $champ) {
                $recu = $this->request->getData($champ);
                $valeurs[$champ] = is_string($recu) ? trim($recu) : '';
            }

            if ($this->proposer($modele, $valeurs)) {
                return $this->redirect(['action' => 'index']);
            }
        }

        $this->set(compact('modele', 'valeurs'));
        $this->set('title', 'Ma fiche');

        return null;
    }

    /**
     * Donne ou retire l'accord pour la page publique.
     *
     * @return \Cake\Http\Response|null
     */
    public function pagePublique(): ?Response
    {
        $this->request->allowMethod('post');

        $modele = $this->maFiche();
        $this->Authorization->authorize($modele, 'proposer');

        $modele->page_publique = !$modele->page_publique;
        $this->fetchTable('Modeles')->saveOrFail($modele);

        $this->Flash->success($modele->page_publique
            ? __('Merci, votre accord est enregistré.')
            : __('Votre page a été retirée du site.'));

        return $this->redirect(['action' => 'index']);
    }

    /**
     * @param \App\Model\Entity\Modele $modele Fiche visée.
     * @param array<string, string> $valeurs Valeurs proposées.
     * @return bool
     */
    protected function proposer(Modele $modele, array $valeurs): bool
    {
        $table = $this->fetchTable('Modeles');

        // Contrôlées sur une copie : la fiche affichée ne doit pas bouger.
        /** @var \App\Model\Entity\Modele $essai */
        $essai = $table->newEntity(['nom' => $modele->nom] + $valeurs);

        if ($essai->hasErrors()) {
            $this->Flash->error(__('Un des champs est trop long.'));

            return false;
        }

        if ($valeurs['instagram'] !== '' && $essai->lienInstagram() === null) {
            $this->Flash->error(__('Indiquez le nom de votre compte Instagram, sans espace.'));

            return false;
        }

        if ($valeurs['site'] !== '' && $essai->lienSite() === null) {
            $this->Flash->error(__('L\'adresse du site doit commencer par https:// ou http://.'));

            return false;
        }

        $change = false;

        foreach ($valeurs as $champ => $valeur) {
            $change = $change || $valeur !== (string)$modele->get($champ);
        }

        $dejaEnAttente = $modele->aUneProposition();

        // Revenir aux valeurs publiées revient à retirer sa demande.
        foreach ($valeurs as $champ => $valeur) {
            $modele->set('proposition_' . $champ, $change && $valeur !== '' ? $valeur : null);
        }

        $modele->proposition_le = $change ? new DateTime() : null;
        $table->saveOrFail($modele);

        if (!$change) {
            $this->Flash->info(__('Votre fiche est inchangée.'));

            return true;
        }

        // Un seul courriel par demande : la corriger n'en envoie pas un autre.
        if (!$dejaEnAttente) {
            $notifieur = new Notifieur();
            $lien = Router::url('/admin/modeles/modifier/' . $modele->id, true);
            $notifieur->envoyer(fn() => (new ModeleMailer())->send('proposition', [
                $modele, $notifieur->adressePhotographe(), $lien,
            ]), 'Proposition de fiche');
        }

        $this->Flash->success(__('Vos changements ont été transmis. Ils paraîtront une fois validés.'));

        return true;
    }

    /**
     * @return \App\Model\Entity\Modele
     */
    protected function maFiche(): Modele
    {
        if ($this->ficheModele === null) {
            throw new NotFoundException();
        }

        return $this->ficheModele;
    }
}
