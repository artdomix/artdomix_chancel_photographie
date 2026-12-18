<?php
declare(strict_types=1);

use Migrations\BaseMigration;

/**
 * Lien de connexion sans mot de passe, remis à un membre par le photographe.
 *
 * Seule l'empreinte du jeton est gardée : le lien ouvre un compte à lui seul, une
 * copie de la base ne doit pas suffire à le reconstituer.
 */
class AjouterLienConnexion extends BaseMigration
{
    /**
     * @return void
     */
    public function change(): void
    {
        $this->table('users')
            ->addColumn('lien_connexion', 'string', [
                'limit' => 64, 'null' => true, 'default' => null, 'after' => 'token_expire',
                'comment' => 'SHA-256 du jeton',
            ])
            ->addColumn('lien_connexion_expire', 'datetime', [
                'null' => true, 'default' => null, 'after' => 'lien_connexion',
            ])
            ->addIndex(['lien_connexion'], ['unique' => true, 'name' => 'idx_users_lien_connexion'])
            ->update();
    }
}
