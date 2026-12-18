<?php
declare(strict_types=1);

namespace App\Service\Image;

use App\Model\Entity\Photo;
use Cake\ORM\Locator\LocatorAwareTrait;
use Cake\ORM\Query\SelectQuery;

/**
 * Photos à proposer sous une fiche, de la plus proche à la moins proche.
 *
 * Trois sources, dans l'ordre : les tags partagés, les albums voisins dans
 * l'arborescence, puis la couleur dominante. Les deux premières dépendent de ce
 * que le photographe a rangé ; la dernière donne toujours quelque chose, même
 * quand aucune photo ne porte de tag.
 */
class PhotosSimilaires
{
    use LocatorAwareTrait;

    /**
     * @param \App\Model\Entity\Photo $photo Photo de départ, avec ses tags et ses albums.
     * @param list<int> $exclues Photos déjà montrées sur la page.
     * @param int $nombre Nombre de photos voulu.
     * @return list<\App\Model\Entity\Photo>
     */
    public function pour(Photo $photo, array $exclues = [], int $nombre = 6): array
    {
        $exclues[] = $photo->id;
        $ids = $this->parTags($photo, $exclues, $nombre);

        if (count($ids) < $nombre) {
            array_push($ids, ...$this->parAlbums($photo, array_merge($exclues, $ids), $nombre - count($ids)));
        }

        if (count($ids) < $nombre) {
            array_push($ids, ...$this->parCouleur($photo, array_merge($exclues, $ids), $nombre - count($ids)));
        }

        if ($ids === []) {
            return [];
        }

        $photos = $this->fetchTable('Photos')->find('actives')
            ->where(['Photos.id IN' => $ids])
            ->all()
            ->indexBy('id')
            ->toArray();

        // Remises dans l'ordre de proximité, que `IN` ne garde pas.
        return array_values(array_filter(array_map(fn(int $id) => $photos[$id] ?? null, $ids)));
    }

    /**
     * @param \App\Model\Entity\Photo $photo Photo de départ.
     * @param list<int> $exclues Photos à écarter.
     * @param int $nombre Nombre voulu.
     * @return list<int>
     */
    protected function parTags(Photo $photo, array $exclues, int $nombre): array
    {
        $tags = array_column($photo->tags ?? [], 'id');

        if ($tags === []) {
            return [];
        }

        $requete = $this->fetchTable('Photos')->find('actives');

        return $requete
            ->select(['id' => 'Photos.id', 'communs' => $requete->func()->count('*')])
            ->innerJoinWith('Tags', fn($q) => $q->where(['Tags.id IN' => $tags]))
            ->where(['Photos.id NOT IN' => $exclues])
            ->groupBy(['Photos.id'])
            ->orderBy(['communs' => 'DESC', 'Photos.id' => 'DESC'])
            ->limit($nombre)
            ->disableHydration()
            ->all()
            ->extract(fn(array $ligne): int => (int)$ligne['id'])
            ->toList();
    }

    /**
     * Photos des albums qui ont le même parent qu'un album de la photo, les plus
     * proches par la couleur d'abord.
     *
     * Les albums racines n'ont pas de parent : les rapprocher reviendrait à
     * proposer n'importe quoi. Les albums de la photo elle-même sont écartés,
     * la fiche montre déjà leurs images.
     *
     * @param \App\Model\Entity\Photo $photo Photo de départ.
     * @param list<int> $exclues Photos à écarter.
     * @param int $nombre Nombre voulu.
     * @return list<int>
     */
    protected function parAlbums(Photo $photo, array $exclues, int $nombre): array
    {
        $albums = $photo->albums ?? [];
        $parents = array_values(array_filter(array_column($albums, 'parent_id')));

        if ($parents === []) {
            return [];
        }

        $requete = $this->fetchTable('Photos')->find('actives')
            ->innerJoinWith('Albums', fn($q) => $q->find('publics')->where([
                'Albums.parent_id IN' => $parents,
                'Albums.id NOT IN' => array_column($albums, 'id'),
            ]));

        return $this->plusProches($requete, $photo, $exclues, $nombre);
    }

    /**
     * @param \App\Model\Entity\Photo $photo Photo de départ.
     * @param list<int> $exclues Photos à écarter.
     * @param int $nombre Nombre voulu.
     * @return list<int>
     */
    protected function parCouleur(Photo $photo, array $exclues, int $nombre): array
    {
        return $this->plusProches($this->fetchTable('Photos')->find('actives'), $photo, $exclues, $nombre);
    }

    /**
     * Range des candidates par distance de couleur dominante.
     *
     * @param \Cake\ORM\Query\SelectQuery $requete Candidates.
     * @param \App\Model\Entity\Photo $photo Photo de départ.
     * @param list<int> $exclues Photos à écarter.
     * @param int $nombre Nombre voulu.
     * @return list<int>
     */
    protected function plusProches(SelectQuery $requete, Photo $photo, array $exclues, int $nombre): array
    {
        $cible = $this->rvb((string)$photo->couleur_dominante);

        if ($cible === null) {
            return [];
        }

        // Identifiants et couleurs seulement : le calcul de distance se fait en
        // PHP, aucun index de MySQL ne pourrait l'accélérer.
        $candidates = $requete
            ->select(['id' => 'Photos.id', 'couleur' => 'Photos.couleur_dominante'])
            ->where(['Photos.id NOT IN' => $exclues, 'Photos.couleur_dominante IS NOT' => null])
            ->disableHydration()
            ->all();

        $distances = [];

        foreach ($candidates as $ligne) {
            $couleur = $this->rvb((string)$ligne['couleur']);

            if ($couleur !== null) {
                $distances[(int)$ligne['id']] = ($couleur[0] - $cible[0]) ** 2
                    + ($couleur[1] - $cible[1]) ** 2
                    + ($couleur[2] - $cible[2]) ** 2;
            }
        }

        asort($distances);

        return array_slice(array_keys($distances), 0, $nombre);
    }

    /**
     * @param string $hexa Couleur `#rrggbb`.
     * @return array{0: int, 1: int, 2: int}|null
     */
    protected function rvb(string $hexa): ?array
    {
        return preg_match('/^#?([0-9a-f]{2})([0-9a-f]{2})([0-9a-f]{2})$/i', $hexa, $m) === 1
            ? [(int)hexdec($m[1]), (int)hexdec($m[2]), (int)hexdec($m[3])]
            : null;
    }
}
