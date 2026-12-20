<?php
declare(strict_types=1);

use Migrations\BaseMigration;

/**
 * Présentation des sous-albums sur la page de leur album parent.
 *
 * La valeur par défaut reproduit la page telle qu'elle était avant.
 */
class AjouterPresentationSeries extends BaseMigration
{
    /**
     * @return void
     */
    public function change(): void
    {
        $this->table('albums')
            ->addColumn('presentation_series', 'enum', [
                'values' => ['cartes', 'grille', 'superposee', 'liste', 'alternee', 'carrousel', 'plein-ecran'],
                'default' => 'cartes',
                'null' => false,
                'after' => 'presentation',
                'comment' => 'Présentation des sous-albums',
            ])
            ->update();
    }
}
