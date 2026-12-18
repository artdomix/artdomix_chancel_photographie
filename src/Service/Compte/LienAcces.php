<?php
declare(strict_types=1);

namespace App\Service\Compte;

use App\Mailer\UtilisateurMailer;
use App\Model\Entity\User;
use Cake\I18n\DateTime;
use Cake\ORM\Locator\LocatorAwareTrait;
use Cake\Routing\Router;
use Cake\Utility\Security;

/**
 * Lien envoyé au titulaire d'un compte pour choisir lui-même son mot de passe.
 */
class LienAcces
{
    use LocatorAwareTrait;

    /**
     * Validité du lien. Plus longue qu'une réinitialisation demandée par le
     * titulaire (deux heures) : un client invité ne lit pas forcément ses
     * courriels le jour même.
     */
    public const JOURS = 7;

    /**
     * Pose un jeton sur le compte.
     *
     * @param \App\Model\Entity\User $compte Compte visé.
     * @return string Adresse complète du lien.
     */
    public function creer(User $compte): string
    {
        $compte->token = bin2hex(Security::randomBytes(32));
        $compte->token_expire = (new DateTime())->addDays(self::JOURS);
        $this->fetchTable('Users')->saveOrFail($compte);

        return Router::url([
            'prefix' => false,
            'controller' => 'Utilisateurs',
            'action' => 'reinitialiser',
            $compte->token,
        ], true);
    }

    /**
     * @param \App\Model\Entity\User $compte Compte visé.
     * @param string $lien Adresse rendue par `creer()`.
     * @return void
     */
    public function envoyer(User $compte, string $lien): void
    {
        (new UtilisateurMailer())->send('acces', [$compte, $lien, self::JOURS]);
    }
}
