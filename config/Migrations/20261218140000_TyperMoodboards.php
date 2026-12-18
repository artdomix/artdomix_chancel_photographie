<?php
declare(strict_types=1);

use Migrations\BaseMigration;

/**
 * Trois types de moodboard, et des membres assignés.
 *
 * Les moodboards déjà en base sont des planches d'inspiration. Les nouveaux
 * servent d'abord à préparer une séance : c'est la valeur par défaut.
 *
 * `moodboards_membres` s'ajoute au destinataire unique, qui reste la personne à
 * qui le photographe adresse le moodboard.
 */
class TyperMoodboards extends BaseMigration
{
    /**
     * @return void
     */
    public function up(): void
    {
        $this->table('moodboards')
            ->addColumn('type', 'enum', [
                'values' => ['inspiration', 'preparation', 'coup-de-coeur'],
                'null' => false,
                'default' => 'preparation',
                'after' => 'description',
            ])
            ->addIndex(['type'], ['name' => 'idx_moodboards_type'])
            ->update();

        // `modified = modified` : le classement n'est pas une modification.
        $this->execute("UPDATE moodboards SET type = 'inspiration', modified = modified");

        $this->table('moodboards_membres', [
            'id' => false,
            'primary_key' => ['moodboard_id', 'user_id'],
            'collation' => 'utf8mb4_unicode_ci',
            'comment' => 'Membres assignés à un moodboard',
        ])
            ->addColumn('moodboard_id', 'integer', ['null' => false])
            ->addColumn('user_id', 'integer', ['null' => false])
            ->addIndex(['user_id'], ['name' => 'idx_moodboards_membres_user'])
            ->addForeignKey('moodboard_id', 'moodboards', 'id', [
                'delete' => 'CASCADE',
                'update' => 'CASCADE',
                'constraint' => 'fk_moodboards_membres_moodboard',
            ])
            ->addForeignKey('user_id', 'users', 'id', [
                'delete' => 'CASCADE',
                'update' => 'CASCADE',
                'constraint' => 'fk_moodboards_membres_user',
            ])
            ->create();
    }

    /**
     * @return void
     */
    public function down(): void
    {
        $this->table('moodboards_membres')->drop()->save();
        $this->table('moodboards')
            ->removeIndexByName('idx_moodboards_type')
            ->removeColumn('type')
            ->update();
    }
}
