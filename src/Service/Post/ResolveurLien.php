<?php
declare(strict_types=1);

namespace App\Service\Post;

use Cake\Http\Client;
use Throwable;

/**
 * Suit un lien court jusqu'au post qu'il désigne.
 *
 * Les redirections sont suivies à la main : le serveur ne doit appeler que les
 * raccourcisseurs connus, jamais une adresse où l'un d'eux l'enverrait.
 */
class ResolveurLien
{
    protected const ETAPES = 3;

    /**
     * @param string $saisie Liens, un par ligne.
     * @param int $maximum Liens courts suivis au plus, chacun coûtant un appel.
     * @return string La saisie, liens courts remplacés quand c'est possible.
     */
    public function resoudreListe(string $saisie, int $maximum): string
    {
        $liens = preg_split('/\s+/u', $saisie, -1, PREG_SPLIT_NO_EMPTY) ?: [];

        foreach ($liens as $i => $lien) {
            if ($maximum > 0 && LienPost::estCourt($lien)) {
                $liens[$i] = $this->resoudre($lien) ?? $lien;
                $maximum--;
            }
        }

        return implode("\n", $liens);
    }

    /**
     * @param string $lien Lien court.
     * @return string|null Adresse du post, ou null s'il reste introuvable.
     */
    public function resoudre(string $lien): ?string
    {
        $client = new Client(['timeout' => 5, 'redirect' => 0]);
        $adresse = 'https://' . preg_replace('#^https?://#i', '', trim($lien));

        for ($etape = 0; $etape < self::ETAPES; $etape++) {
            if (!LienPost::estCourt($adresse)) {
                return null;
            }

            try {
                $suite = $client->get($adresse)->getHeaderLine('Location');
            } catch (Throwable) {
                // Réseau coupé ou délai dépassé : le formulaire demandera
                // l'adresse complète.
                return null;
            }

            $post = LienPost::lire($suite);

            if ($post !== null) {
                return $post->adresse;
            }

            $adresse = $suite;
        }

        return null;
    }
}
