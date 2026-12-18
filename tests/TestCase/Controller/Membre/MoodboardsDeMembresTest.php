<?php
declare(strict_types=1);

namespace App\Test\TestCase\Controller\Membre;

use App\Model\Entity\Moodboard;
use App\Model\Enum\Role;
use App\Model\Enum\TypeMoodboard;
use App\Model\Enum\Visibilite;
use Cake\ORM\Table;
use Cake\ORM\TableRegistry;
use Cake\TestSuite\EmailTrait;
use Cake\TestSuite\IntegrationTestTrait;
use Cake\TestSuite\TestCase;
use Cake\Utility\Text;

/**
 * Moodboards créés par les membres, composés à plusieurs et commentés.
 */
class MoodboardsDeMembresTest extends TestCase
{
    use EmailTrait;
    use IntegrationTestTrait;

    protected const DOMAINE = '@moodboard-membre.test';

    protected const TITRE = 'Test moodboard de membre';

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

        foreach (['admin' => Role::Admin, 'lou' => Role::Membre, 'sam' => Role::Membre, 'zoe' => Role::Membre] as $nom => $role) {
            $compte = $this->table('Users')->newEntity([
                'email' => $nom . self::DOMAINE, 'password' => 'mot-de-passe-de-test', 'prenom' => ucfirst($nom),
            ]);
            $compte->role = $role;
            $this->ids[$nom] = $this->table('Users')->saveOrFail($compte)->id;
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
        $this->table('Moodboards')->deleteAll(['titre LIKE' => self::TITRE . '%']);
        $this->table('Photos')->deleteAll(['fichier LIKE' => 'test-moodboard-membre-%']);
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
     * Moodboard de Lou, auquel Sam est assigné.
     *
     * @param string $type Type.
     * @return \App\Model\Entity\Moodboard
     */
    protected function creer(string $type = 'preparation'): Moodboard
    {
        $table = $this->table('Moodboards');
        /** @var \App\Model\Entity\Moodboard $moodboard */
        $moodboard = $table->newEntity([
            'titre' => self::TITRE, 'type' => $type, 'visibilite' => 'prive', 'theme' => 'mosaique-flip',
            'commentaires_actifs' => true, 'user_id' => $this->ids['lou'],
            'membres' => ['_ids' => [$this->ids['sam']]],
        ], ['associated' => ['Membres' => ['onlyIds' => true]]]);

        return $table->saveOrFail($moodboard);
    }

    /**
     * @param string $nom Fin du nom de fichier.
     * @param int|null $moodboard Moodboard où la ranger.
     * @return int
     */
    protected function creerPhoto(string $nom, ?int $moodboard = null): int
    {
        $photo = $this->table('Photos')->newEntity(['titre' => 'Photo ' . $nom, 'actif' => false]);
        $photo->patch([
            'uuid' => Text::uuid(), 'fichier' => 'test-moodboard-membre-' . $nom, 'extension_origine' => 'jpg',
            'largeur' => 800, 'hauteur' => 1200,
        ], ['guard' => false]);
        $this->table('Photos')->saveOrFail($photo);

        if ($moodboard !== null) {
            $this->table('MoodboardsPhotos')->saveOrFail($this->table('MoodboardsPhotos')->newEntity([
                'moodboard_id' => $moodboard, 'photo_id' => $photo->id, 'ordre' => 0,
            ]));
        }

        return $photo->id;
    }

    /**
     * Le type est présélectionné, et un champ glissé dans la requête ne rend pas
     * le moodboard public.
     *
     * @return void
     */
    public function testUnMembreCreeUnMoodboardDePreparationPrive(): void
    {
        $this->connecter('lou');
        $this->get('/membre/moodboards/creer');
        $this->assertResponseOk();
        $this->assertResponseRegExp('#value="preparation"[^>]*checked|checked[^>]*value="preparation"#');

        $this->post('/membre/moodboards/creer', [
            'titre' => self::TITRE, 'visibilite' => 'public', 'user_id' => $this->ids['sam'],
        ]);
        $this->assertRedirectContains('/membre/moodboards/voir/');

        $moodboard = $this->table('Moodboards')->find()->where(['titre' => self::TITRE])->firstOrFail();
        $this->assertSame(TypeMoodboard::Preparation, $moodboard->type);
        $this->assertSame(Visibilite::Prive, $moodboard->visibilite);
        $this->assertSame($this->ids['lou'], $moodboard->user_id);

        $this->get('/membre');
        $this->assertResponseContains(self::TITRE);
        $this->connecter('zoe');
        $this->get('/membre/moodboards/voir/' . $moodboard->id);
        $this->assertResponseCode(403);
    }

    /**
     * @return void
     */
    public function testUnMembreAssigneModifieUnePreparation(): void
    {
        $moodboard = $this->creer();
        $photo = $this->creerPhoto('retiree', $moodboard->id);

        $this->connecter('sam');
        $this->get('/membre');
        $this->assertResponseContains(self::TITRE);
        $this->get('/membre/moodboards/modifier/' . $moodboard->id);
        $this->assertResponseOk();

        // Le type reste au créateur, même si le champ est envoyé.
        $this->post('/membre/moodboards/modifier/' . $moodboard->id, [
            'titre' => self::TITRE . ' repris', 'theme' => 'mosaique-flip', 'type' => 'inspiration',
        ]);
        $this->assertRedirect();
        $relu = $this->table('Moodboards')->get($moodboard->id, contain: ['Membres', 'Photos']);
        $this->assertSame(self::TITRE . ' repris', $relu->titre);
        $this->assertSame(TypeMoodboard::Preparation, $relu->type);
        $this->assertCount(1, $relu->membres);
        $this->assertCount(1, $relu->photos);

        $this->post(sprintf('/membre/moodboards/retirer-photo/%d/%d', $moodboard->id, $photo));
        $this->assertRedirect();
        $this->assertSame(0, $this->table('MoodboardsPhotos')->find()->where(['photo_id' => $photo])->count());

        $this->post('/membre/moodboards/supprimer/' . $moodboard->id);
        $this->assertResponseCode(403);
    }

    /**
     * @return void
     */
    public function testUnMembreAssigneConsulteSeulementLesAutresTypes(): void
    {
        foreach (['inspiration', 'coup-de-coeur'] as $type) {
            $moodboard = $this->creer($type);
            $photo = $this->creerPhoto($type, $moodboard->id);

            $this->connecter('sam');
            $this->get('/membre/moodboards/voir/' . $moodboard->id);
            $this->assertResponseOk();
            $this->get('/membre/moodboards/modifier/' . $moodboard->id);
            $this->assertResponseCode(403);
            $this->post(sprintf('/membre/moodboards/retirer-photo/%d/%d', $moodboard->id, $photo));
            $this->assertResponseCode(403);
            $this->table('Moodboards')->delete($moodboard);
        }
    }

    /**
     * @return void
     */
    public function testLeCreateurAssigneEtRetireUnMembre(): void
    {
        $moodboard = $this->creer();
        $junction = $this->table('Moodboards')->getAssociation('Membres')->junction();

        $this->connecter('sam');
        $this->post('/membre/moodboards/assigner/' . $moodboard->id, ['email' => 'zoe' . self::DOMAINE]);
        $this->assertResponseCode(403);

        $this->connecter('lou');
        // Un administrateur ne s'assigne pas, et une seconde fois ne change rien.
        foreach (['admin', 'zoe', 'zoe', 'inconnue'] as $nom) {
            $this->post('/membre/moodboards/assigner/' . $moodboard->id, ['email' => $nom . self::DOMAINE]);
            $this->assertRedirect();
        }

        $this->assertSame(2, $junction->find()->where(['moodboard_id' => $moodboard->id])->count());
        $this->assertMailCount(1);
        $this->assertMailSentTo('zoe' . self::DOMAINE);

        // Les adresses des participants ne sont pas montrées.
        $this->get('/membre/moodboards/voir/' . $moodboard->id);
        $this->assertResponseContains('Zoe');
        $this->assertResponseNotContains('zoe' . self::DOMAINE);

        $this->post(sprintf('/membre/moodboards/retirer-membre/%d/%d', $moodboard->id, $this->ids['zoe']));
        $this->assertSame(1, $junction->find()->where(['moodboard_id' => $moodboard->id])->count());
    }

    /**
     * @return void
     */
    public function testUnCommentaireCiteUnePhotoDuMoodboardSeulement(): void
    {
        $moodboard = $this->creer();
        $citee = $this->creerPhoto('citee', $moodboard->id);
        $ailleurs = $this->creerPhoto('ailleurs');
        $adresse = '/membre/moodboards/commenter/' . $moodboard->id;

        $this->connecter('sam');
        $this->post($adresse, ['auteur' => 'Sam', 'contenu' => 'Cette pose', 'photo_id' => (string)$citee]);
        $this->post($adresse, ['auteur' => 'Sam', 'contenu' => 'Photo étrangère', 'photo_id' => (string)$ailleurs]);
        $this->post($adresse, ['auteur' => 'Sam', 'contenu' => 'Sans photo', 'photo_id' => '']);

        $commentaires = $this->table('MoodboardCommentaires')->find('list', keyField: 'contenu', valueField: 'photo_id')
            ->where(['moodboard_id' => $moodboard->id])
            ->toArray();
        $this->assertEquals(['Cette pose' => $citee, 'Photo étrangère' => null, 'Sans photo' => null], $commentaires);

        // Publié sans attendre, et signalé au créateur sans courriel.
        $this->connecter('lou');
        $this->get('/membre/moodboards/voir/' . $moodboard->id);
        $this->assertResponseContains('Cette pose');
        $this->assertResponseContains('Agrandir la photo citée : Photo citee');
        $this->assertSame(3, $this->table('Notifications')->find('nonLues', membre: $this->ids['lou'])->count());
        $this->assertMailCount(0);

        // Retirée du moodboard, la photo privée n'est plus montrée.
        $this->table('MoodboardsPhotos')->deleteAll(['photo_id' => $citee]);
        $this->get('/membre/moodboards/voir/' . $moodboard->id);
        $this->assertResponseNotContains('Agrandir la photo citée');
    }

    /**
     * Un simple visiteur passe toujours par la relecture.
     *
     * @return void
     */
    public function testLeCommentaireDUnVisiteurAttendLaRelecture(): void
    {
        $moodboard = $this->creer();
        $photo = $this->creerPhoto('partagee', $moodboard->id);
        $this->enableCsrfToken();
        $this->enableSecurityToken();

        $this->get('/m/' . $moodboard->share_token);
        $this->assertResponseOk();
        $this->assertResponseContains('Citer une photo');
        $this->post('/m/commenter/' . $moodboard->share_token, [
            'auteur' => 'Passant', 'contenu' => 'Jolie', 'photo_id' => (string)$photo,
        ]);

        $commentaire = $this->table('MoodboardCommentaires')->find()
            ->where(['moodboard_id' => $moodboard->id])->firstOrFail();
        $this->assertFalse($commentaire->valide);
        $this->assertSame($photo, $commentaire->photo_id);
    }

    /**
     * @return void
     */
    public function testLAdminChoisitLeTypeEtLesMembres(): void
    {
        $this->connecter('admin');
        $this->get('/admin/moodboards/modifier');
        $this->assertResponseRegExp('#value="preparation"[^>]*checked|checked[^>]*value="preparation"#');

        $this->post('/admin/moodboards/modifier', [
            'titre' => self::TITRE, 'theme' => 'mosaique-flip', 'visibilite' => 'prive', 'type' => 'coup-de-coeur',
            'membres' => ['_ids' => [$this->ids['sam'], $this->ids['zoe']]],
        ]);
        $this->assertRedirect();
        $moodboard = $this->table('Moodboards')->find()->where(['titre' => self::TITRE])
            ->contain(['Membres'])->firstOrFail();
        $this->assertSame(TypeMoodboard::CoupDeCoeur, $moodboard->type);
        $this->assertCount(2, $moodboard->membres);

        $this->get('/admin/moodboards?type=coup-de-coeur');
        $this->assertResponseContains(self::TITRE);
        $this->get('/admin/moodboards?type=inspiration');
        $this->assertResponseNotContains(self::TITRE);

        $this->post('/admin/moodboards/prevenir/' . $moodboard->id);
        $this->assertMailCount(2);
    }
}
