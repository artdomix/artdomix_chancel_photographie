<?php
declare(strict_types=1);

namespace App\Model\Table;

use App\Model\Enum\ThemeMoodboard;
use App\Model\Enum\TypeMoodboard;
use App\Model\Enum\Visibilite;
use Cake\Database\Type\EnumType;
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

        return $validator;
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

        return $query->where(['OR' => [
            $this->aliasField('user_id') => $membre,
            $this->aliasField('destinataire_id') => $membre,
            $this->aliasField('id') . ' IN' => $assignes,
        ]]);
    }
}
