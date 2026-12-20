<?php
declare(strict_types=1);

namespace App\Model\Table;

use App\Model\Enum\Plateforme;
use App\Model\Enum\ThemeMoodboard;
use App\Model\Enum\TypeMoodboard;
use App\Model\Enum\Visibilite;
use App\Service\Post\LienPost;
use App\Service\Post\ResolveurLien;
use App\Service\Video\LienVideo;
use ArrayObject;
use Cake\Database\Type\EnumType;
use Cake\Datasource\EntityInterface;
use Cake\Event\EventInterface;
use Cake\ORM\Locator\LocatorAwareTrait;
use Cake\ORM\Query\SelectQuery;
use Cake\ORM\RulesChecker;
use Cake\ORM\Table;
use Cake\Validation\Validator;

/**
 * Moodboards Model
 *
 * @property \App\Model\Table\UsersTable&\Cake\ORM\Association\BelongsTo $Users
 * @property \App\Model\Table\UsersTable&\Cake\ORM\Association\BelongsTo $Destinataires
 * @property \App\Model\Table\MoodboardCommentairesTable&\Cake\ORM\Association\HasMany $MoodboardCommentaires
 * @property \App\Model\Table\MoodboardPostsTable&\Cake\ORM\Association\HasMany $MoodboardPosts
 * @property \App\Model\Table\MoodboardVideosTable&\Cake\ORM\Association\HasMany $MoodboardVideos
 * @property \App\Model\Table\PhotosTable&\Cake\ORM\Association\BelongsToMany $Photos
 * @property \App\Model\Table\CategoriesMoodboardsTable&\Cake\ORM\Association\BelongsToMany $Categories
 * @method \App\Model\Entity\Moodboard newEmptyEntity()
 * @method \App\Model\Entity\Moodboard newEntity(array $data, array $options = [])
 * @method array<\App\Model\Entity\Moodboard> newEntities(array $data, array $options = [])
 * @method \App\Model\Entity\Moodboard get(mixed $primaryKey, array|string $finder = 'all', \Psr\SimpleCache\CacheInterface|string|null $cache = null, \Closure|string|null $cacheKey = null, mixed ...$args)
 * @method \App\Model\Entity\Moodboard findOrCreate($search, ?callable $callback = null, array $options = [])
 * @method \App\Model\Entity\Moodboard patchEntity(\Cake\Datasource\EntityInterface $entity, array $data, array $options = [])
 * @method array<\App\Model\Entity\Moodboard> patchEntities(iterable $entities, array $data, array $options = [])
 * @method \App\Model\Entity\Moodboard|false save(\Cake\Datasource\EntityInterface $entity, array $options = [])
 * @method \App\Model\Entity\Moodboard saveOrFail(\Cake\Datasource\EntityInterface $entity, array $options = [])
 * @method iterable<\App\Model\Entity\Moodboard>|\Cake\Datasource\ResultSetInterface<\App\Model\Entity\Moodboard>|false saveMany(iterable $entities, array $options = [])
 * @method iterable<\App\Model\Entity\Moodboard>|\Cake\Datasource\ResultSetInterface<\App\Model\Entity\Moodboard> saveManyOrFail(iterable $entities, array $options = [])
 * @method iterable<\App\Model\Entity\Moodboard>|\Cake\Datasource\ResultSetInterface<\App\Model\Entity\Moodboard>|false deleteMany(iterable $entities, array $options = [])
 * @method iterable<\App\Model\Entity\Moodboard>|\Cake\Datasource\ResultSetInterface<\App\Model\Entity\Moodboard> deleteManyOrFail(iterable $entities, array $options = [])
 * @mixin \Cake\ORM\Behavior\TimestampBehavior
 */
class MoodboardsTable extends Table
{
    use LocatorAwareTrait;

    /**
     * Vidéos associées à un même moodboard.
     */
    public const MAX_VIDEOS = 12;

