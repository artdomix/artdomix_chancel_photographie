<?php
declare(strict_types=1);

namespace App\Service\Diffusion;

use App\Model\Entity\Autorisation;
use App\Model\Entity\Shooting;
use App\Model\Enum\AccordPhoto;
use App\Model\Enum\EtapeGalerie;
use App\Model\Enum\EtatDiffusion;
use App\Model\Enum\UsageDiffusion;
use Cake\I18n\Date;
use Cake\I18n\DateTime;
use Cake\ORM\Locator\LocatorAwareTrait;
use Cake\ORM\Query\SelectQuery;

/**
 * Dit si une photo peut être diffusée, et enregistre ce que le modèle décide.
 *
 * Une photo appartient à une séance par les galeries et les albums qui lui sont
 * reliés. Les photos sans séance ne sont pas concernées : le site ne sait pas
 * qui y figure.
 */
class AccordsDiffusion
{
    use LocatorAwareTrait;

    /**
     * État de chaque photo pour un usage. Celles qui ne relèvent d'aucune
     * séance avec modèle sont absentes du résultat.
     *
     * @param list<int> $photoIds Photos à examiner.
     * @param \App\Model\Enum\UsageDiffusion $usage Usage envisagé.
     * @return array<int, \App\Model\Enum\EtatDiffusion>
     */
    public function etats(array $photoIds, UsageDiffusion $usage): array
    {
        return $photoIds === [] ? [] : $this->etatsDesLiens($this->liens(['photo_id IN' => $photoIds]), $usage);
    }

    /**
     * États des photos d'une séance, au regard d'elle seule.
     *
     * @param \App\Model\Entity\Shooting $seance Séance.
     * @param \App\Model\Enum\UsageDiffusion $usage Usage envisagé.
     * @return array<int, \App\Model\Enum\EtatDiffusion>
     */
    public function etatsDeLaSeance(Shooting $seance, UsageDiffusion $usage): array
    {
        // Les épreuves ne sont pas destinées à paraître : les compter noierait
        // les photos finales parmi des « en attente » qui n'attendent rien.
        return $this->etatsDesLiens($this->liens(['s.id' => $seance->id], false), $usage);
    }

    /**
     * Photos visibles sur le site alors que le modèle les a refusées.
     *
     * @param \App\Model\Entity\Shooting|null $seance Restreindre à une séance.
     * @return list<int>
     */
    public function refuseesEnLigne(?Shooting $seance = null): array
    {
        $conditions = ['photo_id IN' => $this->fetchTable('Photos')->find('auPortfolio')->select(['Photos.id'])];

        if ($seance !== null) {
            $conditions['s.id'] = $seance->id;
        }

        return array_keys(array_filter(
            $this->etatsDesLiens($this->liens($conditions), UsageDiffusion::Site),
            fn(EtatDiffusion $etat): bool => $etat === EtatDiffusion::Refuse,
        ));
    }

    /**
     * Photos sur lesquelles le modèle peut se prononcer : celles qu'on lui a
     * livrées, celles déjà publiques, et celles qu'il a déjà tranchées.
     *
     * Un album privé n'y figure pas : le relier à la séance ne doit pas suffire
     * à montrer des photos que le photographe n'a pas encore livrées.
     *
     * @param \App\Model\Entity\Shooting $seance Séance avec son modèle.
     * @return \Cake\ORM\Query\SelectQuery
     */
    public function photosATrancher(Shooting $seance): SelectQuery
    {
        $galeries = $this->fetchTable('Galeries')->find()
            ->select(['Galeries.id'])
            ->where([
                'Galeries.shooting_id' => $seance->id,
                'Galeries.client_id' => (int)$seance->modele->user_id,
                'Galeries.actif' => true,
                'Galeries.etape !=' => EtapeGalerie::Epreuves,
                'OR' => ['Galeries.expires_at IS' => null, 'Galeries.expires_at >' => DateTime::now()],
            ]);
        $albums = $this->fetchTable('AlbumsShootings')->find()
            ->select(['AlbumsShootings.album_id'])
            ->where(['AlbumsShootings.shooting_id' => $seance->id]);
        $publics = $this->fetchTable('Albums')->find('publics')
            ->select(['Albums.id'])
            ->where(['Albums.id IN' => $albums]);
        $deLaSeance = array_column($this->liens(['s.id' => $seance->id]), 'photo_id');

        return $this->fetchTable('Photos')->find()
            ->where(['OR' => [
                ['Photos.id IN' => $this->fetchTable('GaleriesPhotos')->find()
                    ->select(['GaleriesPhotos.photo_id'])
                    ->where(['GaleriesPhotos.galerie_id IN' => $galeries])],
                ['Photos.actif' => true, 'Photos.id IN' => $this->fetchTable('AlbumsPhotos')->find()
                    ->select(['AlbumsPhotos.photo_id'])
                    ->where(['AlbumsPhotos.album_id IN' => $publics])],
                ['Photos.id IN' => $this->fetchTable('PhotosAccords')->find()
                    ->select(['PhotosAccords.photo_id'])
                    ->where([
                        'PhotosAccords.modele_id' => (int)$seance->modele_id,
                        'PhotosAccords.photo_id IN' => $deLaSeance ?: [0],
                    ])],
            ]])
            ->orderBy(['Photos.id' => 'ASC']);
    }

