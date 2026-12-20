<?php
declare(strict_types=1);

namespace App\Model\Table;

use App\Model\Enum\ExperienceModele;
use App\Model\Enum\StatutCandidature;
use App\Model\Enum\TypeSeance;
use ArrayObject;
use Cake\Database\Type\EnumType;
use Cake\Event\EventInterface;
use Cake\ORM\Table;
use Cake\Validation\Validator;

/**
 * Candidatures de modèles.
 *
 * @property \App\Model\Table\CandidaturePhotosTable&\Cake\ORM\Association\HasMany $CandidaturePhotos
 * @property \App\Model\Table\UsersTable&\Cake\ORM\Association\BelongsTo $Users
 * @method \App\Model\Entity\Candidature newEmptyEntity()
 * @method \App\Model\Entity\Candidature patchEntity(\Cake\Datasource\EntityInterface $entity, array $data, array $options = [])
 */
class CandidaturesTable extends Table
{
    /**
     * @param array<string, mixed> $config The configuration for the Table.
     * @return void
     */
    public function initialize(array $config): void
    {
        parent::initialize($config);

        $this->setTable('candidatures');
        $this->setDisplayField('nom');
        $this->setPrimaryKey('id');
        $this->getSchema()->setColumnType('experience', EnumType::from(ExperienceModele::class));
        $this->getSchema()->setColumnType('statut', EnumType::from(StatutCandidature::class));
        $this->addBehavior('Timestamp');

        $this->hasMany('CandidaturePhotos', ['foreignKey' => 'candidature_id']);
        $this->belongsTo('Users', ['foreignKey' => 'user_id']);
        $this->belongsTo('Shootings', ['foreignKey' => 'shooting_id']);
    }

    /**
     * Les types de séance arrivent en cases à cocher et se rangent dans une
     * seule colonne. Seules les valeurs connues sont gardées.
     *
     * @param \Cake\Event\EventInterface $event Événement.
     * @param \ArrayObject $data Données reçues.
     * @param \ArrayObject $options Options.
     * @return void
     */
    public function beforeMarshal(EventInterface $event, ArrayObject $data, ArrayObject $options): void
    {
        if (!array_key_exists('types_seance', (array)$data)) {
            return;
        }

        $choisis = array_filter((array)$data['types_seance'], 'is_string');
        $data['types_seance'] = implode(',', array_values(array_intersect(
            array_keys(TypeSeance::options()),
            $choisis,
        )));
    }

    /**
     * @param \Cake\Validation\Validator $validator Validator instance.
     * @return \Cake\Validation\Validator
     */
    public function validationDefault(Validator $validator): Validator
    {
        foreach (['prenom' => 100, 'nom' => 100] as $champ => $longueur) {
            $validator
                ->scalar($champ)
                ->maxLength($champ, $longueur)
                ->requirePresence($champ, 'create')
                ->notEmptyString($champ, __('Ce champ est nécessaire.'));
        }

        $validator
            ->email('email', false, __('Cette adresse ne semble pas valide.'))
            ->maxLength('email', 190)
            ->requirePresence('email', 'create')
            ->notEmptyString('email', __('Ce champ est nécessaire.'));

        foreach (['telephone' => 30, 'ville' => 100, 'instagram' => 100, 'disponibilites' => 255] as $champ => $max) {
            $validator->scalar($champ)->maxLength($champ, $max)->allowEmptyString($champ);
        }

        $validator
            ->scalar('message')
            ->maxLength('message', 5000)
            ->allowEmptyString('message');

        $validator
            ->scalar('types_seance')
            ->requirePresence('types_seance', 'create')
            ->notEmptyString('types_seance', __('Choisissez au moins un type de séance.'));

        $validator
            ->enum('experience', ExperienceModele::class)
            ->requirePresence('experience', 'create')
            ->notEmptyString('experience');

        // `equals` et non `boolean` : la case non cochée envoie « 0 », qui est un
        // booléen valable mais pas une confirmation.
        $validator
            ->requirePresence('majeur', 'create')
            ->add('majeur', 'confirme', [
                'rule' => static fn($valeur): bool => (bool)$valeur,
                'message' => __('Les séances sont réservées aux personnes majeures.'),
            ]);

        return $validator;
    }
}
