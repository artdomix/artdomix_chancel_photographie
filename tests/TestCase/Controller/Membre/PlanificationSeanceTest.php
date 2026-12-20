<?php
declare(strict_types=1);

namespace App\Test\TestCase\Controller\Membre;

use App\Model\Entity\Shooting;
use App\Model\Enum\EtapeSeance;
use App\Model\Enum\Role;
use App\Model\Enum\StatutCandidature;
use App\Model\Enum\TypeMoodboard;
use App\Service\Notification\Rappels;
use App\Service\Seance\FichierAgenda;
use App\Service\Seance\Planification;
use Cake\Console\TestSuite\ConsoleIntegrationTestTrait;
use Cake\I18n\Date;
use Cake\I18n\DateTime;
use Cake\ORM\Table;
use Cake\ORM\TableRegistry;
use Cake\TestSuite\EmailTrait;
use Cake\TestSuite\IntegrationTestTrait;
use Cake\TestSuite\TestCase;

/**
 * De la candidature acceptée à la séance confirmée, et ses rappels.
 */
class PlanificationSeanceTest extends TestCase
{
    use ConsoleIntegrationTestTrait;
    use EmailTrait;
    use IntegrationTestTrait;

    protected const DOMAINE = '@planification.test';

    protected const TITRE = 'Test planification';

    /**
     * @var array<string, int>
     */
    protected array $ids = [];