    /**
     * Photos des séances d'un modèle, quelle que soit la séance.
     *
     * @param int $modeleId Identifiant du modèle.
     * @return list<int>
     */
    public function photosDuModele(int $modeleId): array
    {
        return array_values(array_unique(array_column($this->liens(['s.modele_id' => $modeleId]), 'photo_id')));
    }

    /**
     * Range les photos à trancher par album public de la séance, dans l'ordre
     * de l'album ; celles qui n'en ont pas forment un dernier groupe.
     *
     * Une photo présente dans deux albums n'apparaît que dans le premier : ses
     * boutons se remplacent sur place, ils doivent être uniques dans la page.
     *
     * @param \App\Model\Entity\Shooting $seance Séance.
     * @param list<\App\Model\Entity\Photo> $photos Photos à trancher.
     * @return list<array{album: \App\Model\Entity\Album|null, photos: list<\App\Model\Entity\Photo>}>
     */
    public function parAlbum(Shooting $seance, array $photos): array
    {
        if ($photos === []) {
            return [];
        }

        $parId = [];

        foreach ($photos as $photo) {
            $parId[$photo->id] = $photo;
        }

        $albums = $this->fetchTable('Albums')->find('publics')
            ->innerJoinWith('Shootings', fn(SelectQuery $q) => $q->where(['Shootings.id' => $seance->id]))
            ->orderBy(['Albums.lft' => 'ASC'])
            ->all();
        $groupes = [];

        foreach ($albums as $album) {
            $ids = $this->fetchTable('AlbumsPhotos')->find()
                ->select(['photo_id'])
                ->where(['album_id' => $album->id, 'photo_id IN' => array_keys($parId)])
                ->orderBy(['ordre' => 'ASC', 'photo_id' => 'ASC'])
                ->all()
                ->extract('photo_id')
                ->toList();
            $dansLAlbum = [];

            foreach ($ids as $id) {
                if (isset($parId[$id])) {
                    $dansLAlbum[] = $parId[$id];
                    unset($parId[$id]);
                }
            }

            if ($dansLAlbum !== []) {
                $groupes[] = ['album' => $album, 'photos' => $dansLAlbum];
            }
        }

        if ($parId !== []) {
            $groupes[] = ['album' => null, 'photos' => array_values($parId)];
        }

        return $groupes;
    }

    /**
     * Choix déjà faits par un modèle.
     *
     * @param int $modeleId Identifiant du modèle.
     * @return array<int, \App\Model\Enum\AccordPhoto>
     */
    public function choix(int $modeleId): array
    {
        return $this->fetchTable('PhotosAccords')->find()
            ->where(['modele_id' => $modeleId])
            ->all()
            ->combine('photo_id', 'accord')
            ->toArray();
    }

    /**
     * @param int $modeleId Identifiant du modèle.
     * @param int $photoId Identifiant de la photo.
     * @param \App\Model\Enum\AccordPhoto $accord Choix.
     * @return void
     */
    public function decider(int $modeleId, int $photoId, AccordPhoto $accord): void
    {
        $accords = $this->fetchTable('PhotosAccords');
        $ligne = $accords->find()->where(['modele_id' => $modeleId, 'photo_id' => $photoId])->first()
            ?? $accords->newEntity(['modele_id' => $modeleId, 'photo_id' => $photoId]);
        $ligne->set('accord', $accord);
        $accords->saveOrFail($ligne);
    }

    /**
     * Enregistre une signature. Les contrôles de saisie sont déjà passés.
     *
     * @param \App\Model\Entity\Shooting $seance Séance avec son modèle.
     * @param \App\Model\Entity\Autorisation $autorisation Choix du modèle.
     * @param string|null $ip Adresse du signataire.
     * @return void
     */
    public function signer(Shooting $seance, Autorisation $autorisation, ?string $ip): void
    {
        $maintenant = DateTime::now();
        $autorisation->patch([
            'shooting_id' => $seance->id,
            'modele_id' => $seance->modele_id,
            'user_id' => $seance->modele->user_id,
            'expire_le' => Date::today()->addYears((int)$autorisation->duree_annees),
            'signee_le' => $maintenant,
            'ip' => $ip,
        ], ['guard' => false]);
        $autorisation->texte = (new TexteAutorisation())->signe($seance, $autorisation, $maintenant);
        $this->fetchTable('Autorisations')->saveOrFail($autorisation);
    }

