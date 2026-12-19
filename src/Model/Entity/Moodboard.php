<?php
declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

/**
 * Moodboard Entity
 *
 * @property int $id
 * @property string $titre
 * @property string $slug
 * @property string|null $description
 * @property \App\Model\Enum\TypeMoodboard $type
 * @property \App\Model\Enum\ThemeMoodboard $theme
 * @property \App\Model\Enum\Visibilite $visibilite
 * @property string $share_token
 * @property string|null $password_hash
 * @property \Cake\I18n\DateTime|null $expires_at
 * @property int|null $user_id
 * @property int|null $destinataire_id
 * @property bool $commentaires_actifs
 * @property int $vues
 * @property \Cake\I18n\DateTime $created
 * @property \Cake\I18n\DateTime|null $modified
 *
 * @property \App\Model\Entity\User $user
 * @property \App\Model\Entity\Destinataire $destinataire
 * @property \App\Model\Entity\MoodboardCommentaire[] $moodboard_commentaires
 * @property \App\Model\Entity\Photo[] $photos
 * @property \App\Model\Entity\CategorieMoodboard[] $categories
 * @property \App\Model\Entity\User[] $membres
 * @property \App\Model\Entity\MoodboardVideo[] $moodboard_videos
 * @property \App\Model\Entity\MoodboardPost[] $moodboard_posts
 * @property string $liens_posts Liens des posts, un par ligne (champ virtuel du formulaire).
 * @property string $liens_videos Liens des vidéos, un par ligne (champ virtuel du formulaire).
 */
class Moodboard extends Entity
{
    use PartageableTrait;

    /**
     * @var list<string>
     */
    protected array $_hidden = ['password_hash'];

    /**
     * Fields that can be mass assigned using newEntity() or patchEntity().
     *
     * Note that when '*' is set to true, this allows all unspecified fields to
     * be mass assigned. For security purposes, it is advised to set '*' to false
     * (or remove it), and explicitly make individual fields accessible as needed.
     *
     * @var array<string, bool>
     */
    protected array $_accessible = [
        'titre' => true,
        'slug' => true,
        'description' => true,
        'type' => true,
        'theme' => true,
        'visibilite' => true,
        'share_token' => true,
        // `password` est le champ virtuel du formulaire, qui alimente
        // `password_hash` via PartageableTrait. Sans cette ligne, patchEntity()
        // écarte silencieusement la saisie et le moodboard reste sans protection
        // alors que l'admin croit l'avoir posée.
        'password' => true,
        'password_hash' => false,
        'expires_at' => true,
        'user_id' => true,
        'destinataire_id' => true,
        'commentaires_actifs' => true,
        'vues' => true,
        'created' => true,
        'modified' => true,
        'user' => true,
        'destinataire' => true,
        'moodboard_commentaires' => true,
        'photos' => true,
        'categories' => true,
        'membres' => true,
        // Champ virtuel : `MoodboardsTable` en tire les lignes de
        // `moodboard_videos`, qui ne s'assignent pas directement.
        'liens_videos' => true,
        'liens_posts' => true,
    ];

    /**
     * Liens des posts, un par ligne, comme pour les vidéos.
     *
     * @param string|null $saisie Valeur reçue du formulaire.
     * @return string
     */
    protected function _getLiensPosts(?string $saisie): string
    {
        return $saisie ?? implode("\n", array_map(
            fn(MoodboardPost $post): string => $post->adresse,
            $this->moodboard_posts ?? [],
        ));
    }

    /**
     * Liens des vidéos, un par ligne : la saisie en cours, ou à défaut les
     * vidéos enregistrées.
     *
     * @param string|null $saisie Valeur reçue du formulaire.
     * @return string
     */
    protected function _getLiensVideos(?string $saisie): string
    {
        return $saisie ?? implode("\n", array_map(
            fn(MoodboardVideo $video): string => $video->lien(),
            $this->moodboard_videos ?? [],
        ));
    }

    /**
     * Photo du moodboard portant cet identifiant.
     *
     * Passage obligé pour tout identifiant de photo reçu d'un formulaire : il
     * ne doit pas désigner une photo que l'auteur de la requête ne voit pas.
     *
     * @param int $id Identifiant recherché.
     * @return \App\Model\Entity\Photo|null
     */
    public function photo(int $id): ?Photo
    {
        foreach ($this->photos ?? [] as $photo) {
            if ($photo->id === $id) {
                return $photo;
            }
        }

        return null;
    }
}
