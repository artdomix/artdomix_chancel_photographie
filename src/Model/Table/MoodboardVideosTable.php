<?php
declare(strict_types=1);

namespace App\Model\Table;

use App\Model\Enum\Plateforme;
use Cake\Database\Type\EnumType;
use Cake\ORM\Table;

/**
 * Vidéos associées aux moodboards.
 *
 * @property \App\Model\Table\MoodboardsTable&\Cake\ORM\Association\BelongsTo $Moodboards
 * @mixin \Cake\ORM\Behavior\TimestampBehavior
 */
class MoodboardVideosTable extends Table
{
    /**
     * @param array<string, mixed> $config Configuration de la table.
     * @return void
     */
    public function initialize(array $config): void
    {
        parent::initialize($config);

        $this->setTable('moodboard_videos');
        $this->setPrimaryKey('id');
        $this->getSchema()->setColumnType('plateforme', EnumType::from(Plateforme::class));

        $this->addBehavior('Timestamp');

        $this->belongsTo('Moodboards', ['foreignKey' => 'moodboard_id', 'joinType' => 'INNER']);
    }
}