    /**
     * @param list<array{photo_id: int, shooting_id: int, modele_id: int}> $liens Photos et séances.
     * @param \App\Model\Enum\UsageDiffusion $usage Usage envisagé.
     * @return array<int, \App\Model\Enum\EtatDiffusion>
     */
    protected function etatsDesLiens(array $liens, UsageDiffusion $usage): array
    {
        if ($liens === []) {
            return [];
        }

        $modeles = array_values(array_unique(array_column($liens, 'modele_id')));
        $autorisations = [];
        $choix = [];

        // Croissant : la dernière signature écrase les précédentes.
        $signees = $this->fetchTable('Autorisations')->find()
            ->where(['modele_id IN' => $modeles, 'shooting_id IS NOT' => null])
            ->orderBy(['id' => 'ASC'])
            ->all();

        foreach ($signees as $autorisation) {
            $autorisations[$autorisation->shooting_id . '-' . $autorisation->modele_id] = $autorisation;
        }

        foreach ($modeles as $modele) {
            $choix[$modele] = $this->choix($modele);
        }

        $etats = [];

        foreach ($liens as $lien) {
            $etat = $this->etat(
                $autorisations[$lien['shooting_id'] . '-' . $lien['modele_id']] ?? null,
                $choix[$lien['modele_id']][$lien['photo_id']] ?? null,
                $usage,
            );
            $etats[$lien['photo_id']] = $etat->leMoinsFavorable($etats[$lien['photo_id']] ?? null);
        }

        return $etats;
    }

    /**
     * Ne pas avoir répondu n'est pas refuser : seul ce que la personne a
     * exprimé — photo refusée, usage non coché, autorisation retirée — bloque.
     *
     * @param \App\Model\Entity\Autorisation|null $autorisation Dernière signature.
     * @param \App\Model\Enum\AccordPhoto|null $choix Choix pour la photo.
     * @param \App\Model\Enum\UsageDiffusion $usage Usage envisagé.
     * @return \App\Model\Enum\EtatDiffusion
     */
    protected function etat(?Autorisation $autorisation, ?AccordPhoto $choix, UsageDiffusion $usage): EtatDiffusion
    {
        if ($choix === AccordPhoto::Refuse || $autorisation?->estRetiree()) {
            return EtatDiffusion::Refuse;
        }

        if ($autorisation === null || $autorisation->estExpiree()) {
            return EtatDiffusion::Manquant;
        }

        if (!in_array($usage, $autorisation->listeUsages(), true)) {
            return EtatDiffusion::Refuse;
        }

        return $choix === AccordPhoto::Accepte ? EtatDiffusion::Accorde : EtatDiffusion::Manquant;
    }

    /**
     * Couples photo / séance, pour les séances qui ont un modèle.
     *
     * @param array<string, mixed> $conditions Restriction, sur `photo_id` ou la séance `s`.
     * @param bool $avecEpreuves Inclure les galeries d'épreuves.
     * @return list<array{photo_id: int, shooting_id: int, modele_id: int}>
     */
    protected function liens(array $conditions, bool $avecEpreuves = true): array
    {
        $sources = [
            'GaleriesPhotos' => ['galeries', 'l.id = GaleriesPhotos.galerie_id'],
            'AlbumsPhotos' => ['albums_shootings', 'l.album_id = AlbumsPhotos.album_id'],
        ];
        $liens = [];

        foreach ($sources as $alias => [$table, $jointure]) {
            $filtre = ['s.modele_id IS NOT' => null];

            if (!$avecEpreuves && $alias === 'GaleriesPhotos') {
                $filtre['l.etape !='] = EtapeGalerie::Epreuves->value;
            }

            foreach ($conditions as $champ => $valeur) {
                $filtre[str_replace('photo_id', $alias . '.photo_id', $champ)] = $valeur;
            }

            $lignes = $this->fetchTable($alias)->find()
                ->select(['photo' => $alias . '.photo_id', 'seance' => 's.id', 'modele' => 's.modele_id'])
                ->join([
                    'l' => ['table' => $table, 'type' => 'INNER', 'conditions' => $jointure],
                    's' => ['table' => 'shootings', 'type' => 'INNER', 'conditions' => 's.id = l.shooting_id'],
                ])
                ->where($filtre)
                ->disableHydration()
                ->all();

            foreach ($lignes as $ligne) {
                $liens[] = [
                    'photo_id' => (int)$ligne['photo'],
                    'shooting_id' => (int)$ligne['seance'],
                    'modele_id' => (int)$ligne['modele'],
                ];
            }
        }

        return $liens;
    }
}
