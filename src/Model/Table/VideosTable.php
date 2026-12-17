<?php
declare(strict_types=1);

namespace App\Model\Table;

use App\Model\Entity\Video;
use App\Model\Enum\Plateforme;
use Cake\Database\Type\EnumType;
use Cake\Datasource\EntityInterface;
use Cake\Event\EventInterface;
use Cake\ORM\RulesChecker;
use Cake\ORM\Table;
use Cake\Validation\Validator;

/**
 * Videos Model
 *
 * @property \App\Model\Table\TypevideosTable&\Cake\ORM\Association\BelongsTo $Typevideos
 * @property \App\Model\Table\PhotosTable&\Cake\ORM\Association\BelongsTo $Photos
 * @method \App\Model\Entity\Video newEmptyEntity()
 * @method \App\Model\Entity\Video newEntity(array $data, array $options = [])
 * @method array<\App\Model\Entity\Video> newEntities(array $data, array $options = [])
 * @method \App\Model\Entity\Video get(mixed $primaryKey, array|string $finder = 'all', \Psr\SimpleCache\CacheInterface|string|null $cache = null, \Closure|string|null $cacheKey = null, mixed ...$args)
 * @method \App\Model\Entity\Video findOrCreate($search, ?callable $callback = null, array $options = [])
 * @method \App\Model\Entity\Video patchEntity(\Cake\Datasource\EntityInterface $entity, array $data, array $options = [])
 * @method array<\App\Model\Entity\Video> patchEntities(iterable $entities, array $data, array $options = [])
 * @method \App\Model\Entity\Video|false save(\Cake\Datasource\EntityInterface $entity, array $options = [])
 * @method \App\Model\Entity\Video saveOrFail(\Cake\Datasource\EntityInterface $entity, array $options = [])
 * @method iterable<\App\Model\Entity\Video>|\Cake\Datasource\ResultSetInterface<\App\Model\Entity\Video>|false saveMany(iterable $entities, array $options = [])
 * @method iterable<\App\Model\Entity\Video>|\Cake\Datasource\ResultSetInterface<\App\Model\Entity\Video> saveManyOrFail(iterable $entities, array $options = [])
 * @method iterable<\App\Model\Entity\Video>|\Cake\Datasource\ResultSetInterface<\App\Model\Entity\Video>|false deleteMany(iterable $entities, array $options = [])
 * @method iterable<\App\Model\Entity\Video>|\Cake\Datasource\ResultSetInterface<\App\Model\Entity\Video> deleteManyOrFail(iterable $entities, array $options = [])
 * @mixin \Cake\ORM\Behavior\TimestampBehavior
 */
class VideosTable extends Table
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

        $this->setTable('videos');
        $this->setDisplayField('titre');
        $this->setPrimaryKey('id');

        // Les colonnes ENUM sont typées vers des enums PHP : l'ORM refuse
        // désormais une valeur hors liste, là où une chaîne libre aurait été
        // acceptée puis rejetée silencieusement par MySQL.
        $this->getSchema()->setColumnType('plateforme', EnumType::from(Plateforme::class));

        $this->addBehavior('Timestamp');
        $this->addBehavior('Sluggable', ['field' => 'titre']);

        $this->belongsTo('Typevideos', [
            'foreignKey' => 'typevideo_id',
        ]);
        $this->belongsTo('Photos', [
            'foreignKey' => 'photo_id',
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
            ->integer('typevideo_id')
            ->allowEmptyString('typevideo_id');

        $validator
            ->integer('photo_id')
            ->allowEmptyString('photo_id');

        // `enum()` plutôt que `scalar()` : la colonne est typée par Plateforme,
        // et une valeur hors des cas connus doit être refusée à la validation
        // plutôt que de remonter en exception au moment de l'écriture.
        $validator
            ->enum('plateforme', Plateforme::class)
            ->notEmptyString('plateforme');

        $validator
            ->scalar('video_ref')
            ->maxLength('video_ref', 100)
            ->requirePresence('video_ref', 'create')
            ->notEmptyString('video_ref');

        $validator
            ->integer('duree')
            ->allowEmptyString('duree');

        $validator
            ->boolean('actif')
            ->notEmptyString('actif');

        $validator
            ->boolean('principale')
            ->notEmptyString('principale');

        return $validator;
    }

    /**
     * Une seule vidéo principale : la marquer sur une vidéo la retire des
     * autres. Le formulaire n'a ainsi qu'une case à cocher, sans liste à tenir
     * à jour à côté.
     *
     * @param \Cake\Event\EventInterface $event Événement.
     * @param \Cake\Datasource\EntityInterface $entity Vidéo enregistrée.
     * @return void
     */
    public function afterSave(EventInterface $event, EntityInterface $entity): void
    {
        if ($entity->get('principale') && $entity->isDirty('principale')) {
            $this->updateAll(['principale' => false], ['id !=' => $entity->get('id'), 'principale' => true]);
        }
    }

    /**
     * Vidéo de l'accueil : celle marquée principale si elle est en ligne, sinon
     * la plus récente. L'accueil n'est ainsi jamais privé de vidéo tant qu'il en
     * existe une, et une vidéo principale retirée du site n'y reste pas.
     *
     * @return \App\Model\Entity\Video|null
     */
    public function principale(): ?Video
    {
        /** @var \App\Model\Entity\Video|null */
        return $this->find()
            ->where(['Videos.actif' => true])
            ->contain(['Photos', 'Typevideos'])
            ->orderBy(['Videos.principale' => 'DESC', 'Videos.created' => 'DESC', 'Videos.id' => 'DESC'])
            ->first();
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
        $rules->add($rules->existsIn(['typevideo_id'], 'Typevideos'), ['errorField' => 'typevideo_id']);
        $rules->add($rules->existsIn(['photo_id'], 'Photos'), ['errorField' => 'photo_id']);

        // Une vidéo hébergée se désigne par un simple nom de fichier : ni
        // dossier ni `..`, il finit dans une URL et désigne un fichier du
        // serveur.
        $rules->add(
            fn(EntityInterface $video): bool => $video->get('plateforme') !== Plateforme::Fichier
                || preg_match('/^[A-Za-z0-9][A-Za-z0-9._-]*\.(mp4|webm)$/', (string)$video->get('video_ref')) === 1,
            'fichierVideo',
            [
                'errorField' => 'video_ref',
                'message' => __(
                    'Pour un fichier vidéo : le seul nom du fichier, en .mp4 ou .webm (ex. « concert.mp4 »).',
                ),
            ],
        );

        return $rules;
    }
}
