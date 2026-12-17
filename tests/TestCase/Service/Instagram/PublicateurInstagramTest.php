<?php
declare(strict_types=1);

namespace App\Test\TestCase\Service\Instagram;

use App\Model\Entity\InstagramPublication;
use App\Model\Enum\StatutPublication;
use App\Service\Instagram\ConfigurationInstagram;
use App\Service\Instagram\InstagramException;
use App\Service\Instagram\PreparateurImage;
use App\Service\Instagram\PublicateurInstagram;
use Cake\I18n\DateTime;
use Cake\ORM\TableRegistry;
use Cake\TestSuite\TestCase;
use Cake\Utility\Text;
use Closure;

/**
 * Enchaînement d'une publication : préparation des images, conteneurs,
 * attente, publication, et conséquences en base — succès comme échec.
 */
class PublicateurInstagramTest extends TestCase
{
    protected const PREFIXE = 'test-instagram-';

    protected string $racine;

    protected FauxClientInstagram $client;

    protected ConfigurationInstagram $configuration;

    /**
     * @var list<int>
     */
    protected array $photos = [];

    /**
     * @return void
     */
    public function setUp(): void
    {
        parent::setUp();

        $this->racine = TMP . 'tests' . DS . 'instagram-' . uniqid();
        mkdir($this->racine . DS . 'photos', 0755, true);
        mkdir($this->racine . DS . 'instagram', 0755, true);

        $this->nettoyerBase();

        $this->configuration = new ConfigurationInstagram([
            'compte' => '17841400000000000',
            'jeton' => 'jeton-de-test',
            'api' => 'https://graph.instagram.com/v23.0',
            'urlPublique' => 'https://chancel.art-domix.fr',
        ]);
        $this->client = new FauxClientInstagram($this->configuration);

        // Deux photos, un portrait et un paysage, avec leur dérivé `large`.
        foreach (['portrait' => [1067, 1600], 'paysage' => [1600, 1067]] as $nom => [$largeur, $hauteur]) {
            $this->photos[] = $this->creerPhoto($nom, $largeur, $hauteur);
        }
    }

    /**
     * @return void
     */
    public function tearDown(): void
    {
        $this->nettoyerBase();
        $this->supprimerDossier($this->racine);

        parent::tearDown();
    }

    /**
     * Une photo seule : un conteneur avec la légende, puis la publication. La
     * publication passe en ligne et ses images préparées sont supprimées.
     *
     * @return void
     */
    public function testPublieUnePhotoSeule(): void
    {
        $id = $this->creerPublication([$this->photos[0]], 'Une lumière d\'hiver #portrait');

        $publication = $this->publicateur()->publier($id);

        $this->assertSame(StatutPublication::Publiee, $publication->statutCourant(), (string)$publication->erreur);
        $this->assertSame('media-conteneur-1', $publication->media_id);
        $this->assertSame('https://www.instagram.com/p/media-conteneur-1/', $publication->permalien);
        $this->assertNotNull($publication->publiee_le);
        $this->assertSame(1, $publication->tentatives);

        $conteneurs = $this->client->appelsA('creerConteneurImage');
        $this->assertCount(1, $conteneurs);
        $this->assertSame(
            sprintf('https://chancel.art-domix.fr/media/instagram/publication-%d-0-%d.jpg', $id, $this->photos[0]),
            $conteneurs[0][0],
        );
        $this->assertSame('Une lumière d\'hiver #portrait', $conteneurs[0][1]);
        $this->assertFalse($conteneurs[0][2]);

        $this->assertSame([], glob($this->racine . DS . 'instagram' . DS . '*.jpg'), 'Les images préparées doivent être nettoyées.');
    }

    /**
     * Un carrousel : un conteneur par image, sans légende, puis un conteneur
     * parent qui les rassemble dans l'ordre et porte la légende.
     *
     * @return void
     */
    public function testPublieUnCarrouselDansLOrdre(): void
    {
        $id = $this->creerPublication([$this->photos[1], $this->photos[0]], 'Deux images');

        $publication = $this->publicateur()->publier($id);

        $this->assertSame(StatutPublication::Publiee, $publication->statutCourant(), (string)$publication->erreur);

        $enfants = $this->client->appelsA('creerConteneurImage');
        $this->assertCount(2, $enfants);
        $this->assertStringContainsString('-0-' . $this->photos[1] . '.jpg', $enfants[0][0]);
        $this->assertStringContainsString('-1-' . $this->photos[0] . '.jpg', $enfants[1][0]);
        $this->assertNull($enfants[0][1], 'Un élément de carrousel ne porte pas de légende.');
        $this->assertTrue($enfants[0][2]);

        $parent = $this->client->appelsA('creerConteneurCarrousel');
        $this->assertSame([['conteneur-1', 'conteneur-2'], 'Deux images'], $parent[0]);
        $this->assertSame([['carrousel-3']], $this->client->appelsA('publier'));
    }

