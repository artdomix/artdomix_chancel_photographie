<?php
declare(strict_types=1);

namespace App\Test\TestCase\Controller\Membre;

use App\Model\Entity\Autorisation;
use App\Model\Entity\Modele;
use App\Model\Entity\Shooting;
use App\Model\Enum\AccordPhoto;
use App\Model\Enum\EtatDiffusion;
use App\Model\Enum\Role;
use App\Model\Enum\UsageDiffusion;
use App\Service\Diffusion\AccordsDiffusion;
use App\Service\Diffusion\TexteAutorisation;
use App\Service\Instagram\PublicateurInstagram;
use Cake\I18n\Date;
use Cake\I18n\DateTime;
use Cake\ORM\Table;
use Cake\ORM\TableRegistry;
use Cake\TestSuite\EmailTrait;
use Cake\TestSuite\IntegrationTestTrait;
use Cake\TestSuite\TestCase;
use Cake\Utility\Text;

/**
 * Autorisation signée, choix photo par photo, et ce qu'ils empêchent.
 */
class DiffusionTest extends TestCase
{
    use EmailTrait;
    use IntegrationTestTrait;

    protected const DOMAINE = '@diffusion.test';

    protected const TITRE = 'Test diffusion';

    /**
     * @var array<string, int>
     */
    protected array $ids = [];

    protected Modele $fiche;

    protected Shooting $seance;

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

        $this->fiche = $this->table('Modeles')->saveOrFail($this->table('Modeles')->newEntity([
            'nom' => self::TITRE, 'user_id' => $this->ids['modele'], 'actif' => true,
        ]));
        $this->seance = $this->table('Shootings')->saveOrFail($this->table('Shootings')->newEntity([
            'titre' => self::TITRE, 'modele_id' => $this->fiche->id, 'date_shooting' => Date::today()->subDays(2),
        ]));
        $this->ids['livree'] = $this->creerPhoto('livree', false);
        $this->ids['publique'] = $this->creerPhoto('publique');
        $this->ids['privee'] = $this->creerPhoto('privee', false);
        $this->ids['etrangere'] = $this->creerPhoto('etrangere');

        $this->ids['galerie'] = $this->table('Galeries')->saveOrFail($this->table('Galeries')->newEntity([
            'nom' => self::TITRE, 'client_id' => $this->ids['modele'], 'shooting_id' => $this->seance->id,
            'actif' => true, 'photos' => ['_ids' => [$this->ids['livree']]],
        ]))->id;

        foreach (['public' => 'publique', 'prive' => 'privee'] as $visibilite => $photo) {
            $this->ids['album-' . $visibilite] = $this->table('Albums')->saveOrFail($this->table('Albums')->newEntity([
                'nom' => self::TITRE . ' ' . $visibilite, 'visibilite' => $visibilite, 'actif' => true,
                'photos' => ['_ids' => [$this->ids[$photo]]],
                'shootings' => ['_ids' => [$this->seance->id]],
            ], ['associated' => ['Photos']]))->id;
            $this->table('AlbumsShootings')->saveOrFail($this->table('AlbumsShootings')->newEntity([
                'album_id' => $this->ids['album-' . $visibilite], 'shooting_id' => $this->seance->id,
            ], ['accessibleFields' => ['*' => true]]));
        }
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
        $this->table('Config')->deleteAll(['cle' => TexteAutorisation::CLE]);
        $this->table('Autorisations')->deleteAll(['texte LIKE' => '%' . self::TITRE . '%']);
        $this->table('Galeries')->deleteAll(['nom LIKE' => self::TITRE . '%']);
        $this->table('Shootings')->deleteAll(['titre LIKE' => self::TITRE . '%']);
        $this->table('Modeles')->deleteAll(['nom LIKE' => self::TITRE . '%']);
        $this->table('Albums')->deleteAll(['nom LIKE' => self::TITRE . '%']);
        $this->table('Photos')->deleteAll(['fichier LIKE' => 'test-diffusion-%']);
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
     * @param string $nom Fin du nom de fichier.
     * @param bool $actif Visible sur le site.
     * @return int
     */
    protected function creerPhoto(string $nom, bool $actif = true): int
    {
        $photo = $this->table('Photos')->newEntity(['titre' => 'Photo ' . $nom, 'actif' => $actif]);
        $photo->patch([
            'uuid' => Text::uuid(), 'fichier' => 'test-diffusion-' . $nom, 'extension_origine' => 'jpg',
            'largeur' => 800, 'hauteur' => 1200,
        ], ['guard' => false]);

        return $this->table('Photos')->saveOrFail($photo)->id;
    }

