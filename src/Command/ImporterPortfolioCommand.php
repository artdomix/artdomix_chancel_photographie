<?php
declare(strict_types=1);

namespace App\Command;

use App\Model\Entity\Album;
use App\Model\Entity\Photo;
use App\Service\Image\PhotoUploader;
use App\Service\Import\LecteurAncienSite;
use Cake\Command\Command;
use Cake\Console\Arguments;
use Cake\Console\ConsoleIo;
use Cake\Console\ConsoleOptionParser;
use Cake\Http\Client;
use Laminas\Diactoros\UploadedFile;

/**
 * Reprend le portfolio de l'ancien site : ses rubriques deviennent des albums
 * racines, ses albums des sous-albums, et ses photos passent par le pipeline
 * d'import habituel (`PhotoUploader`), comme un envoi depuis l'administration.
 *
 *     bin/cake importer_portfolio                  # import
 *     bin/cake importer_portfolio --simulation     # ce qui serait fait
 *     bin/cake importer_portfolio --album gt6 --parent gt5   # un sous-album
 *
 * Les sous-albums de l'ancien site ne figurent pas sur sa page `/portfolio` :
 * ils se reprennent un par un, en nommant l'album d'ici qui les reçoit.
 *
 * Rejouable : une photo déjà rattachée à son album n'est pas retéléchargée, un
 * album existant (même slug) est complété et rangé dans sa rubrique, jamais
 * recréé ni renommé. Une photo locale de même titre n'est reprise que si ses
 * proportions sont les mêmes : les compteurs des boîtiers repartent de zéro,
 * deux photos peuvent porter le même nom de fichier sans être la même image.
 *
 * Les photos sont prises dans la plus grande taille publiée par l'ancien site
 * (2048 px de grand côté), la même que la plus grande déclinaison d'ici.
 */
class ImporterPortfolioCommand extends Command
{
    /**
     * Dossier de l'ancien site où sont les photos en 2048 px.
     */
    protected const DOSSIER_PHOTOS = '/img/photos/2/';

    protected Client $client;

    protected LecteurAncienSite $lecteur;

    /**
     * Photos déjà traitées pendant cet import, par clé d'identité.
     *
     * @var array<string, int>
     */
    protected array $vues = [];

    /**
     * @var array<string, int>
     */
    protected array $bilan = ['importees' => 0, 'reprises' => 0, 'echecs' => 0];

    /**
     * @param \App\Service\Image\PhotoUploader $uploader Service d'import des photos.
     */
    public function __construct(protected PhotoUploader $uploader)
    {
        parent::__construct();

        $this->lecteur = new LecteurAncienSite();
    }

    /**
     * @return string
     */
    public static function defaultName(): string
    {
        return 'importer_portfolio';
    }

    /**
     * @param \Cake\Console\ConsoleOptionParser $parser Analyseur d'options.
     * @return \Cake\Console\ConsoleOptionParser
     */
    public function buildOptionParser(ConsoleOptionParser $parser): ConsoleOptionParser
    {
        return $parser
            ->setDescription('Reprend les albums et les photos du portfolio de l\'ancien site.')
            ->addOption('source', [
                'help' => 'Adresse de l\'ancien site.',
                'default' => 'https://chancel.art-domix.fr',
            ])
            ->addOption('album', [
                'help' => 'Slug d\'un seul album de l\'ancien site, à importer dans celui de --parent.',
            ])
            ->addOption('parent', [
                'help' => 'Slug de l\'album d\'ici qui reçoit celui de --album. Il doit déjà exister.',
            ])
            ->addOption('simulation', [
                'boolean' => true,
                'help' => 'Lit l\'ancien site et affiche ce qui serait importé, sans rien écrire.',
            ]);
    }