    /**
     * Posts de réseaux sociaux associés à un même moodboard.
     */
    public const MAX_POSTS = 12;

    /**
     * Initialize method
     *
     * @param array<string, mixed> $config The configuration for the Table.
     * @return void
     */
    public function initialize(array $config): void
    {
        parent::initialize($config);

        $this->setTable('moodboards');
        $this->setDisplayField('titre');
        $this->setPrimaryKey('id');

        // Les colonnes ENUM sont typées vers des enums PHP : l'ORM refuse
        // désormais une valeur hors liste, là où une chaîne libre aurait été
        // acceptée puis rejetée silencieusement par MySQL.
        $this->getSchema()->setColumnType('visibilite', EnumType::from(Visibilite::class));
        $this->getSchema()->setColumnType('type', EnumType::from(TypeMoodboard::class));
        $this->getSchema()->setColumnType('theme', EnumType::from(ThemeMoodboard::class));

        $this->addBehavior('Timestamp');
        $this->addBehavior('Partageable');
        $this->addBehavior('Sluggable', ['field' => 'titre']);

        $this->belongsTo('Users', [
            'foreignKey' => 'user_id',
        ]);
        $this->belongsTo('Destinataires', [
            'foreignKey' => 'destinataire_id',
            'className' => 'Users',
        ]);
        $this->belongsToMany('Membres', [
            'className' => 'Users',
            'foreignKey' => 'moodboard_id',
            'targetForeignKey' => 'user_id',
            'joinTable' => 'moodboards_membres',
            'sort' => ['Membres.prenom' => 'ASC', 'Membres.nom' => 'ASC'],
        ]);
        $this->hasMany('MoodboardCommentaires', [
            'foreignKey' => 'moodboard_id',
        ]);
        $this->hasMany('MoodboardPosts', [
            'foreignKey' => 'moodboard_id',
            'sort' => ['MoodboardPosts.ordre' => 'ASC'],
        ]);
        $this->hasMany('MoodboardVideos', [
            'foreignKey' => 'moodboard_id',
            'sort' => ['MoodboardVideos.ordre' => 'ASC'],
        ]);
        $this->belongsToMany('Categories', [
            'className' => 'CategoriesMoodboards',
            'foreignKey' => 'moodboard_id',
            'targetForeignKey' => 'categorie_id',
            'joinTable' => 'moodboards_categories',
            'sort' => ['Categories.nom' => 'ASC'],
        ]);
        $this->belongsToMany('Photos', [
            'foreignKey' => 'moodboard_id',
            'targetForeignKey' => 'photo_id',
            'joinTable' => 'moodboards_photos',
        ]);
    }

