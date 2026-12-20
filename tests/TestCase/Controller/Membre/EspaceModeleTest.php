<?php
declare(strict_types=1);

namespace App\Test\TestCase\Controller\Membre;

use App\Model\Entity\Modele;
use App\Model\Entity\Shooting;
use App\Model\Enum\Role;
use Cake\I18n\Date;
use Cake\I18n\DateTime;
use Cake\ORM\Table;
use Cake\ORM\TableRegistry;
use Cake\TestSuite\EmailTrait;
use Cake\TestSuite\IntegrationTestTrait;
use Cake\TestSuite\TestCase;
use Cake\Utility\Text;

/**
 * Ce qu'un modèle relié à un compte voit et peut faire, et ce que les autres ne
 * voient pas.
 */
class EspaceModeleTest extends TestCase
{
    use EmailTrait;
    use IntegrationTestTrait;

    protected const DOMAINE = '@espace-modele.test';

    protected const TITRE = 'Test espace modèle';

    protected int $idAdmin;

    protected int $idModele;

    protected int $idAutre;

    protected Modele $fiche;

    protected Shooting $seance;

    /**
     * @return void
     */
    public function setUp(): void
    {
        parent::setUp();
        $this->nettoyer();

        $this->idAdmin = $this->creerCompte('admin', Role::Admin);
        $this->idModele = $this->creerCompte('modele', Role::Membre);
        $this->idAutre = $this->creerCompte('autre', Role::Membre);

        $this->fiche = $this->table('Modeles')->saveOrFail($this->table('Modeles')->newEntity([
            'nom' => self::TITRE,
            'description' => 'Texte publié',
            'user_id' => $this->idModele,
            'actif' => true,
        ]));
        $this->seance = $this->table('Shootings')->saveOrFail($this->table('Shootings')->newEntity([
            'titre' => self::TITRE . ' à venir',
            'modele_id' => $this->fiche->id,
            'date_shooting' => Date::today()->addDays(5),
            'heure_rdv' => '14:30',
            'adresse_rdv' => '12 rue du Secret',
            'tenue' => 'Robe noire',
            'actif' => true,
        ]));
    }

    /**
     * @return void
     */
    public function tearDown(): void
    {
        $this->nettoyer();
        parent::tearDown();
    }

    /**
     * @return void
     */
    protected function nettoyer(): void
    {
        $this->table('Shootings')->deleteAll(['titre LIKE' => self::TITRE . '%']);
        $this->table('Modeles')->deleteAll(['nom LIKE' => self::TITRE . '%']);
        $this->table('Moodboards')->deleteAll(['titre LIKE' => self::TITRE . '%']);
        $this->table('Galeries')->deleteAll(['nom LIKE' => self::TITRE . '%']);
        $this->table('Albums')->deleteAll(['nom LIKE' => self::TITRE . '%']);
        $this->table('Photos')->deleteAll(['fichier LIKE' => 'test-espace-modele-%']);
        $this->table('Users')->deleteAll(['email LIKE' => '%' . self::DOMAINE]);
    }

    /**
     * @param string $alias Table.
     * @return \Cake\ORM\Table
     */
    protected function table(string $alias): Table
    {
        return TableRegistry::getTableLocator()->get($alias);
    }

    /**
     * @param string $nom Début de l'adresse.
     * @param \App\Model\Enum\Role $role Rôle.
     * @return int
     */
    protected function creerCompte(string $nom, Role $role): int
    {
        $compte = $this->table('Users')->newEntity([
            'email' => $nom . self::DOMAINE,
            'password' => 'mot-de-passe-de-test',
            'nom' => $nom,
        ]);
        $compte->role = $role;

        return $this->table('Users')->saveOrFail($compte)->id;
    }

    /**
     * @param int $id Compte à simuler.
     * @return void
     */
    protected function connecter(int $id): void
    {
        $this->_request = [];
        $this->session(['Auth' => $this->table('Users')->get($id)]);
        $this->enableCsrfToken();
        $this->enableSecurityToken();
    }

    /**
     * @param array<string, mixed> $donnees Colonnes.
     * @return int
     */
    protected function creerMoodboard(array $donnees = []): int
    {
        return $this->table('Moodboards')->saveOrFail($this->table('Moodboards')->newEntity($donnees + [
            'titre' => self::TITRE,
            'visibilite' => 'prive',
            'theme' => 'mosaique-flip',
        ]))->id;
    }

