<?php
declare(strict_types=1);

namespace App\Model\Table;

use Cake\ORM\Table;

/**
 * Dates proposées au modèle d'une séance.
 *
 * @property \App\Model\Table\ShootingsTable&\Cake\ORM\Association\BelongsTo $Shootings
 */
class ShootingDatesTable extends Table
{
    /**
     * @param array<string, mixed> $config The configuration for the Table.
     * @return void
     */
    public function initialize(array $config): void
    {
        parent::initialize($config);

        $this->setTable('shooting_dates');
        $this->setPrimaryKey('id');
        $this->addBehavior('Timestamp');
        $this->belongsTo('Shootings', ['foreignKey' => 'shooting_id', 'joinType' => 'INNER']);
    }
}
