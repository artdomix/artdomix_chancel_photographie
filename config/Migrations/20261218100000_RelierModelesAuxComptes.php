<?php
declare(strict_types=1);

use Migrations\BaseMigration;

/**
 * Relie une fiche modèle au compte de la personne photographiée.
 *
 * - `user_id` est unique : une fiche par compte. `SET_NULL` à la suppression du
 *   compte, la fiche appartient au photographe.
 * - `page_publique` vaut non par défaut : une page au nom de quelqu'un suppose
 *   son accord, y compris pour les fiches qui existaient déjà.
 * - `proposition*` garde les changements demandés par le modèle jusqu'à leur
 *   validation, sans toucher à ce qui est affiché sur le site.
 */
class RelierModelesAuxComptes extends BaseMigration
{
    /**
     * @return void
     */
    public function change(): void
    {
        $this->table('modeles')
            ->addColumn('user_id', 'integer', ['null' => true, 'default' => null, 'after' => 'photo_id'])
            ->addColumn('page_publique', 'boolean', ['null' => false, 'default' => false, 'after' => 'actif'])
            ->addColumn('proposition_description', 'text', ['null' => true, 'default' => null])
            ->addColumn('proposition_instagram', 'string', ['limit' => 100, 'null' => true, 'default' => null])
            ->addColumn('proposition_site', 'string', ['limit' => 255, 'null' => true, 'default' => null])
            ->addColumn('proposition_le', 'datetime', ['null' => true, 'default' => null])
            ->addIndex(['user_id'], ['unique' => true, 'name' => 'idx_modeles_user'])
            ->addForeignKey('user_id', 'users', 'id', [
                'delete' => 'SET_NULL',
                'update' => 'CASCADE',
                'constraint' => 'fk_modeles_user',
            ])
            ->update();
    }
}
