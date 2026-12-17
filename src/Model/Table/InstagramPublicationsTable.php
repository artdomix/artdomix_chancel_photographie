<?php
declare(strict_types=1);

namespace App\Model\Table;

use App\Model\Enum\CadrageInstagram;
use App\Model\Enum\StatutPublication;
use Cake\Database\Type\EnumType;
use Cake\I18n\DateTime;
use Cake\ORM\Query\SelectQuery;
use Cake\ORM\RulesChecker;
use Cake\ORM\Table;
use Cake\Validation\Validator;

/**
 * Publications Instagram.
 *
 * @property \App\Model\Table\PhotosTable&\Cake\ORM\Association\BelongsToMany $Photos
 * @property \App\Model\Table\UsersTable&\Cake\ORM\Association\BelongsTo $Users
 * @method \App\Model\Entity\InstagramPublication newEmptyEntity()
 * @method \App\Model\Entity\InstagramPublication newEntity(array $data, array $options = [])
 * @method \App\Model\Entity\InstagramPublication patchEntity(\Cake\Datasource\EntityInterface $entity, array $data, array $options = [])
 * @method \App\Model\Entity\InstagramPublication|false save(\Cake\Datasource\EntityInterface $entity, array $options = [])
 * @method \App\Model\Entity\InstagramPublication saveOrFail(\Cake\Datasource\EntityInterface $entity, array $options = [])
 */
class InstagramPublicationsTable extends Table
{
    /**
     * Longueur maximale d'une légende, fixée par Instagram.
     */
    public const LEGENDE_MAX = 2200;

    /**
     * Nombre maximal de mots-dièse acceptés par Instagram dans une légende.
     */
    public const HASHTAGS_MAX = 30;

    /**
     * Nombre maximal de mentions `@compte` acceptées par Instagram.
     */
    public const MENTIONS_MAX = 20;

    /**
     * Nombre maximal d'images dans un carrousel.
     */
    public const PHOTOS_MAX = 10;

    /**
     * @param array<string, mixed> $config Configuration de la table.
     * @return void
     */
    public function initialize(array $config): void
    {
        parent::initialize($config);

        $this->setTable('instagram_publications');
        $this->setDisplayField('id');
        $this->setPrimaryKey('id');

        $this->addBehavior('Timestamp');

        $this->getSchema()->setColumnType('statut', EnumType::from(StatutPublication::class));
        $this->getSchema()->setColumnType('cadrage', EnumType::from(CadrageInstagram::class));

        $this->belongsTo('Users', [
            'foreignKey' => 'user_id',
        ]);
        $this->belongsToMany('Photos', [
            'foreignKey' => 'instagram_publication_id',
            'targetForeignKey' => 'photo_id',
            'joinTable' => 'instagram_publications_photos',
        ]);
    }

    /**
     * @param \Cake\Validation\Validator $validator Validateur.
     * @return \Cake\Validation\Validator
     */
    public function validationDefault(Validator $validator): Validator
    {
        $validator
            ->scalar('legende')
            ->maxLength(
                'legende',
                self::LEGENDE_MAX,
                __('Instagram limite la légende à {0} caractères.', self::LEGENDE_MAX),
            )
            ->allowEmptyString('legende')
            ->add('legende', 'hashtags', [
                'rule' => fn($valeur) => self::compterHashtags((string)$valeur) <= self::HASHTAGS_MAX,
                'message' => __('Instagram refuse plus de {0} mots-dièse.', self::HASHTAGS_MAX),
            ])
            ->add('legende', 'mentions', [
                'rule' => fn($valeur) => self::compterMentions((string)$valeur) <= self::MENTIONS_MAX,
                'message' => __('Instagram refuse plus de {0} mentions.', self::MENTIONS_MAX),
            ]);

        $validator
            ->enum('cadrage', CadrageInstagram::class)
            ->notEmptyString('cadrage');

        $validator
            ->dateTime('planifiee_le')
            ->allowEmptyDateTime('planifiee_le');

        return $validator;
    }

