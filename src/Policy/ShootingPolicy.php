<?php
declare(strict_types=1);

namespace App\Policy;

use App\Model\Entity\Shooting;
use App\Model\Enum\Role;
use Authorization\IdentityInterface;

/**
 * Droits sur les séances, dans l'espace membre.
 *
 * L'entité doit être chargée avec son modèle : c'est lui qui porte le compte.
 */
class ShootingPolicy
{
    /**
     * @param \Authorization\IdentityInterface $identite Utilisateur connecté.
     * @param \App\Model\Entity\Shooting $shooting Séance visée.
     * @return bool
     */
    public function canView(IdentityInterface $identite, Shooting $shooting): bool
    {
        return $identite->getOriginalData()->get('role') === Role::Admin || $this->estLeModele($identite, $shooting);
    }

    /**
     * @param \Authorization\IdentityInterface $identite Utilisateur connecté.
     * @param \App\Model\Entity\Shooting $shooting Séance visée.
     * @return bool
     */
    public function canCocher(IdentityInterface $identite, Shooting $shooting): bool
    {
        return $this->estLeModele($identite, $shooting);
    }

    /**
     * Choisir, confirmer ou décliner une date. Une séance passée ne se discute plus.
     *
     * @param \Authorization\IdentityInterface $identite Utilisateur connecté.
     * @param \App\Model\Entity\Shooting $shooting Séance visée.
     * @return bool
     */
    public function canRepondre(IdentityInterface $identite, Shooting $shooting): bool
    {
        return ($shooting->date_shooting === null || $shooting->estAVenir()) && $this->estLeModele($identite, $shooting);
    }

    /**
     * Signer l'autorisation de diffusion et choisir ses photos : le modèle seul,
     * jamais l'administrateur.
     *
     * @param \Authorization\IdentityInterface $identite Utilisateur connecté.
     * @param \App\Model\Entity\Shooting $shooting Séance visée.
     * @return bool
     */
    public function canDecider(IdentityInterface $identite, Shooting $shooting): bool
    {
        return $this->estLeModele($identite, $shooting);
    }

    /**
     * @param \Authorization\IdentityInterface $identite Utilisateur connecté.
     * @param \App\Model\Entity\Shooting $shooting Séance visée.
     * @return bool
     */
    protected function estLeModele(IdentityInterface $identite, Shooting $shooting): bool
    {
        $compte = $shooting->modele?->user_id;

        return $compte !== null && (int)$compte === (int)$identite->getIdentifier();
    }
}
