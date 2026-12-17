<?php
declare(strict_types=1);

namespace App\Test\TestCase\Service\Instagram;

use App\Service\Instagram\ClientInstagram;
use App\Service\Instagram\ConfigurationInstagram;
use App\Service\Instagram\InstagramException;

/**
 * Client Instagram scripté : il enregistre les appels et rejoue des réponses.
 *
 * Aucun test ne doit joindre l'API réelle — elle exige un compte, un jeton, et
 * publierait pour de bon.
 */
class FauxClientInstagram extends ClientInstagram
{
    /**
     * Appels reçus, dans l'ordre : [méthode, arguments].
     *
     * @var list<array{0: string, 1: array<mixed>}>
     */
    public array $appels = [];

    /**
     * États successifs renvoyés par `statutConteneur()`.
     *
     * @var list<string>
     */
    public array $statuts = [];

    /**
     * Si défini, `publier()` lève cette erreur.
     */
    public ?string $erreurPublication = null;

    protected int $compteur = 0;

    /**
     * @param \App\Service\Instagram\ConfigurationInstagram $configuration Configuration.
     */
    public function __construct(ConfigurationInstagram $configuration)
    {
        parent::__construct($configuration);
    }

    /**
     * @inheritDoc
     */
    public function creerConteneurImage(string $urlImage, ?string $legende, bool $elementCarrousel = false): string
    {
        $this->appels[] = ['creerConteneurImage', [$urlImage, $legende, $elementCarrousel]];

        return 'conteneur-' . ++$this->compteur;
    }

    /**
     * @inheritDoc
     */
    public function creerConteneurCarrousel(array $enfants, ?string $legende): string
    {
        $this->appels[] = ['creerConteneurCarrousel', [$enfants, $legende]];

        return 'carrousel-' . ++$this->compteur;
    }

    /**
     * @inheritDoc
     */
    public function statutConteneur(string $conteneurId): string
    {
        $this->appels[] = ['statutConteneur', [$conteneurId]];

        return array_shift($this->statuts) ?? 'FINISHED';
    }

    /**
     * @inheritDoc
     */
    public function publier(string $conteneurId): string
    {
        $this->appels[] = ['publier', [$conteneurId]];

        if ($this->erreurPublication !== null) {
            throw new InstagramException($this->erreurPublication);
        }

        return 'media-' . $conteneurId;
    }

    /**
     * @inheritDoc
     */
    public function permalien(string $mediaId): ?string
    {
        $this->appels[] = ['permalien', [$mediaId]];

        return 'https://www.instagram.com/p/' . $mediaId . '/';
    }

    /**
     * @param string $methode Nom de la méthode.
     * @return list<array<mixed>> Arguments de chaque appel à cette méthode.
     */
    public function appelsA(string $methode): array
    {
        return array_values(array_map(
            fn(array $appel) => $appel[1],
            array_filter($this->appels, fn(array $appel) => $appel[0] === $methode),
        ));
    }
}