    /**
     * @param string $nom Fin du nom de fichier.
     * @param bool $actif Visible sur le site.
     * @return int
     */
    protected function creerPhoto(string $nom, bool $actif = true): int
    {
        $photo = $this->table('Photos')->newEntity(['titre' => 'Photo ' . $nom, 'actif' => $actif]);
        $photo->patch([
            'uuid' => Text::uuid(),
            'fichier' => 'test-espace-modele-' . $nom,
            'extension_origine' => 'jpg',
            'largeur' => 800,
            'hauteur' => 1200,
        ], ['guard' => false]);

        return $this->table('Photos')->saveOrFail($photo)->id;
    }

    /**
     * @return void
     */
    public function testLeModeleVoitSaSeanceEtElleSeulement(): void
    {
        $this->connecter($this->idModele);
        $this->get('/membre/seances');
        $this->assertResponseOk();
        $this->assertResponseContains(self::TITRE . ' à venir');

        $this->get('/membre/seances/voir/' . $this->seance->id);
        $this->assertResponseOk();
        $this->assertResponseContains('12 rue du Secret');
        $this->assertResponseContains('14:30');
        $this->assertResponseContains('Robe noire');

        $this->connecter($this->idAutre);
        $this->get('/membre/seances/voir/' . $this->seance->id);
        $this->assertResponseCode(403);
        $this->get('/membre/seances');
        $this->assertResponseOk();
        $this->assertResponseNotContains(self::TITRE);
    }

    /**
     * Annoncer où et quand une personne sera présente la mettrait en danger.
     *
     * @return void
     */
    public function testUneSeanceAVenirResteHorsDuSite(): void
    {
        $this->get('/seances');
        $this->assertResponseNotContains(self::TITRE);
        $this->get('/seances/' . $this->seance->slug);
        $this->assertResponseCode(404);
        $this->get('/sitemap.xml');
        $this->assertResponseNotContains($this->seance->slug);

        $this->seance->date_shooting = Date::today()->subDays(1);
        $this->table('Shootings')->saveOrFail($this->seance);

        $this->get('/seances/' . $this->seance->slug);
        $this->assertResponseOk();
        // La préparation, elle, ne paraît jamais.
        $this->assertResponseNotContains('rue du Secret');
        $this->assertResponseNotContains('Robe noire');
    }

    /**
     * @return void
     */
    public function testLaListeGardeSesCochesQuandElleEstCorrigee(): void
    {
        /** @var \App\Model\Table\ShootingTachesTable $taches */
        $taches = $this->table('ShootingTaches');
        $taches->synchroniser($this->seance->id, "Chaussures\nPièce d'identité\n\nChaussures");
        $liste = $taches->find()->where(['shooting_id' => $this->seance->id])->orderBy(['ordre' => 'ASC'])->toArray();
        $this->assertSame(['Chaussures', "Pièce d'identité"], array_map(fn($t) => $t->libelle, $liste));

        $adresse = sprintf('/membre/seances/cocher/%d/%d', $this->seance->id, $liste[0]->id);
        $this->connecter($this->idAutre);
        $this->post($adresse);
        $this->assertResponseCode(403);

        $this->connecter($this->idModele);
        $this->configRequest(['headers' => ['HX-Request' => 'true']]);
        $this->post($adresse);
        $this->assertResponseOk();
        $this->assertResponseContains('aria-checked="true"');

        $taches->synchroniser($this->seance->id, "Peigne\nChaussures");
        $liste = $taches->find()->where(['shooting_id' => $this->seance->id])->orderBy(['ordre' => 'ASC'])->toArray();
        $this->assertSame(['Peigne', 'Chaussures'], array_map(fn($t) => $t->libelle, $liste));
        $this->assertSame([false, true], array_map(fn($t) => $t->faite, $liste));
    }