    /**
     * @param \Cake\Console\Arguments $args Arguments.
     * @param \Cake\Console\ConsoleIo $io Entrées/sorties.
     * @return int
     */
    public function execute(Arguments $args, ConsoleIo $io): int
    {
        $source = rtrim((string)$args->getOption('source'), '/');
        $this->client = new Client(['timeout' => 60, 'redirect' => 2]);

        if ($args->getOption('album') !== null || $args->getOption('parent') !== null) {
            return $this->sousAlbum($source, $args, $io);
        }

        $albums = $this->lecteur->albums($this->lire($source . '/portfolio'));

        if ($albums === []) {
            $io->error('Aucun album trouvé sur ' . $source . '/portfolio.');

            return static::CODE_ERROR;
        }

        foreach ($albums as $rang => $album) {
            $page = $this->lire($source . '/albums/view/' . rawurlencode($album['slug']));
            $albums[$rang] += $this->lecteur->album($page);
            $io->out(sprintf(
                '%-10s %-28s %3d photo(s)',
                $album['rubrique'] ?? '—',
                $album['nom'],
                count($albums[$rang]['photos']),
            ));
        }

        if ($args->getOption('simulation')) {
            $io->info('Simulation : rien n\'a été écrit.');

            return static::CODE_SUCCESS;
        }

        $rubriques = [];

        foreach ($albums as $album) {
            $parent = null;

            if ($album['rubrique'] !== null) {
                $rubriques[$album['rubrique']] ??= $this->rubrique($album['rubrique']);
                $parent = $rubriques[$album['rubrique']];
            }

            $couverture = $this->importerAlbum($source, $album, $parent, $io);

            // La rubrique prend pour couverture celle de son premier album.
            if ($parent !== null && $parent->cover_photo_id === null && $couverture !== null) {
                $parent->cover_photo_id = $couverture;
                $this->fetchTable('Albums')->saveOrFail($parent);
            }
        }

        return $this->conclure($io);
    }

    /**
     * Importe un seul album, rangé dans un album existant.
     *
     * @param string $source Ancien site.
     * @param \Cake\Console\Arguments $args Arguments.
     * @param \Cake\Console\ConsoleIo $io Entrées/sorties.
     * @return int
     */
    protected function sousAlbum(string $source, Arguments $args, ConsoleIo $io): int
    {
        $slug = trim((string)$args->getOption('album'));
        $slugParent = mb_strtolower(trim((string)$args->getOption('parent')));

        if ($slug === '' || $slugParent === '') {
            $io->error('--album et --parent vont ensemble : lequel importer, et dans lequel le ranger.');

            return static::CODE_ERROR;
        }

        $parent = $this->fetchTable('Albums')->find()->where(['Albums.slug' => $slugParent])->first();

        // Pas de création à la volée : une faute de frappe ferait naître une
        // rubrique fantôme à la racine du portfolio.
        if (!$parent instanceof Album) {
            $io->error(sprintf('Aucun album « %s » ici pour recevoir « %s ».', $slugParent, $slug));

            return static::CODE_ERROR;
        }

        $page = $this->lire($source . '/albums/view/' . rawurlencode($slug));
        $entete = $this->lecteur->entete($page);
        $contenu = $this->lecteur->album($page);

        if ($entete === null || $contenu['photos'] === []) {
            $io->error(sprintf('Album « %s » introuvable ou vide sur %s.', $slug, $source));

            return static::CODE_ERROR;
        }

        $album = ['slug' => $slug] + $entete + $contenu;
        $io->out(sprintf('%s > %s : %d photo(s)', $parent->nom, $album['nom'], count($album['photos'])));

        if ($args->getOption('simulation')) {
            $io->info('Simulation : rien n\'a été écrit.');

            return static::CODE_SUCCESS;
        }

        $this->importerAlbum($source, $album, $parent, $io);

        return $this->conclure($io);
    }

    /**
     * Importe les photos d'un album, puis l'album lui-même.
     *
     * @param string $source Ancien site.
     * @param array<string, mixed> $album Album lu sur l'ancien site.
     * @param \App\Model\Entity\Album|null $parent Album qui le reçoit.
     * @param \Cake\Console\ConsoleIo $io Entrées/sorties.
     * @return int|null Photo de couverture.
     */
    protected function importerAlbum(string $source, array $album, ?Album $parent, ConsoleIo $io): ?int
    {
        $io->out('');
        $io->out('<info>' . $album['nom'] . '</info>');

        $ids = [];

        foreach ($album['photos'] as $photo) {
            $id = $this->photo($source, $photo['nom'], $photo['fichier'], $album['nom'], $album['slug'], $io);

            if ($id !== null && !in_array($id, $ids, true)) {
                $ids[] = $id;
            }
        }

        $couverture = $this->couverture($source, $album, $ids, $io);
        $this->rattacher($this->album($album, $parent, $couverture), $ids);

        return $couverture;
    }

    /**
     * @param \Cake\Console\ConsoleIo $io Entrées/sorties.
     * @return int Code de sortie : en erreur si une photo a manqué.
     */
    protected function conclure(ConsoleIo $io): int
    {
        $io->out('');
        $io->success(sprintf(
            '%d photo(s) importée(s), %d reprise(s) de la photothèque, %d échec(s).',
            $this->bilan['importees'],
            $this->bilan['reprises'],
            $this->bilan['echecs'],
        ));

        return $this->bilan['echecs'] > 0 ? static::CODE_ERROR : static::CODE_SUCCESS;
    }

