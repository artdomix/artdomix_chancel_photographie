<?php
declare(strict_types=1);

use Migrations\BaseMigration;

/**
 * Planification d'une séance : dates proposées au modèle, sa réponse, et les
 * rappels déjà envoyés.
 */
class PlanifierSeances extends BaseMigration
{
    /**
     * @return void
     */
    public function change(): void
    {
        $this->table('shootings')
            ->addColumn('confirmee_le', 'datetime', ['null' => true, 'default' => null, 'after' => 'heure_rdv'])
            ->addColumn('dates_declinees_le', 'datetime', [
                'null' => true, 'default' => null, 'after' => 'confirmee_le',
            ])
            ->addColumn('reponse_modele', 'string', [
                'limit' => 500, 'null' => true, 'default' => null, 'after' => 'dates_declinees_le',
            ])
            // La date rappelée, et non un oui/non : une séance reportée doit
            // être rappelée de nouveau.
            ->addColumn('rappel_j7', 'date', ['null' => true, 'default' => null, 'after' => 'reponse_modele'])
            ->addColumn('rappel_j1', 'date', ['null' => true, 'default' => null, 'after' => 'rappel_j7'])
            ->update();

        $this->table('shooting_dates', [
            'collation' => 'utf8mb4_unicode_ci',
            'comment' => 'Dates proposées au modèle, effacées une fois qu\'il a répondu',
        ])
            ->addColumn('shooting_id', 'integer', ['null' => false])
            ->addColumn('debut', 'datetime', ['null' => false, 'comment' => 'Heure locale de la séance'])
            ->addTimestamps('created', 'modified')
            ->addIndex(['shooting_id', 'debut'], ['unique' => true, 'name' => 'idx_shooting_dates_unique'])
            ->addForeignKey('shooting_id', 'shootings', 'id', [
                'delete' => 'CASCADE', 'update' => 'CASCADE', 'constraint' => 'fk_shooting_dates_shooting',
            ])
            ->create();

        $this->table('candidatures')
            ->addColumn('shooting_id', 'integer', ['null' => true, 'default' => null, 'after' => 'user_id'])
            ->addForeignKey('shooting_id', 'shootings', 'id', [
                'delete' => 'SET_NULL', 'update' => 'CASCADE', 'constraint' => 'fk_candidatures_shooting',
            ])
            ->update();
    }
}