    /**
     * @return void
     */
    public function testEnregistrerUneSeancePrevientLeModele(): void
    {
        $this->connecter($this->idAdmin);
        $this->get('/admin/shootings/modifier/' . $this->seance->id);
        $this->assertResponseOk();
        $this->post('/admin/shootings/modifier/' . $this->seance->id, [
            'titre' => self::TITRE . ' à venir',
            'modele_id' => $this->fiche->id,
            'liste_taches' => 'Chaussures',
            'prevenir' => '1',
        ]);
        $this->assertRedirect(['prefix' => 'Admin', 'controller' => 'Shootings', 'action' => 'index']);
        $this->assertMailCount(1);
        $this->assertMailSentTo('modele' . self::DOMAINE);
        $this->assertSame(1, $this->table('ShootingTaches')->find()
            ->where(['shooting_id' => $this->seance->id])->count());

        $nouveaute = $this->table('Notifications')->find('nonLues', membre: $this->idModele)->firstOrFail();

        // Celle d'un autre est introuvable.
        $this->connecter($this->idAutre);
        $this->get('/membre/nouveautes/ouvrir/' . $nouveaute->id);
        $this->assertResponseCode(404);

        $this->connecter($this->idModele);
        $this->get('/membre');
        $this->assertResponseContains('Nouveautés');
        $this->assertResponseContains('Ma prochaine séance');
        $this->get('/membre/nouveautes/ouvrir/' . $nouveaute->id);
        $this->assertRedirectContains('/membre/seances/voir/' . $this->seance->id);
        $this->assertSame(0, $this->table('Notifications')->find('nonLues', membre: $this->idModele)->count());
    }

    /**
     * @return void
     */
    public function testLesAlertesCoupeesNEnvoientPasDeCourriel(): void
    {
        $this->connecter($this->idModele);
        $this->post('/membre/compte', ['nom' => 'modele', 'alertes_courriel' => '0']);
        $this->assertRedirect();

        $id = $this->creerMoodboard(['destinataire_id' => $this->idModele]);
        $this->connecter($this->idAdmin);
        $this->post('/admin/moodboards/prevenir/' . $id);

        $this->assertMailCount(0);
        $this->assertSame(1, $this->table('Notifications')->find('nonLues', membre: $this->idModele)->count());
    }

    /**
     * @return void
     */
    public function testLeMoodboardDUneSeanceSOuvreASonModele(): void
    {
        $id = $this->creerMoodboard();
        $this->connecter($this->idModele);
        $this->get('/membre/moodboards/voir/' . $id);
        $this->assertResponseCode(403);

        $this->seance->moodboard_id = $id;
        $this->table('Shootings')->saveOrFail($this->seance);

        $this->get('/membre/moodboards/voir/' . $id);
        $this->assertResponseOk();
        $this->get('/membre/seances/voir/' . $this->seance->id);
        $this->assertResponseContains('/membre/moodboards/voir/' . $id);

        $this->connecter($this->idAutre);
        $this->get('/membre/moodboards/voir/' . $id);
        $this->assertResponseCode(403);
    }

    /**
     * @return void
     */
    public function testLesPosesReunissentLesFavorisEncoreAccessibles(): void
    {
        $ouvert = $this->creerMoodboard(['destinataire_id' => $this->idModele]);
        $expire = $this->creerMoodboard(['destinataire_id' => $this->idModele]);
        $this->table('Moodboards')->updateAll(['expires_at' => new DateTime('-1 day')], ['id' => $expire]);
        $garder = $this->creerPhoto('garder', false);
        $perdue = $this->creerPhoto('perdue', false);

        foreach ([[$ouvert, $garder], [$expire, $perdue], [$expire, $garder]] as [$moodboard, $photo]) {
            $favori = $this->table('MoodboardFavoris')->newEmptyEntity();
            $favori->patch([
                'moodboard_id' => $moodboard, 'photo_id' => $photo, 'user_id' => $this->idModele,
            ], ['guard' => false]);
            $this->table('MoodboardFavoris')->saveOrFail($favori);
        }

        $this->connecter($this->idModele);
        $this->get('/membre/poses');
        $this->assertResponseOk();
        $this->assertSame([$garder], array_map(fn($p) => $p->photo_id, $this->viewVariable('poses')));
    }

