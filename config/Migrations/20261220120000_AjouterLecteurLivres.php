<?php
declare(strict_types=1);

use Migrations\BaseMigration;

/**
 * Lecteur Yumpu d'un livre, pour le feuilleter depuis sa page.
 */
class AjouterLecteurLivres extends BaseMigration
{
    /**
     * @return void
     */
    public function change(): void
    {
        $this->table('livres')
            ->addColumn('lien_lecteur', 'string', [
                'limit' => 255,
                'null' => true,
                'default' => null,
                'after' => 'lien_achat',
                'comment' => 'Adresse d\'intégration Yumpu, recomposée',
            ])
            ->update();
    }
}
