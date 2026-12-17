<?php
declare(strict_types=1);

use Migrations\BaseSeed;

/**
 * Vidéos de l'ancien site (chancel.art-domix.fr/videos) : trois sur Vimeo, et
 * une hébergée par le site, dont le fichier MP4 n'est pas dans le dépôt. Il se
 * dépose à part dans `webroot/media/videos/` (voir le README).
 *
 * « Backstage shooting R6 », vidéo du bloc « Vidéo » de l'accueil du site
 * Inspiration, devient la vidéo principale de l'accueil, seulement si aucune
 * autre ne l'est déjà : relancer le seed ne défait pas un choix fait depuis
 * l'administration. Une vidéo déjà présente (même plateforme, même
 * identifiant) n'est pas réécrite ; elle reçoit seulement son type s'il lui
 * manque.
 *
 * Les textes reprennent ceux de l'ancien site, sans ses liens vers des pages
 * qui n'existent plus ; la date de création est celle de la mise en ligne sur
 * Vimeo, pour que la page des vidéos garde leur ordre.
 *
 *     bin/cake seeds run VideosSeed
 */
class VideosSeed extends BaseSeed
{
    /**
     * @return void
     */
    public function run(): void
    {
        $connexion = $this->getAdapter()->getConnection();
        $types = $this->types();
        $principaleExiste = (bool)$connexion->selectQuery('id', 'videos')
            ->where(['principale' => true])
            ->execute()
            ->fetch('assoc');
        $maintenant = date('Y-m-d H:i:s');

        foreach ($this->videos() as $video) {
            $typeId = $types[$video['type']];
            unset($video['type']);

            $existante = $connexion->selectQuery(['id', 'typevideo_id'], 'videos')
                ->where(['plateforme' => $video['plateforme'], 'video_ref' => $video['video_ref']])
                ->execute()
                ->fetch('assoc');

            if ($existante) {
                if ($existante['typevideo_id'] === null) {
                    $connexion->updateQuery('videos')
                        ->set(['typevideo_id' => $typeId])
                        ->where(['id' => $existante['id']])
                        ->execute();
                }

                continue;
            }

            $principale = !$principaleExiste && $video['video_ref'] === '240914447';
            $principaleExiste = $principaleExiste || $principale;

            $this->table('videos')->insert($video + [
                'typevideo_id' => $typeId,
                'actif' => true,
                'principale' => $principale,
                'modified' => $maintenant,
            ])->save();
        }
    }

    /**
     * Types de vidéo, créés s'ils manquent : slug => identifiant.
     *
     * @return array<string, int>
     */
    protected function types(): array
    {
        $connexion = $this->getAdapter()->getConnection();
        $types = ['backstage' => 'Backstage', 'retouche' => 'Retouche', 'musique' => 'Musique'];
        $ids = [];

        foreach ($types as $slug => $nom) {
            $ligne = $connexion->selectQuery('id', 'typevideos')
                ->where(['slug' => $slug])
                ->execute()
                ->fetch('assoc');

            if (!$ligne) {
                $maintenant = date('Y-m-d H:i:s');
                $this->table('typevideos')->insert([
                    'nom' => $nom,
                    'slug' => $slug,
                    'created' => $maintenant,
                    'modified' => $maintenant,
                ])->save();
                $ligne = $connexion->selectQuery('id', 'typevideos')
                    ->where(['slug' => $slug])
                    ->execute()
                    ->fetch('assoc');
            }

            $ids[$slug] = (int)$ligne['id'];
        }

        return $ids;
    }

    /**
     * @return list<array<string, mixed>>
     */
    protected function videos(): array
    {
        return [
            [
                'titre' => 'Backstage shooting R6',
                'slug' => 'backstage-shooting-r6',
                'description' => 'Les coulisses d’une séance photo autour d’une Yamaha R6.',
                'plateforme' => 'vimeo',
                'video_ref' => '240914447',
                'duree' => 137,
                'type' => 'backstage',
                'created' => '2017-11-01 18:41:34',
            ],
            [
                'titre' => 'Backstage Focus RS',
                'slug' => 'backstage-focus-rs',
                'description' => 'Les coulisses d’une séance photo avec la Ford Focus RS.'
                    . "\nMusique : Aso — Illa-Soul.",
                'plateforme' => 'vimeo',
                'video_ref' => '191232590',
                'duree' => 157,
                'type' => 'backstage',
                'created' => '2016-11-11 18:47:26',
            ],
            [
                'titre' => 'Retouche Mercedes Classe A',
                'slug' => 'retouche-mercedes-classe-a',
                'description' => 'La retouche d’une photo de Mercedes Classe A, en accéléré.'
                    . "\nMusique : P.R — Missing Years, avec Aisha Mars.",
                'plateforme' => 'vimeo',
                'video_ref' => '84546815',
                'duree' => 184,
                'type' => 'retouche',
                'created' => '2014-01-19 19:07:26',
            ],
            [
                'titre' => 'Ed Sheeran — Shape of You, au piano par Lucien Hua',
                'slug' => 'ed-sheeran-shape-of-you-piano-lucien-hua',
                'description' => 'Reprise au piano par Lucien Hua.'
                    . "\nLieu : le restaurant Le Boezil. Logo : Viet Hoa.",
                'plateforme' => 'fichier',
                'video_ref' => 'lucien-hua.mp4',
                'duree' => 297,
                'type' => 'musique',
                // Date de dépôt du fichier sur l'ancien site.
                'created' => '2020-05-14 14:11:49',
            ],
        ];
    }
}
