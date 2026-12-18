<?php
declare(strict_types=1);

namespace App\Command;

use App\Model\Entity\CategorieMoodboard;
use App\Model\Entity\Moodboard;
use App\Model\Enum\Plateforme;
use App\Model\Enum\ThemeMoodboard;
use App\Model\Enum\TypeMoodboard;
use App\Model\Enum\Visibilite;
use App\Service\Image\PhotoUploader;
use App\Service\Import\LecteurInspiration;
use App\Service\Video\LienVideo;
use Cake\Command\Command;
use Cake\Console\Arguments;
use Cake\Console\ConsoleIo;
use Cake\Console\ConsoleOptionParser;
use Cake\Http\Client;
use Laminas\Diactoros\UploadedFile;

/**
 * Reprend le portfolio d'Inspiration en moodboards : chaque série devient un
 * moodboard, chaque catégorie une catégorie de moodboards.
 *
 *     bin/cake importer_inspiration                    # import complet
 *     bin/cake importer_inspiration --simulation       # ce qui serait fait
 *     bin/cake importer_inspiration --serie rouge      # une seule série
 *     bin/cake importer_inspiration --limite 10        # 10 images par série
 *     bin/cake importer_inspiration --textes           # descriptions et vidéos seules
 *
 * Ce sont des planches de référence, souvent faites d'images d'autres
 * photographes : les moodboards sont créés **privés**, et leurs photos
 * **inactives** — elles n'apparaissent ni au portfolio, ni dans la recherche,
 * ni dans le plan du site. Seul le moodboard les montre.
 *
 * Rejouable : une image déjà importée (même `photos.origine`) n'est pas
 * retéléchargée, un moodboard existant (même slug) est complété sans toucher à
 * son thème, sa visibilité ni son destinataire, réglés depuis l'admin. Sa
 * description et ses vidéos ne sont remplies que s'il n'en a pas.
 */
class ImporterInspirationCommand extends Command
{
    protected const SOURCE = 'https://inspiration.art-domix.fr';

    protected Client $client;

    protected LecteurInspiration $lecteur;

    /**
     * Télécharger les vidéos hébergées par WordPress.
     */
    protected bool $avecFichiers = false;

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

