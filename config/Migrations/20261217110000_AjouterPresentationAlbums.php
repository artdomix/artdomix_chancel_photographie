<?php
declare(strict_types=1);

use Migrations\BaseMigration;

/**
 * Présentation d'un album, choisie dans l'admin : ouverture de la page, mise
 * en page des photos et, pour les grilles, colonnes, survol et apparition.
 *
 * Les valeurs par défaut reproduisent la page telle qu'elle était avant : les
 * albums existants ne changent pas d'aspect tant qu'on ne les règle pas.
 */
class AjouterPresentationAlbums extends BaseMigration
{
    /**
     * @return void
     */
    public function change(): void
    {
        $this->table('albums')
            ->addColumn('entete', 'enum', [
                'values' => ['couverture', 'plein-ecran', 'partage', 'sobre'],
                'default' => 'couverture',
                'null' => false,
                'after' => 'description',
                'comment' => 'Ouverture de la page de l\'album',
            ])
            ->addColumn('presentation', 'enum', [
                'values' => [
                    'maconnerie',
                    'grille',
                    'metro',
                    'justifiee',
                    'defilement',
                    'diaporama',
                    'ecran-partage',
                ],
                'default' => 'maconnerie',
                'null' => false,
                'after' => 'entete',
                'comment' => 'Mise en page des photos',
            ])
            // Nombre de colonnes sur grand écran ; le mobile en garde deux.
            ->addColumn('colonnes', 'tinyinteger', [
                'default' => 4,
                'null' => false,
                'signed' => false,
                'after' => 'presentation',
            ])
            ->addColumn('survol', 'enum', [
                'values' => ['zoom', 'voile', 'noir-et-blanc', 'relief', 'aucun'],
                'default' => 'zoom',
                'null' => false,
                'after' => 'colonnes',
                'comment' => 'Effet au survol des photos d\'une grille',
            ])
            ->addColumn('apparition', 'enum', [
                'values' => ['fondu-haut', 'fondu-gauche', 'fondu-droite', 'glissement', 'bascule', 'zoom', 'aucune'],
                'default' => 'fondu-haut',
                'null' => false,
                'after' => 'survol',
                'comment' => 'Animation d\'apparition des photos d\'une grille',
            ])
            ->update();
    }
}
