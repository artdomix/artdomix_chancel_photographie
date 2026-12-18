<?php
declare(strict_types=1);

namespace App\Model\Table;

use Cake\ORM\RulesChecker;
use Cake\ORM\Table;

/**
 * Favoris des membres dans les moodboards.
 *
 * @property \App\Model\Table\MoodboardsTable&\Cake\ORM\Association\BelongsTo $Moodboards
 * @property \App\Model\Table\PhotosTable&\Cake\ORM\Association\BelongsTo $Photos
 * @property \App\Model\Table\UsersTable&\Cake\ORM\Association\BelongsTo $Users
 * @mixin \Cake\ORM\Behavior\TimestampBehavior
 */
class MoodboardFavorisTable extends Table
{
    /**
     * @param array<string, mixed> $config Configuration de la table.
     * @return void
     */
    public function initialize(array $config): void
    {
        parent::initialize($config);

        $this->setTable('moodboard_favoris');
        $this->setEntityClass('MoodboardFavori');
        $this->setPrimaryKey('id');

        $this->addBehavior('Timestamp');

        $this->belongsTo('Moodboards', ['foreignKey' => 'moodboard_id', 'joinType' => 'INNER']);
        $this->belongsTo('Photos', ['foreignKey' => 'photo_id', 'joinType' => 'INNER']);
        $this->belongsTo('Users', ['foreignKey' => 'user_id', 'joinType' => 'INNER']);
    }

    /**
     * @param \Cake\ORM\RulesChecker $rules Règles d'intégrité.
     * @return \Cake\ORM\RulesChecker
     */
    public function buildRules(RulesChecker $rules): RulesChecker
    {
        $rules->add($rules->isUnique(['moodboard_id', 'user_id', 'photo_id']), ['errorField' => 'photo_id']);
        $rules->add($rules->existsIn(['moodboard_id'], 'Moodboards'), ['errorField' => 'moodboard_id']);
        $rules->add($rules->existsIn(['photo_id'], 'Photos'), ['errorField' => 'photo_id']);
        $rules->add($rules->existsIn(['user_id'], 'Users'), ['errorField' => 'user_id']);

        return $rules;
    }

    /**
     * Identifiants des photos qu'un membre a mises en favori dans un moodboard.
     *
     * @param int $moodboardId Moodboard visé.
     * @param int $userId Membre connecté.
     * @return list<int>
     */
    public function photosFavorites(int $moodboardId, int $userId): array
    {
        return array_map('intval', $this->find()
            ->select(['photo_id'])
            ->where(['moodboard_id' => $moodboardId, 'user_id' => $userId])
            ->all()
            ->extract('photo_id')
            ->toList());
    }
}
