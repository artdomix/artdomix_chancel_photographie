<?php
declare(strict_types=1);

use Migrations\BaseSeed;

/**
 * Pose les tags de matériel (créés par TagsSeed) sur les photos dont les EXIF
 * nomment le boîtier ou l'objectif.
 *
 * Les EXIF écrivent le même matériel de plusieurs façons (« Canon EOS 5D
 * Mark III », « SIGMA 85mm F1.4 EX DG HSM » ou « Sigma 85mm F1.4 EX DG HSM
 * (Canon EF) »), d'où une correspondance par motif plutôt qu'une égalité.
 * La comparaison suit la collation de la colonne, insensible à la casse.
 *
 * Seulement additif : une liaison déjà présente est ignorée, un tag retiré
 * à la main d'une photo y revient en revanche si on relance le seed. Le tag
 * « Flash de studio » n'est pas posé, les EXIF ne le disent pas.
 *
 *     bin/cake seeds run TagsMaterielSeed
 */
class TagsMaterielSeed extends BaseSeed
{
    /**
     * Slug du tag => [colonne EXIF, motif LIKE].
     *
     * @var array<string, array{0: string, 1: string}>
     */
    protected const CORRESPONDANCES = [
        'fujifilm-gfx-50s-ii' => ['apn', 'GFX50S II%'],
        'phase-one-iq180' => ['apn', 'IQ180%'],
        'canon-eos-5d' => ['apn', 'Canon EOS 5D%'],
        'nikon-d780' => ['apn', 'NIKON D780%'],
        'nikon-d810' => ['apn', 'NIKON D810%'],
        'olympus-om-d-e-m1' => ['apn', 'E-M1%'],
        'fujinon-gf-110-mm-f-2' => ['objectif', '%GF110mm F2%'],
        'sigma-85-mm-f-1-4' => ['objectif', 'Sigma 85mm F1.4%'],
        'sigma-50-mm-f-1-4-art' => ['objectif', 'Sigma 50mm F1.4 DG HSM | A%'],
        'canon-ef-70-200-mm-f-2-8' => ['objectif', 'EF70-200mm f/2.8%'],
    ];

    /**
     * @return void
     */
    public function run(): void
    {
        foreach (self::CORRESPONDANCES as $slug => [$colonne, $motif]) {
            $this->execute(
                'INSERT INTO photos_tags (photo_id, tag_id)
                SELECT e.photo_id, t.id
                FROM exifs e
                JOIN tags t ON t.slug = ?
                LEFT JOIN photos_tags pt ON pt.photo_id = e.photo_id AND pt.tag_id = t.id
                WHERE e.' . $colonne . ' LIKE ? AND pt.id IS NULL',
                [$slug, $motif],
            );
        }
    }
}
