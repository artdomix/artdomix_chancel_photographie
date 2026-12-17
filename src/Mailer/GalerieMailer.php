<?php
declare(strict_types=1);

namespace App\Mailer;

use App\Model\Entity\Galerie;
use App\Model\Entity\User;
use Cake\Mailer\Mailer;

/**
 * Courriels liés aux galeries client.
 */
class GalerieMailer extends Mailer
{
    /**
     * Annonce au client que sa livraison l'attend.
     *
     * Le lien mène à l'espace membre et non au lien de partage : le client a un
     * compte, s'y connecter lui donne ses favoris et ses retours, et le lien de
     * partage — qui peut circuler — n'a pas à transiter par la messagerie.
     *
     * @param \App\Model\Entity\Galerie $galerie Galerie livrée.
     * @param \App\Model\Entity\User $client Destinataire.
     * @param string $lien URL absolue de la galerie dans l'espace membre.
     * @return void
     */
    public function livraison(Galerie $galerie, User $client, string $lien): void
    {
        $this->setTo($client->email, $client->nom_complet)
            ->setSubject(__('Vos photos sont prêtes : {0}', $galerie->nom))
            ->setEmailFormat('both')
            ->setViewVars(compact('galerie', 'client', 'lien'))
            ->viewBuilder()
            ->setTemplate('galerie_livraison');
    }
}
