<?php
declare(strict_types=1);

namespace App\Mailer;

use App\Model\Entity\Galerie;
use App\Model\Entity\GalerieCommentaire;
use App\Model\Entity\User;
use App\Model\Enum\EtapeGalerie;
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
            ->setSubject($galerie->etape === EtapeGalerie::Epreuves
                ? __('Vos épreuves sont à choisir : {0}', $galerie->nom)
                : __('Vos photos sont prêtes : {0}', $galerie->nom))
            ->setEmailFormat('both')
            ->setViewVars(compact('galerie', 'client', 'lien'))
            ->viewBuilder()
            ->setTemplate('galerie_livraison');
    }

    /**
     * Prévient le photographe d'un retour sur une livraison.
     *
     * @param \App\Model\Entity\Galerie $galerie Galerie commentée.
     * @param \App\Model\Entity\GalerieCommentaire $retour Retour déposé.
     * @param \App\Model\Entity\User $auteur Auteur du retour.
     * @param string $destinataire Adresse du photographe.
     * @param string $lien Adresse des retours dans l'administration.
     * @return void
     */
    public function retour(
        Galerie $galerie,
        GalerieCommentaire $retour,
        User $auteur,
        string $destinataire,
        string $lien,
    ): void {
        $this->setTo($destinataire)
            ->setSubject(__('Retour sur la galerie « {0} »', $galerie->nom))
            ->setEmailFormat('both')
            ->setViewVars(compact('galerie', 'retour', 'auteur', 'lien'))
            ->viewBuilder()
            ->setTemplate('galerie_retour');
    }

    /**
     * Prévient le photographe qu'une sélection est validée.
     *
     * @param \App\Model\Entity\Galerie $galerie Galerie d'épreuves.
     * @param \App\Model\Entity\User $client Client.
     * @param int $nombre Nombre de photos retenues.
     * @param string $destinataire Adresse du photographe.
     * @param string $lien Adresse de la sélection dans l'administration.
     * @return void
     */
    public function selection(
        Galerie $galerie,
        User $client,
        int $nombre,
        string $destinataire,
        string $lien,
    ): void {
        $this->setTo($destinataire)
            ->setSubject(__('Sélection validée : {0}', $galerie->nom))
            ->setEmailFormat('both')
            ->setViewVars(compact('galerie', 'client', 'nombre', 'lien'))
            ->viewBuilder()
            ->setTemplate('galerie_selection');
    }
}
