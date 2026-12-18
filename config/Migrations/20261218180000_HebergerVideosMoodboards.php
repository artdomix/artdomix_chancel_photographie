<?php
declare(strict_types=1);

use Migrations\BaseMigration;

/**
 * Vidéos hébergées par le site dans les moodboards, en plus de YouTube et Vimeo.
 *
 * L'identifiant est alors un nom de fichier de `webroot/media/videos/`, comme
 * pour la table `videos` : il lui faut plus de place qu'un identifiant YouTube.
 */
class HebergerVideosMoodboards extends BaseMigration
{
    /**
     * @return void
     */
    public function up(): void
    {
        $this->table('moodboard_videos')
            ->changeColumn('plateforme', 'enum', ['values' => ['youtube', 'vimeo', 'fichier'], 'null' => false])
            ->changeColumn('video_ref', 'string', ['limit' => 190, 'null' => false])
            ->update();
    }

    /**
     * @return void
     */
    public function down(): void
    {
        // Ces lignes ne tiennent pas dans l'ancien schéma.
        $this->execute("DELETE FROM moodboard_videos WHERE plateforme = 'fichier'");

        $this->table('moodboard_videos')
            ->changeColumn('plateforme', 'enum', ['values' => ['youtube', 'vimeo'], 'null' => false])
            ->changeColumn('video_ref', 'string', ['limit' => 32, 'null' => false])
            ->update();
    }
}