    /**
     * Default validation rules.
     *
     * @param \Cake\Validation\Validator $validator Validator instance.
     * @return \Cake\Validation\Validator
     */
    public function validationDefault(Validator $validator): Validator
    {
        $validator
            ->scalar('titre')
            ->maxLength('titre', 190)
            ->requirePresence('titre', 'create')
            ->notEmptyString('titre');

        $validator
            ->scalar('slug')
            ->maxLength('slug', 190)
            ->allowEmptyString('slug')
            ->add('slug', 'unique', ['rule' => 'validateUnique', 'provider' => 'table']);

        $validator
            ->scalar('description')
            ->allowEmptyString('description');

        $validator
            ->enum('type', TypeMoodboard::class)
            ->notEmptyString('type');

        // `enum()` plutôt que `scalar()` : la colonne est typée par ThemeMoodboard,
        // et une valeur hors des cas connus doit être refusée à la validation
        // plutôt que de remonter en exception au moment de l'écriture.
        $validator
            ->enum('theme', ThemeMoodboard::class)
            ->notEmptyString('theme');

        // `enum()` plutôt que `scalar()` : la colonne est typée par Visibilite,
        // et une valeur hors des cas connus doit être refusée à la validation
        // plutôt que de remonter en exception au moment de l'écriture.
        $validator
            ->enum('visibilite', Visibilite::class)
            ->notEmptyString('visibilite');

        $validator
            ->scalar('share_token')
            ->maxLength('share_token', 64)
            ->allowEmptyString('share_token')
            ->add('share_token', 'unique', ['rule' => 'validateUnique', 'provider' => 'table']);

        $validator
            ->scalar('password_hash')
            ->maxLength('password_hash', 255)
            ->allowEmptyString('password_hash');

        $validator
            ->dateTime('expires_at')
            ->allowEmptyDateTime('expires_at');

        $validator
            ->integer('user_id')
            ->allowEmptyString('user_id');

        $validator
            ->integer('destinataire_id')
            ->allowEmptyString('destinataire_id');

        $validator
            ->boolean('commentaires_actifs')
            ->notEmptyString('commentaires_actifs');

        $validator
            ->integer('vues')
            ->notEmptyString('vues');

        $validator
            ->allowEmptyString('liens_videos')
            ->add('liens_videos', 'lisibles', ['rule' => $this->verifierLiensVideos(...)]);

        $validator
            ->allowEmptyString('liens_posts')
            ->add('liens_posts', 'lisibles', ['rule' => $this->verifierLiensPosts(...)]);

        return $validator;
    }

    /**
     * Nomme le lien fautif : dans une liste collée, « lien invalide » ne dirait
     * pas lequel reprendre.
     *
     * @param mixed $saisie Contenu du champ.
     * @return string|true
     */
    protected function verifierLiensVideos(mixed $saisie): string|bool
    {
        if (!is_string($saisie)) {
            return __('Saisissez un lien par ligne.');
        }

        $lecture = LienVideo::lireListe($saisie);

        if ($lecture['illisibles'] !== []) {
            return __('Ce lien n\'est pas une vidéo YouTube ou Vimeo : {0}', $lecture['illisibles'][0]);
        }

        foreach ($lecture['videos'] as $video) {
            $fichier = WWW_ROOT . ltrim(Plateforme::DOSSIER_FICHIERS, '/') . $video->reference;

            if ($video->plateforme === Plateforme::Fichier && !is_file($fichier)) {
                return __('Ce fichier n\'est pas sur le site : {0}', $video->reference);
            }
        }

        if (count($lecture['videos']) > self::MAX_VIDEOS) {
            return __('Un moodboard réunit {0} vidéos au plus.', self::MAX_VIDEOS);
        }

        return true;
    }

    /**
     * Remplace les vidéos ou les posts quand le champ de leurs liens a changé.
     *
     * Ici plutôt que dans les contrôleurs : l'administration et l'espace membre
     * enregistrent par deux chemins différents. Le tout est dans la transaction
     * de l'enregistrement.
     *
     * @param \Cake\Event\EventInterface $event Événement.
     * @param \Cake\Datasource\EntityInterface $entity Moodboard enregistré.
     * @param \ArrayObject<string, mixed> $options Options.
     * @return void
     */
    public function afterSave(EventInterface $event, EntityInterface $entity, ArrayObject $options): void
    {
        if ($entity->isDirty('liens_videos')) {
            $this->remplacerVideos($entity);
        }

        if ($entity->isDirty('liens_posts')) {
            $this->remplacerPosts($entity);
        }
    }

    /**
     * Suit les liens courts des applications avant la validation : elle ne peut
     * juger que l'adresse du post lui-même.
     *
     * @param \Cake\Event\EventInterface $event Événement.
     * @param \ArrayObject<string, mixed> $data Données du formulaire.
     * @param \ArrayObject<string, mixed> $options Options.
     * @return void
     */
    public function beforeMarshal(EventInterface $event, ArrayObject $data, ArrayObject $options): void
    {
        if (is_string($data['liens_posts'] ?? null)) {
            $data['liens_posts'] = (new ResolveurLien())->resoudreListe($data['liens_posts'], self::MAX_POSTS);
        }
    }