    /**
     * @return void
     */
    public function testUneReponseAfficheLeRetourEtPrevientSonAuteur(): void
    {
        $id = $this->creerMoodboard(['destinataire_id' => $this->idModele, 'commentaires_actifs' => true]);
        $retour = $this->table('MoodboardCommentaires')->newEntity([
            'moodboard_id' => $id, 'user_id' => $this->idModele, 'auteur' => 'Lou', 'contenu' => 'Quelle robe ?',
        ]);
        $this->table('MoodboardCommentaires')->saveOrFail($retour);

        $this->connecter($this->idAdmin);
        $this->get('/admin/retours');
        $this->assertResponseContains('Quelle robe ?');
        $this->post('/admin/retours/repondre/' . $retour->id, ['contenu' => 'La noire.']);
        $this->assertRedirect();
        $this->assertMailSentTo('modele' . self::DOMAINE);

        $this->connecter($this->idModele);
        $this->get('/membre/moodboards/voir/' . $id);
        $this->assertResponseContains('Quelle robe ?');
        $this->assertResponseContains('La noire.');
    }

    /**
     * @return void
     */
    public function testUnChangementDeFicheAttendLaValidation(): void
    {
        $this->connecter($this->idModele);
        $this->get('/membre/fiche');
        $this->assertResponseOk();

        $this->post('/membre/fiche', [
            'description' => 'Nouveau texte', 'instagram' => '@lou.pose', 'site' => '',
        ]);
        $this->assertRedirect();
        $this->assertMailCount(1);

        /** @var \App\Model\Entity\Modele $fiche */
        $fiche = $this->table('Modeles')->get($this->fiche->id);
        $this->assertSame('Texte publié', $fiche->description);
        $this->assertSame('Nouveau texte', $fiche->proposition_description);

        $this->connecter($this->idAdmin);
        $this->get('/admin/modeles/modifier/' . $fiche->id);
        $this->assertResponseContains('Nouveau texte');
        $this->post('/admin/modeles/accepter-proposition/' . $fiche->id);
        $this->assertRedirect();

        $fiche = $this->table('Modeles')->get($fiche->id);
        $this->assertSame('Nouveau texte', $fiche->description);
        $this->assertSame('@lou.pose', $fiche->instagram);
        $this->assertFalse($fiche->aUneProposition());
    }

    /**
     * @return void
     */
    public function testUnSiteDouteuxEstRefuse(): void
    {
        $this->connecter($this->idModele);
        $this->post('/membre/fiche', ['description' => '', 'instagram' => '', 'site' => 'javascript:alert(1)']);
        $this->assertResponseOk();
        $this->assertFalse($this->table('Modeles')->get($this->fiche->id)->aUneProposition());
    }

    /**
     * @return void
     */
    public function testSansFicheRelieePasDeFicheAModifier(): void
    {
        $this->connecter($this->idAutre);
        $this->get('/membre/fiche');
        $this->assertResponseCode(404);
        $this->get('/membre');
        $this->assertResponseOk();
        $this->assertResponseNotContains('Ma fiche');
    }

    /**
     * La page d'un modèle demande son accord, qu'il reprend quand il veut.
     *
     * @return void
     */
    public function testLaPagePubliqueDependDeLAccord(): void
    {
        $adresse = '/modeles/' . $this->fiche->slug;
        $this->get($adresse);
        $this->assertResponseCode(404);

        // Un album public et un album privé, chacun avec une photo.
        foreach (['public' => 'visible', 'prive' => 'cachee'] as $visibilite => $nom) {
            $album = $this->table('Albums')->saveOrFail($this->table('Albums')->newEntity([
                'nom' => self::TITRE . ' ' . $nom, 'visibilite' => $visibilite, 'actif' => true,
            ]));
            $this->table('AlbumsPhotos')->saveOrFail($this->table('AlbumsPhotos')->newEntity([
                'album_id' => $album->id, 'photo_id' => $this->creerPhoto($nom), 'ordre' => 0,
            ]));
            $this->table('Shootings')->saveOrFail($this->table('Shootings')->newEntity([
                'titre' => self::TITRE . ' ' . $nom, 'modele_id' => $this->fiche->id,
                'albums' => ['_ids' => [$album->id]],
                'date_shooting' => Date::today()->subDays(3), 'actif' => true,
            ]));
        }

        $this->connecter($this->idModele);
        $this->post('/membre/fiche/page-publique');
        $this->assertRedirect();

        $this->get($adresse);
        $this->assertResponseOk();
        $this->assertResponseContains('Photo visible');
        $this->assertResponseNotContains('Photo cachee');
        $this->assertResponseNotContains(self::TITRE . ' à venir');
        $this->get('/sitemap.xml');
        $this->assertResponseContains($adresse);

        $this->post('/membre/fiche/page-publique');
        $this->get($adresse);
        $this->assertResponseCode(404);
    }

