<?php
declare(strict_types=1);

namespace App\Controller\Admin;

use App\Model\Enum\Role;
use App\Model\Enum\ThemeMoodboard;
use App\Model\Enum\TypeMoodboard;
use App\Model\Enum\Visibilite;
use App\Service\Notification\Notifieur;
use Cake\Http\Exception\NotFoundException;
use Cake\Http\Response;

/**
 * Création et gestion des moodboards.
 */
class MoodboardsController extends AppController
{
    /**
     * @return void
     */
    public function index(): void
    {
        $requete = $this->fetchTable('Moodboards')->find()
            ->contain(['Destinataires', 'Membres', 'Categories'])
            ->orderBy(['Moodboards.created' => 'DESC']);

        // Filtre par catégorie, sur le slug : l'adresse filtrée reste lisible
        // et se garde en favori.
        $categorie = trim((string)$this->request->getQuery('categorie', ''));

        if ($categorie !== '') {
            $requete->matching('Categories', fn($q) => $q->where(['Categories.slug' => $categorie]));
        }

        $type = TypeMoodboard::tryFrom((string)$this->request->getQuery('type', ''));

        if ($type !== null) {
            $requete->where(['Moodboards.type' => $type]);
        }

        $moodboards = $this->paginate($requete, ['limit' => 30]);

        $this->set(compact('moodboards', 'categorie', 'type'));
        $this->set('categories', $this->fetchTable('CategoriesMoodboards')->find()
            ->orderBy(['CategoriesMoodboards.nom' => 'ASC'])
            ->all());
        $this->set('apercus', $this->apercus($moodboards));
        $this->set('nombresPhotos', $this->nombresPhotos($moodboards));
        $this->set('title', 'Moodboards');
    }

    /**
     * Nombre de photos de chaque moodboard affiché.
     *
     * Compté par une requête groupée plutôt qu'en chargeant les photos : la
     * liste n'a besoin que du total, et une sélection peut en compter des
     * dizaines. Les photos envoyées par le destinataire sont incluses, puisqu'elles
     * font partie du moodboard au même titre que celles du photographe.
     *
     * @param iterable<\App\Model\Entity\Moodboard> $moodboards Moodboards affichés.
     * @return array<int, int>
     */
    protected function nombresPhotos(iterable $moodboards): array
    {
        $ids = [];

        foreach ($moodboards as $moodboard) {
            $ids[] = $moodboard->id;
        }

        if ($ids === []) {
            return [];
        }

        $requete = $this->fetchTable('MoodboardsPhotos')->find();

        return $requete
            ->select([
                'moodboard_id' => 'MoodboardsPhotos.moodboard_id',
                'nombre' => $requete->func()->count('*'),
            ])
            ->where(['MoodboardsPhotos.moodboard_id IN' => $ids])
            ->groupBy(['MoodboardsPhotos.moodboard_id'])
            ->disableHydration()
            ->all()
            ->combine('moodboard_id', fn($ligne) => (int)$ligne['nombre'])
            ->toArray();
    }

    /**
     * Première photo de chaque moodboard, pour donner un repère visuel dans la liste.
     *
     * Un moodboard n'a pas de photo de couverture en base — contrairement aux
     * albums — parce que le rendu public part de la première photo de la
     * sélection. La liste montre donc la même image que la page partagée.
     *
     * @param iterable<\App\Model\Entity\Moodboard> $moodboards Moodboards affichés.
     * @return array<int, \App\Model\Entity\Photo>
     */
    protected function apercus(iterable $moodboards): array
    {
        $ids = [];

        foreach ($moodboards as $moodboard) {
            $ids[] = $moodboard->id;
        }

        if ($ids === []) {
            return [];
        }

        $apercus = [];

        // Une seule requête pour toute la page : on garde la première ligne
        // rencontrée par moodboard, l'ordre du tri faisant le reste.
        $liens = $this->fetchTable('MoodboardsPhotos')->find()
            ->contain(['Photos'])
            ->where(['MoodboardsPhotos.moodboard_id IN' => $ids])
            ->orderBy(['MoodboardsPhotos.moodboard_id' => 'ASC', 'MoodboardsPhotos.ordre' => 'ASC']);

        foreach ($liens as $lien) {
            $apercus[$lien->moodboard_id] ??= $lien->photo;
        }

        return $apercus;
    }