    /**
     * @param mixed $saisie Contenu du champ.
     * @return string|true
     */
    protected function verifierLiensPosts(mixed $saisie): string|bool
    {
        if (!is_string($saisie)) {
            return __('Saisissez un lien par ligne.');
        }

        $lecture = LienPost::lireListe($saisie);
        $fautif = $lecture['illisibles'][0] ?? null;

        if ($fautif !== null) {
            return LienPost::estCourt($fautif)
                ? __('Ouvrez ce lien court dans un navigateur et copiez l\'adresse complète du post : {0}', $fautif)
                : __('Ce lien n\'est pas un post Instagram, Facebook ou TikTok : {0}', $fautif);
        }

        if (count($lecture['posts']) > self::MAX_POSTS) {
            return __('Un moodboard réunit {0} posts au plus.', self::MAX_POSTS);
        }

        return true;
    }

    /**
     * Ajoute des posts à la suite de ceux qui y sont déjà.
     *
     * Sans réécrire la liste, contrairement au formulaire complet : à plusieurs
     * sur un moodboard, l'ajout de l'un n'efface pas celui de l'autre.
     *
     * @param int $moodboardId Identifiant du moodboard.
     * @param mixed $saisie Liens, un par ligne.
     * @return string|int Nombre de posts ajoutés, ou la raison du refus.
     */
    public function ajouterPosts(int $moodboardId, mixed $saisie): int|string
    {
        if (is_string($saisie)) {
            $saisie = (new ResolveurLien())->resoudreListe($saisie, self::MAX_POSTS);
        }

        $refus = $this->verifierLiensPosts($saisie);

        if ($refus !== true) {
            return (string)$refus;
        }

        $presents = $this->MoodboardPosts->find()
            ->where(['moodboard_id' => $moodboardId])
            ->orderBy(['ordre' => 'ASC'])
            ->all()
            ->combine('adresse', 'ordre')
            ->toArray();
        $nouveaux = array_filter(
            LienPost::lireListe($saisie)['posts'],
            fn(LienPost $post): bool => !isset($presents[$post->adresse]),
        );

        if (count($presents) + count($nouveaux) > self::MAX_POSTS) {
            return __('Un moodboard réunit {0} posts au plus.', self::MAX_POSTS);
        }

        $ordre = $presents === [] ? 0 : max($presents) + 1;
        $lignes = [];

        foreach ($nouveaux as $post) {
            $lignes[] = $this->lignePost($moodboardId, $post, $ordre++);
        }

        $this->MoodboardPosts->saveManyOrFail($lignes);

        return count($lignes);
    }

    /**
     * @param int $moodboardId Identifiant du moodboard.
     * @param \App\Service\Post\LienPost $post Post vérifié.
     * @param int $ordre Rang dans le moodboard.
     * @return \Cake\Datasource\EntityInterface
     */
    protected function lignePost(int $moodboardId, LienPost $post, int $ordre): EntityInterface
    {
        return $this->MoodboardPosts->newEmptyEntity()->patch([
            'moodboard_id' => $moodboardId,
            'reseau' => $post->reseau,
            'adresse' => $post->adresse,
            'ordre' => $ordre,
        ], ['guard' => false]);
    }

    /**
     * @param \Cake\Datasource\EntityInterface $entity Moodboard enregistré.
     * @return void
     */
    protected function remplacerPosts(EntityInterface $entity): void
    {
        $lignes = [];

        foreach (LienPost::lireListe((string)$entity->get('liens_posts'))['posts'] as $ordre => $post) {
            $lignes[] = $this->lignePost((int)$entity->get('id'), $post, $ordre);
        }

        $this->MoodboardPosts->deleteAll(['moodboard_id' => $entity->get('id')]);
        $this->MoodboardPosts->saveManyOrFail($lignes);

        $entity->set('moodboard_posts', $lignes);
        $entity->unset('liens_posts');
    }