    /**
     * Album racine d'une rubrique, créé s'il n'existe pas.
     *
     * @param string $nom Nom de la rubrique.
     * @return \App\Model\Entity\Album
     */
    protected function rubrique(string $nom): Album
    {
        $albums = $this->fetchTable('Albums');
        $existant = $albums->find()->where(['Albums.nom' => $nom, 'Albums.parent_id IS' => null])->first();

        if ($existant instanceof Album) {
            return $existant;
        }

        /** @var \App\Model\Entity\Album $rubrique */
        $rubrique = $albums->newEntity(['nom' => $nom, 'visibilite' => 'public', 'actif' => true]);

        return $albums->saveOrFail($rubrique);
    }

    /**
     * Album de l'ancien site : complété et rangé dans sa rubrique s'il existe
     * déjà, créé sinon. Un nom ou un texte déjà saisis ici ne sont pas écrasés.
     *
     * @param array<string, mixed> $donnees Album lu sur l'ancien site.
     * @param \App\Model\Entity\Album|null $parent Rubrique.
     * @param int|null $couverture Photo de couverture.
     * @return \App\Model\Entity\Album
     */
    protected function album(array $donnees, ?Album $parent, ?int $couverture): Album
    {
        $albums = $this->fetchTable('Albums');
        $slug = mb_strtolower((string)$donnees['slug']);

        /** @var \App\Model\Entity\Album $album */
        $album = $albums->find()->where(['Albums.slug' => $slug])->first()
            ?? $albums->newEntity(['nom' => $donnees['nom'], 'visibilite' => 'public', 'actif' => true]);

        if ($album->isNew()) {
            $album->slug = $slug;
        }

        if (empty($album->description) && !empty($donnees['description'])) {
            $album->description = $donnees['description'];
        }

        if ($album->cover_photo_id === null) {
            $album->cover_photo_id = $couverture;
        }

        // Le TreeBehavior range l'album à la fin des enfants de sa rubrique :
        // traités dans l'ordre de l'ancien site, ils en gardent l'ordre.
        $album->parent_id = $parent?->id;

        return $albums->saveOrFail($album);
    }

    /**
     * Rattache les photos à l'album, à la suite de celles qu'il a déjà.
     *
     * @param \App\Model\Entity\Album $album Album.
     * @param list<int> $ids Photos, dans l'ordre.
     * @return void
     */
    protected function rattacher(Album $album, array $ids): void
    {
        $liaisons = $this->fetchTable('AlbumsPhotos');
        $presentes = $liaisons->find('list', keyField: 'photo_id', valueField: 'ordre')
            ->where(['album_id' => $album->id])
            ->toArray();
        $ordre = $presentes === [] ? 0 : max($presentes) + 1;

        foreach ($ids as $id) {
            if (array_key_exists($id, $presentes)) {
                continue;
            }

            $liaisons->saveOrFail($liaisons->newEntity([
                'album_id' => $album->id,
                'photo_id' => $id,
                'ordre' => $ordre++,
            ]));
        }
    }

    /**
     * Couverture de l'album : la même photo que sur l'ancien site. Quand elle
     * ne fait pas partie de la galerie, elle est importée hors ligne, pour ne
     * servir que de couverture et ne pas apparaître dans les grilles.
     *
     * @param string $source Ancien site.
     * @param array<string, mixed> $album Album lu sur l'ancien site.
     * @param list<int> $ids Photos de l'album.
     * @param \Cake\Console\ConsoleIo $io Entrées/sorties.
     * @return int|null
     */
    protected function couverture(string $source, array $album, array $ids, ConsoleIo $io): ?int
    {
        foreach ($album['photos'] as $photo) {
            if ($photo['fichier'] === $album['couverture']) {
                $identite = $this->lecteur->identite($photo['nom'], $photo['fichier'], $album['nom']);

                return $this->vues[$identite['cle']] ?? ($ids[0] ?? null);
            }
        }

        // Album sans bandeau : sa première photo en tient lieu.
        if ($album['couverture'] === '') {
            return $ids[0] ?? null;
        }

        $titre = $album['nom'] . ' — couverture';
        $existante = $this->fetchTable('Photos')->find()->where(['Photos.titre' => $titre])->first();

        if ($existante instanceof Photo) {
            return $existante->id;
        }

        return $this->telecharger($source, $album['couverture'], $titre, false, $io) ?? ($ids[0] ?? null);
    }

