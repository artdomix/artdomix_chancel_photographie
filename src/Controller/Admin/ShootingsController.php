<?php
declare(strict_types=1);

namespace App\Controller\Admin;

use App\Service\Notification\Notifieur;
use App\Service\Seance\Planification;
use Cake\Datasource\EntityInterface;
use Cake\Http\Response;
use Cake\I18n\DateTime;
use InvalidArgumentException;

/**
 * Séances photo, qui relient un modèle, une date et des albums.
 */
class ShootingsController extends CrudController
{
    protected string $modele = 'Shootings';

    protected ?string $encart = 'admin/liste_seance';

    protected string $sectionTitre = 'Shootings';

    protected string $sectionSingulier = 'shooting';

    protected array $contain = ['Modeles', 'Photos', 'Albums', 'ShootingTaches', 'ShootingDates', 'Galeries'];

    protected array $tri = ['Shootings.date_shooting' => 'DESC'];

    protected array $colonnes = [
        'titre' => 'Titre',
        'modele' => 'Modèle',
        'date_shooting' => 'Date',
        'lieu' => 'Lieu',
        'etape' => 'Étape',
        'actif' => 'En ligne',
    ];

    /**
     * @param \Cake\Datasource\EntityInterface $entite Entité en cours d'édition.
     * @return array<string, array<string, mixed>>
     */
    protected function champs(EntityInterface $entite): array
    {
        return [
            'titre' => [],
            'description' => ['type' => 'textarea', 'rows' => 4],
            'modele_id' => [
                'type' => 'select',
                'options' => $this->fetchTable('Modeles')->find('list')->toArray(),
                'empty' => '— Aucun modèle —',
                'label' => 'Modèle',
            ],
            'albums._ids' => [
                'type' => 'select',
                'multiple' => 'checkbox',
                // `treeList` restitue la hiérarchie : sans elle, deux albums
                // homonymes dans des branches différentes seraient indiscernables.
                'options' => $this->fetchTable('Albums')->find('treeList', spacer: ' — ')->toArray(),
                'label' => 'Albums associés',
                'aide' => 'Un ou plusieurs. Seuls les albums publics sont montrés sur la page de la séance.',
            ],
            'photo_id' => [
                'type' => 'select',
                'options' => $this->listePhotos(),
                'empty' => '— Aucune vignette —',
                'label' => 'Vignette',
                'selecteurPhoto' => true,
            ],
            'date_shooting' => ['type' => 'date', 'empty' => true, 'label' => 'Date de la séance'],
            'lieu' => ['aide' => 'Affiché sur le site, une fois la séance passée.'],
            'actif' => [
                'label' => 'En ligne',
                'aide' => 'Une séance à venir n\'est jamais montrée au public, même en ligne.',
            ],
            'heure_rdv' => [
                'type' => 'time',
                'empty' => true,
                'label' => 'Préparation — heure du rendez-vous',
                'aide' => 'Cette partie n\'est visible que par le modèle, dans son espace.',
            ],
            'adresse_rdv' => ['label' => 'Préparation — adresse exacte'],
            'tenue' => ['type' => 'textarea', 'rows' => 3, 'label' => 'Préparation — tenue'],
            'maquillage' => ['type' => 'textarea', 'rows' => 3, 'label' => 'Préparation — maquillage et coiffure'],
            'consignes' => ['type' => 'textarea', 'rows' => 4, 'label' => 'Préparation — autres consignes'],
            'moodboard_id' => [
                'type' => 'select',
                'options' => $this->fetchTable('Moodboards')->find('list')
                    ->orderBy(['Moodboards.titre' => 'ASC'])
                    ->toArray(),
                'empty' => '— Aucun moodboard —',
                'label' => 'Préparation — moodboard',
                'aide' => 'Le relier ici suffit : le modèle le retrouve dans son espace et le commente. '
                    . 'S\'il est de type « préparation », il peut aussi y ajouter des photos et le modifier.',
            ],
            'liste_taches' => [
                'type' => 'textarea',
                'rows' => 6,
                'value' => $this->request->getData('liste_taches') ?? implode("\n", array_map(
                    static fn($tache): string => $tache->libelle,
                    $entite->get('shooting_taches') ?? [],
                )),
                'label' => 'Préparation — liste à cocher',
                'aide' => 'Un point par ligne. Les points déjà cochés par le modèle le restent.',
            ],
            'prevenir' => [
                'type' => 'checkbox',
                'label' => 'Prévenir le modèle en enregistrant',
                'aide' => 'Il faut que sa fiche soit reliée à un compte membre.',
            ],
        ];
    }

