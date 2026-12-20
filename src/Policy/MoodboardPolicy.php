<?php
declare(strict_types=1);

namespace App\Policy;

use App\Model\Entity\Moodboard;
use App\Model\Enum\Role;
use App\Model\Enum\TypeMoodboard;
use App\Model\Enum\Visibilite;
use Authorization\IdentityInterface;
use Cake\ORM\Locator\LocatorAwareTrait;

/**
 * Droits sur les moodboards.
 *
 * Ces règles concernent les visiteurs **connectés**. L'accès par lien de partage
 * (`/m/{token}`) ne passe pas par ici : il repose sur le jeton et, le cas
 * échéant, sur le mot de passe du moodboard, sans compte utilisateur.
 */
class MoodboardPolicy
{
    use LocatorAwareTrait;

    /**
     * Un membre voit les moodboards qu'il a créés, qui lui sont adressés ou
     * auxquels il est assigné ; l'admin voit tout.
     *
     * @param \Authorization\IdentityInterface $identite Utilisateur connecté.
     * @param \App\Model\Entity\Moodboard $moodboard Moodboard visé.
     * @return bool
     */
    public function canView(IdentityInterface $identite, Moodboard $moodboard): bool
    {
        if ($this->estAdmin($identite)) {
            return true;
        }

        if ($moodboard->visibilite === Visibilite::Public) {
            return true;
        }

        return $this->participe($moodboard, (int)$identite->getIdentifier());
    }

    /**
     * @param \App\Model\Entity\Moodboard $moodboard Moodboard visé.
     * @param int $compte Identifiant du compte.
     * @return bool
     */
    protected function prepareUneSeanceDe(Moodboard $moodboard, int $compte): bool
    {
        return $this->fetchTable('Shootings')->find()
            ->innerJoinWith('Modeles')
            ->where(['Shootings.moodboard_id' => $moodboard->id, 'Modeles.user_id' => $compte])
            ->count() > 0;
    }

    /**
     * @param \Authorization\IdentityInterface $identite Utilisateur connecté.
     * @param \App\Model\Entity\Moodboard $moodboard Moodboard visé.
     * @return bool
     */
    public function canAdd(IdentityInterface $identite, Moodboard $moodboard): bool
    {
        return $this->estAdmin($identite);
    }

    /**
     * @param \Authorization\IdentityInterface $identite Utilisateur connecté.
     * @param \App\Model\Entity\Moodboard $moodboard Moodboard visé.
     * @return bool
     */
    public function canEdit(IdentityInterface $identite, Moodboard $moodboard): bool
    {
        return $this->estAdmin($identite);
    }

    /**
     * @param \Authorization\IdentityInterface $identite Utilisateur connecté.
     * @param \App\Model\Entity\Moodboard $moodboard Moodboard visé.
     * @return bool
     */
    public function canDelete(IdentityInterface $identite, Moodboard $moodboard): bool
    {
        return $this->estAdmin($identite);
    }

    /**
     * Commenter suppose déjà le droit de voir, et que l'auteur ait laissé les
     * commentaires ouverts.
     *
     * @param \Authorization\IdentityInterface $identite Utilisateur connecté.
     * @param \App\Model\Entity\Moodboard $moodboard Moodboard visé.
     * @return bool
     */
    public function canCommenter(IdentityInterface $identite, Moodboard $moodboard): bool
    {
        return $moodboard->commentaires_actifs && $this->canView($identite, $moodboard);
    }

    /**
     * Verser ses propres photos dans un moodboard, et en retirer.
     *
     * Ouvert au créateur et au destinataire, et aux membres assignés si le
     * moodboard prépare une séance. Voir ne suffit pas : un moodboard public se
     * consulte par tous les membres, il ne se modifie pas pour autant par tous.
     *
     * @param \Authorization\IdentityInterface $identite Utilisateur connecté.
     * @param \App\Model\Entity\Moodboard $moodboard Moodboard visé.
     * @return bool
     */
    public function canGererPhotos(IdentityInterface $identite, Moodboard $moodboard): bool
    {
        $moi = (int)$identite->getIdentifier();

        return $this->estAdmin($identite)
            || (int)$moodboard->user_id === $moi
            || (int)$moodboard->destinataire_id === $moi
            || ($moodboard->type === TypeMoodboard::Preparation && $this->estAssigne($moodboard, $moi));
    }