    /**
     * @param string|null $id Identifiant du moodboard, ou null pour une création.
     * @return \Cake\Http\Response|null
     */
    public function modifier(?string $id = null): ?Response
    {
        $moodboards = $this->fetchTable('Moodboards');

        $moodboard = $id === null
            ? $moodboards->newEmptyEntity()
            : $moodboards->find()
                ->where(['Moodboards.id' => (int)$id])
                ->contain([
                    'Categories',
                    'Membres',
                    'MoodboardVideos',
                    'MoodboardPosts',
                    'Photos' => fn($q) => $q->orderBy(['MoodboardsPhotos.ordre' => 'ASC']),
                ])
                ->first();

        if ($moodboard === null) {
            throw new NotFoundException();
        }

        if ($moodboard->isNew()) {
            $moodboard->type = TypeMoodboard::Preparation;
        }

        if ($this->request->is(['post', 'put', 'patch'])) {
            $donnees = $this->request->getData();

            // Un champ mot de passe laissé vide signifie « ne pas changer », pas
            // « retirer la protection » : sans ce retrait, chaque enregistrement
            // déverrouillerait le moodboard à l'insu du photographe.
            if (($donnees['password'] ?? '') === '') {
                unset($donnees['password']);
            }

            $moodboards->patchEntity($moodboard, $donnees, [
                'associated' => [
                    'Photos' => ['onlyIds' => true],
                    'Categories' => ['onlyIds' => true],
                    'Membres' => ['onlyIds' => true],
                ],
            ]);

            if ($moodboards->save($moodboard)) {
                $this->Flash->success(__('Moodboard enregistré.'));

                return $this->redirect(['action' => 'index']);
            }

            $this->Flash->error(__("Le moodboard n'a pas pu être enregistré."));
        }

        $this->set('moodboard', $moodboard);
        // Listes construites depuis les enums plutôt que recopiées : ajouter un
        // cas suffit à le faire apparaître dans le formulaire. Les thèmes
        // passent entiers, le formulaire affiche aussi leur description.
        $this->set('types', TypeMoodboard::cases());
        $this->set('themes', ThemeMoodboard::cases());
        $this->set('visibilites', Visibilite::options());
        $this->set('membres', $this->fetchTable('Users')->find('list', valueField: 'email')
            ->where(['role' => Role::Membre])->toArray());
        $this->set('categories', $this->fetchTable('CategoriesMoodboards')->find('list')
            ->orderBy(['CategoriesMoodboards.nom' => 'ASC'])
            ->toArray());
        $this->set('title', $id === null ? 'Nouveau moodboard' : 'Modifier un moodboard');

        return null;
    }

    /**
     * Prévient le destinataire et les membres assignés.
     *
     * Un bouton plutôt qu'un envoi à l'enregistrement : le moodboard est encore
     * vide quand on choisit à qui il s'adresse.
     *
     * @param string|null $id Identifiant du moodboard.
     * @return \Cake\Http\Response|null
     */
    public function prevenir(?string $id = null): ?Response
    {
        $this->request->allowMethod('post');

        $moodboard = $this->fetchTable('Moodboards')->find()
            ->where(['Moodboards.id' => (int)$id])
            ->contain(['Destinataires', 'Membres'])
            ->first();

        if ($moodboard === null) {
            throw new NotFoundException();
        }

        $comptes = [];

        foreach (array_filter([$moodboard->destinataire, ...$moodboard->membres]) as $compte) {
            $comptes[$compte->id] = $compte;
        }

        if ($comptes === [] || $moodboard->estExpire()) {
            $this->Flash->error(__('Ce moodboard n\'est adressé à personne, ou il a expiré.'));

            return $this->redirect(['action' => 'index']);
        }

        $echecs = [];

        foreach ($comptes as $compte) {
            $envoi = (new Notifieur())->signaler(
                $compte,
                __('Un moodboard vous attend : {0}', $moodboard->titre),
                '/membre/moodboards/voir/' . $moodboard->id,
            );

            if ($envoi === false) {
                $echecs[] = $compte->email;
            }
        }

        if ($echecs === []) {
            $this->Flash->success(__('Nouveauté signalée à {0}.', implode(', ', array_column($comptes, 'email'))));
        } else {
            $this->Flash->error(__('Le courriel n\'est pas parti pour {0}.', implode(', ', $echecs)));
        }

        return $this->redirect(['action' => 'index']);
    }

    /**
     * Régénère le jeton, ce qui invalide tous les liens déjà diffusés.
     *
     * @param string|null $id Identifiant du moodboard.
     * @return \Cake\Http\Response|null
     */
    public function revoquer(?string $id = null): ?Response
    {
        $this->request->allowMethod('post');

        $moodboards = $this->fetchTable('Moodboards');
        $moodboard = $moodboards->find()->where(['id' => (int)$id])->first();

        if ($moodboard === null) {
            throw new NotFoundException();
        }

        $moodboards->revoquerLien($moodboard);
        $this->Flash->success(__('Nouveau lien généré. Les anciens liens ne fonctionnent plus.'));

        return $this->redirect(['action' => 'index']);
    }

    /**
     * @param string|null $id Identifiant du moodboard.
     * @return \Cake\Http\Response|null
     */
    public function supprimer(?string $id = null): ?Response
    {
        $this->request->allowMethod(['post', 'delete']);

        $table = $this->fetchTable('Moodboards');
        $entite = $table->find()->where(['Moodboards.id' => (int)$id])->first();

        if ($entite === null) {
            throw new NotFoundException();
        }

        if ($table->delete($entite)) {
            $this->Flash->success(__('Moodboard supprimé.'));
        } else {
            $this->Flash->error(__("Le moodboard n'a pas pu être supprimé."));
        }

        return $this->redirect(['action' => 'index']);
    }
}