    /**
     * @param \Cake\ORM\RulesChecker $rules Règles.
     * @return \Cake\ORM\RulesChecker
     */
    public function buildRules(RulesChecker $rules): RulesChecker
    {
        $rules->add($rules->existsIn(['user_id'], 'Users'), ['errorField' => 'user_id']);

        // Une publication planifiée sans date ne partirait jamais : la tâche
        // planifiée ne sélectionne que les échéances passées.
        $rules->add(
            fn($publication) => $publication->statut !== StatutPublication::Planifiee
                || $publication->planifiee_le !== null,
            'dateRequise',
            ['errorField' => 'planifiee_le', 'message' => __('Indiquez la date de publication.')],
        );

        return $rules;
    }

    /**
     * Publications planifiées dont l'échéance est passée.
     *
     * @param \Cake\ORM\Query\SelectQuery $query Requête à filtrer.
     * @param \Cake\I18n\DateTime|null $maintenant Instant de référence.
     * @return \Cake\ORM\Query\SelectQuery
     */
    public function findDues(SelectQuery $query, ?DateTime $maintenant = null): SelectQuery
    {
        return $query
            ->where([
                $this->aliasField('statut') => StatutPublication::Planifiee->value,
                $this->aliasField('planifiee_le') . ' <=' => $maintenant ?? DateTime::now(),
            ])
            ->orderBy([$this->aliasField('planifiee_le') => 'ASC']);
    }

    /**
     * Réserve une publication pour la publier.
     *
     * Le passage à `en_cours` se fait par une mise à jour conditionnelle :
     * seul le processus dont la requête modifie effectivement la ligne a
     * gagné. Deux tâches planifiées qui se chevauchent, ou un clic sur
     * « Publier maintenant » pendant que la tâche tourne, ne peuvent donc pas
     * publier deux fois la même chose.
     *
     * @param int $id Identifiant de la publication.
     * @param list<\App\Model\Enum\StatutPublication> $depuis États depuis lesquels la réserver.
     * @return bool Vrai si la réservation a réussi.
     */
    public function reserver(int $id, array $depuis): bool
    {
        return $this->updateAll(
            ['statut' => StatutPublication::EnCours->value, 'modified' => DateTime::now()],
            [
                'id' => $id,
                'statut IN' => array_map(fn(StatutPublication $s) => $s->value, $depuis),
            ],
        ) === 1;
    }

    /**
     * Publications restées « en cours » trop longtemps : leur processus a été
     * interrompu (délai d'exécution dépassé, serveur redémarré).
     *
     * Elles passent en échec plutôt que d'être relancées automatiquement :
     * Instagram a peut-être déjà publié l'image avant l'interruption, et seul
     * le photographe peut le vérifier avant de réessayer.
     *
     * @param int $minutes Ancienneté au-delà de laquelle une publication est bloquée.
     * @return int Nombre de publications débloquées.
     */
    public function debloquer(int $minutes = 30): int
    {
        return $this->updateAll(
            [
                'statut' => StatutPublication::Echec->value,
                'erreur' => __(
                    'Publication interrompue avant sa fin. Vérifiez sur Instagram '
                    . 'qu\'elle n\'est pas déjà en ligne avant de réessayer.',
                ),
            ],
            [
                'statut' => StatutPublication::EnCours->value,
                'modified <' => DateTime::now()->subMinutes($minutes),
            ],
        );
    }

    /**
     * @param string $texte Légende.
     * @return int
     */
    public static function compterHashtags(string $texte): int
    {
        return (int)preg_match_all('/(?<![\p{L}\p{N}_])#[\p{L}\p{N}_]+/u', $texte);
    }

    /**
     * @param string $texte Légende.
     * @return int
     */
    public static function compterMentions(string $texte): int
    {
        return (int)preg_match_all('/(?<![\p{L}\p{N}_.])@[\p{L}\p{N}_.]+/u', $texte);
    }
}