    /**
     * Changer le titre, la description et le thème.
     *
     * Le destinataire d'une planche d'inspiration y ajoute des photos, mais le
     * reste appartient à son créateur ; une préparation se modifie à plusieurs.
     *
     * @param \Authorization\IdentityInterface $identite Utilisateur connecté.
     * @param \App\Model\Entity\Moodboard $moodboard Moodboard visé.
     * @return bool
     */
    public function canModifier(IdentityInterface $identite, Moodboard $moodboard): bool
    {
        $moi = (int)$identite->getIdentifier();

        return $this->estAdmin($identite)
            || (int)$moodboard->user_id === $moi
            || ($moodboard->type === TypeMoodboard::Preparation && $this->participe($moodboard, $moi));
    }

    /**
     * Changer le type, assigner des membres, supprimer : réservé au créateur.
     *
     * @param \Authorization\IdentityInterface $identite Utilisateur connecté.
     * @param \App\Model\Entity\Moodboard $moodboard Moodboard visé.
     * @return bool
     */
    public function canAdministrer(IdentityInterface $identite, Moodboard $moodboard): bool
    {
        return $this->estAdmin($identite) || (int)$moodboard->user_id === (int)$identite->getIdentifier();
    }

    /**
     * Commenter sans relecture : réservé à ceux qui composent le moodboard.
     *
     * @param \Authorization\IdentityInterface $identite Utilisateur connecté.
     * @param \App\Model\Entity\Moodboard $moodboard Moodboard visé.
     * @return bool
     */
    public function canDiscuter(IdentityInterface $identite, Moodboard $moodboard): bool
    {
        return $this->estAdmin($identite) || $this->participe($moodboard, (int)$identite->getIdentifier());
    }

    /**
     * Mettre une photo en favori.
     *
     * Ouvert à quiconque voit le moodboard, et pas seulement au destinataire :
     * un favori est personnel — il ne change l'ordre des photos que pour son
     * auteur — et ne modifie donc pas le moodboard des autres.
     *
     * @param \Authorization\IdentityInterface $identite Utilisateur connecté.
     * @param \App\Model\Entity\Moodboard $moodboard Moodboard visé.
     * @return bool
     */
    public function canMettreEnFavori(IdentityInterface $identite, Moodboard $moodboard): bool
    {
        return $this->canView($identite, $moodboard);
    }

    /**
     * Créateur, destinataire, membre assigné ou modèle d'une séance reliée.
     *
     * @param \App\Model\Entity\Moodboard $moodboard Moodboard visé.
     * @param int $compte Identifiant du compte.
     * @return bool
     */
    protected function participe(Moodboard $moodboard, int $compte): bool
    {
        return (int)$moodboard->user_id === $compte
            || (int)$moodboard->destinataire_id === $compte
            || $this->estAssigne($moodboard, $compte);
    }

    /**
     * Le modèle d'une séance vaut membre assigné sur le moodboard qui la
     * prépare : il en est le premier concerné, sans que le photographe ait à
     * l'ajouter une seconde fois.
     *
     * @param \App\Model\Entity\Moodboard $moodboard Moodboard visé.
     * @param int $compte Identifiant du compte.
     * @return bool
     */
    protected function estAssigne(Moodboard $moodboard, int $compte): bool
    {
        return $this->fetchTable('Moodboards')->getAssociation('Membres')->junction()
            ->exists(['moodboard_id' => $moodboard->id, 'user_id' => $compte])
            || $this->prepareUneSeanceDe($moodboard, $compte);
    }

    /**
     * @param \Authorization\IdentityInterface $identite Utilisateur connecté.
     * @return bool
     */
    protected function estAdmin(IdentityInterface $identite): bool
    {
        return $identite->getOriginalData()->get('role') === Role::Admin;
    }
}
