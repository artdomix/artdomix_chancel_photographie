<?php
declare(strict_types=1);

namespace App\Service\Candidature;

use App\Model\Entity\Candidature;
use App\Model\Entity\User;
use App\Model\Enum\Role;
use App\Model\Enum\StatutCandidature;
use Cake\ORM\Locator\LocatorAwareTrait;
use Cake\Utility\Security;
use RuntimeException;

/**
 * Transforme une candidature acceptée en compte membre et en fiche modèle.
 */
class AccueilModele
{
    use LocatorAwareTrait;

    /**
     * Le compte et la fiche sont créés ensemble ou pas du tout. Si l'adresse a
     * déjà un compte, c'est lui qui est relié : ses galeries et ses moodboards
     * restent au même endroit.
     *
     * @param \App\Model\Entity\Candidature $candidature Candidature à accepter.
     * @return array{compte: \App\Model\Entity\User, nouveau: bool}
     */
    public function accepter(Candidature $candidature): array
    {
        return $this->fetchTable('Candidatures')->getConnection()->transactional(
            function () use ($candidature): array {
                $users = $this->fetchTable('Users');
                /** @var \App\Model\Entity\User|null $compte */
                $compte = $users->find()->where(['Users.email' => $candidature->email])->first();
                $nouveau = $compte === null;

                if ($compte === null) {
                    $compte = $this->creerCompte($candidature);
                } elseif ($compte->role === Role::Admin || !$compte->actif) {
                    throw new RuntimeException(__(
                        'L\'adresse {0} appartient à un compte administrateur ou désactivé.',
                        $candidature->email,
                    ));
                }

                $this->creerFiche($candidature, $compte);

                $candidature->statut = StatutCandidature::Acceptee;
                $candidature->user_id = $compte->id;
                $this->fetchTable('Candidatures')->saveOrFail($candidature);

                return ['compte' => $compte, 'nouveau' => $nouveau];
            },
        );
    }

    /**
     * @param \App\Model\Entity\Candidature $candidature Candidature.
     * @return \App\Model\Entity\User
     */
    protected function creerCompte(Candidature $candidature): User
    {
        $users = $this->fetchTable('Users');
        /** @var \App\Model\Entity\User $compte */
        $compte = $users->newEntity([
            'email' => $candidature->email,
            // Que personne ne connaîtra : le titulaire choisit le sien par lien.
            'password' => bin2hex(Security::randomBytes(32)),
            'prenom' => $candidature->prenom,
            'nom' => $candidature->nom,
            'telephone' => $candidature->telephone,
            'actif' => true,
        ]);
        $compte->role = Role::Membre;

        return $users->saveOrFail($compte);
    }

    /**
     * Crée la fiche, hors ligne : c'est au photographe de la publier.
     *
     * @param \App\Model\Entity\Candidature $candidature Candidature.
     * @param \App\Model\Entity\User $compte Compte à relier.
     * @return void
     */
    protected function creerFiche(Candidature $candidature, User $compte): void
    {
        $modeles = $this->fetchTable('Modeles');

        if ($modeles->exists(['user_id' => $compte->id])) {
            return;
        }

        // Le prénom seul : le nom de famille ne doit pas se retrouver sur le
        // site parce que quelqu'un a mis la fiche en ligne sans y penser.
        $modeles->saveOrFail($modeles->newEntity([
            'nom' => $candidature->prenom,
            'instagram' => $candidature->instagram,
            'user_id' => $compte->id,
            'actif' => false,
            'page_publique' => false,
        ]));
    }
}
