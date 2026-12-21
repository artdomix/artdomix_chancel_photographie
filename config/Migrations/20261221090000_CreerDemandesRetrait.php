<?php
declare(strict_types=1);

use Migrations\BaseMigration;

/**
 * Demandes de retrait : un modèle signale une photo à retirer d'un endroit
 * précis — album, article ou publication Instagram.
 *
 * Distinctes du refus d'une photo : on peut vouloir la retirer d'Instagram
 * sans l'interdire sur le site, et un refus ne dit pas où elle est restée.
 */
class CreerDemandesRetrait extends BaseMigration
{
    /**
     * @return void
     */
    public function change(): void
    {
        $this->table('demandes_retrait', [
            'collation' => 'utf8mb4_unicode_ci',
            'comment' => 'Photos dont un modèle demande le retrait',
        ])
            ->addColumn('photo_id', 'integer', ['null' => false])
            ->addColumn('modele_id', 'integer', ['null' => false])
            ->addColumn('user_id', 'integer', ['null' => true, 'default' => null])
            ->addColumn('lieu', 'enum', ['values' => ['album', 'article', 'instagram'], 'null' => false])
            // Sans clé étrangère : l'identifiant renvoie à une table ou une
            // autre selon le lieu. Le nom est recopié pour survivre au lieu.
            ->addColumn('lieu_id', 'integer', ['null' => false])
            ->addColumn('lieu_nom', 'string', ['limit' => 190, 'null' => false])
            ->addColumn('motif', 'text', ['null' => true, 'default' => null])
            ->addColumn('statut', 'enum', [
                'values' => ['en_attente', 'traitee', 'refusee'], 'null' => false, 'default' => 'en_attente',
            ])
            ->addColumn('reponse', 'text', ['null' => true, 'default' => null])
            ->addColumn('traitee_le', 'datetime', ['null' => true, 'default' => null])
            ->addTimestamps('created', 'modified')
            ->addIndex(['statut', 'created'], ['name' => 'idx_demandes_retrait_statut'])
            ->addIndex(['modele_id', 'photo_id'], ['name' => 'idx_demandes_retrait_modele'])
            ->addForeignKey('photo_id', 'photos', 'id', [
                'delete' => 'CASCADE', 'update' => 'CASCADE', 'constraint' => 'fk_demandes_retrait_photo',
            ])
            ->addForeignKey('modele_id', 'modeles', 'id', [
                'delete' => 'CASCADE', 'update' => 'CASCADE', 'constraint' => 'fk_demandes_retrait_modele',
            ])
            ->addForeignKey('user_id', 'users', 'id', [
                'delete' => 'SET_NULL', 'update' => 'CASCADE', 'constraint' => 'fk_demandes_retrait_user',
            ])
            ->create();
    }
}
