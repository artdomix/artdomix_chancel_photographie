<?php
declare(strict_types=1);

namespace App\Model\Table;

use App\Model\Enum\AccordPhoto;
use Cake\Database\Type\EnumType;
use Cake\ORM\RulesChecker;
use Cake\ORM\Table;

/**
 * Choix des modèles, photo par photo.
 *
 * @property \App\Model\Table\PhotosTable&\Cake\ORM\Association\BelongsTo $Photos
 * @property \App\Model\Table\ModelesTable&\Cake\ORM\Association\BelongsTo $Modeles
 */
class PhotosAccordsTable extends Table
{
    /**
     * @param array<string, mixed> $config The configuration for the Table.
     * @return void
     */
    public function initialize(array $config): void
    {
        parent::initialize($config);

        $this->setTable('photos_accords');
        $this->setPrimaryKey('id');
        $this->getSchema()->setColumnType('accord', EnumType::from(AccordPhoto::class));
        $this->addBehavior('Timestamp');

        $this->belongsTo('Photos', ['foreignKey' => 'photo_id', 'joinType' => 'INNER']);
        $this->belongsTo('Modeles', ['foreignKey' => 'modele_id', 'joinType' => 'INNER']);
    }

    /**
     * @param \Cake\ORM\RulesChecker $rules The rules object to be modified.
     * @return \Cake\ORM\RulesChecker
     */
    public function buildRules(RulesChecker $rules): RulesChecker
    {
        $rules->add($rules->existsIn(['photo_id'], 'Photos'), ['errorField' => 'photo_id']);
        $rules->add($rules->existsIn(['modele_id'], 'Modeles'), ['errorField' => 'modele_id']);

        return $rules;
    }
}
