<?php
declare(strict_types=1);

namespace App\Service\Compte;

use App\Model\Entity\User;
use App\Model\Enum\Role;
use Cake\Http\Session;
use Cake\I18n\DateTime;
use Cake\ORM\Locator\LocatorAwareTrait;
use Cake\Routing\Router;
use Cake\Utility\Security;
use InvalidArgumentException;

/**
 * Connexion d'un membre par un lien, sans mot de passe.
 *
 * Le lien ressert autant que nécessaire jusqu'à son échéance : le modèle le
 * rouvre sur son téléphone le jour de la séance. Chaque ouverture donne une
 * session courte. En créer un autre, ou le révoquer, ferme aussitôt les sessions
 * ouvertes avec l'ancien.
 */
class LienConnexion
{
    use LocatorAwareTrait;

    /**
     * Validité du lien.
     */
    public const JOURS = 3;

    /**
     * Durée d'une session ouverte par le lien.
     */
    public const HEURES = 6;

    /**
     * Clé de session qui distingue ces sessions des connexions ordinaires.
     */
    public const SESSION = 'ConnexionParLien';

    /**
     * @param \App\Model\Entity\User $compte Membre actif.
     * @return string Adresse complète, qui ne pourra plus être retrouvée ensuite.
     */
    public function creer(User $compte): string
    {
        // Un lien transmis par messagerie n'a pas à ouvrir l'administration.
        if ($compte->role !== Role::Membre || !$compte->actif) {
            throw new InvalidArgumentException('Lien de connexion réservé aux membres actifs.');
        }

        $jeton = bin2hex(Security::randomBytes(32));
        $compte->lien_connexion = $this->empreinte($jeton);
        $compte->lien_connexion_expire = (new DateTime())->addDays(self::JOURS);
        $this->fetchTable('Users')->saveOrFail($compte);

        return Router::url('/acces/' . $jeton, true);
    }

    /**
     * @param \App\Model\Entity\User $compte Compte visé.
     * @return void
     */
    public function revoquer(User $compte): void
    {
        $compte->lien_connexion = null;
        $compte->lien_connexion_expire = null;
        $this->fetchTable('Users')->saveOrFail($compte);
    }

    /**
     * @param string $jeton Jeton reçu.
     * @return \App\Model\Entity\User|null
     */
    public function trouver(string $jeton): ?User
    {
        /** @var \App\Model\Entity\User|null $compte */
        $compte = $this->fetchTable('Users')->find('actifs')
            ->where([
                'Users.lien_connexion' => $this->empreinte($jeton),
                'Users.lien_connexion_expire >' => new DateTime(),
                'Users.role' => Role::Membre,
            ])
            ->first();

        return $compte;
    }

    /**
     * Marque la session comme ouverte par le lien, et fixe sa fin.
     *
     * @param \Cake\Http\Session $session Session du membre.
     * @param \App\Model\Entity\User $compte Compte connecté.
     * @return void
     */
    public function ouvrirSession(Session $session, User $compte): void
    {
        $session->write(self::SESSION, [
            'compte' => $compte->id,
            'lien' => $compte->lien_connexion,
            'fin' => time() + self::HEURES * 3600,
        ]);
    }

    /**
     * La session peut-elle continuer ? Une connexion ordinaire, toujours.
     *
     * L'échéance du lien n'est pas revérifiée : une séance ouverte juste avant
     * garde ses six heures.
     *
     * @param \Cake\Http\Session $session Session en cours.
     * @return bool
     */
    public function sessionValable(Session $session): bool
    {
        $marque = $session->read(self::SESSION);

        if ($marque === null) {
            return true;
        }

        return is_array($marque)
            && ($marque['fin'] ?? 0) > time()
            && $this->fetchTable('Users')->exists([
                'id' => (int)($marque['compte'] ?? 0),
                'lien_connexion' => (string)($marque['lien'] ?? ''),
                'actif' => true,
            ]);
    }

    /**
     * @param string $jeton Jeton.
     * @return string
     */
    protected function empreinte(string $jeton): string
    {
        return hash('sha256', $jeton);
    }
}