    /**
     * @return void
     */
    public function testUnCompteNeTientQuUneFiche(): void
    {
        $seconde = $this->table('Modeles')->newEntity([
            'nom' => self::TITRE . ' bis', 'user_id' => $this->idModele, 'actif' => true,
        ]);
        $this->assertFalse($this->table('Modeles')->save($seconde));
        $this->assertNotEmpty($seconde->getError('user_id'));

        // Sans compte, en revanche, autant de fiches que voulu.
        foreach (['ter', 'quater'] as $nom) {
            $this->assertNotFalse($this->table('Modeles')->save(
                $this->table('Modeles')->newEntity(['nom' => self::TITRE . ' ' . $nom, 'actif' => true]),
            ));
        }
    }

    /**
     * Le modèle de la séance est traité en participant, sans être assigné.
     *
     * @return void
     */
    public function testLeModeleParticipeAuMoodboardDeSaSeance(): void
    {
        $preparation = $this->creerMoodboard(['type' => 'preparation', 'commentaires_actifs' => true]);
        $this->seance->moodboard_id = $preparation;
        $this->table('Shootings')->saveOrFail($this->seance);
        // Deux séances sur le même moodboard ne le montrent pas deux fois.
        $this->table('Shootings')->saveOrFail($this->table('Shootings')->newEntity([
            'titre' => self::TITRE . ' bis', 'modele_id' => $this->fiche->id, 'moodboard_id' => $preparation,
        ]));

        $this->connecter($this->idModele);
        $this->get('/membre');
        $this->assertResponseOk();
        $this->assertSame(
            [$preparation],
            array_map(fn($m) => $m->id, $this->viewVariable('moodboards')['preparation'] ?? []),
        );

        $this->get('/membre/moodboards/voir/' . $preparation);
        $this->assertResponseOk();
        $this->assertResponseContains('modèle de la séance');
        $this->assertTrue($this->viewVariable('peutGererPhotos'));
        $this->assertFalse($this->viewVariable('peutAdministrer'));

        $this->post('/membre/moodboards/commenter/' . $preparation, ['auteur' => 'Lou', 'contenu' => 'Parfait']);
        $this->assertRedirect();
        $this->assertTrue($this->table('MoodboardCommentaires')->find()
            ->where(['moodboard_id' => $preparation])->firstOrFail()->valide);

        $this->connecter($this->idAutre);
        $this->get('/membre');
        $this->assertResponseNotContains('/membre/moodboards/voir/' . $preparation);
    }

    /**
     * Une planche d'inspiration reste celle du photographe : on la commente.
     *
     * @return void
     */
    public function testUnePlancheDInspirationNeSeModifiePasParLeModele(): void
    {
        $id = $this->creerMoodboard(['type' => 'inspiration']);
        $this->seance->moodboard_id = $id;
        $this->table('Shootings')->saveOrFail($this->seance);

        $this->connecter($this->idModele);
        $this->get('/membre/moodboards/voir/' . $id);
        $this->assertResponseOk();
        $this->assertFalse($this->viewVariable('peutGererPhotos'));
        $this->assertFalse($this->viewVariable('peutModifier'));
        $this->get('/membre/moodboards/modifier/' . $id);
        $this->assertResponseCode(403);
    }

    /**
     * @return void
     */
    public function testUnCommentairePrevientLeModeleDeLaSeance(): void
    {
        $id = $this->creerMoodboard([
            'type' => 'preparation', 'destinataire_id' => $this->idAutre, 'commentaires_actifs' => true,
        ]);
        $this->seance->moodboard_id = $id;
        $this->table('Shootings')->saveOrFail($this->seance);

        $this->connecter($this->idAutre);
        $this->post('/membre/moodboards/commenter/' . $id, ['auteur' => 'Sam', 'contenu' => 'Bonjour']);
        $this->assertSame(1, $this->table('Notifications')->find('nonLues', membre: $this->idModele)->count());
    }

