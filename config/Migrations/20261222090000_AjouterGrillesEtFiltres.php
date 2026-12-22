<?php
declare(strict_types=1);

use Migrations\BaseMigration;

/**
 * Cinq grilles de plus, reprises des grilles de portfolio d'Ohio, et des
 * filtres sur la grille d'un album.
 *
 * Les filtres se choisissent album par album : sur une rubrique comme
 * « Voyage », ils ajoutent sous les séries une grille de toutes leurs photos,
 * ce qui change la page ; ce n'est pas à imposer partout.
 */
class AjouterGrillesEtFiltres extends BaseMigration
{
    /**
     * @return void
     */
    public function up(): void
    {
        $this->table('albums')
            ->changeColumn('presentation', 'enum', [
                'values' => [
                    'maconnerie', 'grille', 'metro', 'justifiee',
                    'legendes', 'titre-survol', 'decalee', 'liste-survol', 'carrousel',
                    'defilement', 'diaporama', 'ecran-partage',
                ],
                'default' => 'maconnerie',
                'null' => false,
                'comment' => 'Mise en page des photos',
            ])
            ->addColumn('filtres', 'boolean', [
                'default' => false,
                'null' => false,
                'after' => 'apparition',
                'comment' => 'Filtres par série et par tag au-dessus de la grille',
            ])
            ->update();
    }

    /**
     * @return void
     */
    public function down(): void
    {
        $nouvelles = "'legendes', 'titre-survol', 'decalee', 'liste-survol', 'carrousel'";
        $this->execute("UPDATE albums SET presentation = 'maconnerie' WHERE presentation IN ($nouvelles)");

        $this->table('albums')
            ->removeColumn('filtres')
            ->changeColumn('presentation', 'enum', [
                'values' => ['maconnerie', 'grille', 'metro', 'justifiee', 'defilement', 'diaporama', 'ecran-partage'],
                'default' => 'maconnerie',
                'null' => false,
                'comment' => 'Mise en page des photos',
            ])
            ->update();
    }
}
