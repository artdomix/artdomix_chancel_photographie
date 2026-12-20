<?php
declare(strict_types=1);

namespace App\Service\Diffusion;

use App\Model\Entity\Autorisation;
use App\Model\Entity\Shooting;
use App\Model\Enum\UsageDiffusion;
use Cake\I18n\DateTime;
use Cake\ORM\Locator\LocatorAwareTrait;

/**
 * Texte de l'autorisation de diffusion.
 *
 * Le photographe le remplace sans toucher au code, par le réglage
 * `diffusion.texte`. Le texte ci-dessous est provisoire : il doit être relu par
 * un juriste avant de servir.
 */
class TexteAutorisation
{
    use LocatorAwareTrait;

    public const CLE = 'diffusion.texte';

    protected const PROVISOIRE = <<<'TEXTE'
J'ai 18 ans ou plus et je suis la personne photographiée pendant la séance citée sur cette page.

J'autorise Chancel Photographie à reproduire et à montrer au public les photographies de cette séance sur lesquelles je figure, uniquement pour les usages que je coche et pendant la durée que je choisis.

Cette autorisation ne couvre ni la publicité pour une marque, ni la cession des photographies à un tiers, ni un usage qui porterait atteinte à ma dignité ou à ma vie privée. Chacun de ces cas demanderait un accord distinct.

Je peux refuser chaque photographie séparément, depuis mon espace.

Je peux retirer cette autorisation à tout moment, depuis mon espace ou par e-mail. Le retrait vaut pour l'avenir : les livres et tirages déjà imprimés ne sont pas rappelés.
TEXTE;

    /**
     * @return string
     */
    public function clauses(): string
    {
        $texte = $this->reglage();

        return str_replace("\r\n", "\n", $texte !== '' ? $texte : self::PROVISOIRE);
    }

    /**
     * Le texte est-il encore celui livré avec le site ?
     *
     * @return bool
     */
    public function estProvisoire(): bool
    {
        return $this->reglage() === '';
    }

    /**
     * Empreinte du texte affiché. Renvoyée par le formulaire, elle garantit que
     * la personne signe ce qu'elle a lu, même si le réglage vient de changer.
     *
     * @return string
     */
    public function empreinte(): string
    {
        return hash('sha256', $this->clauses());
    }

    /**
     * Compose le texte conservé avec la signature : il se suffit à lui-même, une
     * fois la séance ou la fiche supprimées.
     *
     * @param \App\Model\Entity\Shooting $seance Séance.
     * @param \App\Model\Entity\Autorisation $autorisation Choix du modèle.
     * @param \Cake\I18n\DateTime $date Date de signature.
     * @return string
     */
    public function signe(Shooting $seance, Autorisation $autorisation, DateTime $date): string
    {
        $usages = array_map(fn(UsageDiffusion $u): string => $u->label(), $autorisation->listeUsages());

        return implode("\n", [
            'Séance : ' . $seance->titre,
            'Date de la séance : ' . ($seance->date_shooting?->format('d/m/Y') ?? 'non fixée'),
            '',
            $this->clauses(),
            '',
            'Usages autorisés : ' . implode(', ', $usages),
            sprintf('Durée : %d an(s), jusqu\'au %s', $autorisation->duree_annees, $autorisation->expire_le->format('d/m/Y')),
            'Nom affiché : ' . ($autorisation->nom_affiche ?: 'aucun, la personne ne souhaite pas être nommée'),
            sprintf('Signé en ligne par %s le %s (UTC)', $autorisation->signataire, $date->format('d/m/Y à H:i')),
        ]);
    }

    /**
     * @return string
     */
    protected function reglage(): string
    {
        $ligne = $this->fetchTable('Config')->find()->where(['cle' => self::CLE])->first();

        return trim((string)$ligne?->valeur);
    }
}
