<?php
declare(strict_types=1);

use Migrations\BaseMigration;

/**
 * Vidéos hébergées sur le site lui-même, à côté de YouTube et Vimeo : un
 * fichier MP4 déposé dans `webroot/media/videos/`, lu par le lecteur du
 * navigateur. `video_ref` porte alors le nom du fichier.
 */
class AjouterPlateformeFichier extends BaseMigration
{
    /**
     * @return void
     */
    public function up(): void
    {
        $this->table('videos')
            ->changeColumn('plateforme', 'enum', [
                'values' => ['youtube', 'vimeo', 'fichier'],
                'default' => 'youtube',
                'null' => false,
            ])
            ->update();
    }

    /**
     * Une vidéo hébergée n'a pas d'équivalent sur YouTube ou Vimeo : elle est
     * retirée du site avant que la colonne ne rétrécisse, plutôt que de
     * pointer vers une vidéo qui n'existe pas.
     *
     * @return void
     */
    public function down(): void
    {
        $this->getQueryBuilder('update')
            ->update('videos')
            ->set(['plateforme' => 'youtube', 'actif' => false, 'principale' => false])
            ->where(['plateforme' => 'fichier'])
            ->execute();

        $this->table('videos')
            ->changeColumn('plateforme', 'enum', [
                'values' => ['youtube', 'vimeo'],
                'default' => 'youtube',
                'null' => false,
            ])
            ->update();
    }
}
