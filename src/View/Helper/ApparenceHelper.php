<?php
declare(strict_types=1);

namespace App\View\Helper;

use App\Model\Enum\StyleEntete;
use App\Service\Site\Apparence;
use Cake\View\Helper;

/**
 * Réglages d'apparence lus par le layout public : style d'en-tête, bandeau
 * d'annonce, et rappel de la maintenance pour l'administrateur qui voit le
 * site malgré elle.
 */
class ApparenceHelper extends Helper
{
    protected ?Apparence $apparence = null;

    /**
     * @return \App\Model\Enum\StyleEntete
     */
    public function styleEntete(): StyleEntete
    {
        return $this->service()->styleEntete();
    }

    /**
     * @return array{texte: string, lien: string|null, bouton: string, cle: string}|null
     */
    public function bandeau(): ?array
    {
        return $this->service()->bandeau();
    }

    /**
     * @return bool
     */
    public function enMaintenance(): bool
    {
        return $this->service()->maintenance() !== null;
    }

    /**
     * @return \App\Service\Site\Apparence
     */
    protected function service(): Apparence
    {
        return $this->apparence ??= new Apparence();
    }
}
