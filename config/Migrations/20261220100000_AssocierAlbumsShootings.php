<?php
declare(strict_types=1);

use Migrations\BaseMigration;

/**
 * Une séance peut donner lieu à plusieurs albums : la colonne
 * `shootings.album_id` devient une table de liaison.
 *
 * Les associations existantes sont recopiées avant le retrait de la colonne.
 */
class AssocierAlbumsShootings extends BaseMigration
{
    /**
     * @return void
     */
    public function up(): void
    {
        $this->table('albums_shootings', [
            'collation' => 'utf8mb4_unicode_ci',
            'comment' => 'Liaison N-N albums / séances',
        ])
            ->addColumn('album_id', 'integer', ['null' => false])
            ->addColumn('shooting_id', 'integer', ['null' => false])
            ->addIndex(['album_id', 'shooting_id'], ['unique' => true, 'name' => 'idx_albums_shootings_unique'])
            ->addIndex(['shooting_id'], ['name' => 'idx_albums_shootings_shooting'])
            ->addForeignKey('album_id', 'albums', 'id', [
                'delete' => 'CASCADE',
                'update' => 'CASCADE',
                'constraint' => 'fk_albums_shootings_album',
            ])
            ->addForeignKey('shooting_id', 'shootings', 'id', [
                'delete' => 'CASCADE',
                'update' => 'CASCADE',
                'constraint' => 'fk_albums_shootings_shooting',
            ])
            ->create();

        $this->execute(
            'INSERT INTO albums_shootings (album_id, shooting_id) '
            . 'SELECT album_id, id FROM shootings WHERE album_id IS NOT NULL',
        );

        // En deux temps : la clé étrangère doit être partie avant sa colonne.
        $this->table('shootings')->dropForeignKey('album_id')->update();
        $this->table('shootings')->removeColumn('album_id')->update();
    }

    /**
     * Une séance ne retrouve qu'un album, le premier : la colonne n'en porte
     * pas davantage.
     *
     * @return void
     */
    public function down(): void
    {
        $this->table('shootings')
            ->addColumn('album_id', 'integer', ['null' => true, 'default' => null, 'after' => 'photo_id'])
            ->addForeignKey('album_id', 'albums', 'id', [
                'delete' => 'SET_NULL',
                'update' => 'CASCADE',
                'constraint' => 'fk_shootings_album',
            ])
            ->update();

        $this->execute(
            'UPDATE shootings SET album_id = '
            . '(SELECT MIN(l.album_id) FROM albums_shootings l WHERE l.shooting_id = shootings.id)',
        );

        $this->table('albums_shootings')->drop()->save();
    }
}
