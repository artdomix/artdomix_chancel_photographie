<?php
declare(strict_types=1);

namespace App\Model\Table;

use App\Model\Entity\CategorieMoodboard;
use Cake\ORM\Table;
use Cake\Validation\Validator;

/**
 * Catégories de moodboards.
 *
 * @property \App\Model\Table\MoodboardsTable&\Cake\ORM\Association\BelongsToMany $Moodboards
 * @method \App\Model\Entity\CategorieMoodboard newEmptyEntity()
 * @method \App\Model\Entity\CategorieMoodboard newEntity(array $data, array $options = [])
 * @method \App\Model\Entity\CategorieMoodboard|false save(\Cake\Datasource\EntityInterface $entity, array $options = [])
 * @method \App\Model\Entity\CategorieMoodboard saveOrFail(\Cake\Datasource\EntityInterface $entity, array $options = [])
 * @mixin \Cake\ORM\Behavior\TimestampBehavior
 */
class CategoriesMoodboardsTable extends Table
{
    /**
     * @param array<string, mixed> $config The configuration for the Table.
     * @return void
     */
    public function initialize(array $config): void
    {
        parent::initialize($config);

        $this->setTable('categories_moodboards');
        // Nommée explicitement : l'inflecteur anglais ferait de « categories »
        // une « category ».
        $this->setEntityClass(CategorieMoodboard::class);
        $this->setDisplayField('nom');
        $this->setPrimaryKey('id');

        $this->addBehavior('Timestamp');
        $this->addBehavior('Sluggable', ['field' => 'nom']);

        $this->belongsToMany('Moodboards', [
            'foreignKey' => 'categorie_id',
            'targetForeignKey' => 'moodboard_id',
            'joinTable' => 'moodboards_categories',
        ]);
    }

    /**
     * @param \Cake\Validation\Validator $validator Validator instance.
     * @return \Cake\Validation\Validator
     */
    public function validationDefault(Validator $validator): Validator
    {
        $validator
            ->scalar('nom')
            ->maxLength('nom', 100)
            ->requirePresence('nom', 'create')
            ->notEmptyString('nom');

        $validator
            ->scalar('slug')
            ->maxLength('slug', 120)
            ->allowEmptyString('slug')
            ->add('slug', 'unique', ['rule' => 'validateUnique', 'provider' => 'table']);

        $validator
            ->scalar('description')
            ->allowEmptyString('description');

        return $validator;
    }
}
