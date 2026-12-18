<?php
declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

/**
 * Photo jointe à une candidature.
 *
 * @property int $id
 * @property int $candidature_id
 * @property string $fichier
 * @property \Cake\I18n\DateTime $created
 * @property \Cake\I18n\DateTime|null $modified
 *
 * @property \App\Model\Entity\Candidature $candidature
 */
class CandidaturePhoto extends Entity
{
    /**
     * @var array<string, bool>
     */
    protected array $_accessible = [];
}
