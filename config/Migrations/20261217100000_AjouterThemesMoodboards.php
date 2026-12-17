<?php
declare(strict_types=1);

use Migrations\BaseMigration;

/**
 * Quatre thèmes d'animation de plus pour les moodboards, repris des
 * présentations de portfolio du thème Ohio.
 *
 * La colonne est un `ENUM` : une valeur que la base ne connaît pas serait
 * refusée à l'enregistrement, même acceptée par `ThemeMoodboard`.
 */
class AjouterThemesMoodboards extends BaseMigration
{
    /**
     * Thèmes d'origine.
     *
     * @var array<string>
     */
    protected const ANCIENS = ['mosaique-flip', 'mur-parallaxe', 'carrousel-pinne', 'grille-cinetique'];

    /**
     * Thèmes ajoutés par cette migration.
     *
     * @var array<string>
     */
    protected const NOUVEAUX = ['diaporama-plein-ecran', 'ecran-partage', 'cartes-relief', 'bandeaux-defilants'];

    /**
     * @return void
     */
    public function up(): void
    {
        $this->table('moodboards')
            ->changeColumn('theme', 'enum', [
                'values' => array_merge(self::ANCIENS, self::NOUVEAUX),
                'default' => 'mosaique-flip',
                'null' => false,
            ])
            ->update();
    }

    /**
     * Les moodboards passés à un nouveau thème reviennent à la mosaïque avant
     * que la colonne ne rétrécisse : MySQL ne saurait pas quoi faire d'une
     * valeur sortie de la liste.
     *
     * @return void
     */
    public function down(): void
    {
        $this->getQueryBuilder('update')
            ->update('moodboards')
            ->set(['theme' => 'mosaique-flip'])
            ->where(['theme IN' => self::NOUVEAUX])
            ->execute();

        $this->table('moodboards')
            ->changeColumn('theme', 'enum', [
                'values' => self::ANCIENS,
                'default' => 'mosaique-flip',
                'null' => false,
            ])
            ->update();
    }
}
