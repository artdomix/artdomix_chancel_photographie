<?php
declare(strict_types=1);

namespace App\Service\Site;

use App\Model\Enum\StyleEntete;
use Cake\I18n\Date;
use Cake\ORM\Locator\LocatorAwareTrait;

/**
 * Réglages d'apparence du site public : style d'en-tête, bandeau
 * d'annonce et page de maintenance. Tous se règlent dans Administration → Apparence.
 *
 * Lus en une seule requête et gardés pour la durée de la requête HTTP : le
 * layout et le middleware de maintenance les consultent à chaque page.
 */
class Apparence
{
    use LocatorAwareTrait;

    public const ENTETE = 'site.entete';
    public const BANDEAU_ACTIF = 'bandeau.actif';
    public const BANDEAU_TEXTE = 'bandeau.texte';
    public const BANDEAU_LIEN = 'bandeau.lien';
    public const BANDEAU_BOUTON = 'bandeau.bouton';
    public const BANDEAU_FIN = 'bandeau.fin';
    public const MAINTENANCE_ACTIF = 'maintenance.actif';
    public const MAINTENANCE_TITRE = 'maintenance.titre';
    public const MAINTENANCE_MESSAGE = 'maintenance.message';

    public const CLES = [
        self::ENTETE,
        self::BANDEAU_ACTIF,
        self::BANDEAU_TEXTE,
        self::BANDEAU_LIEN,
        self::BANDEAU_BOUTON,
        self::BANDEAU_FIN,
        self::MAINTENANCE_ACTIF,
        self::MAINTENANCE_TITRE,
        self::MAINTENANCE_MESSAGE,
    ];

    /**
     * @var array<string, string>|null
     */
    protected ?array $valeurs = null;

    /**
     * Toutes les valeurs brutes, pour le formulaire de l'admin.
     *
     * @return array<string, string>
     */
    public function valeurs(): array
    {
        if ($this->valeurs === null) {
            /** @var \App\Model\Table\ConfigTable $config */
            $config = $this->fetchTable('Config');
            $this->valeurs = $config->lire(self::CLES);
        }

        return $this->valeurs;
    }

    /**
     * @return \App\Model\Enum\StyleEntete
     */
    public function styleEntete(): StyleEntete
    {
        return StyleEntete::tryFrom($this->valeurs()[self::ENTETE]) ?? StyleEntete::Classique;
    }

    /**
     * Le bandeau à montrer, ou `null`. Une date de fin passée l'éteint
     * d'elle-même : l'annonce d'une exposition ne survit pas à son vernissage
     * parce qu'on a oublié de la retirer.
     *
     * @return array{texte: string, lien: string|null, bouton: string, cle: string}|null
     */
    public function bandeau(): ?array
    {
        $v = $this->valeurs();
        $texte = trim($v[self::BANDEAU_TEXTE]);

        if ($v[self::BANDEAU_ACTIF] !== '1' || $texte === '') {
            return null;
        }

        $fin = trim($v[self::BANDEAU_FIN]);

        if ($fin !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $fin) && Date::parse($fin)->lessThan(Date::today())) {
            return null;
        }

        $lien = trim($v[self::BANDEAU_LIEN]);

        return [
            'texte' => $texte,
            // Un chemin du site ou une adresse web : rien d'autre ne devient un lien.
            'lien' => preg_match('#^(/|https?://)#', $lien) ? $lien : null,
            'bouton' => trim($v[self::BANDEAU_BOUTON]) ?: 'En savoir plus',
            // Change quand le texte change : un visiteur qui a fermé l'ancien
            // bandeau voit le nouveau.
            'cle' => substr(hash('sha256', $texte . '|' . $lien), 0, 12),
        ];
    }

    /**
     * La page de maintenance, ou `null` si le site est ouvert.
     *
     * @return array{titre: string, message: string}|null
     */
    public function maintenance(): ?array
    {
        $v = $this->valeurs();

        if ($v[self::MAINTENANCE_ACTIF] !== '1') {
            return null;
        }

        return [
            'titre' => trim($v[self::MAINTENANCE_TITRE]) ?: 'Bientôt de retour',
            'message' => trim($v[self::MAINTENANCE_MESSAGE])
                ?: 'Le site fait peau neuve. Revenez dans quelques instants.',
        ];
    }
}
