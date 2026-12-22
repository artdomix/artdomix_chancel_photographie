<?php
declare(strict_types=1);

namespace App\Service\Portfolio;

use App\Model\Entity\Album;
use Cake\ORM\Locator\LocatorAwareTrait;
use Cake\ORM\Query\SelectQuery;

/**
 * Filtres de la grille d'un album : par série (album enfant) et par tag.
 *
 * Un album qui a des séries montre alors toutes leurs photos, et pas seulement
 * les siennes : c'est la grille filtrable d'Ohio, où les catégories trient un
 * même ensemble de projets.
 *
 * Un filtre s'écrit `serie-<slug>` ou `tag-<slug>`. Une valeur inconnue est
 * ignorée : l'adresse se partage, et un lien périmé doit encore ouvrir la page.
 */
class FiltresAlbum
{
    use LocatorAwareTrait;

    /**
     * Au-delà, la barre deviendrait un nuage : les tags les plus portés suffisent.
     */
    public const TAGS_MAX = 10;

    /**
     * @var array<string, \App\Model\Entity\Album>|null Séries publiques, par slug.
     */
    protected ?array $series = null;

    /**
     * @param \App\Model\Entity\Album $album Album affiché.
     */
    public function __construct(protected Album $album)
    {
    }

    /**
     * Photos de la grille, filtrées.
     *
     * @param string $filtre Filtre demandé, vide pour tout.
     * @return \Cake\ORM\Query\SelectQuery
     */
    public function photos(string $filtre): SelectQuery
    {
        $serie = $this->serie($filtre);
        $requete = $this->photosDesAlbums($serie !== null ? $this->sousArbre($serie) : $this->albums());

        if (str_starts_with($filtre, 'tag-')) {
            $slug = substr($filtre, 4);
            $requete->where(['Photos.id IN' => $this->fetchTable('PhotosTags')->find()
                ->select(['PhotosTags.photo_id'])
                ->innerJoin(['t' => 'tags'], ['t.id = PhotosTags.tag_id'])
                ->where(['t.slug' => $slug])]);
        }

        return $requete;
    }

    /**
     * Le filtre retenu : celui demandé s'il existe, sinon aucun.
     *
     * @param string $filtre Filtre demandé.
     * @return string
     */
    public function valide(string $filtre): string
    {
        foreach ($this->options() as $option) {
            if ($option['cle'] === $filtre) {
                return $filtre;
            }
        }

        return '';
    }

    /**
     * Boutons de la barre : les séries qui ont des photos, puis les tags.
     *
     * @return list<array{cle: string, libelle: string, nombre: int, famille: string}>
     */
    public function options(): array
    {
        $options = [];

        foreach ($this->series() as $slug => $serie) {
            $nombre = $this->photosDesAlbums($this->sousArbre($serie))->count();

            if ($nombre > 0) {
                $options[] = ['cle' => 'serie-' . $slug, 'libelle' => (string)$serie->nom, 'nombre' => $nombre, 'famille' => 'serie'];
            }
        }

        $ids = $this->photosDesAlbums($this->albums())->select(['Photos.id']);
        $tags = $this->fetchTable('Tags')->find()
            ->select(['Tags.nom', 'Tags.slug', 'nombre' => 'COUNT(*)'])
            ->innerJoin(['pt' => 'photos_tags'], ['pt.tag_id = Tags.id'])
            ->where(['pt.photo_id IN' => $ids])
            ->groupBy(['Tags.id', 'Tags.nom', 'Tags.slug'])
            ->orderBy(['nombre' => 'DESC', 'Tags.nom' => 'ASC'])
            ->limit(self::TAGS_MAX)
            ->disableHydration()
            ->all();

        foreach ($tags as $tag) {
            $options[] = [
                'cle' => 'tag-' . $tag['slug'],
                'libelle' => (string)$tag['nom'],
                'nombre' => (int)$tag['nombre'],
                'famille' => 'tag',
            ];
        }

        return $options;
    }

    /**
     * @param string $filtre Filtre demandé.
     * @return \App\Model\Entity\Album|null
     */
    protected function serie(string $filtre): ?Album
    {
        return str_starts_with($filtre, 'serie-') ? ($this->series()[substr($filtre, 6)] ?? null) : null;
    }

    /**
     * @return array<string, \App\Model\Entity\Album>
     */
    protected function series(): array
    {
        if ($this->series === null) {
            $this->series = [];

            $enfants = $this->fetchTable('Albums')->find('publics')
                ->where(['Albums.parent_id' => $this->album->id])
                ->orderBy(['Albums.lft' => 'ASC'])
                ->all();

            foreach ($enfants as $enfant) {
                $this->series[(string)$enfant->slug] = $enfant;
            }
        }

        return $this->series;
    }

    /**
     * L'album et toutes ses séries publiques, à toute profondeur.
     *
     * @return list<int>
     */
    protected function albums(): array
    {
        return $this->sousArbre($this->album);
    }

    /**
     * @param \App\Model\Entity\Album $racine Album de départ.
     * @return list<int>
     */
    protected function sousArbre(Album $racine): array
    {
        return $this->fetchTable('Albums')->find('publics')
            ->select(['Albums.id'])
            ->where(['Albums.lft >=' => $racine->lft, 'Albums.rght <=' => $racine->rght])
            ->all()
            ->extract('id')
            ->toList();
    }

    /**
     * Un seul album garde l'ordre choisi par le photographe ; plusieurs se
     * mêlent par date de prise de vue, faute d'un ordre commun.
     *
     * @param list<int> $albumIds Albums réunis.
     * @return \Cake\ORM\Query\SelectQuery
     */
    protected function photosDesAlbums(array $albumIds): SelectQuery
    {
        $photos = $this->fetchTable('Photos');

        if (count($albumIds) === 1) {
            return $photos->find('actives')
                ->contain(['Exifs'])
                ->leftJoinWith('Exifs')
                ->matching('Albums', fn(SelectQuery $q) => $q->where(['Albums.id' => $albumIds[0]]))
                ->orderBy([
                    'AlbumsPhotos.ordre' => 'ASC',
                    'COALESCE(Exifs.date_capture, Photos.created)' => 'DESC',
                    'Photos.id' => 'DESC',
                ]);
        }

        return $photos->find('actives')
            ->contain(['Exifs'])
            ->leftJoinWith('Exifs')
            ->where(['Photos.id IN' => $this->fetchTable('AlbumsPhotos')->find()
                ->select(['AlbumsPhotos.photo_id'])
                ->where(['AlbumsPhotos.album_id IN' => $albumIds ?: [0]])])
            ->orderBy([
                'COALESCE(Exifs.date_capture, Photos.created)' => 'DESC',
                'Photos.id' => 'DESC',
            ]);
    }
}
