<?php
declare(strict_types=1);

namespace App\Model\Table;

use Cake\ORM\Table;

/**
 * Photos jointes aux candidatures.
 *
 * @property \App\Model\Table\CandidaturesTable&\Cake\ORM\Association\BelongsTo $Candidatures
 * @method \App\Model\Entity\CandidaturePhoto newEmptyEntity()
 */
class CandidaturePhotosTable extends Table
{
    /**
     * @param array<string, mixed> $config The configuration for the Table.
     * @return void
     */
    public function initialize(array $config): void
    {
        parent::initialize($config);

        $this->setTable('candidature_photos');
        $this->setDisplayField('fichier');
        $this->setPrimaryKey('id');
        $this->addBehavior('Timestamp');

        $this->belongsTo('Candidatures', ['foreignKey' => 'candidature_id', 'joinType' => 'INNER']);
    }
}
