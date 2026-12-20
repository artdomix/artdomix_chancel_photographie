<?php
declare(strict_types=1);

namespace App\Model\Table;

use App\Model\Entity\Autorisation;
use App\Model\Enum\UsageDiffusion;
use ArrayObject;
use Cake\Event\EventInterface;
use Cake\ORM\Table;
use Cake\Validation\Validator;

/**
 * Autorisations de diffusion signées.
 *
 * Une ligne ne se corrige pas : changer ses choix, c'est signer de nouveau. La
 * plus récente fait foi, les précédentes restent consultables.
 *
 * @property \App\Model\Table\ShootingsTable&\Cake\ORM\Association\BelongsTo $Shootings
 * @property \App\Model\Table\ModelesTable&\Cake\ORM\Association\BelongsTo $Modeles
 * @property \App\Model\Table\UsersTable&\Cake\ORM\Association\BelongsTo $Users
 */
class AutorisationsTable extends Table
{
    /**
     * Durées proposées, en années. Pas de durée illimitée : un accord sans
     * terme ne dit pas à quoi la personne s'engage.
     *
     * @var list<int>
     */
    public const DUREES = [1, 3, 5, 10];

    /**
     * @param array<string, mixed> $config The configuration for the Table.
     * @return void
     */
    public function initialize(array $config): void
    {
        parent::initialize($config);

        $this->setTable('autorisations');
        $this->setDisplayField('signataire');
        $this->setPrimaryKey('id');
        $this->addBehavior('Timestamp');

        $this->belongsTo('Shootings', ['foreignKey' => 'shooting_id']);
        $this->belongsTo('Modeles', ['foreignKey' => 'modele_id']);
        $this->belongsTo('Users', ['foreignKey' => 'user_id']);
    }

    /**
     * Les usages arrivent en cases à cocher et se rangent dans une colonne.
     *
     * @param \Cake\Event\EventInterface $event Événement.
     * @param \ArrayObject $data Données reçues.
     * @param \ArrayObject $options Options.
     * @return void
     */
    public function beforeMarshal(EventInterface $event, ArrayObject $data, ArrayObject $options): void
    {
        $choisis = array_filter((array)($data['usages'] ?? []), 'is_string');
        $data['usages'] = implode(',', array_values(array_intersect(
            array_keys(UsageDiffusion::options()),
            $choisis,
        )));
    }

    /**
     * @param \Cake\Validation\Validator $validator Validator instance.
     * @return \Cake\Validation\Validator
     */
    public function validationDefault(Validator $validator): Validator
    {
        $validator
            ->scalar('signataire')
            ->maxLength('signataire', 200)
            ->requirePresence('signataire', 'create')
            ->notBlank('signataire', __('Écrivez vos prénom et nom pour signer.'));

        $validator
            ->scalar('nom_affiche')
            ->maxLength('nom_affiche', 150)
            ->allowEmptyString('nom_affiche');

        $validator
            ->requirePresence('usages', 'create')
            ->notEmptyString('usages', __('Choisissez au moins un usage.'));

        $validator
            ->requirePresence('duree_annees', 'create', __('Choisissez une durée.'))
            ->notEmptyString('duree_annees', __('Choisissez une durée.'))
            ->inList('duree_annees', array_map('strval', self::DUREES), __('Choisissez une durée.'));

        $validator
            ->requirePresence('accord', 'create', __('Cochez cette case pour signer.'))
            ->add('accord', 'coche', [
                'rule' => static fn($valeur): bool => $valeur === '1' || $valeur === true,
                'message' => __('Cochez cette case pour signer.'),
            ]);

        return $validator;
    }

    /**
     * Autorisation qui fait foi pour une séance : la dernière signée par son
     * modèle actuel.
     *
     * @param int $shootingId Identifiant de la séance.
     * @param int $modeleId Identifiant du modèle.
     * @return \App\Model\Entity\Autorisation|null
     */
    public function courante(int $shootingId, int $modeleId): ?Autorisation
    {
        /** @var \App\Model\Entity\Autorisation|null $autorisation */
        $autorisation = $this->find()
            ->where(['Autorisations.shooting_id' => $shootingId, 'Autorisations.modele_id' => $modeleId])
            ->orderBy(['Autorisations.id' => 'DESC'])
            ->first();

        return $autorisation;
    }
}