    /**
     * @return void
     */
    public function setUp(): void
    {
        parent::setUp();
        $this->nettoyer();

        foreach (['admin' => Role::Admin, 'modele' => Role::Membre, 'autre' => Role::Membre] as $nom => $role) {
            $compte = $this->table('Users')->newEntity([
                'email' => $nom . self::DOMAINE, 'password' => 'mot-de-passe-de-test', 'prenom' => ucfirst($nom),
            ]);
            $compte->role = $role;
            $this->ids[$nom] = $this->table('Users')->saveOrFail($compte)->id;
        }

        $this->ids['fiche'] = $this->table('Modeles')->saveOrFail($this->table('Modeles')->newEntity([
            'nom' => self::TITRE, 'user_id' => $this->ids['modele'], 'actif' => true,
        ]))->id;
        $this->ids['seance'] = $this->table('Shootings')->saveOrFail($this->table('Shootings')->newEntity([
            'titre' => self::TITRE, 'modele_id' => $this->ids['fiche'],
        ]))->id;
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
        $this->table('Candidatures')->deleteAll(['email LIKE' => '%' . self::DOMAINE]);

        foreach (['Shootings' => 'titre', 'Moodboards' => 'titre', 'Galeries' => 'nom', 'Modeles' => 'nom'] as $table => $champ) {
            $this->table($table)->deleteAll([$champ . ' LIKE' => '%' . self::TITRE . '%']);
        }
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
     * @param string $nom Compte à simuler.
     * @return void
     */
    protected function connecter(string $nom): void
    {
        $this->_request = [];
        $this->session(['Auth' => $this->table('Users')->get($this->ids[$nom])]);
        $this->enableCsrfToken();
        $this->enableSecurityToken();
    }

    /**
     * @param array<string, mixed> $colonnes Colonnes à changer d'abord.
     * @return \App\Model\Entity\Shooting
     */
    protected function seance(array $colonnes = []): Shooting
    {
        if ($colonnes !== []) {
            $this->table('Shootings')->updateAll($colonnes, ['id' => $this->ids['seance']]);
        }

        /** @var \App\Model\Entity\Shooting */
        return $this->table('Shootings')->get($this->ids['seance'], contain: ['ShootingDates', 'Galeries', 'Albums']);
    }

    /**
     * @return void
     */
    public function testLaCandidatureAccepteePrepareLaSeance(): void
    {
        $candidature = $this->table('Candidatures')->newEntity([
            'prenom' => self::TITRE, 'nom' => 'Martin', 'email' => 'modele' . self::DOMAINE,
            'types_seance' => ['portrait'], 'experience' => 'debutant', 'majeur' => '1',
        ]);
        $this->table('Candidatures')->saveOrFail($candidature);
        $adresse = '/admin/candidatures/creer-seance/' . $candidature->id;

        $this->connecter('admin');
        $this->post($adresse);
        $this->assertNull($this->table('Candidatures')->get($candidature->id)->shooting_id, 'Pas avant l\'acceptation.');

        $candidature->statut = StatutCandidature::Acceptee;
        $candidature->user_id = $this->ids['modele'];
        $this->table('Candidatures')->saveOrFail($candidature);
        $this->get('/admin/candidatures/voir/' . $candidature->id);
        $this->assertResponseContains('Créer la séance');
        $this->post($adresse);

        $id = $this->table('Candidatures')->get($candidature->id)->shooting_id;
        $this->assertRedirectContains('/admin/shootings/modifier/' . $id);
        $seance = $this->table('Shootings')->get($id, contain: ['Moodboards', 'ShootingTaches']);
        $this->assertFalse($seance->actif);
        $this->assertSame($this->ids['fiche'], $seance->modele_id);
        $this->assertSame(TypeMoodboard::Preparation, $seance->moodboard->type);
        $this->assertSame($this->ids['modele'], $seance->moodboard->destinataire_id);
        $this->assertNotEmpty($seance->shooting_taches);

        // Un second clic ne crée pas une seconde séance.
        $this->post($adresse);
        $this->assertRedirectContains('/admin/shootings/modifier/' . $id);
        $this->assertMailCount(0);
    }

    /**
     * @return void
     */
    public function testLeModeleChoisitUneDateProposee(): void
    {
        $id = $this->ids['seance'];
        $jour = Date::today()->addDays(20)->format('Y-m-d');
        $this->connecter('admin');
        $this->get('/admin/shootings/modifier/' . $id);
        $this->assertResponseContains('Proposer des dates au modèle');

        $this->post('/admin/shootings/proposer-dates/' . $id, ['dates' => ['2020-01-01T10:00', '', '']]);
        $this->assertSame([], $this->seance()->shooting_dates, 'Une date passée ne se propose pas.');
        $this->post('/admin/shootings/proposer-dates/' . $id, ['dates' => [$jour . 'T14:30', $jour . 'T14:30', $jour . 'T18:00']]);
        $this->assertCount(2, $this->seance()->shooting_dates);
        $this->assertSame(EtapeSeance::Proposee, $this->seance()->etape);
        $this->assertMailSentTo('modele' . self::DOMAINE);

        $choix = $this->seance()->shooting_dates[0]->id;
        $this->connecter('autre');
        $this->post('/membre/seances/choisir-date/' . $id . '/' . $choix);
        $this->assertResponseCode(403);

        $this->connecter('modele');
        $this->get('/membre/seances/voir/' . $id);
        $this->assertResponseContains('Choisissez votre date');
        $this->post('/membre/seances/choisir-date/' . $id . '/' . $choix);
        $this->assertRedirect();
        $seance = $this->seance();
        $this->assertSame($jour . ' 14:30', $seance->date_shooting->format('Y-m-d') . ' ' . $seance->heure_rdv->format('H:i'));
        $this->assertSame(EtapeSeance::Confirmee, $seance->etape);
        $this->assertSame([], $seance->shooting_dates);
        $this->assertMailCount(2);
        $this->assertMailContains('a choisi le');
    }

    /**
     * @return void
     */
    public function testLeModeleDeclineAvecUnMessage(): void
    {
        (new Planification())->proposer($this->seance(), [DateTime::now()->addDays(10)]);
        $this->connecter('modele');
        $this->post('/membre/seances/decliner/' . $this->ids['seance'], ['message' => 'Plutôt un <b>samedi</b>']);
        $this->assertRedirect();
        $this->assertSame(EtapeSeance::Declinee, $this->seance()->etape);
        $this->assertMailCount(1);

        $this->connecter('admin');
        $this->get('/admin/shootings/modifier/' . $this->ids['seance']);
        $this->assertResponseContains('Plutôt un &lt;b&gt;samedi&lt;/b&gt;');
    }

    /**
     * @return void
     */
    public function testDeplacerLaSeanceAnnuleLaConfirmation(): void
    {
        $id = $this->ids['seance'];
        $jour = Date::today()->addDays(10);
        $this->seance(['date_shooting' => $jour, 'heure_rdv' => '14:30:00']);
        $this->assertSame(EtapeSeance::AConfirmer, $this->seance()->etape);
        $this->connecter('modele');
        $this->post('/membre/seances/confirmer/' . $id);
        $this->assertNotNull($this->seance()->confirmee_le);

        $saisie = ['titre' => self::TITRE, 'modele_id' => $this->ids['fiche'], 'date_shooting' => $jour->format('Y-m-d')];
        $this->connecter('admin');
        $this->post('/admin/shootings/modifier/' . $id, ['heure_rdv' => '14:30', 'lieu' => 'Lyon'] + $saisie);
        $this->assertSame('Lyon', $this->seance()->lieu);
        $this->assertNotNull($this->seance()->confirmee_le, 'Changer le lieu garde la confirmation.');
        $this->post('/admin/shootings/modifier/' . $id, ['heure_rdv' => '16:00'] + $saisie);
        $this->assertNull($this->seance()->confirmee_le);
    }

    /**
     * @return void
     */
    public function testLEtapeSuitLesGaleries(): void
    {
        $this->assertSame(EtapeSeance::APlanifier, $this->seance()->etape);
        $this->assertSame(EtapeSeance::Realisee, $this->seance(['date_shooting' => Date::today()->subDays(1)])->etape);

        $galerie = $this->table('Galeries')->saveOrFail($this->table('Galeries')->newEntity([
            'nom' => self::TITRE, 'shooting_id' => $this->ids['seance'], 'etape' => 'epreuves', 'actif' => true,
        ]));
        $this->assertSame(EtapeSeance::AChoisir, $this->seance()->etape);
        $this->table('Galeries')->updateAll(['selection_validee_le' => DateTime::now()], ['id' => $galerie->id]);
        $this->assertSame(EtapeSeance::Retouche, $this->seance()->etape);
        $this->table('Galeries')->updateAll(['etape' => 'finales'], ['id' => $galerie->id]);
        $this->assertSame(EtapeSeance::Livree, $this->seance()->etape);

        $this->connecter('modele');
        $this->get('/membre/seances');
        $this->assertResponseContains('Photos livrées');
        $this->post('/membre/seances/confirmer/' . $this->ids['seance']);
        $this->assertResponseCode(403, 'Une séance passée ne se confirme plus.');
    }

    /**
     * @return void
     */
    public function testLeFichierAgenda(): void
    {
        $this->connecter('modele');
        $this->get('/membre/seances/agenda/' . $this->ids['seance']);
        $this->assertResponseCode(404);

        $this->seance(['date_shooting' => '2030-05-04', 'heure_rdv' => '14:30:00', 'adresse_rdv' => '12 rue de l\'Été, Lyon']);
        $this->get('/membre/seances/agenda/' . $this->ids['seance']);
        $this->assertResponseOk();
        $this->assertHeaderContains('Content-Type', 'text/calendar');
        $this->assertResponseContains("DTSTART:20300504T143000\r\n");
        $this->assertResponseContains('LOCATION:12 rue de l\'Été\\, Lyon');

        $seance = $this->seance();
        $seance->titre = str_repeat('é', 120);

        foreach (explode("\r\n", (new FichierAgenda())->contenu($seance, 'https://exemple.test/x')) as $ligne) {
            $this->assertLessThanOrEqual(75, strlen($ligne));
            $this->assertTrue(mb_check_encoding($ligne, 'UTF-8'));
        }

        $this->connecter('autre');
        $this->get('/membre/seances/agenda/' . $this->ids['seance']);
        $this->assertResponseCode(403);
    }

    /**
     * @return void
     */
    public function testLesRappelsNePartentQuUneFois(): void
    {
        $this->seance(['date_shooting' => Date::today()->addDays(7), 'heure_rdv' => '14:30:00']);
        $galerie = $this->table('Galeries')->saveOrFail($this->table('Galeries')->newEntity([
            'nom' => self::TITRE, 'client_id' => $this->ids['modele'], 'actif' => true,
            'telechargement_actif' => true, 'expires_at' => DateTime::now()->addDays(3),
        ]));
        $rappels = new Rappels();
        $miens = fn(array $liste): array => array_values(array_filter(
            $liste,
            fn(string $r): bool => str_contains($r, self::DOMAINE),
        ));

        $this->exec('rappels envoyer --dry-run');
        $this->assertExitSuccess();
        $this->assertOutputContains('dans 7 jours');
        $this->assertMailCount(0);

        $envoyes = $miens($rappels->envoyer());
        $this->assertCount(2, $envoyes);
        $this->assertStringContainsString('confirmer votre présence', $envoyes[0]);
        $this->assertStringContainsString('télécharger vos photos', $envoyes[1]);
        $this->assertMailSentTo('modele' . self::DOMAINE);
        $this->assertSame([], $miens($rappels->envoyer()));

        // La veille a son propre rappel, et une galerie prolongée est rappelée.
        $this->seance(['date_shooting' => Date::today()->addDays(1), 'confirmee_le' => DateTime::now()]);
        $this->table('Galeries')->updateAll(['expires_at' => DateTime::now()->addDays(5)], ['id' => $galerie->id]);
        $envoyes = $miens($rappels->envoyer());
        $this->assertCount(2, $envoyes);
        $this->assertStringContainsString('demain à 14:30', $envoyes[0]);
        $this->assertStringNotContainsString('confirmer', $envoyes[0]);

        $this->seance(['date_shooting' => Date::today()->addDays(6), 'dates_declinees_le' => DateTime::now()]);
        $this->assertSame([], $miens($rappels->envoyer()));
    }
}
