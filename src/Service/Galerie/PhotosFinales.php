<?php
declare(strict_types=1);

namespace App\Service\Galerie;

use App\Model\Entity\Galerie;
use App\Model\Enum\EtapeGalerie;
use Cake\ORM\Locator\LocatorAwareTrait;

/**
 * Prépare la galerie des photos finales à partir d'une sélection d'épreuves.
 */
class PhotosFinales
{
    use LocatorAwareTrait;

    /**
     * Galerie déjà préparée pour ces épreuves.
     *
     * @param \App\Model\Entity\Galerie $epreuves Galerie d'épreuves.
     * @return \App\Model\Entity\Galerie|null
     */
    public function existante(Galerie $epreuves): ?Galerie
    {
        /** @var \App\Model\Entity\Galerie|null $galerie */
        $galerie = $this->fetchTable('Galeries')->find()
            ->where(['Galeries.epreuves_id' => $epreuves->id])
            ->first();

        return $galerie;
    }

    /**
     * Photos retenues par le client, dans l'ordre de la galerie.
     *
     * Sans compte associé, ce sont celles de tous les visiteurs du lien.
     *
     * @param \App\Model\Entity\Galerie $epreuves Galerie d'épreuves.
     * @return list<int>
     */
    public function retenues(Galerie $epreuves): array
    {
        $favoris = $this->fetchTable('GalerieFavoris')->find()
            ->select(['GalerieFavoris.photo_id'])
            ->where(['GalerieFavoris.galerie_id' => $epreuves->id]);

        if ($epreuves->client_id !== null) {
            $favoris->where(['GalerieFavoris.user_id' => $epreuves->client_id]);
        }

        return $this->fetchTable('GaleriesPhotos')->find()
            ->where(['GaleriesPhotos.galerie_id' => $epreuves->id, 'GaleriesPhotos.photo_id IN' => $favoris])
            ->orderBy(['GaleriesPhotos.ordre' => 'ASC'])
            ->all()
            ->extract('photo_id')
            ->toList();
    }

    /**
     * Crée la galerie finale, hors ligne : les photos retouchées restent à
     * importer, et c'est au photographe de l'ouvrir.
     *
     * @param \App\Model\Entity\Galerie $epreuves Galerie d'épreuves.
     * @return \App\Model\Entity\Galerie
     */
    public function creer(Galerie $epreuves): Galerie
    {
        $galeries = $this->fetchTable('Galeries');

        return $galeries->getConnection()->transactional(function () use ($galeries, $epreuves): Galerie {
            $suffixe = ' — photos finales';
            /** @var \App\Model\Entity\Galerie $finale */
            $finale = $galeries->newEntity([
                'nom' => mb_substr($epreuves->nom, 0, 190 - mb_strlen($suffixe)) . $suffixe,
                'client_id' => $epreuves->client_id,
                'shooting_id' => $epreuves->shooting_id,
                'etape' => EtapeGalerie::Finales->value,
                'telechargement_actif' => true,
                'quota_favoris' => 0,
                'actif' => false,
            ]);
            $finale->epreuves_id = $epreuves->id;
            $galeries->saveOrFail($finale);

            $jonction = $this->fetchTable('GaleriesPhotos');

            foreach ($this->retenues($epreuves) as $ordre => $photoId) {
                $jonction->saveOrFail($jonction->newEntity([
                    'galerie_id' => $finale->id, 'photo_id' => $photoId, 'ordre' => $ordre,
                ]));
            }

            return $finale;
        });
    }
}
