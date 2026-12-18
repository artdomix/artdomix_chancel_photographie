<?php
declare(strict_types=1);

namespace App\Mailer;

use App\Model\Entity\User;
use Cake\Mailer\Mailer;

/**
 * Courriel annonçant une nouveauté à un membre.
 */
class NotificationMailer extends Mailer
{
    /**
     * @param \App\Model\Entity\User $membre Destinataire.
     * @param string $texte Nouveauté, en une phrase.
     * @param string $lien Adresse complète de la page concernée.
     * @return void
     */
    public function nouveaute(User $membre, string $texte, string $lien): void
    {
        $this->setTo($membre->email, $membre->nom_complet)
            ->setSubject($texte)
            ->setEmailFormat('both')
            ->setViewVars(compact('membre', 'texte', 'lien'))
            ->viewBuilder()
            ->setTemplate('nouveaute');
    }
}
