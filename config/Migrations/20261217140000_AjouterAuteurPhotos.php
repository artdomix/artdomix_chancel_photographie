<?php
declare(strict_types=1);

use Migrations\BaseMigration;

/**
 * Photos envoyées par un membre, depuis un moodboard qui lui est adressé.
 *
 * Jusqu'ici, toute photo venait du photographe. Le destinataire d'un moodboard
 * peut désormais y verser ses propres images d'inspiration : il faut savoir
 * qui les a envoyées, pour les distinguer dans l'admin et pour savoir qu'on
 * peut les effacer du disque quand elles quittent le moodboard.
 *
 * `SET_NULL` à la suppression du compte : la photo reste dans le moodboard du
 * photographe, qui décide de son sort.
 */
class AjouterAuteurPhotos extends BaseMigration
{
    /**
     * @return void
     */
    public function change(): void
    {
        $this->table('photos')
            ->addColumn('user_id', 'integer', ['null' => true, 'default' => null, 'after' => 'actif'])
            ->addIndex(['user_id'], ['name' => 'idx_photos_user'])
            ->addForeignKey('user_id', 'users', 'id', [
                'delete' => 'SET_NULL',
                'update' => 'CASCADE',
                'constraint' => 'fk_photos_user',
            ])
            ->update();
    }
}