    /**
     * @param array<string, mixed> $donnees Saisie à changer.
     * @return array<string, mixed>
     */
    protected function saisie(array $donnees = []): array
    {
        return $donnees + [
            'empreinte' => (new TexteAutorisation())->empreinte(),
            'usages' => ['site'],
            'duree_annees' => '3',
            'nom_affiche' => 'Lou',
            'signataire' => 'Lou Martin',
            'accord' => '1',
        ];
    }

    /**
     * @param list<string> $usages Usages autorisés.
     * @return \App\Model\Entity\Autorisation
     */
    protected function signer(array $usages = ['site', 'reseaux']): Autorisation
    {
        /** @var \App\Model\Entity\Autorisation $autorisation */
        $autorisation = $this->table('Autorisations')->newEntity($this->saisie(['usages' => $usages]));
        $seance = $this->table('Shootings')->get($this->seance->id, contain: ['Modeles']);
        (new AccordsDiffusion())->signer($seance, $autorisation, '127.0.0.1');

        return $autorisation;
    }

    /**
     * @param string $photo Photo.
     * @param \App\Model\Enum\UsageDiffusion $usage Usage.
     * @return \App\Model\Enum\EtatDiffusion|null
     */
    protected function etat(string $photo, UsageDiffusion $usage = UsageDiffusion::Site): ?EtatDiffusion
    {
        return (new AccordsDiffusion())->etats([$this->ids[$photo]], $usage)[$this->ids[$photo]] ?? null;
    }

    /**
     * @return void
     */
    public function testLeModeleSigneEtLeTexteEstConserve(): void
    {
        $this->connecter('modele');
        $this->get('/membre/seances/voir/' . $this->seance->id);
        $this->assertResponseContains('/membre/diffusion/voir/' . $this->seance->id);
        $this->get('/membre/galeries/voir/' . $this->ids['galerie']);
        $this->assertResponseContains('/membre/diffusion/voir/' . $this->seance->id);
        $this->get('/membre/diffusion/voir/' . $this->seance->id);
        $this->assertResponseOk();

        $this->post('/membre/diffusion/signer/' . $this->seance->id, $this->saisie());
        $this->assertRedirect();
        $this->assertMailCount(1);

        /** @var \App\Model\Entity\Autorisation $signee */
        $signee = $this->table('Autorisations')->find()->where(['shooting_id' => $this->seance->id])->firstOrFail();
        $this->assertSame([UsageDiffusion::Site], $signee->listeUsages());
        $this->assertTrue($signee->estActive());
        $this->assertStringContainsString('Lou Martin', $signee->texte);
        $this->assertStringContainsString('Je peux refuser chaque photographie', $signee->texte);

        // Changer le réglage ensuite ne réécrit pas ce qui a été signé.
        $this->table('Config')->saveOrFail($this->table('Config')->newEntity([
            'cle' => TexteAutorisation::CLE, 'valeur' => 'Nouveau texte', 'type' => 'texte',
        ]));
        $this->assertSame($signee->texte, $this->table('Autorisations')->get($signee->id)->texte);

        // Et l'ancienne page ne permet plus de signer le nouveau.
        $this->post('/membre/diffusion/signer/' . $this->seance->id, $this->saisie(['empreinte' => 'ancienne']));
        $this->assertResponseOk();
        $this->assertResponseContains('Nouveau texte');
        $this->assertSame(1, $this->table('Autorisations')->find()->where(['shooting_id' => $this->seance->id])->count());
    }

