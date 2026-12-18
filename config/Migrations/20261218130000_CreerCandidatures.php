<?php
declare(strict_types=1);

use Migrations\BaseMigration;

/**
 * Candidatures « Poser pour moi ».
 *
 * Les photos des candidats vivent dans leur propre table et non dans `photos` :
 * elles ne doivent apparaître ni dans la photothèque, ni au portfolio, et leurs
 * fichiers restent hors de `webroot/`.
 */
class CreerCandidatures extends BaseMigration
{
    /**
     * @return void
     */
    public function change(): void
    {
        $this->table('candidatures', [
            'collation' => 'utf8mb4_unicode_ci',
            'comment' => 'Candidatures de modèles',
        ])
            ->addColumn('prenom', 'string', ['limit' => 100, 'null' => false])
            ->addColumn('nom', 'string', ['limit' => 100, 'null' => false])
            ->addColumn('email', 'string', ['limit' => 190, 'null' => false])
            ->addColumn('telephone', 'string', ['limit' => 30, 'null' => true, 'default' => null])
            ->addColumn('ville', 'string', ['limit' => 100, 'null' => true, 'default' => null])
            ->addColumn('instagram', 'string', ['limit' => 100, 'null' => true, 'default' => null])
            ->addColumn('types_seance', 'string', [
                'limit' => 190, 'null' => false, 'comment' => 'Valeurs de TypeSeance, séparées par des virgules',
            ])
            ->addColumn('experience', 'enum', [
                'values' => ['debutant', 'quelques-seances', 'confirme'], 'null' => false, 'default' => 'debutant',
            ])
            ->addColumn('disponibilites', 'string', ['limit' => 255, 'null' => true, 'default' => null])
            ->addColumn('message', 'text', ['null' => true, 'default' => null])
            ->addColumn('majeur', 'boolean', ['null' => false, 'default' => false])
            ->addColumn('statut', 'enum', [
                'values' => ['nouvelle', 'acceptee', 'refusee'], 'null' => false, 'default' => 'nouvelle',
            ])
            ->addColumn('user_id', 'integer', ['null' => true, 'default' => null])
            ->addColumn('ip', 'string', ['limit' => 45, 'null' => true, 'default' => null])
            ->addTimestamps('created', 'modified')
            ->addIndex(['statut', 'created'], ['name' => 'idx_candidatures_statut'])
            ->addForeignKey('user_id', 'users', 'id', [
                'delete' => 'SET_NULL',
                'update' => 'CASCADE',
                'constraint' => 'fk_candidatures_user',
            ])
            ->create();

        $this->table('candidature_photos', [
            'collation' => 'utf8mb4_unicode_ci',
            'comment' => 'Photos jointes à une candidature, hors webroot',
        ])
            ->addColumn('candidature_id', 'integer', ['null' => false])
            ->addColumn('fichier', 'string', ['limit' => 64, 'null' => false])
            ->addTimestamps('created', 'modified')
            ->addForeignKey('candidature_id', 'candidatures', 'id', [
                'delete' => 'CASCADE',
                'update' => 'CASCADE',
                'constraint' => 'fk_candidature_photos_candidature',
            ])
            ->create();
    }
}
