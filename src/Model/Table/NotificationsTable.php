<?php
declare(strict_types=1);

namespace App\Model\Table;

use Cake\ORM\Query\SelectQuery;
use Cake\ORM\Table;

/**
 * Nouveautés signalées aux membres.
 *
 * @property \App\Model\Table\UsersTable&\Cake\ORM\Association\BelongsTo $Users
 * @method \App\Model\Entity\Notification newEmptyEntity()
 */
class NotificationsTable extends Table
{
    /**
     * @param array<string, mixed> $config The configuration for the Table.
     * @return void
     */
    public function initialize(array $config): void
    {
        parent::initialize($config);

        $this->setTable('notifications');
        $this->setDisplayField('message');
        $this->setPrimaryKey('id');
        $this->addBehavior('Timestamp');

        $this->belongsTo('Users', ['foreignKey' => 'user_id', 'joinType' => 'INNER']);
    }

    /**
     * Nouveautés non lues d'un membre, les plus récentes d'abord.
     *
     * @param \Cake\ORM\Query\SelectQuery $query Requête à filtrer.
     * @param int $membre Identifiant du compte.
     * @return \Cake\ORM\Query\SelectQuery
     */
    public function findNonLues(SelectQuery $query, int $membre): SelectQuery
    {
        return $query
            ->where([
                $this->aliasField('user_id') => $membre,
                $this->aliasField('lue_le') . ' IS' => null,
            ])
            ->orderBy([$this->aliasField('created') => 'DESC', $this->aliasField('id') => 'DESC']);
    }
}
