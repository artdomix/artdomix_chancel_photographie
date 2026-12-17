<?php
declare(strict_types=1);

namespace App\Mailer;

use App\Model\Entity\User;
use Cake\Mailer\Mailer;

/**
 * Courriels liés aux comptes.
 */
class UtilisateurMailer extends Mailer
{
    /**
     * Lien de réinitialisation du mot de passe.
     *
     * @param \App\Model\Entity\User $utilisateur Destinataire.
     * @param string $lien URL absolue de réinitialisation.
     * @return void
     */
    public function reinitialisation(User $utilisateur, string $lien): void
    {
        $this->setTo($utilisateur->email, $utilisateur->nom_complet)
            ->setSubject(__('Réinitialisation de votre mot de passe'))
            ->setEmailFormat('both')
            ->setViewVars(['utilisateur' => $utilisateur, 'lien' => $lien])
            ->viewBuilder()
            ->setTemplate('reinitialisation');
    }

    /**
     * Lien d'accès envoyé depuis l'administration : à la création d'un compte,
     * ou pour qu'un client choisisse un nouveau mot de passe. Distinct de la
     * réinitialisation, que le destinataire n'a pas demandée lui-même.
     *
     * @param \App\Model\Entity\User $utilisateur Destinataire.
     * @param string $lien URL absolue où choisir le mot de passe.
     * @param int $jours Durée de validité du lien.
     * @return void
     */
    public function acces(User $utilisateur, string $lien, int $jours): void
    {
        $this->setTo($utilisateur->email, $utilisateur->nom_complet)
            ->setSubject(__('Votre accès à l\'espace Chancel Photographie'))
            ->setEmailFormat('both')
            ->setViewVars(['utilisateur' => $utilisateur, 'lien' => $lien, 'jours' => $jours])
            ->viewBuilder()
            ->setTemplate('acces');
    }
}
