<?php
declare(strict_types=1);

use Migrations\BaseMigration;

/**
 * Photos qu'un membre met en favori dans un moodboard.
 *
 * Distincte de `galerie_favoris` : un favori de galerie est une sélection de
 * livraison, soumise à quota et lue par le photographe ; un favori de moodboard
 * ne sert qu'à son auteur, pour faire remonter ses photos préférées en tête.
 *
 * `user_id` obligatoire : seul un membre connecté met en favori, le lien de
 * partage n'a pas cette fonction. CASCADE partout : un favori n'a pas de sens
 * sans son moodboard, sa photo ou son compte.
 */
class CreerFavorisMoodboards extends BaseMigration
{
    /**
     * @return void
     */
    public function change(): void
    {
        $this->table('moodboard_favoris', [
            'collation' => 'utf8mb4_unicode_ci',
            'comment' => 'Photos mises en favori par un membre dans un moodboard',
        ])
            ->addColumn('moodboard_id', 'integer', ['null' => false])
            ->addColumn('photo_id', 'integer', ['null' => false])
            ->addColumn('user_id', 'integer', ['null' => false])
            ->addTimestamps('created', 'modified')
            ->addIndex(['moodboard_id', 'user_id', 'photo_id'], [
                'unique' => true,
                'name' => 'idx_moodboard_favoris_unique',
            ])
            ->addForeignKey('moodboard_id', 'moodboards', 'id', [
                'delete' => 'CASCADE',
                'update' => 'CASCADE',
                'constraint' => 'fk_moodboard_favoris_moodboard',
            ])
            ->addForeignKey('photo_id', 'photos', 'id', [
                'delete' => 'CASCADE',
                'update' => 'CASCADE',
                'constraint' => 'fk_moodboard_favoris_photo',
            ])
            ->addForeignKey('user_id', 'users', 'id', [
                'delete' => 'CASCADE',
                'update' => 'CASCADE',
                'constraint' => 'fk_moodboard_favoris_user',
            ])
            ->create();
    }
}