        $this->lecteur = new LecteurInspiration();
    }

    /**
     * @return string
     */
    public static function defaultName(): string
    {
        return 'importer_inspiration';
    }

    /**
     * @param \Cake\Console\ConsoleOptionParser $parser Analyseur d'options.
     * @return \Cake\Console\ConsoleOptionParser
     */
    public function buildOptionParser(ConsoleOptionParser $parser): ConsoleOptionParser
    {
        return $parser
            ->setDescription("Importe le portfolio d'Inspiration en moodboards et catégories.")
            ->addOption('source', [
                'help' => 'Adresse du site WordPress.',
                'default' => self::SOURCE,
            ])
            ->addOption('serie', [
                'help' => "N'importer que la série de ce slug.",
            ])
            ->addOption('limite', [
                'help' => "Nombre maximal d'images par série (0 : toutes).",
                'default' => '0',
            ])
            ->addOption('textes', [
                'help' => 'Ne compléter que les descriptions et les vidéos des moodboards déjà importés.',
                'boolean' => true,
            ])
            ->addOption('fichiers', [
                'help' => 'Télécharger aussi les vidéos hébergées par WordPress (MP4), qui peuvent être lourdes.',
                'boolean' => true,
            ])
            ->addOption('simulation', [
                'help' => 'Lire et compter sans rien écrire ni télécharger.',
                'boolean' => true,
            ]);
    }

    /**
     * @param \Cake\Console\Arguments $args Arguments.
     * @param \Cake\Console\ConsoleIo $io Entrées/sorties.
     * @return int
     */
    public function execute(Arguments $args, ConsoleIo $io): int
    {
        $api = rtrim((string)$args->getOption('source'), '/') . '/wp-json/wp/v2';
        $limite = max(0, (int)$args->getOption('limite'));
        $filtre = (string)$args->getOption('serie');
        $simulation = (bool)$args->getOption('simulation');

        $this->avecFichiers = (bool)$args->getOption('fichiers');
        $this->client = new Client([
            'timeout' => 120,
            'redirect' => 2,
            'headers' => ['User-Agent' => 'Mozilla/5.0 (compatible; import Chancel)'],
        ]);

        $categoriesSource = $this->tout($api . '/ohio_portfolio_category');
        $elements = $this->tout($api . '/ohio_portfolio');

        if ($elements === []) {
            $io->error('Aucune série trouvée sur ' . $api . '/ohio_portfolio.');

            return static::CODE_ERROR;
        }

        $series = array_map(
            fn(array $element): array => $this->lecteur->serie($element) + ['page' => (string)($element['link'] ?? '')],
            $elements,
        );

        if ($filtre !== '') {
            $series = array_values(array_filter($series, fn(array $serie): bool => $serie['slug'] === $filtre));
        }

        if ($args->getOption('textes')) {
            return $this->completerTous($series, $simulation, $io);
        }

        $adresses = $this->adresses($api, $series);

        $categories = [];

        foreach ($categoriesSource as $categorie) {
            $nom = $this->lecteur->texte((string)($categorie['name'] ?? ''));
            $io->out(sprintf('Catégorie %-20s %2d série(s)', $nom, (int)($categorie['count'] ?? 0)));

            if (!$simulation) {
                $categories[(int)$categorie['id']] = $this->categorie($nom, (string)$categorie['slug']);
            }
        }

        $total = 0;

        foreach ($series as $rang => $serie) {
            $images = $this->lecteur->images($serie, $adresses);

            if ($limite > 0) {
                $images = array_slice($images, 0, $limite);
            }

            $series[$rang]['images'] = $images;
            $total += count($images);
            $io->out(sprintf('Série %-40s %4d image(s)', $serie['titre'], count($images)));
        }

        $io->out(sprintf('%d série(s), %d image(s) au total.', count($series), $total));

        if ($simulation) {
            $io->info('Simulation : rien n\'a été écrit.');

            return static::CODE_SUCCESS;
        }

        foreach ($series as $serie) {
            $io->out('');
            $io->out('<info>' . $serie['titre'] . '</info>');

            $moodboard = $this->moodboard($serie, array_values(array_filter(array_map(
                fn(int $id): ?CategorieMoodboard => $categories[$id] ?? null,
                $serie['categories'],
            ))));

            $ids = [];

            foreach ($serie['images'] as $numero => $url) {
                $id = $this->photo($url, sprintf('%s — %d', $serie['titre'], $numero + 1), $serie['titre'], $io);

                if ($id !== null) {
                    $ids[] = $id;
                }
            }

            $this->rattacher($moodboard, $ids);
            $this->completer($moodboard, $serie['page'], false, $io);
        }

        $io->out('');
        $io->success(sprintf(
            '%d photo(s) importée(s), %d déjà présente(s), %d échec(s).',
            $this->bilan['importees'],
            $this->bilan['reprises'],
            $this->bilan['echecs'],
        ));

        return $this->bilan['echecs'] > 0 ? static::CODE_ERROR : static::CODE_SUCCESS;
    }

    /**
     * Descriptions et vidéos des moodboards déjà importés, sans leurs images.
     *
     * @param list<array<string, mixed>> $series Séries lues.
     * @param bool $simulation Ne rien écrire.
     * @param \Cake\Console\ConsoleIo $io Entrées/sorties.
     * @return int
     */
    protected function completerTous(array $series, bool $simulation, ConsoleIo $io): int
    {
        $descriptions = 0;
        $videos = 0;

        foreach ($series as $serie) {
            /** @var \App\Model\Entity\Moodboard|null $moodboard */
            $moodboard = $this->fetchTable('Moodboards')->find()->where(['slug' => $serie['slug']])->first();

            if ($moodboard === null) {
                $io->warning(sprintf('%s : aucun moodboard « %s » ici.', $serie['titre'], $serie['slug']));

                continue;
            }

            $ajouts = $this->completer($moodboard, $serie['page'], $simulation, $io);
            $descriptions += $ajouts['description'];
            $videos += $ajouts['videos'];
        }

        $io->out('');
        $io->success(sprintf(
            '%d série(s) lue(s), %d description(s) et %d vidéo(s) %s, %d échec(s).',
            count($series),
            $descriptions,
            $videos,
            $simulation ? 'à ajouter' : 'ajoutée(s)',
            $this->bilan['echecs'],
        ));

        return $this->bilan['echecs'] > 0 ? static::CODE_ERROR : static::CODE_SUCCESS;
    }

    /**
     * Remplit la description et les vidéos d'un moodboard qui n'en a pas.
     *
     * Ce que le photographe a déjà saisi n'est jamais remplacé : la page source
     * ne sert qu'au premier remplissage.
     *
     * @param \App\Model\Entity\Moodboard $moodboard Moodboard visé.
     * @param string $adresse Page publique de la série.
     * @param bool $simulation Ne rien écrire.
     * @param \Cake\Console\ConsoleIo $io Entrées/sorties.
     * @return array{description: int, videos: int}
     */
    protected function completer(Moodboard $moodboard, string $adresse, bool $simulation, ConsoleIo $io): array
    {
        $ajouts = ['description' => 0, 'videos' => 0];
        $reponse = $this->client->get($adresse);

        if (!$reponse->isOk()) {
            $io->warning(sprintf('%s : page illisible (HTTP %d).', $moodboard->titre, $reponse->getStatusCode()));
            $this->bilan['echecs']++;

            return $ajouts;
        }

        $table = $this->fetchTable('Moodboards');
        $page = $this->lecteur->page($reponse->getStringBody());
        $donnees = [];

        if ($page['description'] !== '' && trim((string)$moodboard->description) === '') {
            $donnees['description'] = $page['description'];
            $ajouts['description'] = 1;
        }

        $sansVideo = !$this->fetchTable('MoodboardVideos')->exists(['moodboard_id' => $moodboard->id]);

        foreach ($page['fichiers'] as $fichier) {
            if (!$sansVideo) {
                continue;
            }

            if (!$this->avecFichiers || $simulation) {
                $io->warning(sprintf('%s : fichier vidéo non repris, %s', $moodboard->titre, $fichier));

                continue;
            }

            $chemin = $this->fichierVideo($fichier, $io);

            if ($chemin !== null) {
                $page['videos'][] = $chemin;
            }
        }

        if ($page['videos'] !== [] && $sansVideo) {
            $donnees['liens_videos'] = implode("\n", $page['videos']);
            $ajouts['videos'] = count(LienVideo::lireListe($donnees['liens_videos'])['videos']);
        }

        if ($donnees === []) {
            return $ajouts;
        }

        $io->out(sprintf(
            '%-36s %s%s',
            $moodboard->titre,
            $ajouts['videos'] > 0 ? $ajouts['videos'] . ' vidéo(s) ' : '',
            $ajouts['description'] ? 'description' : '',
        ));

        if (!$simulation) {
            $table->saveOrFail($table->patchEntity($moodboard, $donnees));
        }

        return $ajouts;
    }

    /**
     * Télécharge une vidéo dans le dossier des vidéos du site.
     *
     * @param string $adresse Fichier sur WordPress.
     * @param \Cake\Console\ConsoleIo $io Entrées/sorties.
     * @return string|null Chemin à associer au moodboard.
     */
    protected function fichierVideo(string $adresse, ConsoleIo $io): ?string
    {
        $nom = basename(rawurldecode((string)parse_url($adresse, PHP_URL_PATH)));
        $lien = Plateforme::DOSSIER_FICHIERS . ltrim((string)preg_replace('/[^\w.-]+/', '-', $nom), '.');
        $destination = WWW_ROOT . ltrim($lien, '/');

        if (LienVideo::lire($lien) === null) {
            $io->warning('  ' . $adresse . ' : format vidéo non pris en charge.');
            $this->bilan['echecs']++;

            return null;
        }

        if (is_file($destination)) {
            return $lien;
        }

        $reponse = $this->client->get($adresse);
        $contenu = $reponse->isOk() ? $reponse->getStringBody() : '';
        $attendu = (int)$reponse->getHeaderLine('Content-Length');

        // La signature, pas seulement le type annoncé : ce fichier sera servi
        // par le site. La taille écarte un téléchargement interrompu.
        $signature = substr($contenu, 4, 4) === 'ftyp' || str_starts_with($contenu, "\x1A\x45\xDF\xA3");

        if (!$signature || ($attendu > 0 && strlen($contenu) !== $attendu)) {
            $io->warning(sprintf('  %s : téléchargement impossible (HTTP %d).', $adresse, $reponse->getStatusCode()));
            $this->bilan['echecs']++;

            return null;
        }

        if (!is_dir(dirname($destination))) {
            mkdir(dirname($destination), 0755, true);
        }

        file_put_contents($destination, $contenu);
        $io->out(sprintf('  + %s (%.1f Mo)', basename($destination), strlen($contenu) / 1e6));

        return $lien;
    }

    /**
     * Tous les éléments d'une collection de l'API, page après page.
     *
     * @param string $url Collection.
     * @param array<string, mixed> $parametres Paramètres de requête.
     * @return list<array<string, mixed>>
     */
    protected function tout(string $url, array $parametres = []): array
    {
        $elements = [];
        $page = 1;

        do {
            $reponse = $this->client->get($url, $parametres + ['per_page' => 100, 'page' => $page]);

            if (!$reponse->isOk()) {
                break;
            }

            $lot = $reponse->getJson();
            $elements = array_merge($elements, is_array($lot) ? $lot : []);
            $pages = (int)$reponse->getHeaderLine('X-WP-TotalPages');
            $page++;
        } while ($page <= $pages);

        return $elements;
    }

    /**
     * Adresses des pièces jointes annoncées par les galeries, demandées par
     * lots de cent à l'API des médias.
     *
     * @param string $api Racine de l'API REST.
     * @param list<array<string, mixed>> $series Séries lues.
     * @return array<int, string>
     */
    protected function adresses(string $api, array $series): array
    {
        $ids = array_values(array_unique(array_merge(...array_map(
            fn(array $serie): array => $serie['pieces'],
            $series ?: [['pieces' => []]],
        ))));

        $adresses = [];

        foreach (array_chunk($ids, 100) as $lot) {
            $adresses += $this->lecteur->adressesMedias($this->tout($api . '/media', [
                'include' => implode(',', $lot),
                '_fields' => 'id,source_url',
            ]));
        }

        return $adresses;
    }

    /**
     * @param string $nom Nom de la catégorie.
     * @param string $slug Slug d'origine, gardé tel quel.
     * @return \App\Model\Entity\CategorieMoodboard
     */
    protected function categorie(string $nom, string $slug): CategorieMoodboard
    {
        $table = $this->fetchTable('CategoriesMoodboards');
        /** @var \App\Model\Entity\CategorieMoodboard|null $categorie */
        $categorie = $table->find()->where(['slug' => $slug])->first();

        if ($categorie !== null) {
            return $categorie;
        }

        return $table->saveOrFail($table->newEntity(['nom' => $nom, 'slug' => $slug]));
    }

    /**
     * Moodboard de la série, créé privé s'il n'existe pas.
     *
     * @param array<string, mixed> $serie Série lue.
     * @param list<\App\Model\Entity\CategorieMoodboard> $categories Catégories de la série.
     * @return \App\Model\Entity\Moodboard
     */
    protected function moodboard(array $serie, array $categories): Moodboard
    {
        $table = $this->fetchTable('Moodboards');
        /** @var \App\Model\Entity\Moodboard|null $moodboard */
        $moodboard = $table->find()->where(['slug' => $serie['slug']])->first();

        if ($moodboard === null) {
            $moodboard = $table->newEntity([
                'titre' => $serie['titre'],
                'slug' => $serie['slug'],
                'type' => TypeMoodboard::Inspiration->value,
                'theme' => ThemeMoodboard::MosaiqueFlip->value,
                'visibilite' => Visibilite::Prive->value,
            ]);
        }

        // Les catégories suivent la source à chaque import ; le reste
        // appartient désormais au photographe.
        $moodboard->categories = $categories;
        $moodboard->setDirty('categories', true);

        return $table->saveOrFail($moodboard, ['associated' => ['Categories']]);
    }

    /**
     * Photo de la photothèque pour cette image, téléchargée si besoin.
     *
     * @param string $url Adresse de l'image.
     * @param string $titre Titre donné à la photo.
     * @param string $serie Titre de la série, repris en description.
     * @param \Cake\Console\ConsoleIo $io Entrées/sorties.
     * @return int|null
     */
    protected function photo(string $url, string $titre, string $serie, ConsoleIo $io): ?int
    {
        $origine = $this->lecteur->cle($url);
        $existante = $this->fetchTable('Photos')->find()->where(['origine' => $origine])->first();

        if ($existante !== null) {
            $this->bilan['reprises']++;

            return $existante->id;
        }

        $reponse = $this->client->get($url);

        if (!$reponse->isOk() || !str_starts_with($reponse->getHeaderLine('Content-Type'), 'image/')) {
            $io->warning(sprintf('  %s : téléchargement impossible (HTTP %d).', $url, $reponse->getStatusCode()));
            $this->bilan['echecs']++;

            return null;
        }

        $temporaire = (string)tempnam(TMP, 'inspiration');
        file_put_contents($temporaire, $reponse->getStringBody());

        try {
            $resultat = $this->uploader->importer(
                new UploadedFile(
                    $temporaire,
                    (int)filesize($temporaire),
                    UPLOAD_ERR_OK,
                    basename((string)parse_url($url, PHP_URL_PATH)),
                    $reponse->getHeaderLine('Content-Type'),
                ),
                [
                    'titre' => $titre,
                    'description' => 'Inspiration — ' . $serie,
                    'alt' => $titre,
                    'actif' => false,
                    'origine' => $origine,
                ],
            );
        } finally {
            if (file_exists($temporaire)) {
                unlink($temporaire);
            }
        }

        if (!$resultat->reussi || $resultat->photo === null) {
            $io->warning('  ' . $url . ' : ' . implode(' ', $resultat->erreurs));
            $this->bilan['echecs']++;

            return null;
        }

        $io->out('  + ' . $titre);
        $this->bilan['importees']++;

        return $resultat->photo->id;
    }

    /**
     * Ajoute au moodboard les photos qui n'y sont pas encore, à la suite.
     *
     * @param \App\Model\Entity\Moodboard $moodboard Moodboard visé.
     * @param list<int> $ids Photos de la série, dans l'ordre.
     * @return void
     */
    protected function rattacher(Moodboard $moodboard, array $ids): void
    {
        $liaisons = $this->fetchTable('MoodboardsPhotos');
        $presentes = $liaisons->find()
            ->where(['moodboard_id' => $moodboard->id])
            ->all()
            ->combine('photo_id', 'ordre')
            ->toArray();
        $ordre = $presentes === [] ? 0 : max($presentes) + 1;

        foreach (array_unique($ids) as $id) {
            if (isset($presentes[$id])) {
                continue;
            }

            $liaisons->saveOrFail($liaisons->newEntity([
                'moodboard_id' => $moodboard->id,
                'photo_id' => $id,
                'ordre' => $ordre++,
            ]));
        }
    }
}
