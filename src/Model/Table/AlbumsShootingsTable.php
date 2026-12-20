<?php
declare(strict_types=1);

namespace App\Model\Table;

use Cake\ORM\RulesChecker;
use Cake\ORM\Table;

/**
 * Albums issus d'une séance.
 *
 * @property \App\Model\Table\AlbumsTable&\Cake\ORM\Association\BelongsTo $Albums
 * @property \App\Model\Table\ShootingsTable&\Cake\ORM\Association\BelongsTo $Shootings
 */
class AlbumsShootingsTable extends Table
{
    /**
     * @param array<string, mixed> $config Configuration.
     * @return void
     */
    public function initialize(array $config): void
    {
        parent::initialize($config);

        $this->setTable('albums_shootings');
        $this->setPrimaryKey('id');

        $this->belongsTo('Albums', ['foreignKey' => 'album_id', 'joinType' => 'INNER']);
        $this->belongsTo('Shootings', ['foreignKey' => 'shooting_id', 'joinType' => 'INNER']);
    }

    /**
     * @param \Cake\ORM\RulesChecker $rules Règles.
     * @return \Cake\ORM\RulesChecker
     */
    public function buildRules(RulesChecker $rules): RulesChecker
    {
        $rules->add($rules->existsIn(['album_id'], 'Albums'), ['errorField' => 'album_id']);
        $rules->add($rules->existsIn(['shooting_id'], 'Shootings'), ['errorField' => 'shooting_id']);

        return $rules;
    }
}