    /**
     * @return void
     */
    public function testUneSignatureIncompleteEstRefusee(): void
    {
        $this->connecter('modele');

        foreach ([['usages' => []], ['usages' => ['publicite']], ['signataire' => ' '], ['accord' => '0'], ['duree_annees' => '99']] as $defaut) {
            $this->post('/membre/diffusion/signer/' . $this->seance->id, $this->saisie($defaut));
            $this->assertResponseOk((string)json_encode($defaut));
        }

        $this->assertSame(0, $this->table('Autorisations')->find()->where(['shooting_id' => $this->seance->id])->count());
    }

    /**
     * @return void
     */
    public function testPersonneDAutreNeDecide(): void
    {
        foreach (['autre', 'admin'] as $nom) {
            $this->connecter($nom);
            $this->get('/membre/diffusion/voir/' . $this->seance->id);
            $this->assertResponseCode(403);
            $this->post('/membre/diffusion/signer/' . $this->seance->id, $this->saisie());
            $this->assertResponseCode(403);
            $this->post(
                sprintf('/membre/diffusion/decider/%d/%d', $this->seance->id, $this->ids['livree']),
                ['accord' => 'accepte'],
            );
            $this->assertResponseCode(403);
        }
    }

    /**
     * Un album privé relié à la séance ne montre rien au modèle.
     *
     * @return void
     */
    public function testLeModeleNeVoitQueCeQuiLuiEstLivreOuEstPublic(): void
    {
        $this->connecter('modele');
        $this->get('/membre/diffusion/voir/' . $this->seance->id);
        $this->assertSame(
            [$this->ids['livree'], $this->ids['publique']],
            array_map(fn($photo): int => $photo->id, $this->viewVariable('photos')),
        );

        foreach (['privee', 'etrangere'] as $photo) {
            $this->post(
                sprintf('/membre/diffusion/decider/%d/%d', $this->seance->id, $this->ids[$photo]),
                ['accord' => 'accepte'],
            );
            $this->assertResponseCode(404);
        }

        // Galerie expirée : elle se ferme, sauf pour ce qui est déjà tranché.
        $this->table('Galeries')->updateAll(['expires_at' => new DateTime('-1 day')], ['id' => $this->ids['galerie']]);
        $this->get('/membre/diffusion/voir/' . $this->seance->id);
        $this->assertCount(1, $this->viewVariable('photos'));
        (new AccordsDiffusion())->decider($this->fiche->id, $this->ids['livree'], AccordPhoto::Accepte);
        $this->get('/membre/diffusion/voir/' . $this->seance->id);
        $this->assertCount(2, $this->viewVariable('photos'));
    }

    /**
     * @return void
     */
    public function testLesEtatsSuiventLAutorisationEtLesChoix(): void
    {
        $accords = new AccordsDiffusion();
        $this->assertNull($this->etat('etrangere'));
        $this->assertSame(EtatDiffusion::Manquant, $this->etat('livree'));

        $accords->decider($this->fiche->id, $this->ids['livree'], AccordPhoto::Accepte);
        $this->assertSame(EtatDiffusion::Manquant, $this->etat('livree'), 'Accepter une photo ne remplace pas la signature.');

        $signee = $this->signer(['site']);
        $this->assertSame(EtatDiffusion::Accorde, $this->etat('livree'));
        $this->assertSame(EtatDiffusion::Manquant, $this->etat('publique'));
        $this->assertSame(EtatDiffusion::Refuse, $this->etat('livree', UsageDiffusion::Reseaux));

        $this->table('Autorisations')->updateAll(['expire_le' => Date::today()->subDays(1)], ['id' => $signee->id]);
        $this->assertSame(EtatDiffusion::Manquant, $this->etat('livree'));
        $this->table('Autorisations')->updateAll(['retiree_le' => DateTime::now()], ['id' => $signee->id]);
        $this->assertSame(EtatDiffusion::Refuse, $this->etat('livree'));

        // Signer de nouveau après un retrait rétablit l'accord.
        $this->signer(['site', 'reseaux']);
        $this->assertSame(EtatDiffusion::Accorde, $this->etat('livree', UsageDiffusion::Reseaux));
    }

