<?php
declare(strict_types=1);

use Migrations\BaseMigration;

/**
 * Réponse envoyée à un message de contact depuis l'administration.
 *
 * `repondu_le` reste vide si l'envoi a échoué : le texte est gardé, prêt à
 * repartir, sans laisser croire que la personne l'a reçu.
 */
class AjouterReponseMessages extends BaseMigration
{
    /**
     * @return void
     */
    public function change(): void
    {
        $this->table('messages')
            ->addColumn('reponse', 'text', ['null' => true, 'default' => null, 'after' => 'contenu'])
            ->addColumn('repondu_le', 'datetime', ['null' => true, 'default' => null, 'after' => 'reponse'])
            ->update();
    }
}
