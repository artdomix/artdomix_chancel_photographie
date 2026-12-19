<?php
declare(strict_types=1);

use Migrations\BaseMigration;

/**
 * Posts Instagram, Facebook et TikTok associés à un moodboard par leur lien.
 *
 * À part de `moodboard_videos` : un post n'est pas un lecteur vidéo, il ne peut
 * pas ouvrir le moodboard en grand, et ne se charge qu'à la demande.
 */
class CreerPostsMoodboards extends BaseMigration
{
    /**
     * @return void
     */
    public function change(): void
    {
        $this->table('moodboard_posts', [
            'collation' => 'utf8mb4_unicode_ci',
            'comment' => 'Posts de réseaux sociaux associés à un moodboard',
        ])
            ->addColumn('moodboard_id', 'integer', ['null' => false])
            ->addColumn('reseau', 'enum', ['values' => ['instagram', 'facebook', 'tiktok'], 'null' => false])
            ->addColumn('adresse', 'string', [
                'limit' => 255,
                'null' => false,
                'comment' => 'Adresse recomposée, jamais le lien collé',
            ])
            ->addColumn('ordre', 'integer', ['null' => false, 'default' => 0])
            ->addTimestamps('created', 'modified')
            ->addIndex(['moodboard_id', 'ordre'], ['name' => 'idx_moodboard_posts_ordre'])
            ->addForeignKey('moodboard_id', 'moodboards', 'id', [
                'delete' => 'CASCADE',
                'update' => 'CASCADE',
                'constraint' => 'fk_moodboard_posts_moodboard',
            ])
            ->create();
    }
}
