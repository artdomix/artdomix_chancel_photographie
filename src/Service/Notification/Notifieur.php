<?php
declare(strict_types=1);

namespace App\Service\Notification;

use App\Mailer\NotificationMailer;
use App\Model\Entity\User;
use Cake\Log\Log;
use Cake\ORM\Locator\LocatorAwareTrait;
use Cake\Routing\Router;
use Closure;
use Throwable;

/**
 * Prévient les membres et le photographe de ce qui les concerne.
 *
 * Un membre reçoit toujours la nouveauté dans son espace ; le courriel ne part
 * que s'il ne l'a pas coupé dans « Mon compte ».
 */
class Notifieur
{
    use LocatorAwareTrait;

    /**
     * Adresse du photographe, à défaut de réglage en base.
     *
     * C'est cette valeur qui sert en production : la table `config` n'est
     * alimentée que par le seed de démonstration, qui n'y tourne jamais. Le
     * photographe peut la remplacer sans toucher au code, depuis
     * Administration → Réglages, clé `site.email`.
     */
    public const EMAIL_PAR_DEFAUT = 'dodo15@msn.com';

    /**
     * Signale une nouveauté à un membre.
     *
     * @param \App\Model\Entity\User $membre Destinataire.
     * @param string $message Nouveauté, en une phrase.
     * @param string $chemin Chemin interne de la page concernée.
     * @param bool $courriel Envoyer aussi un courriel, si le membre l'accepte.
     * @return bool|null Vrai si le courriel est parti, faux s'il a échoué, null
     *   s'il n'avait pas à partir.
     */
    public function signaler(User $membre, string $message, string $chemin, bool $courriel = true): ?bool
    {
        $notifications = $this->fetchTable('Notifications');
        $notification = $notifications->newEmptyEntity();
        $notification->patch([
            'user_id' => $membre->id,
            'message' => mb_substr($message, 0, 255),
            'chemin' => $chemin,
        ], ['guard' => false]);
        $notifications->saveOrFail($notification);

        if (!$courriel || !$membre->alertes_courriel || !$membre->actif) {
            return null;
        }

        // Le lien passe par l'action qui marque la nouveauté comme lue : sans
        // cela, elle resterait affichée après avoir été ouverte du courriel.
        $lien = Router::url('/membre/nouveautes/ouvrir/' . $notification->id, true);

        return $this->envoyer(
            fn() => (new NotificationMailer())->send('nouveaute', [$membre, $message, $lien]),
            'Nouveauté à ' . $membre->email,
        );
    }

    /**
     * Exécute un envoi en journalisant son échec plutôt qu'en le propageant :
     * ce qui est annoncé est déjà enregistré.
     *
     * @param \Closure $envoi Envoi à tenter.
     * @param string $quoi Libellé pour le journal.
     * @return bool
     */
    public function envoyer(Closure $envoi, string $quoi): bool
    {
        try {
            $envoi();

            return true;
        } catch (Throwable $e) {
            Log::warning(sprintf('%s non envoyé : %s', $quoi, $e->getMessage()));

            return false;
        }
    }

    /**
     * @return string
     */
    public function adressePhotographe(): string
    {
        $ligne = $this->fetchTable('Config')->find()->where(['cle' => 'site.email'])->first();

        return $ligne?->valeur ?: self::EMAIL_PAR_DEFAUT;
    }
}
