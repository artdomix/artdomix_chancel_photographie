<?php
declare(strict_types=1);

namespace App\Model\Entity;

use App\Model\Enum\TypeSeance;
use Cake\ORM\Entity;

/**
 * Candidature d'un modèle.
 *
 * @property int $id
 * @property string $prenom
 * @property string $nom
 * @property string $email
 * @property string|null $telephone
 * @property string|null $ville
 * @property string|null $instagram
 * @property string $types_seance
 * @property \App\Model\Enum\ExperienceModele $experience
 * @property string|null $disponibilites
 * @property string|null $message
 * @property bool $majeur
 * @property \App\Model\Enum\StatutCandidature $statut
 * @property int|null $user_id
 * @property int|null $shooting_id
 * @property string|null $ip
 * @property \Cake\I18n\DateTime $created
 * @property \Cake\I18n\DateTime|null $modified
 * @property string $nom_complet
 *
 * @property \App\Model\Entity\CandidaturePhoto[] $candidature_photos
 * @property \App\Model\Entity\User|null $user
 */
class Candidature extends Entity
{
    /**
     * `statut`, `user_id` et `ip` sont exclus : le formulaire est public, et un
     * champ glissé dans la requête ne doit pas pouvoir accepter la candidature.
     *
     * @var array<string, bool>
     */
    protected array $_accessible = [
        'prenom' => true,
        'nom' => true,
        'email' => true,
        'telephone' => true,
        'ville' => true,
        'instagram' => true,
        'types_seance' => true,
        'experience' => true,
        'disponibilites' => true,
        'message' => true,
        'majeur' => true,
    ];

    /**
     * @return string
     */
    protected function _getNomComplet(): string
    {
        return trim($this->prenom . ' ' . $this->nom);
    }

    /**
     * Libellés des types de séance choisis.
     *
     * @return list<string>
     */
    public function libellesTypes(): array
    {
        $libelles = [];

        foreach (explode(',', (string)$this->types_seance) as $valeur) {
            $type = TypeSeance::tryFrom($valeur);

            if ($type !== null) {
                $libelles[] = $type->label();
            }
        }

        return $libelles;
    }
}
