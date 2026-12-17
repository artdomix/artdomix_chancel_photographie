<?php
declare(strict_types=1);

use Migrations\BaseMigration;

/**
 * Vidéo principale de l'accueil, choisie depuis l'administration des vidéos.
 *
 * Une seule vidéo la porte à la fois : `VideosTable` retire la marque des
 * autres quand on la pose sur une nouvelle. Sans vidéo marquée, l'accueil
 * montre la plus récente.
 */
class AjouterVideoPrincipale extends BaseMigration
{
    /**
     * @return void
     */
    public function change(): void
    {
        $this->table('videos')
            ->addColumn('principale', 'boolean', [
                'default' => false,
                'null' => false,
                'after' => 'actif',
                'comment' => 'Vidéo mise en avant sur l\'accueil',
            ])
            ->update();
    }
}
