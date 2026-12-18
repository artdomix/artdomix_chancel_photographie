<?php
declare(strict_types=1);

namespace App\Model\Table;

use Cake\ORM\RulesChecker;
use Cake\ORM\Table;
use Cake\Validation\Validator;

/**
 * Liste à cocher des séances.
 *
 * @property \App\Model\Table\ShootingsTable&\Cake\ORM\Association\BelongsTo $Shootings
 * @method \App\Model\Entity\ShootingTache newEntity(array $data, array $options = [])
 */
class ShootingTachesTable extends Table
{
    /**
     * @param array<string, mixed> $config The configuration for the Table.
     * @return void
     */
    public function initialize(array $config): void
    {
        parent::initialize($config);

        $this->setTable('shooting_taches');
        $this->setDisplayField('libelle');
        $this->setPrimaryKey('id');
        $this->addBehavior('Timestamp');

        $this->belongsTo('Shootings', ['foreignKey' => 'shooting_id', 'joinType' => 'INNER']);
    }

    /**
     * @param \Cake\Validation\Validator $validator Validator instance.
     * @return \Cake\Validation\Validator
     */
    public function validationDefault(Validator $validator): Validator
    {
        return $validator
            ->scalar('libelle')
            ->maxLength('libelle', 190)
            ->requirePresence('libelle', 'create')
            ->notEmptyString('libelle')
            ->boolean('faite');
    }

    /**
     * @param \Cake\ORM\RulesChecker $rules The rules object to be modified.
     * @return \Cake\ORM\RulesChecker
     */
    public function buildRules(RulesChecker $rules): RulesChecker
    {
        $rules->add($rules->existsIn(['shooting_id'], 'Shootings'), ['errorField' => 'shooting_id']);

        return $rules;
    }

    /**
     * Aligne la liste d'une séance sur le texte saisi, une tâche par ligne.
     *
     * Une ligne inchangée garde sa coche : corriger une faute ailleurs dans la
     * liste ne doit pas faire perdre au modèle ce qu'il a déjà préparé.
     *
     * @param int $shootingId Séance visée.
     * @param string $texte Liste saisie.
     * @return void
     */
    public function synchroniser(int $shootingId, string $texte): void
    {
        $lignes = array_map(
            static fn(string $ligne): string => mb_substr(trim($ligne), 0, 190),
            preg_split('/\R/u', $texte) ?: [],
        );
        $lignes = array_values(array_unique(array_filter($lignes, static fn(string $l): bool => $l !== '')));

        $this->getConnection()->transactional(function () use ($shootingId, $lignes): void {
            $existantes = $this->find()->where(['shooting_id' => $shootingId])->all()
                ->indexBy('libelle')->toArray();

            foreach ($lignes as $ordre => $libelle) {
                $tache = $existantes[$libelle] ?? $this->newEntity([
                    'shooting_id' => $shootingId,
                    'libelle' => $libelle,
                ]);
                unset($existantes[$libelle]);
                $tache->ordre = $ordre;
                $this->saveOrFail($tache);
            }

            foreach ($existantes as $retiree) {
                $this->deleteOrFail($retiree);
            }
        });
    }
}