    /**
     * Propose des dates au modèle, qui en choisit une dans son espace.
     *
     * @param string|null $id Identifiant de la séance.
     * @return \Cake\Http\Response|null
     */
    public function proposerDates(?string $id = null): ?Response
    {
        $this->request->allowMethod('post');

        /** @var \App\Model\Entity\Shooting $seance */
        $seance = $this->parId((string)$id);
        $retour = $this->redirect(['action' => 'modifier', $seance->id]);
        $compte = $seance->modele_id === null
            ? null
            : $this->fetchTable('Modeles')->get($seance->modele_id, contain: ['Users'])->user;

        if ($compte === null) {
            $this->Flash->error(__('Reliez d\'abord la séance à un modèle qui a un compte membre.'));

            return $retour;
        }

        $debuts = [];

        foreach ((array)$this->request->getData('dates') as $saisie) {
            if (!is_string($saisie) || trim($saisie) === '') {
                continue;
            }

            try {
                $debut = DateTime::createFromFormat('!Y-m-d\TH:i', $saisie);
            } catch (InvalidArgumentException) {
                $this->Flash->error(__('Une des dates n\'est pas lisible.'));

                return $retour;
            }

            if ($debut->isPast()) {
                $this->Flash->error(__('La date du {0} est déjà passée.', $debut->format('d/m/Y')));

                return $retour;
            }

            $debuts[] = $debut;
        }

        if ($debuts === []) {
            $this->Flash->error(__('Indiquez au moins une date.'));

            return $retour;
        }

        (new Planification())->proposer($seance, $debuts);
        $envoi = (new Notifieur())->signaler(
            $compte,
            __('Choisissez la date de votre séance « {0} ».', $seance->titre),
            '/membre/seances/voir/' . $seance->id,
        );

        if ($envoi === false) {
            $this->Flash->error(__('Dates enregistrées, mais le courriel n\'est pas parti.'));
        } else {
            $this->Flash->success(__('Dates proposées à {0}.', $compte->email));
        }

        return $retour;
    }

    /**
     * @param \Cake\Datasource\EntityInterface $entite Séance enregistrée.
     * @param array<string, mixed> $donnees Données du formulaire.
     * @return void
     */
    protected function apresEnregistrement(EntityInterface $entite, array $donnees): void
    {
        if (isset($donnees['liste_taches'])) {
            /** @var \App\Model\Table\ShootingTachesTable $taches */
            $taches = $this->fetchTable('ShootingTaches');
            $taches->synchroniser((int)$entite->get('id'), (string)$donnees['liste_taches']);
        }

        if (empty($donnees['prevenir'])) {
            return;
        }

        // Relu en base : le modèle peut venir de changer dans ce formulaire.
        $modele = $entite->get('modele_id')
            ? $this->fetchTable('Modeles')->get($entite->get('modele_id'), contain: ['Users'])
            : null;

        if ($modele?->user === null) {
            $this->Flash->warning(__('Personne n\'a été prévenu : le modèle n\'est pas relié à un compte membre.'));

            return;
        }

        $date = $entite->get('date_shooting');
        $envoi = (new Notifieur())->signaler(
            $modele->user,
            $date !== null
                ? __('Votre séance du {0} est prête à préparer.', $date->format('d/m/Y'))
                : __('Votre séance « {0} » est prête à préparer.', $entite->get('titre')),
            '/membre/seances/voir/' . $entite->get('id'),
        );

        match ($envoi) {
            true => $this->Flash->success(__('{0} a été prévenu par e-mail.', $modele->user->email)),
            null => $this->Flash->info(__('Nouveauté ajoutée à son espace : les alertes par e-mail y sont coupées.')),
            false => $this->Flash->error(__('Le courriel n\'est pas parti. La nouveauté est visible dans son espace.')),
        };
    }
}