    /**
     * Instagram met parfois quelques secondes à préparer une image : le
     * publicateur attend, puis publie.
     *
     * @return void
     */
    public function testAttendQueLeConteneurSoitPret(): void
    {
        $this->client->statuts = ['IN_PROGRESS', 'IN_PROGRESS', 'FINISHED'];
        $attentes = 0;
        $id = $this->creerPublication([$this->photos[0]], null);

        $publication = $this->publicateur(function () use (&$attentes): void {
            $attentes++;
        })->publier($id);

        $this->assertSame(StatutPublication::Publiee, $publication->statutCourant());
        $this->assertSame(2, $attentes);
    }

    /**
     * Un refus d'Instagram est consigné sur la publication, qui passe en
     * échec : rien n'est perdu, le photographe peut corriger et réessayer.
     *
     * @return void
     */
    public function testUnRefusDInstagramPasseLaPublicationEnEchec(): void
    {
        $this->client->erreurPublication = 'Instagram a refusé la demande : jeton expiré';
        $id = $this->creerPublication([$this->photos[0]], 'Légende');

        $publication = $this->publicateur()->publier($id);

        $this->assertSame(StatutPublication::Echec, $publication->statutCourant());
        $this->assertStringContainsString('jeton expiré', (string)$publication->erreur);
        $this->assertNull($publication->media_id);

        $relue = TableRegistry::getTableLocator()->get('InstagramPublications')->get($id);
        $this->assertSame(StatutPublication::Echec, $relue->statut);
    }

    /**
     * Une image qu'Instagram ne parvient pas à traiter arrête tout avant la
     * publication.
     *
     * @return void
     */
    public function testUnConteneurEnErreurArreteLaPublication(): void
    {
        $this->client->statuts = ['ERROR'];
        $id = $this->creerPublication([$this->photos[0]], null);

        $publication = $this->publicateur()->publier($id);

        $this->assertSame(StatutPublication::Echec, $publication->statutCourant());
        $this->assertSame([], $this->client->appelsA('publier'));
    }

    /**
     * Sans configuration, aucun appel n'est tenté et l'échec dit quoi faire.
     *
     * @return void
     */
    public function testSansConfigurationRienNEstEnvoye(): void
    {
        $this->configuration = new ConfigurationInstagram(['urlPublique' => 'https://chancel.art-domix.fr']);
        $this->client = new FauxClientInstagram($this->configuration);
        $id = $this->creerPublication([$this->photos[0]], null);

        $publication = $this->publicateur()->publier($id);

        $this->assertSame(StatutPublication::Echec, $publication->statutCourant());
        $this->assertStringContainsString('app_local.php', (string)$publication->erreur);
        $this->assertSame([], $this->client->appels);
    }

    /**
     * Une adresse locale ne peut pas servir : Instagram doit télécharger les
     * images depuis Internet.
     *
     * @return void
     */
    public function testUneAdresseLocaleEstRefusee(): void
    {
        $configuration = new ConfigurationInstagram([
            'compte' => '1',
            'jeton' => 'x',
            'urlPublique' => 'http://artdomix_chancel_photographie_v54.test',
        ]);

        $this->assertNotSame([], $configuration->problemes());
        $this->assertFalse($configuration->urlEstPublique('http://localhost:8765'));
        $this->assertFalse($configuration->urlEstPublique('http://127.0.0.1'));
        $this->assertTrue($configuration->urlEstPublique('https://chancel.art-domix.fr'));
    }

    /**
     * Une publication déjà réservée — par la tâche planifiée, par un autre
     * clic — ne peut pas être publiée une seconde fois.
     *
     * @return void
     */
    public function testUnePublicationEnCoursNePeutPasRepartir(): void
    {
        $id = $this->creerPublication([$this->photos[0]], null, StatutPublication::EnCours);

        $this->expectException(InstagramException::class);
        $this->publicateur()->publier($id);
    }

    /**
     * La tâche planifiée ne publie que ce qui est planifié et échu.
     *
     * @return void
     */
    public function testPublierDuesNeTouchePasAuReste(): void
    {
        $due = $this->creerPublication([$this->photos[0]], 'Due', StatutPublication::Planifiee, DateTime::now()->subMinutes(5));
        $future = $this->creerPublication([$this->photos[0]], 'Future', StatutPublication::Planifiee, DateTime::now()->addDays(2));
        $brouillon = $this->creerPublication([$this->photos[0]], 'Brouillon', StatutPublication::Brouillon, DateTime::now()->subDays(1));

        $bilan = $this->publicateur()->publierDues();

        $this->assertSame(1, $bilan['publiees']);
        $this->assertSame(0, $bilan['echecs']);

        $table = TableRegistry::getTableLocator()->get('InstagramPublications');
        $this->assertSame(StatutPublication::Publiee, $table->get($due)->statut);
        $this->assertSame(StatutPublication::Planifiee, $table->get($future)->statut);
        $this->assertSame(StatutPublication::Brouillon, $table->get($brouillon)->statut);
    }

