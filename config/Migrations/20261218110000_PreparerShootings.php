<?php
declare(strict_types=1);

use Migrations\BaseMigration;

/**
 * Fiche de préparation d'une séance : ce que le modèle doit savoir avant de venir.
 *
 * Ces colonnes sont distinctes de `description` et de `lieu`, affichés sur le
 * site : l'adresse exacte et l'heure d'un rendez-vous n'y ont pas leur place.
 */
class PreparerShootings extends BaseMigration
{
    /**
     * @return void
     */
    public function change(): void
    {
        $this->table('shootings')
            ->addColumn('heure_rdv', 'time', ['null' => true, 'default' => null, 'after' => 'date_shooting'])
            ->addColumn('adresse_rdv', 'string', [
                'limit' => 255, 'null' => true, 'default' => null, 'after' => 'lieu',
            ])
            ->addColumn('tenue', 'text', ['null' => true, 'default' => null])
            ->addColumn('maquillage', 'text', ['null' => true, 'default' => null])
            ->addColumn('consignes', 'text', ['null' => true, 'default' => null])
            ->addColumn('moodboard_id', 'integer', ['null' => true, 'default' => null])
            ->addIndex(['moodboard_id'], ['name' => 'idx_shootings_moodboard'])
            ->addForeignKey('moodboard_id', 'moodboards', 'id', [
                'delete' => 'SET_NULL',
                'update' => 'CASCADE',
                'constraint' => 'fk_shootings_moodboard',
            ])
            ->update();

        $this->table('shooting_taches', [
            'collation' => 'utf8mb4_unicode_ci',
            'comment' => 'Liste à cocher par le modèle avant une séance',
        ])
            ->addColumn('shooting_id', 'integer', ['null' => false])
            ->addColumn('libelle', 'string', ['limit' => 190, 'null' => false])
            ->addColumn('faite', 'boolean', ['null' => false, 'default' => false])
            ->addColumn('ordre', 'integer', ['null' => false, 'default' => 0])
            ->addTimestamps('created', 'modified')
            ->addIndex(['shooting_id', 'ordre'], ['name' => 'idx_shooting_taches_ordre'])
            ->addForeignKey('shooting_id', 'shootings', 'id', [
                'delete' => 'CASCADE',
                'update' => 'CASCADE',
                'constraint' => 'fk_shooting_taches_shooting',
            ])
            ->create();
    }
}
