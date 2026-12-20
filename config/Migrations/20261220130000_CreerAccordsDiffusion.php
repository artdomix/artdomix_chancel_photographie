<?php
declare(strict_types=1);

use Migrations\BaseMigration;

/**
 * Accords de diffusion : l'autorisation signée pour une séance, et le choix du
 * modèle photo par photo.
 *
 * Une galerie se relie aussi à sa séance : c'est par elle que le modèle voit
 * ses photos avant qu'elles ne paraissent, donc par elle qu'il peut se
 * prononcer à temps.
 */
class CreerAccordsDiffusion extends BaseMigration
{
    /**
     * @return void
     */
    public function change(): void
    {
        $this->table('galeries')
            ->addColumn('shooting_id', 'integer', ['null' => true, 'default' => null, 'after' => 'client_id'])
            ->addForeignKey('shooting_id', 'shootings', 'id', [
                'delete' => 'SET_NULL',
                'update' => 'CASCADE',
                'constraint' => 'fk_galeries_shooting',
            ])
            ->update();

        // Une signature est une preuve : supprimer la séance, la fiche ou le
        // compte la détache sans l'effacer. Le texte garde les noms.
        $this->table('autorisations', [
            'collation' => 'utf8mb4_unicode_ci',
            'comment' => 'Autorisations de diffusion signées, jamais modifiées',
        ])
            ->addColumn('shooting_id', 'integer', ['null' => true, 'default' => null])
            ->addColumn('modele_id', 'integer', ['null' => true, 'default' => null])
            ->addColumn('user_id', 'integer', ['null' => true, 'default' => null])
            ->addColumn('signataire', 'string', ['limit' => 200, 'null' => false])
            ->addColumn('nom_affiche', 'string', [
                'limit' => 150, 'null' => true, 'default' => null, 'comment' => 'Vide : ne pas être nommé',
            ])
            ->addColumn('usages', 'string', [
                'limit' => 190, 'null' => false, 'comment' => 'Valeurs de UsageDiffusion, séparées par des virgules',
            ])
            ->addColumn('duree_annees', 'integer', ['null' => false])
            ->addColumn('expire_le', 'date', ['null' => false])
            ->addColumn('texte', 'text', ['null' => false, 'comment' => 'Texte tel que signé'])
            ->addColumn('ip', 'string', ['limit' => 45, 'null' => true, 'default' => null])
            ->addColumn('signee_le', 'datetime', ['null' => false])
            ->addColumn('retiree_le', 'datetime', ['null' => true, 'default' => null])
            ->addTimestamps('created', 'modified')
            ->addIndex(['shooting_id', 'modele_id'], ['name' => 'idx_autorisations_seance'])
            ->addForeignKey('shooting_id', 'shootings', 'id', [
                'delete' => 'SET_NULL', 'update' => 'CASCADE', 'constraint' => 'fk_autorisations_shooting',
            ])
            ->addForeignKey('modele_id', 'modeles', 'id', [
                'delete' => 'SET_NULL', 'update' => 'CASCADE', 'constraint' => 'fk_autorisations_modele',
            ])
            ->addForeignKey('user_id', 'users', 'id', [
                'delete' => 'SET_NULL', 'update' => 'CASCADE', 'constraint' => 'fk_autorisations_user',
            ])
            ->create();

        // Par modèle et non par séance : une même photo peut servir à deux
        // séances, le choix de la personne reste unique.
        $this->table('photos_accords', [
            'collation' => 'utf8mb4_unicode_ci',
            'comment' => 'Choix du modèle pour chaque photo',
        ])
            ->addColumn('photo_id', 'integer', ['null' => false])
            ->addColumn('modele_id', 'integer', ['null' => false])
            ->addColumn('accord', 'enum', ['values' => ['accepte', 'refuse'], 'null' => false])
            ->addTimestamps('created', 'modified')
            ->addIndex(['modele_id', 'photo_id'], ['unique' => true, 'name' => 'idx_photos_accords_unique'])
            ->addForeignKey('photo_id', 'photos', 'id', [
                'delete' => 'CASCADE', 'update' => 'CASCADE', 'constraint' => 'fk_photos_accords_photo',
            ])
            ->addForeignKey('modele_id', 'modeles', 'id', [
                'delete' => 'CASCADE', 'update' => 'CASCADE', 'constraint' => 'fk_photos_accords_modele',
            ])
            ->create();
    }
}
