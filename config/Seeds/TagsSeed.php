<?php
declare(strict_types=1);

use Cake\Utility\Text;
use Migrations\BaseSeed;

/**
 * Liste de départ des tags, rangés par famille (sujet, lieu, matériel,
 * technique) pour que la recherche et les filtres de grille les présentent
 * par groupes.
 *
 * Les tags ne doublonnent pas l'arbre d'albums : un album range une série,
 * un tag traverse les séries (un portrait en contre-jour peut être à Tokyo
 * comme en studio). Les lieux reprennent les voyages du portfolio, le
 * matériel les boîtiers et objectifs les plus présents dans les EXIF.
 *
 * Idempotent sans être destructif : un tag dont le slug existe déjà est
 * laissé tel quel, une correction faite depuis l'administration survit donc
 * à une relance.
 *
 *     bin/cake seeds run TagsSeed
 */
class TagsSeed extends BaseSeed
{
    /**
     * @return void
     */
    public function run(): void
    {
        $tags = $this->tags();
        $connexion = $this->getAdapter()->getConnection();
        $existants = $connexion->selectQuery('slug', 'tags')
            ->where(['slug IN' => array_column($tags, 'slug')])
            ->execute()
            ->fetchAll('assoc');
        $existants = array_column($existants, 'slug');

        $maintenant = date('Y-m-d H:i:s');
        $lignes = [];

        foreach ($tags as $tag) {
            if (in_array($tag['slug'], $existants, true)) {
                continue;
            }

            $lignes[] = $tag + ['created' => $maintenant, 'modified' => $maintenant];
        }

        if ($lignes !== []) {
            $this->table('tags')->insert($lignes)->save();
        }
    }

    /**
     * @return list<array{nom: string, slug: string, type: string, description: string|null}>
     */
    protected function tags(): array
    {
        $familles = [
            'sujet' => [
                'Portrait' => 'Visage ou buste, le modèle au centre de l’image.',
                'Beauté' => 'Gros plan, peau, maquillage.',
                'Mode' => 'Le vêtement autant que le modèle.',
                'Lingerie' => null,
                'Nu artistique' => null,
                'Duo' => 'Deux modèles dans l’image.',
                'Kimono' => null,
                'Rue' => 'Photographie de rue, sur le vif.',
                'Architecture' => null,
                'Paysage' => null,
                'Automobile' => null,
                'Moto' => null,
                'Sport' => null,
                'Concert' => null,
                'Danse' => null,
                'Arts martiaux' => null,
            ],
            'lieu' => [
                'Studio' => 'Séance en studio, lumière contrôlée.',
                'Extérieur' => 'Séance en lumière naturelle, hors studio.',
                'Chelles' => null,
                'Paris' => null,
                'Japon' => null,
                'Tokyo' => null,
                'Kyoto' => null,
                'Suzuka' => 'Circuit de Suzuka, Japon.',
                'New York' => null,
                'Corée du Sud' => null,
                'Séoul' => null,
                'Congo' => null,
                'Circuit' => 'Sur piste ou dans le paddock.',
            ],
            'materiel' => [
                'Fujifilm GFX 50S II' => 'Moyen format.',
                'Phase One IQ180' => 'Dos numérique moyen format.',
                'Canon EOS 5D' => 'Mark II, III et IV.',
                'Nikon D780' => null,
                'Nikon D810' => null,
                'Olympus OM-D E-M1' => 'Mark II et III.',
                'Fujinon GF 110 mm f/2' => null,
                'Sigma 85 mm f/1.4' => null,
                'Sigma 50 mm f/1.4 Art' => null,
                'Canon EF 70-200 mm f/2.8' => null,
                'Flash de studio' => null,
            ],
            'technique' => [
                'Contre-jour' => 'Le sujet placé devant la source de lumière.',
                'Lumière naturelle' => null,
                'Clair-obscur' => 'Fort contraste, ombres profondes.',
                'Noir et blanc' => null,
                'Low key' => 'Image dominée par les tons sombres.',
                'High key' => 'Image dominée par les tons clairs.',
                'Faible profondeur de champ' => null,
                'Filé' => 'Sujet net sur un fond flou de mouvement.',
                'Pose longue' => null,
                'Gel de couleur' => 'Lumière colorée par un gel.',
                'Argentique' => null,
            ],
        ];

        $tags = [];

        foreach ($familles as $type => $noms) {
            foreach ($noms as $nom => $description) {
                $tags[] = [
                    'nom' => $nom,
                    'slug' => strtolower(Text::slug($nom)),
                    'type' => $type,
                    'description' => $description,
                ];
            }
        }

        return $tags;
    }
}