    /**
     * Une publication restée « en cours » après une interruption passe en
     * échec, avec un message qui invite à vérifier avant de réessayer.
     *
     * @return void
     */
    public function testUnePublicationInterrompueEstDebloquee(): void
    {
        $table = TableRegistry::getTableLocator()->get('InstagramPublications');
        $id = $this->creerPublication([$this->photos[0]], null, StatutPublication::EnCours);
        $table->updateAll(['modified' => DateTime::now()->subHours(2)], ['id' => $id]);

        $bilan = $this->publicateur()->publierDues();

        $this->assertSame(1, $bilan['debloquees']);
        $relue = $table->get($id);
        $this->assertSame(StatutPublication::Echec, $relue->statut);
        $this->assertStringContainsString('Vérifiez sur Instagram', (string)$relue->erreur);
    }

    /**
     * @param \Closure|null $attente Fonction d'attente ; aucune par défaut.
     * @return \App\Service\Instagram\PublicateurInstagram
     */
    protected function publicateur(?Closure $attente = null): PublicateurInstagram
    {
        return new PublicateurInstagram(
            $this->configuration,
            $this->client,
            new PreparateurImage($this->racine . DS . 'photos', $this->racine . DS . 'instagram'),
            $attente ?? function (): void {
            },
        );
    }

    /**
     * @param list<int> $photos Photos, dans l'ordre.
     * @param string|null $legende Légende.
     * @param \App\Model\Enum\StatutPublication $statut État initial.
     * @param \Cake\I18n\DateTime|null $planifieeLe Échéance.
     * @return int
     */
    protected function creerPublication(
        array $photos,
        ?string $legende,
        StatutPublication $statut = StatutPublication::Brouillon,
        ?DateTime $planifieeLe = null,
    ): int {
        $table = TableRegistry::getTableLocator()->get('InstagramPublications');
        /** @var \App\Model\Entity\InstagramPublication $publication */
        $publication = $table->newEntity(['legende' => $legende, 'cadrage' => 'marges', 'planifiee_le' => $planifieeLe]);
        $publication->set('statut', $statut);
        $table->saveOrFail($publication);

        $jonction = TableRegistry::getTableLocator()->get('InstagramPublicationsPhotos');

        foreach ($photos as $ordre => $photoId) {
            $jonction->saveOrFail($jonction->newEntity([
                'instagram_publication_id' => $publication->id,
                'photo_id' => $photoId,
                'ordre' => $ordre,
            ]));
        }

        $this->assertInstanceOf(InstagramPublication::class, $publication);

        return $publication->id;
    }

    /**
     * @param string $nom Image de la fixture.
     * @param int $largeur Largeur déclarée.
     * @param int $hauteur Hauteur déclarée.
     * @return int
     */
    protected function creerPhoto(string $nom, int $largeur, int $hauteur): int
    {
        $photos = TableRegistry::getTableLocator()->get('Photos');
        $photo = $photos->newEntity(['titre' => 'Photo ' . $nom]);
        $photo->set('uuid', Text::uuid());
        $photo->set('fichier', self::PREFIXE . $nom);
        $photo->set('extension_origine', 'jpg');
        $photo->set('largeur', $largeur);
        $photo->set('hauteur', $hauteur);
        $photo->set('actif', true);
        $photos->saveOrFail($photo);

        copy(
            TESTS . 'Fixture' . DS . 'images' . DS . $nom . '.jpg',
            $this->racine . DS . 'photos' . DS . self::PREFIXE . $nom . '-large.jpeg',
        );

        return $photo->id;
    }

    /**
     * @return void
     */
    protected function nettoyerBase(): void
    {
        $locator = TableRegistry::getTableLocator();
        $locator->get('InstagramPublications')->deleteAll([]);
        $locator->get('Photos')->deleteAll(['fichier LIKE' => self::PREFIXE . '%']);
        $this->photos = [];
    }

    /**
     * @param string $dossier Dossier à supprimer.
     * @return void
     */
    protected function supprimerDossier(string $dossier): void
    {
        if (!is_dir($dossier)) {
            return;
        }

        foreach (glob($dossier . DS . '*') ?: [] as $element) {
            is_dir($element) ? $this->supprimerDossier($element) : unlink($element);
        }

        rmdir($dossier);
    }
}
