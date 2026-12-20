<?php
declare(strict_types=1);

use Migrations\BaseMigration;

/**
 * Rendu des photos en deux temps : des épreuves à choisir, puis les photos
 * finales. Une galerie existante garde l'étape « libre », qui ne change rien.
 */
class SuivreRenduGaleries extends BaseMigration
{
    /**
     * @return void
     */
    public function change(): void
    {
        $this->table('galeries')
            ->addColumn('etape', 'enum', [
                'values' => ['libre', 'epreuves', 'finales'], 'null' => false, 'default' => 'libre',
                'after' => 'shooting_id',
            ])
            ->addColumn('epreuves_id', 'integer', [
                'null' => true, 'default' => null, 'after' => 'etape',
                'comment' => 'Galerie d\'épreuves dont celle-ci livre les photos finales',
            ])
            ->addColumn('selection_validee_le', 'datetime', [
                'null' => true, 'default' => null, 'after' => 'quota_favoris',
            ])
            ->addColumn('telechargement_hd', 'boolean', [
                'null' => false, 'default' => false, 'after' => 'telechargement_actif',
            ])
            ->addColumn('rappel_expiration', 'datetime', [
                'null' => true, 'default' => null, 'after' => 'expires_at',
                'comment' => 'Échéance déjà annoncée au client',
            ])
            ->addForeignKey('epreuves_id', 'galeries', 'id', [
                'delete' => 'SET_NULL',
                'update' => 'CASCADE',
                'constraint' => 'fk_galeries_epreuves',
            ])
            ->update();
    }
}
