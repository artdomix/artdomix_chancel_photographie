<?php
declare(strict_types=1);

use Migrations\BaseMigration;

/**
 * Catégories de moodboards, et origine des photos importées.
 *
 * Les moodboards reprennent le portfolio d'Inspiration, classé en catégories
 * (Studio, Portrait, Nu…). Ces catégories rangent des planches de référence,
 * pas des photos du portfolio : elles ont leur table plutôt que d'emprunter
 * l'arbre d'albums ou les tags, qui décrivent le travail publié.
 *
 * `photos.origine` garde l'adresse d'où vient une photo importée : c'est ce
 * qui rend l'import rejouable sans retélécharger ni dédoubler une image qui
 * paraît dans plusieurs séries.
 */
class CreerCategoriesMoodboards extends BaseMigration
{
    /**
     * @return void
     */
    public function change(): void
    {
        $this->table('categories_moodboards', [
            'collation' => 'utf8mb4_unicode_ci',
            'comment' => 'Catégories servant à ranger les moodboards',
        ])
            ->addColumn('nom', 'string', ['limit' => 100, 'null' => false])
            ->addColumn('slug', 'string', ['limit' => 120, 'null' => false])
            ->addColumn('description', 'text', ['null' => true])
            ->addTimestamps('created', 'modified')
            ->addIndex(['slug'], ['unique' => true, 'name' => 'idx_categories_moodboards_slug'])
            ->create();

        $this->table('moodboards_categories', [
            'id' => false,
            'primary_key' => ['moodboard_id', 'categorie_id'],
            'collation' => 'utf8mb4_unicode_ci',
            'comment' => 'Catégories de chaque moodboard',
        ])
            ->addColumn('moodboard_id', 'integer', ['null' => false])
            ->addColumn('categorie_id', 'integer', ['null' => false])
            ->addIndex(['categorie_id'], ['name' => 'idx_moodboards_categories_categorie'])
            ->addForeignKey('moodboard_id', 'moodboards', 'id', [
                'delete' => 'CASCADE',
                'update' => 'CASCADE',
                'constraint' => 'fk_moodboards_categories_moodboard',
            ])
            ->addForeignKey('categorie_id', 'categories_moodboards', 'id', [
                'delete' => 'CASCADE',
                'update' => 'CASCADE',
                'constraint' => 'fk_moodboards_categories_categorie',
            ])
            ->create();

        $this->table('photos')
            ->addColumn('origine', 'string', ['limit' => 255, 'null' => true, 'default' => null])
            ->addIndex(['origine'], ['name' => 'idx_photos_origine'])
            ->update();
    }
}