    /**
     * Photo d'un album : reprise si elle est déjà là, importée sinon.
     *
     * @param string $source Ancien site.
     * @param string $nom Nom de fichier d'origine.
     * @param string $fichier Fichier sur l'ancien site.
     * @param string $nomAlbum Nom de l'album.
     * @param string $slugAlbum Slug de l'album sur l'ancien site.
     * @param \Cake\Console\ConsoleIo $io Entrées/sorties.
     * @return int|null
     */
    protected function photo(
        string $source,
        string $nom,
        string $fichier,
        string $nomAlbum,
        string $slugAlbum,
        ConsoleIo $io,
    ): ?int {
        $identite = $this->lecteur->identite($nom, $fichier, $nomAlbum);

        if (isset($this->vues[$identite['cle']])) {
            return $this->vues[$identite['cle']];
        }

        $photos = $this->fetchTable('Photos');

        // Import rejoué : la photo est déjà dans son album, inutile de la
        // retélécharger.
        $dejaRangee = $photos->find()
            ->where(['Photos.titre' => $identite['titre']])
            ->matching('Albums', fn($q) => $q->where(['Albums.slug' => mb_strtolower($slugAlbum)]))
            ->first();

        if ($dejaRangee instanceof Photo) {
            return $this->vues[$identite['cle']] = $dejaRangee->id;
        }

        $id = $this->telecharger($source, $fichier, $identite['titre'], true, $io);

        if ($id !== null) {
            $this->vues[$identite['cle']] = $id;
        }

        return $id;
    }

    /**
     * Télécharge une photo de l'ancien site et la fait passer par le pipeline
     * d'import, sauf si la photothèque a déjà la même (même titre, mêmes
     * proportions).
     *
     * @param string $source Ancien site.
     * @param string $fichier Fichier sur l'ancien site.
     * @param string $titre Titre de la photo.
     * @param bool $enLigne Photo visible sur le site.
     * @param \Cake\Console\ConsoleIo $io Entrées/sorties.
     * @return int|null
     */
    protected function telecharger(string $source, string $fichier, string $titre, bool $enLigne, ConsoleIo $io): ?int
    {
        $reponse = $this->client->get($source . self::DOSSIER_PHOTOS . rawurlencode($fichier));

        if (!$reponse->isOk() || !str_starts_with($reponse->getHeaderLine('Content-Type'), 'image/')) {
            $io->warning(sprintf('  %s : téléchargement impossible (HTTP %d).', $titre, $reponse->getStatusCode()));
            $this->bilan['echecs']++;

            return null;
        }

        $temporaire = (string)tempnam(TMP, 'import');
        file_put_contents($temporaire, $reponse->getStringBody());

        try {
            $existante = $this->memePhoto($titre, $temporaire);

            if ($existante !== null) {
                $io->out('  = ' . $titre . ' (déjà dans la photothèque)');
                $this->bilan['reprises']++;

                return $existante;
            }

            $resultat = $this->uploader->importer(
                new UploadedFile($temporaire, (int)filesize($temporaire), UPLOAD_ERR_OK, $titre . '.jpg', 'image/jpeg'),
                ['titre' => $titre, 'actif' => $enLigne],
            );
        } finally {
            if (file_exists($temporaire)) {
                unlink($temporaire);
            }
        }

        if (!$resultat->reussi || $resultat->photo === null) {
            $io->warning('  ' . $titre . ' : ' . implode(' ', $resultat->erreurs));
            $this->bilan['echecs']++;

            return null;
        }

        $io->out('  + ' . $titre);
        $this->bilan['importees']++;

        return $resultat->photo->id;
    }

    /**
     * Photo de la photothèque qui porte ce titre et les mêmes proportions que
     * le fichier téléchargé.
     *
     * @param string $titre Titre cherché.
     * @param string $chemin Fichier téléchargé.
     * @return int|null
     */
    protected function memePhoto(string $titre, string $chemin): ?int
    {
        $taille = @getimagesize($chemin);

        if ($taille === false || $taille[1] === 0) {
            return null;
        }

        $ratio = $taille[0] / $taille[1];
        $candidates = $this->fetchTable('Photos')->find()
            ->where(['Photos.titre' => $titre, 'Photos.largeur >' => 0, 'Photos.hauteur >' => 0])
            ->all();

        foreach ($candidates as $candidate) {
            if (abs($candidate->largeur / $candidate->hauteur - $ratio) < 0.01) {
                return $candidate->id;
            }
        }

        return null;
    }

    /**
     * @param string $url Page à lire.
     * @return string
     */
    protected function lire(string $url): string
    {
        $reponse = $this->client->get($url);

        return $reponse->isOk() ? $reponse->getStringBody() : '';
    }
}
