<?php
declare(strict_types=1);

namespace App\Mailer;

use App\Model\Entity\Candidature;
use App\Model\Entity\DemandeRetrait;
use App\Model\Entity\Modele;
use App\Model\Entity\Shooting;
use Cake\Mailer\Mailer;

/**
 * Courriels liés aux candidatures et aux fiches des modèles.
 */
class ModeleMailer extends Mailer
{
    /**
     * Prévient le photographe d'une candidature.
     *
     * Les photos ne sont pas jointes : elles ne se consultent que dans
     * l'administration.
     *
     * @param \App\Model\Entity\Candidature $candidature Candidature reçue.
     * @param string $destinataire Adresse du photographe.
     * @param string $lien Adresse de la candidature dans l'administration.
     * @return void
     */
    public function candidature(Candidature $candidature, string $destinataire, string $lien): void
    {
        $this->setTo($destinataire)
            ->setReplyTo($candidature->email, $candidature->nom_complet)
            ->setSubject(__('Nouvelle candidature : {0}', $candidature->nom_complet))
            ->setEmailFormat('both')
            ->setViewVars(compact('candidature', 'lien'))
            ->viewBuilder()
            ->setTemplate('candidature');
    }

    /**
     * Accuse réception auprès du candidat.
     *
     * @param \App\Model\Entity\Candidature $candidature Candidature reçue.
     * @param string $repondreA Adresse du photographe.
     * @return void
     */
    public function accuseCandidature(Candidature $candidature, string $repondreA): void
    {
        $this->setTo($candidature->email, $candidature->nom_complet)
            ->setReplyTo($repondreA)
            ->setSubject(__('Votre candidature a bien été reçue'))
            ->setEmailFormat('both')
            ->setViewVars(compact('candidature'))
            ->viewBuilder()
            ->setTemplate('candidature_accuse');
    }

    /**
     * Prévient le photographe qu'un modèle propose de modifier sa fiche.
     *
     * @param \App\Model\Entity\Modele $modele Fiche concernée.
     * @param string $destinataire Adresse du photographe.
     * @param string $lien Adresse de la fiche dans l'administration.
     * @return void
     */
    public function proposition(Modele $modele, string $destinataire, string $lien): void
    {
        $this->setTo($destinataire)
            ->setSubject(__('{0} propose de modifier sa fiche', $modele->nom))
            ->setEmailFormat('both')
            ->setViewVars(compact('modele', 'lien'))
            ->viewBuilder()
            ->setTemplate('modele_proposition');
    }

    /**
     * Prévient le photographe de ce qu'un modèle vient de décider : la date de sa
     * séance, ou la diffusion de ses photos.
     *
     * @param \App\Model\Entity\Shooting $seance Séance concernée.
     * @param string $sujet Ce dont il s'agit, en quelques mots.
     * @param string $message Nouveauté, en une phrase.
     * @param string $destinataire Adresse du photographe.
     * @param string $lien Adresse du suivi dans l'administration.
     * @return void
     */
    public function suiviSeance(
        Shooting $seance,
        string $sujet,
        string $message,
        string $destinataire,
        string $lien,
    ): void {
        $this->setTo($destinataire)
            ->setSubject($sujet . ' : ' . $seance->titre)
            ->setEmailFormat('both')
            ->setViewVars(compact('seance', 'sujet', 'message', 'lien'))
            ->viewBuilder()
            ->setTemplate('suivi_seance');
    }

    /**
     * Prévient le photographe qu'un modèle demande le retrait d'une photo.
     *
     * @param \App\Model\Entity\DemandeRetrait $demande Demande, avec son modèle.
     * @param string $destinataire Adresse du photographe.
     * @param string $lien Adresse des demandes dans l'administration.
     * @return void
     */
    public function demandeRetrait(DemandeRetrait $demande, string $destinataire, string $lien): void
    {
        $this->setTo($destinataire)
            ->setSubject(__('Demande de retrait : {0}', $demande->modele->nom))
            ->setEmailFormat('both')
            ->setViewVars(compact('demande', 'lien'))
            ->viewBuilder()
            ->setTemplate('demande_retrait');
    }
}
