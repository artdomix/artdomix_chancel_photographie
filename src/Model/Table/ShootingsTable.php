<?php
declare(strict_types=1);

namespace App\Model\Table;

use App\Model\Entity\Shooting;
use ArrayObject;
use Cake\Event\EventInterface;
use Cake\I18n\Date;
use Cake\ORM\Query\SelectQuery;
use Cake\ORM\RulesChecker;
use Cake\ORM\Table;
use Cake\Validation\Validator;

/**
 * Shootings Model
 *
 * @property \App\Model\Table\ModelesTable&\Cake\ORM\Association\BelongsTo $Modeles
 * @property \App\Model\Table\PhotosTable&\Cake\ORM\Association\BelongsTo $Photos
 * @property \App\Model\Table\AlbumsTable&\Cake\ORM\Association\BelongsToMany $Albums
 * @property \App\Model\Table\MoodboardsTable&\Cake\ORM\Association\BelongsTo $Moodboards
 * @property \App\Model\Table\ShootingTachesTable&\Cake\ORM\Association\HasMany $ShootingTaches
 * @method \App\Model\Entity\Shooting newEmptyEntity()
 * @method \App\Model\Entity\Shooting newEntity(array $data, array $options = [])
 * @method array<\App\Model\Entity\Shooting> newEntities(array $data, array $options = [])
 * @method \App\Model\Entity\Shooting get(mixed $primaryKey, array|string $finder = 'all', \Psr\SimpleCache\CacheInterface|string|null $cache = null, \Closure|string|null $cacheKey = null, mixed ...$args)
 * @method \App\Model\Entity\Shooting findOrCreate($search, ?callable $callback = null, array $options = [])
 * @method \App\Model\Entity\Shooting patchEntity(\Cake\Datasource\EntityInterface $entity, array $data, array $options = [])
 * @method array<\App\Model\Entity\Shooting> patchEntities(iterable $entities, array $data, array $options = [])
 * @method \App\Model\Entity\Shooting|false save(\Cake\Datasource\EntityInterface $entity, array $options = [])
 * @method \App\Model\Entity\Shooting saveOrFail(\Cake\Datasource\EntityInterface $entity, array $options = [])
 * @method iterable<\App\Model\Entity\Shooting>|\Cake\Datasource\ResultSetInterface<\App\Model\Entity\Shooting>|false saveMany(iterable $entities, array $options = [])
 * @method iterable<\App\Model\Entity\Shooting>|\Cake\Datasource\ResultSetInterface<\App\Model\Entity\Shooting> saveManyOrFail(iterable $entities, array $options = [])
 * @method iterable<\App\Model\Entity\Shooting>|\Cake\Datasource\ResultSetInterface<\App\Model\Entity\Shooting>|false deleteMany(iterable $entities, array $options = [])
 * @method iterable<\App\Model\Entity\Shooting>|\Cake\Datasource\ResultSetInterface<\App\Model\Entity\Shooting> deleteManyOrFail(iterable $entities, array $options = [])
 * @mixin \Cake\ORM\Behavior\TimestampBehavior
 */
class ShootingsTable extends Table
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

        $this->setTable('shootings');
        $this->setDisplayField('titre');
        $this->setPrimaryKey('id');

        $this->addBehavior('Timestamp');
        $this->addBehavior('Sluggable', ['field' => 'titre']);

        $this->belongsTo('Modeles', [
            'foreignKey' => 'modele_id',
        ]);
        $this->belongsTo('Photos', [
            'foreignKey' => 'photo_id',
        ]);
        $this->belongsToMany('Albums', [
            'foreignKey' => 'shooting_id',
            'targetForeignKey' => 'album_id',
            'joinTable' => 'albums_shootings',
        ]);
        $this->belongsTo('Moodboards', [
            'foreignKey' => 'moodboard_id',
        ]);
        $this->hasMany('Galeries', [
            'foreignKey' => 'shooting_id',
        ]);
        $this->hasMany('Autorisations', [
            'foreignKey' => 'shooting_id',
            'sort' => ['Autorisations.id' => 'DESC'],
        ]);
        $this->hasMany('ShootingDates', [
            'foreignKey' => 'shooting_id',
            'sort' => ['ShootingDates.debut' => 'ASC'],
        ]);
        $this->hasMany('ShootingTaches', [
            'foreignKey' => 'shooting_id',
            'sort' => ['ShootingTaches.ordre' => 'ASC'],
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
            ->integer('modele_id')
            ->allowEmptyString('modele_id');

        $validator
            ->integer('photo_id')
            ->allowEmptyString('photo_id');

        $validator
            ->date('date_shooting')
            ->allowEmptyDate('date_shooting');

        $validator
            ->scalar('lieu')
            ->maxLength('lieu', 190)
            ->allowEmptyString('lieu');

        $validator
            ->time('heure_rdv')
            ->allowEmptyTime('heure_rdv');

        $validator
            ->scalar('adresse_rdv')
            ->maxLength('adresse_rdv', 255)
            ->allowEmptyString('adresse_rdv');

        foreach (['tenue', 'maquillage', 'consignes'] as $champ) {
            $validator->scalar($champ)->maxLength($champ, 5000)->allowEmptyString($champ);
        }

        $validator
            ->integer('moodboard_id')
            ->allowEmptyString('moodboard_id');

        $validator
            ->boolean('actif')
            ->notEmptyString('actif');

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
        $rules->add($rules->isUnique(['slug']), ['errorField' => 'slug']);
        $rules->add($rules->existsIn(['modele_id'], 'Modeles'), ['errorField' => 'modele_id']);
        $rules->add($rules->existsIn(['photo_id'], 'Photos'), ['errorField' => 'photo_id']);
        $rules->add($rules->existsIn(['moodboard_id'], 'Moodboards'), ['errorField' => 'moodboard_id']);

        return $rules;
    }

    /**
     * Une séance déplacée n'est plus confirmée : le modèle a dit oui à l'ancienne
     * date, pas à la nouvelle.
     *
     * @param \Cake\Event\EventInterface $event Événement.
     * @param \App\Model\Entity\Shooting $seance Séance à enregistrer.
     * @param \ArrayObject $options Options.
     * @return void
     */
    public function beforeSave(EventInterface $event, Shooting $seance, ArrayObject $options): void
    {
        if ($seance->isNew() || $seance->isDirty('confirmee_le')) {
            return;
        }

        foreach (['date_shooting' => 'Y-m-d', 'heure_rdv' => 'H:i'] as $champ => $format) {
            if ($seance->getOriginal($champ)?->format($format) !== $seance->get($champ)?->format($format)) {
                $seance->confirmee_le = null;
                $seance->dates_declinees_le = null;
                $seance->reponse_modele = null;
            }
        }
    }

    /**
     * Séances affichables sur le site.
     *
     * Une séance à venir n'y paraît jamais, même « en ligne » : annoncer où et
     * quand une personne sera présente la mettrait en danger.
     *
     * @param \Cake\ORM\Query\SelectQuery $query Requête à filtrer.
     * @return \Cake\ORM\Query\SelectQuery
     */
    public function findPubliques(SelectQuery $query): SelectQuery
    {
        return $query->where([
            $this->aliasField('actif') => true,
            'OR' => [
                $this->aliasField('date_shooting') . ' IS' => null,
                $this->aliasField('date_shooting') . ' <=' => Date::today(),
            ],
        ]);
    }
}