    /**
     * @param \Cake\Datasource\EntityInterface $entity Moodboard enregistré.
     * @return void
     */
    protected function remplacerVideos(EntityInterface $entity): void
    {
        $lignes = [];

        foreach (LienVideo::lireListe((string)$entity->get('liens_videos'))['videos'] as $ordre => $video) {
            $ligne = $this->MoodboardVideos->newEmptyEntity();
            $ligne->patch([
                'moodboard_id' => $entity->get('id'),
                'plateforme' => $video->plateforme,
                'video_ref' => $video->reference,
                'cle' => $video->cle,
                'ordre' => $ordre,
            ], ['guard' => false]);
            $lignes[] = $ligne;
        }

        $this->MoodboardVideos->deleteAll(['moodboard_id' => $entity->get('id')]);
        $this->MoodboardVideos->saveManyOrFail($lignes);

        // La saisie a été lue : le champ montre désormais ce qui est enregistré.
        $entity->set('moodboard_videos', $lignes);
        $entity->unset('liens_videos');
    }

    /**
     * Returns a rules checker object that will be used for validating
     * application integrity.
     *
     * @param \Cake\ORM\RulesChecker $rules The rules object to be modified.
     * @return \Cake\ORM\RulesChecker
     */
    public function buildRules(RulesChecker $rules): RulesChecker
    {
        $rules->add($rules->isUnique(['share_token']), ['errorField' => 'share_token']);
        $rules->add($rules->isUnique(['slug']), ['errorField' => 'slug']);
        $rules->add($rules->existsIn(['user_id'], 'Users'), ['errorField' => 'user_id']);
        $rules->add($rules->existsIn(['destinataire_id'], 'Destinataires'), ['errorField' => 'destinataire_id']);

        return $rules;
    }

    /**
     * Moodboards d'un membre : ceux qu'il a créés, qui lui sont adressés ou
     * auxquels il est assigné.
     *
     * @param \Cake\ORM\Query\SelectQuery $query Requête à filtrer.
     * @param int $membre Identifiant du compte.
     * @return \Cake\ORM\Query\SelectQuery
     */
    public function findDuMembre(SelectQuery $query, int $membre): SelectQuery
    {
        // Sous-requête et non jointure : un moodboard à plusieurs membres
        // sortirait autant de fois.
        $assignes = $this->getAssociation('Membres')->junction()->find()
            ->select(['moodboard_id'])
            ->where(['user_id' => $membre]);
        $seances = $this->fetchTable('Shootings')->find()
            ->select(['Shootings.moodboard_id'])
            ->innerJoinWith('Modeles')
            ->where(['Shootings.moodboard_id IS NOT' => null, 'Modeles.user_id' => $membre]);

        return $query->where(['OR' => [
            $this->aliasField('user_id') => $membre,
            $this->aliasField('destinataire_id') => $membre,
            [$this->aliasField('id') . ' IN' => $assignes],
            [$this->aliasField('id') . ' IN' => $seances],
        ]]);
    }

    /**
     * Comptes des modèles dont une séance s'appuie sur ce moodboard.
     *
     * @param int $moodboardId Identifiant du moodboard.
     * @return list<\App\Model\Entity\User>
     */
    public function modelesDesSeances(int $moodboardId): array
    {
        $comptes = $this->fetchTable('Shootings')->find()
            ->select(['Modeles.user_id'])
            ->innerJoinWith('Modeles')
            ->where(['Shootings.moodboard_id' => $moodboardId, 'Modeles.user_id IS NOT' => null]);

        return $this->fetchTable('Users')->find('actifs')
            ->where(['Users.id IN' => $comptes])
            ->orderBy(['Users.prenom' => 'ASC', 'Users.nom' => 'ASC'])
            ->all()
            ->toList();
    }
}
