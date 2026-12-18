<?php
declare(strict_types=1);

use Migrations\BaseMigration;

/**
 * Nouveautés signalées à un membre, et son choix de les recevoir par courriel.
 *
 * `chemin` est un chemin interne au site, jamais une adresse complète : elle
 * changerait avec le domaine, et une adresse externe n'a rien à faire ici.
 */
class CreerNotifications extends BaseMigration
{
    /**
     * @return void
     */
    public function change(): void
    {
        $this->table('users')
            ->addColumn('alertes_courriel', 'boolean', ['null' => false, 'default' => true, 'after' => 'actif'])
            ->update();

        $this->table('notifications', [
            'collation' => 'utf8mb4_unicode_ci',
            'comment' => 'Nouveautés signalées aux membres',
        ])
            ->addColumn('user_id', 'integer', ['null' => false])
            ->addColumn('message', 'string', ['limit' => 255, 'null' => false])
            ->addColumn('chemin', 'string', ['limit' => 255, 'null' => false])
            ->addColumn('lue_le', 'datetime', ['null' => true, 'default' => null])
            ->addTimestamps('created', 'modified')
            ->addIndex(['user_id', 'lue_le'], ['name' => 'idx_notifications_user'])
            ->addForeignKey('user_id', 'users', 'id', [
                'delete' => 'CASCADE',
                'update' => 'CASCADE',
                'constraint' => 'fk_notifications_user',
            ])
            ->create();
    }
}
