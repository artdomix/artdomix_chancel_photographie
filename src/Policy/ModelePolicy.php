<?php
declare(strict_types=1);

namespace App\Policy;

use App\Model\Entity\Modele;
use Authorization\IdentityInterface;

/**
 * Droits sur les fiches modèles, dans l'espace membre.
 */
class ModelePolicy
{
    /**
     * Seule la personne concernée propose des changements ou décide de sa page
     * publique. L'administrateur passe par le back-office.
     *
     * @param \Authorization\IdentityInterface $identite Utilisateur connecté.
     * @param \App\Model\Entity\Modele $modele Fiche visée.
     * @return bool
     */
    public function canProposer(IdentityInterface $identite, Modele $modele): bool
    {
        return $modele->user_id !== null && (int)$modele->user_id === (int)$identite->getIdentifier();
    }
}
