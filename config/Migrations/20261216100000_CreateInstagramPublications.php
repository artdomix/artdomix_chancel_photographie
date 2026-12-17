<?php
declare(strict_types=1);

use Migrations\BaseMigration;

/**
 * Publications Instagram : brouillons, planifications et historique.
 *
 * Une publication est une image seule ou un carrousel (dix photos au plus,
 * limite fixée par Instagram). Elle passe par cinq états :
 *  - `brouillon`  : en préparation, rien n'est programmé ;
 *  - `planifiee`  : à publier à `planifiee_le` par la tâche planifiée ;
 *  - `en_cours`   : réservée par un processus de publication — l'état sert de
 *                   verrou, pour qu'une tâche et un clic simultanés ne publient
 *                   pas deux fois la même chose ;
 *  - `publiee`    : en ligne, `media_id` et `permalien` renseignés ;
 *  - `echec`      : refusée par Instagram ou interrompue, `erreur` dit pourquoi.
 */
class CreateInstagramPublications extends BaseMigration
{
    /**
     * @return void
     */
    public function change(): void
    {
        $publications = $this->table('instagram_publications', [
            'collation' => 'utf8mb4_unicode_ci',
            'comment' => 'Publications Instagram préparées depuis le back-office',
        ]);

        $publications
            // Instagram limite la légende à 2 200 caractères : `text` suffit.
            ->addColumn('legende', 'text', ['null' => true])
            ->addColumn('statut', 'enum', [
                'values' => ['brouillon', 'planifiee', 'en_cours', 'publiee', 'echec'],
                'default' => 'brouillon',
                'null' => false,
            ])
            // Instagram n'accepte que des formats compris entre 4:5 et 1,91:1.
            // `marges` garde toute la photo en ajoutant des bandes, `recadrage`
            // remplit le cadre en coupant ce qui dépasse.
            ->addColumn('cadrage', 'enum', [
                'values' => ['marges', 'recadrage'],
                'default' => 'marges',
                'null' => false,
            ])
            // Stockée en UTC comme toutes les dates de la base ; le formulaire
            // la saisit et l'affiche dans le fuseau du photographe.
            ->addColumn('planifiee_le', 'datetime', ['null' => true])
            ->addColumn('publiee_le', 'datetime', ['null' => true])
            // Identifiants renvoyés par Instagram : le conteneur pendant la
            // préparation, le média une fois en ligne.
            ->addColumn('conteneur_id', 'string', ['limit' => 64, 'null' => true])
            ->addColumn('media_id', 'string', ['limit' => 64, 'null' => true])
            ->addColumn('permalien', 'string', ['limit' => 255, 'null' => true])
            ->addColumn('tentatives', 'integer', ['default' => 0, 'null' => false])
            ->addColumn('erreur', 'text', ['null' => true])
            ->addColumn('user_id', 'integer', ['null' => true])
            ->addTimestamps('created', 'modified')
            // Index de la tâche planifiée : « les publications dues ».
            ->addIndex(['statut', 'planifiee_le'], ['name' => 'idx_instagram_publications_echeance'])
            ->addForeignKey('user_id', 'users', 'id', [
                'delete' => 'SET_NULL',
                'update' => 'CASCADE',
                'constraint' => 'fk_instagram_publications_user',
            ])
            ->create();

        $liaison = $this->table('instagram_publications_photos', [
            'collation' => 'utf8mb4_unicode_ci',
            'comment' => 'Photos d\'une publication Instagram, dans l\'ordre du carrousel',
        ]);

        $liaison
            ->addColumn('instagram_publication_id', 'integer', ['null' => false])
            ->addColumn('photo_id', 'integer', ['null' => false])
            ->addColumn('ordre', 'integer', ['default' => 0, 'null' => false])
            ->addIndex(['instagram_publication_id', 'photo_id'], [
                'unique' => true,
                'name' => 'idx_instagram_photos_unique',
            ])
            ->addIndex(['instagram_publication_id', 'ordre'], ['name' => 'idx_instagram_photos_ordre'])
            ->addForeignKey('instagram_publication_id', 'instagram_publications', 'id', [
                'delete' => 'CASCADE',
                'update' => 'CASCADE',
                'constraint' => 'fk_instagram_photos_publication',
            ])
            ->addForeignKey('photo_id', 'photos', 'id', [
                'delete' => 'CASCADE',
                'update' => 'CASCADE',
                'constraint' => 'fk_instagram_photos_photo',
            ])
            ->create();
    }
}
