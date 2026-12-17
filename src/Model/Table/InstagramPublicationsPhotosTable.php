<?php
declare(strict_types=1);

namespace App\Model\Table;

use Cake\ORM\RulesChecker;
use Cake\ORM\Table;
use Cake\Validation\Validator;

/**
 * Photos d'une publication Instagram, avec leur rang dans le carrousel.
 *
 * @property \App\Model\Table\InstagramPublicationsTable&\Cake\ORM\Association\BelongsTo $InstagramPublications
 * @property \App\Model\Table\PhotosTable&\Cake\ORM\Association\BelongsTo $Photos
 */
class InstagramPublicationsPhotosTable extends Table
{
    /**
     * @param array<string, mixed> $config Configuration de la table.
     * @return void
     */
    public function initialize(array $config): void
    {
        parent::initialize($config);

        $this->setTable('instagram_publications_photos');
        $this->setDisplayField('id');
        $this->setPrimaryKey('id');

        $this->belongsTo('InstagramPublications', [
            'foreignKey' => 'instagram_publication_id',
            'joinType' => 'INNER',
        ]);
        $this->belongsTo('Photos', [
            'foreignKey' => 'photo_id',
            'joinType' => 'INNER',
        ]);
    }

    /**
     * @param \Cake\Validation\Validator $validator Validateur.
     * @return \Cake\Validation\Validator
     */
    public function validationDefault(Validator $validator): Validator
    {
        $validator
            ->integer('instagram_publication_id')
            ->notEmptyString('instagram_publication_id');

        $validator
            ->integer('photo_id')
            ->notEmptyString('photo_id');

        $validator
            ->integer('ordre')
            ->notEmptyString('ordre');

        return $validator;
    }

    /**
     * @param \Cake\ORM\RulesChecker $rules Règles.
     * @return \Cake\ORM\RulesChecker
     */
    public function buildRules(RulesChecker $rules): RulesChecker
    {
        $rules->add($rules->isUnique(['instagram_publication_id', 'photo_id']), ['errorField' => 'photo_id']);
        $rules->add(
            $rules->existsIn(['instagram_publication_id'], 'InstagramPublications'),
            ['errorField' => 'instagram_publication_id'],
        );
        $rules->add($rules->existsIn(['photo_id'], 'Photos'), ['errorField' => 'photo_id']);

        return $rules;
    }
}
