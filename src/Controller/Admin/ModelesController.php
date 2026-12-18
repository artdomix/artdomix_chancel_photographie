<?php
declare(strict_types=1);

namespace App\Controller\Admin;

use App\Model\Entity\Modele;
use App\Model\Enum\Role;
use App\Service\Notification\Notifieur;
use Cake\Datasource\EntityInterface;
use Cake\Http\Response;

/**
 * Modèles photographiés, rattachés aux shootings.
 */
class ModelesController extends CrudController
{
    protected string $modele = 'Modeles';

    protected string $sectionTitre = 'Modèles';

    protected string $sectionSingulier = 'modèle';

    protected array $contain = ['Photos', 'Users'];

    protected ?string $encart = 'admin/proposition_modele';

    protected array $tri = ['Modeles.nom' => 'ASC'];

    protected array $colonnes = [
        'nom' => 'Nom',
        'instagram' => 'Instagram',
        'user' => 'Compte membre',
        'actif' => 'En ligne',
        'page_publique' => 'Page publique',
        'proposition_le' => 'Changements proposés',
    ];

    /**
     * @param \Cake\Datasource\EntityInterface $entite Entité en cours d'édition.
     * @return array<string, array<string, mixed>>
     */
    protected function champs(EntityInterface $entite): array
    {
        return [
            'nom' => [],
            'description' => ['type' => 'textarea', 'rows' => 4],
            'photo_id' => [
                'type' => 'select',
                'options' => $this->listePhotos(),
                'empty' => '— Aucun portrait —',
                'label' => 'Portrait',
                'selecteurPhoto' => true,
            ],
            'instagram' => ['aide' => 'Nom du compte, sans l\'arobase.'],
            'site' => ['label' => 'Site web'],
            'user_id' => [
                'type' => 'select',
                'options' => $this->fetchTable('Users')->find('list', valueField: 'email')
                    ->where(['Users.role' => Role::Membre])
                    ->orderBy(['Users.email' => 'ASC'])
                    ->toArray(),
                'empty' => '— Aucun compte —',
                'label' => 'Compte membre',
                'aide' => 'La personne retrouve alors ses séances et sa fiche dans son espace.',
            ],
            'actif' => ['label' => 'En ligne'],
            'page_publique' => [
                'label' => 'Page publique à son nom',
                'aide' => 'À cocher avec son accord. Un modèle relié à un compte peut la retirer lui-même.',
            ],
        ];
    }

    /**
     * Reporte sur la fiche les changements proposés par le modèle.
     *
     * @param string|null $id Identifiant de la fiche.
     * @return \Cake\Http\Response|null
     */
    public function accepterProposition(?string $id = null): ?Response
    {
        return $this->trancher($id, true);
    }

    /**
     * @param string|null $id Identifiant de la fiche.
     * @return \Cake\Http\Response|null
     */
    public function refuserProposition(?string $id = null): ?Response
    {
        return $this->trancher($id, false);
    }

    /**
     * @param string|null $id Identifiant de la fiche.
     * @param bool $accepter Reporter les changements, ou les écarter.
     * @return \Cake\Http\Response|null
     */
    protected function trancher(?string $id, bool $accepter): ?Response
    {
        $this->request->allowMethod('post');

        /** @var \App\Model\Entity\Modele $modele */
        $modele = $this->parId((string)$id);

        if (!$modele->aUneProposition()) {
            $this->Flash->info(__('Cette fiche n\'a pas de changement en attente.'));

            return $this->redirect(['action' => 'modifier', $modele->id]);
        }

        foreach (Modele::CHAMPS_PROPOSABLES as $champ) {
            if ($accepter) {
                $modele->set($champ, $modele->get('proposition_' . $champ));
            }

            $modele->set('proposition_' . $champ, null);
        }

        $modele->set('proposition_le', null);
        $this->fetchTable('Modeles')->saveOrFail($modele);

        if ($modele->user !== null) {
            (new Notifieur())->signaler($modele->user, $accepter
                ? __('Les changements de votre fiche ont été acceptés.')
                : __('Les changements de votre fiche n\'ont pas été retenus.'), '/membre/fiche');
        }

        $this->Flash->success($accepter ? __('Changements reportés sur la fiche.') : __('Changements écartés.'));

        return $this->redirect(['action' => 'modifier', $modele->id]);
    }
}