    /**
     * @return void
     */
    public function testUnRefusEstSignaleEtSeRetireDuSite(): void
    {
        $this->connecter('modele');
        $this->configRequest(['headers' => ['HX-Request' => 'true']]);
        $this->post(
            sprintf('/membre/diffusion/decider/%d/%d', $this->seance->id, $this->ids['publique']),
            ['accord' => 'refuse'],
        );
        $this->assertResponseOk();
        $this->assertResponseContains('aria-pressed="true"');
        $this->assertResponseNotContains('<html');
        $this->assertMailCount(1);
        $this->assertMailContains('/admin/diffusions/voir/' . $this->seance->id);

        $this->connecter('admin');
        $this->get('/admin');
        $this->assertResponseContains('Photos refusées encore en ligne');
        $this->get('/admin/albums/modifier/' . $this->ids['album-public']);
        $this->assertResponseContains('1 photo(s) refusée(s)');
        $this->get('/admin/photos/modifier/' . $this->ids['publique']);
        $this->assertResponseContains('1 photo(s) refusée(s)');
        $this->get('/admin/diffusions');
        $this->assertResponseContains('1 refusée(s) encore en ligne');
        $this->get('/admin/diffusions/voir/' . $this->seance->id);
        $this->assertResponseOk();

        $this->post('/admin/diffusions/retirer-refusees/' . $this->seance->id);
        $this->assertRedirect();
        $this->assertFalse($this->table('Photos')->get($this->ids['publique'])->actif);
        $this->assertTrue($this->table('Photos')->get($this->ids['etrangere'])->actif);
        $this->assertSame([], (new AccordsDiffusion())->refuseesEnLigne());
    }

    /**
     * Une photo ajoutée pendant que la page était ouverte n'a pas été vue.
     *
     * @return void
     */
    public function testToutAccepterSeLimiteAuxPhotosAffichees(): void
    {
        (new AccordsDiffusion())->decider($this->fiche->id, $this->ids['publique'], AccordPhoto::Refuse);
        $this->connecter('modele');
        $this->post('/membre/diffusion/tout-accepter/' . $this->seance->id, [
            'photos' => implode(',', [$this->ids['publique'], $this->ids['privee'], $this->ids['etrangere']]),
        ]);
        $this->assertRedirect();
        $this->assertSame(
            [$this->ids['publique'] => AccordPhoto::Refuse],
            (new AccordsDiffusion())->choix($this->fiche->id),
        );

        $this->post('/membre/diffusion/tout-accepter/' . $this->seance->id, ['photos' => (string)$this->ids['livree']]);
        $this->assertSame(AccordPhoto::Accepte, (new AccordsDiffusion())->choix($this->fiche->id)[$this->ids['livree']]);
    }

    /**
     * @return void
     */
    public function testLeRetraitPrevientLePhotographe(): void
    {
        $this->signer();
        $this->connecter('modele');
        $this->post('/membre/diffusion/retirer/' . $this->seance->id);
        $this->assertRedirect();
        $this->assertMailCount(1);
        $this->assertContains($this->ids['publique'], (new AccordsDiffusion())->refuseesEnLigne());
    }

    /**
     * @return void
     */
    public function testInstagramEstBloqueParUnRefusSeulement(): void
    {
        $publication = $this->table('InstagramPublications')->newEmptyEntity();
        $publication->photos = [$this->table('Photos')->get($this->ids['livree'])];
        $bloque = fn(): bool => str_contains(
            implode(' ', PublicateurInstagram::parDefaut()->verifier($publication)),
            'pas autorisée par son modèle',
        );

        $this->assertFalse($bloque());
        $this->signer(['site']);
        $this->assertTrue($bloque());
        $this->signer(['reseaux']);
        $this->assertFalse($bloque());
    }

    /**
     * @return void
     */
    public function testLaDemandePrevientLeModeleEtLaPreuveSurvitALaSeance(): void
    {
        $this->connecter('admin');
        $this->post('/admin/diffusions/demander/' . $this->seance->id);
        $this->assertRedirect();
        $this->assertMailSentTo('modele' . self::DOMAINE);

        $signee = $this->signer();
        $this->table('Shootings')->deleteOrFail($this->table('Shootings')->get($this->seance->id));
        $this->assertNull($this->table('Autorisations')->get($signee->id)->shooting_id);
        $this->get('/admin/diffusions');
        $this->assertResponseContains('Séances ou fiches supprimées');
        $this->assertResponseContains('Lou Martin');
    }
}
