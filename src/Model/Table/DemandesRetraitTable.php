<?php
declare(strict_types=1);

namespace App\Model\Table;

use App\Model\Entity\DemandeRetrait;
use App\Model\Enum\LieuParution;
use App\Model\Enum\StatutRetrait;
use Cake\Database\Type\EnumType;
use Cake\ORM\RulesChecker;
use Cake\ORM\Table;
use Cake\Validation\Validator;

/**
 * Demandes de retrait des modèles.
 *
 * @property \App\Model\Table\PhotosTable&\Cake\ORM\Association\BelongsTo $Photos
 * @property \App\Model\Table\ModelesTable&\Cake\ORM\Association\BelongsTo $Modeles
 * @property \App\Model\Table\UsersTable&\Cake\ORM\Association\BelongsTo $Users
 * @method \App\Model\Entity\DemandeRetrait newEmptyEntity()
 */
class DemandesRetraitTable extends Table
{
    /**
     * @param array<string, mixed> $config The configuration for the Table.
     * @return void
     */
    public function initialize(array $config): void
    {
        parent::initialize($config);

        $this->setTable('demandes_retrait');
        $this->setPrimaryKey('id');
        $this->setEntityClass(DemandeRetrait::class);
        $this->getSchema()->setColumnType('lieu', EnumType::from(LieuParution::class));
        $this->getSchema()->setColumnType('statut', EnumType::from(StatutRetrait::class));
        $this->addBehavior('Timestamp');

        $this->belongsTo('Photos', ['foreignKey' => 'photo_id', 'joinType' => 'INNER']);
        $this->belongsTo('Modeles', ['foreignKey' => 'modele_id', 'joinType' => 'INNER']);
        $this->belongsTo('Users', ['foreignKey' => 'user_id']);
    }

    /**
     * @param \Cake\Validation\Validator $validator Validator instance.
     * @return \Cake\Validation\Validator
     */
    public function validationDefault(Validator $validator): Validator
    {
        return $validator
            ->scalar('motif')
            ->maxLength('motif', 2000, __('Le motif tient en 2 000 caractères.'))
            ->allowEmptyString('motif');
    }

    /**
     * @param \Cake\ORM\RulesChecker $rules The rules object to be modified.
     * @return \Cake\ORM\RulesChecker
     */
    public function buildRules(RulesChecker $rules): RulesChecker
    {
        $rules->add($rules->existsIn(['photo_id'], 'Photos'), ['errorField' => 'photo_id']);
        $rules->add($rules->existsIn(['modele_id'], 'Modeles'), ['errorField' => 'modele_id']);

        return $rules;
    }

    /**
     * Demandes encore ouvertes d'un modèle, par lieu et photo.
     *
     * @param int $modeleId Identifiant du modèle.
     * @return array<string, \App\Model\Entity\DemandeRetrait> Indexées par `lieu-lieu_id-photo_id`.
     */
    public function enAttente(int $modeleId): array
    {
        $demandes = [];

        $ouvertes = $this->find()->where(['modele_id' => $modeleId, 'statut' => StatutRetrait::EnAttente])->all();

        foreach ($ouvertes as $demande) {
            $demandes[self::cle($demande->lieu, $demande->lieu_id, $demande->photo_id)] = $demande;
        }

        return $demandes;
    }

    /**
     * @param \App\Model\Enum\LieuParution $lieu Lieu.
     * @param int $lieuId Identifiant du lieu.
     * @param int $photoId Identifiant de la photo.
     * @return string
     */
    public static function cle(LieuParution $lieu, int $lieuId, int $photoId): string
    {
        return $lieu->value . '-' . $lieuId . '-' . $photoId;
    }
}