    /**
     * @param array<string, mixed> $donnees Colonnes.
     * @return int
     */
    protected function creerGalerie(array $donnees = []): int
    {
        return $this->table('Galeries')->saveOrFail($this->table('Galeries')->newEntity($donnees + [
            'nom' => self::TITRE, 'client_id' => $this->idModele, 'actif' => true,
        ]))->id;
    }

    /**
     * @return void
     */
    public function testUnRetourDeGalerieArriveAuPhotographeQuiRepond(): void
    {
        $id = $this->creerGalerie();
        $commentaires = $this->table('GalerieCommentaires');

        $this->connecter($this->idModele);
        // `lu` et `auteur` ne se choisissent pas depuis le formulaire.
        $this->post('/membre/galeries/commenter/' . $id, [
            'contenu' => 'Trop <b>sombre</b>', 'lu' => '1', 'auteur' => 'Chancel',
        ]);
        $this->assertRedirect();
        $retour = $commentaires->find()->where(['galerie_id' => $id])->firstOrFail();
        $this->assertFalse($retour->lu);
        $this->assertNull($retour->auteur);
        $this->assertMailCount(1);
        $this->assertMailContains('/admin/retours-galeries');

        // Le premier n'est pas encore lu : le second n'envoie rien de plus.
        $this->post('/membre/galeries/commenter/' . $id, ['contenu' => 'Et la suivante aussi']);
        $this->assertMailCount(1);

        $this->get('/admin/retours-galeries');
        $this->assertResponseCode(403);

        $this->connecter($this->idAdmin);
        $this->get('/admin');
        $this->assertResponseContains('Retours de galerie à lire');
        $this->get('/admin/retours-galeries');
        $this->assertResponseOk();
        $this->assertResponseContains('Trop &lt;b&gt;sombre&lt;/b&gt;');

        $this->post('/admin/retours-galeries/repondre/' . $retour->id, ['contenu' => 'Je la reprends.']);
        $this->assertRedirect();
        $this->assertTrue($commentaires->get($retour->id)->lu);
        $this->assertMailCount(2);
        $this->assertMailSentTo('modele' . self::DOMAINE);

        $this->connecter($this->idModele);
        $this->get('/membre/galeries/voir/' . $id);
        $this->assertResponseContains('Je la reprends.');
    }

    /**
     * @return void
     */
    public function testUnRetourSeMarqueLuEtSeSupprime(): void
    {
        $commentaires = $this->table('GalerieCommentaires');
        $retour = $commentaires->saveOrFail($commentaires->newEntity([
            'galerie_id' => $this->creerGalerie(), 'user_id' => $this->idModele, 'contenu' => 'Merci',
        ]));

        $this->connecter($this->idAdmin);
        $this->post('/admin/retours-galeries/basculer/' . $retour->id);
        $this->assertTrue($commentaires->get($retour->id)->lu);
        $this->post('/admin/retours-galeries/repondre/' . $retour->id, ['contenu' => '  ']);
        $this->assertSame(1, $commentaires->find()->where(['galerie_id' => $retour->galerie_id])->count());
        $this->post('/admin/retours-galeries/supprimer/' . $retour->id);
        $this->assertFalse($commentaires->exists(['id' => $retour->id]));
    }

    /**
     * Lui envoyer un lien qui répond « introuvable » serait pire que rien.
     *
     * @return void
     */
    public function testUneReponseSurUneGalerieExpireeNEnvoieRien(): void
    {
        $commentaires = $this->table('GalerieCommentaires');
        $id = $this->creerGalerie();
        $this->table('Galeries')->updateAll(['expires_at' => new DateTime('-1 day')], ['id' => $id]);
        $retour = $commentaires->saveOrFail($commentaires->newEntity([
            'galerie_id' => $id, 'user_id' => $this->idModele, 'contenu' => 'Merci',
        ]));

        $this->connecter($this->idAdmin);
        $this->post('/admin/retours-galeries/repondre/' . $retour->id, ['contenu' => 'Avec plaisir']);
        $this->assertRedirect();
        $this->assertMailCount(0);
        $this->assertSame(2, $commentaires->find()->where(['galerie_id' => $id])->count());
    }
}
