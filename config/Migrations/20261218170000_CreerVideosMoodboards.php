<?php
declare(strict_types=1);

use Migrations\BaseMigration;

/**
 * Vidéos associées à un moodboard par leur lien.
 *
 * Distincte de `videos`, qui porte les films publiés par le photographe, avec
 * leur fiche et leur place sur l'accueil. Ici, ce sont des références — souvent
 * les vidéos d'autres auteurs — qui ne doivent apparaître nulle part ailleurs.
 *
 * Seuls la plateforme et l'identifiant sont gardés, comme pour `videos` : le
 * lien collé n'atteint jamais la page, c'est l'application qui recompose
 * l'adresse du lecteur.
 */
class CreerVideosMoodboards extends BaseMigration
{
    /**
     * @return void
     */
    public function change(): void
    {
        $this->table('moodboard_videos', [
            'collation' => 'utf8mb4_unicode_ci',
            'comment' => 'Vidéos YouTube et Vimeo associées à un moodboard',
        ])
            ->addColumn('moodboard_id', 'integer', ['null' => false])
            ->addColumn('plateforme', 'enum', ['values' => ['youtube', 'vimeo'], 'null' => false])
            ->addColumn('video_ref', 'string', ['limit' => 32, 'null' => false])
            ->addColumn('cle', 'string', [
                'limit' => 32,
                'null' => true,
                'default' => null,
                'comment' => 'Clé des vidéos Vimeo non répertoriées',
            ])
            ->addColumn('ordre', 'integer', [
                'null' => false,
                'default' => 0,
                'comment' => 'La première est mise en valeur',
            ])
            ->addTimestamps('created', 'modified')
            ->addIndex(['moodboard_id', 'ordre'], ['name' => 'idx_moodboard_videos_ordre'])
            ->addForeignKey('moodboard_id', 'moodboards', 'id', [
                'delete' => 'CASCADE',
                'update' => 'CASCADE',
                'constraint' => 'fk_moodboard_videos_moodboard',
            ])
            ->create();
    }
}
