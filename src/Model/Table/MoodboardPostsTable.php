<?php
declare(strict_types=1);

namespace App\Model\Table;

use App\Model\Enum\Reseau;
use Cake\Database\Type\EnumType;
use Cake\ORM\Table;

/**
 * Posts de réseaux sociaux associés aux moodboards.
 *
 * @property \App\Model\Table\MoodboardsTable&\Cake\ORM\Association\BelongsTo $Moodboards
 * @mixin \Cake\ORM\Behavior\TimestampBehavior
 */
class MoodboardPostsTable extends Table
{
    /**
     * @param array<string, mixed> $config Configuration de la table.
     * @return void
     */
    public function initialize(array $config): void
    {
        parent::initialize($config);

        $this->setTable('moodboard_posts');
        $this->setPrimaryKey('id');
        $this->getSchema()->setColumnType('reseau', EnumType::from(Reseau::class));

        $this->addBehavior('Timestamp');

        $this->belongsTo('Moodboards', ['foreignKey' => 'moodboard_id', 'joinType' => 'INNER']);
    }
}
