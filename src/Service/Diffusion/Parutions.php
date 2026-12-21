<?php
declare(strict_types=1);

namespace App\Service\Diffusion;

use App\Model\Entity\Photo;
use App\Model\Enum\LieuParution;
use App\Model\Enum\StatutPublication;
use Cake\I18n\DateTime;
use Cake\ORM\Locator\LocatorAwareTrait;

/**
 * Où paraissent les photos d'un modèle : albums publics, articles publiés,
 * publications Instagram parues ou prévues.
 *
 * Seuls les endroits qu'un visiteur peut voir comptent : un brouillon ou un
 * album privé n'est pas une parution, il n'y a rien à en retirer.
 */
class Parutions
{
    use LocatorAwareTrait;

    /**
     * @param int $modeleId Identifiant du modèle.
     * @return list<array{lieu: \App\Model\Enum\LieuParution, id: int, nom: string, url: string|null, date: \Cake\I18n\DateTime|null, prevue: bool, photos: list<\App\Model\Entity\Photo>}>
     */
    public function duModele(int $modeleId): array
    {
        $ids = (new AccordsDiffusion())->photosDuModele($modeleId);

        if ($ids === []) {
            return [];
        }

        $photos = [];

        // Une photo hors ligne n'apparaît nulle part sur le site, mais peut
        // encore figurer sur Instagram : elle est gardée ici.
        foreach ($this->fetchTable('Photos')->find()->where(['Photos.id IN' => $ids])->all() as $photo) {
            $photos[$photo->id] = $photo;
        }

        return array_merge($this->albums($photos), $this->articles($photos), $this->instagram($photos));
    }

    /**
     * Retrouve une parution précise, pour s'assurer qu'une demande de retrait
     * porte sur ce que la page montre réellement au modèle.
     *
     * @param int $modeleId Identifiant du modèle.
     * @param \App\Model\Enum\LieuParution $lieu Lieu.
     * @param int $lieuId Identifiant du lieu.
     * @param int $photoId Identifiant de la photo.
     * @return array{lieu: \App\Model\Enum\LieuParution, id: int, nom: string, url: string|null, date: \Cake\I18n\DateTime|null, prevue: bool, photos: list<\App\Model\Entity\Photo>}|null
     */
    public function trouver(int $modeleId, LieuParution $lieu, int $lieuId, int $photoId): ?array
    {
        foreach ($this->duModele($modeleId) as $parution) {
            if ($parution['lieu'] !== $lieu || $parution['id'] !== $lieuId) {
                continue;
            }

            foreach ($parution['photos'] as $photo) {
                if ($photo->id === $photoId) {
                    return $parution;
                }
            }
        }

        return null;
    }

    /**
     * @param array<int, \App\Model\Entity\Photo> $photos Photos du modèle.
     * @return list<array<string, mixed>>
     */
    protected function albums(array $photos): array
    {
        $enLigne = array_keys(array_filter($photos, fn(Photo $photo): bool => $photo->actif));

        if ($enLigne === []) {
            return [];
        }

        $liens = $this->fetchTable('AlbumsPhotos')->find()
            ->select(['album_id', 'photo_id'])
            ->where([
                'photo_id IN' => $enLigne,
                'album_id IN' => $this->fetchTable('Albums')->find('publics')->select(['Albums.id']),
            ])
            ->orderBy(['ordre' => 'ASC', 'photo_id' => 'ASC'])
            ->disableHydration()
            ->all();
        $parAlbum = [];

        foreach ($liens as $lien) {
            $parAlbum[(int)$lien['album_id']][] = $photos[(int)$lien['photo_id']];
        }

        if ($parAlbum === []) {
            return [];
        }

        $parutions = [];
        $albums = $this->fetchTable('Albums')->find()
            ->where(['Albums.id IN' => array_keys($parAlbum)])
            ->orderBy(['Albums.lft' => 'ASC'])
            ->all();

        foreach ($albums as $album) {
            $parutions[] = [
                'lieu' => LieuParution::Album,
                'id' => (int)$album->id,
                'nom' => (string)$album->nom,
                'url' => '/portfolio/' . $album->slug,
                'date' => null,
                'prevue' => false,
                'photos' => $parAlbum[$album->id],
            ];
        }

        return $parutions;
    }

    /**
     * Une photo paraît dans un article en couverture, ou insérée dans le texte
     * par l'éditeur, qui y écrit l'adresse d'une de ses variantes.
     *
     * @param array<int, \App\Model\Entity\Photo> $photos Photos du modèle.
     * @return list<array<string, mixed>>
     */
    protected function articles(array $photos): array
    {
        $insertions = [];

        foreach ($photos as $photo) {
            $insertions[] = ['Articles.contenu LIKE' => '%/media/photos/' . $photo->fichier . '-%'];
        }

        $articles = $this->fetchTable('Articles')->find()
            ->where([
                'Articles.actif' => true,
                'Articles.publie_le IS NOT' => null,
                'Articles.publie_le <=' => DateTime::now(),
                'OR' => array_merge([['Articles.photo_id IN' => array_keys($photos)]], $insertions),
            ])
            ->orderBy(['Articles.publie_le' => 'DESC'])
            ->all();
        $parutions = [];

        foreach ($articles as $article) {
            $presentes = array_values(array_filter($photos, fn(Photo $photo): bool => $article->photo_id === $photo->id
                || str_contains((string)$article->contenu, '/media/photos/' . $photo->fichier . '-')));

            $parutions[] = [
                'lieu' => LieuParution::Article,
                'id' => (int)$article->id,
                'nom' => (string)$article->titre,
                'url' => '/blog/' . $article->slug,
                'date' => $article->publie_le,
                'prevue' => false,
                'photos' => $presentes,
            ];
        }

        return $parutions;
    }

    /**
     * @param array<int, \App\Model\Entity\Photo> $photos Photos du modèle.
     * @return list<array<string, mixed>>
     */
    protected function instagram(array $photos): array
    {
        $publications = $this->fetchTable('InstagramPublications')->find()
            ->where(['InstagramPublications.statut IN' => [
                StatutPublication::Publiee, StatutPublication::Planifiee, StatutPublication::EnCours,
            ]])
            ->innerJoinWith('Photos', fn($q) => $q->where(['Photos.id IN' => array_keys($photos)]))
            ->contain(['Photos'])
            ->distinct(['InstagramPublications.id'])
            ->orderBy(['InstagramPublications.id' => 'DESC'])
            ->all();
        $parutions = [];

        foreach ($publications as $publication) {
            $parue = $publication->statut === StatutPublication::Publiee;
            $legende = trim((string)$publication->legende);

            $parutions[] = [
                'lieu' => LieuParution::Instagram,
                'id' => (int)$publication->id,
                'nom' => $legende !== '' ? mb_strimwidth($legende, 0, 80, '…') : __('Publication Instagram'),
                'url' => $parue ? $publication->permalien : null,
                'date' => $parue ? $publication->publiee_le : $publication->planifiee_le,
                'prevue' => !$parue,
                'photos' => array_values(array_filter(
                    array_map(fn(Photo $photo): ?Photo => $photos[$photo->id] ?? null, $publication->photos),
                )),
            ];
        }

        return $parutions;
    }
}
