<?php
declare(strict_types=1);

namespace App\Controller\Admin;

use App\Mailer\GalerieMailer;
use App\Model\Entity\Galerie;
use App\Model\Enum\EtapeGalerie;
use App\Model\Enum\Role;
use App\Service\Galerie\PhotosFinales;
use App\Service\Notification\Notifieur;
use Cake\Http\Exception\NotFoundException;
use Cake\Http\Response;
use Cake\Routing\Router;
use Throwable;

/**
 * Gestion des galeries client (livraisons).
 *
 * Le pendant administrateur de `Membre\GaleriesController` : ici on compose la
 * livraison, là le client la consulte. Les deux zones partagent la même table
 * mais pas les mêmes droits — d'où deux contrôleurs plutôt qu'un seul truffé de
 * conditions.
 */
class GaleriesController extends AppController
{
    /**
     * @return void
     */
    public function index(): void
    {
        $galeries = $this->paginate(
            $this->fetchTable('Galeries')->find()
                ->contain(['Clients'])
                ->orderBy(['Galeries.created' => 'DESC']),
            ['limit' => 30],
        );

        $this->set(compact('galeries'));
        $this->set('title', 'Galeries client');
    }

    /**
     * @param string|null $id Identifiant de la galerie, ou null pour une création.
     * @return \Cake\Http\Response|null
     */
    public function modifier(?string $id = null): ?Response
    {
        $galeries = $this->fetchTable('Galeries');

        $galerie = $id === null
            ? $galeries->newEmptyEntity()
            : $galeries->find()
                ->where(['Galeries.id' => (int)$id])
                ->contain(['Photos' => fn($q) => $q->orderBy(['GaleriesPhotos.ordre' => 'ASC'])])
                ->first();

        if ($galerie === null) {
            throw new NotFoundException();
        }

        if ($this->request->is(['post', 'put', 'patch'])) {
            $donnees = $this->request->getData();

            // Champ mot de passe vide = « ne pas changer », pas « retirer la
            // protection ». Même raisonnement que pour les moodboards : sans ce
            // retrait, chaque enregistrement déverrouillerait la livraison.
            if (($donnees['password'] ?? '') === '') {
                unset($donnees['password']);
            }

            $galeries->patchEntity($galerie, $donnees, [
                'associated' => ['Photos' => ['onlyIds' => true]],
            ]);

            if ($galeries->save($galerie)) {
                $this->Flash->success(__('Galerie enregistrée.'));

                return $this->redirect(['action' => 'index']);
            }

            $this->Flash->error(__("La galerie n'a pas pu être enregistrée."));
        }

        $this->set('galerie', $galerie);
        $this->set('clients', $this->fetchTable('Users')->find('list', valueField: 'email')
            ->where(['role' => Role::Membre, 'actif' => true])->toArray());
        $this->set('etapes', EtapeGalerie::options());
        $this->set('seances', $this->fetchTable('Shootings')->find('list')
            ->orderBy(['Shootings.date_shooting' => 'DESC', 'Shootings.titre' => 'ASC'])
            ->toArray());
        $this->set('title', $id === null ? 'Nouvelle galerie' : 'Modifier une galerie');

        return null;
    }

    /**
     * Sélection du client : les favoris qu'il a cochés, dans l'ordre de la
     * galerie. C'est la raison d'être du proofing — le photographe doit pouvoir
     * lire le résultat sans se connecter au compte du client.
     *
     * @param string|null $id Identifiant de la galerie.
     * @return void
     */
    public function favoris(?string $id = null): void
    {
        $galerie = $this->fetchTable('Galeries')->find()
            ->where(['Galeries.id' => (int)$id])
            ->contain(['Clients'])
            ->first();

        if ($galerie === null) {
            throw new NotFoundException();
        }

        // Deux jointures : l'une restreint aux photos cochées, l'autre ramène la
        // colonne `ordre` de la galerie. Le tri suit l'ordre de la livraison, pas
        // celui des clics — c'est ainsi que le photographe lit sa sélection.
        $photos = $this->fetchTable('Photos')->find()
            ->innerJoinWith('GalerieFavoris', fn($q) => $q->where(['GalerieFavoris.galerie_id' => $galerie->id]))
            ->innerJoinWith('Galeries', fn($q) => $q->where(['Galeries.id' => $galerie->id]))
            ->orderBy(['GaleriesPhotos.ordre' => 'ASC'])
            ->all();

        $this->set(compact('galerie', 'photos'));
        $this->set('finale', (new PhotosFinales())->existante($galerie));
        $this->set('title', 'Favoris — ' . $galerie->nom);
    }

    /**
     * Crée la galerie des photos finales à partir de la sélection.
     *
     * @param string|null $id Identifiant de la galerie d'épreuves.
     * @return \Cake\Http\Response|null
     */
    public function creerFinale(?string $id = null): ?Response
    {
        $this->request->allowMethod('post');

        $galerie = $this->charger($id);
        $finales = new PhotosFinales();
        $existante = $finales->existante($galerie);

        if ($existante !== null) {
            $this->Flash->info(__('La galerie des photos finales existe déjà.'));

            return $this->redirect(['action' => 'modifier', $existante->id]);
        }

        if ($galerie->etape !== EtapeGalerie::Epreuves || $finales->retenues($galerie) === []) {
            $this->Flash->error(__('Il faut une galerie d\'épreuves avec au moins une photo retenue.'));

            return $this->redirect(['action' => 'favoris', $galerie->id]);
        }

        $finale = $finales->creer($galerie);
        $this->Flash->success(__(
            'Galerie créée, hors ligne. Remplacez les épreuves par vos photos retouchées, puis mettez-la en ligne.',
        ));

        return $this->redirect(['action' => 'modifier', $finale->id]);
    }

    /**
     * Rend la main au client sur une sélection déjà validée.
     *
     * @param string|null $id Identifiant de la galerie.
     * @return \Cake\Http\Response|null
     */
    public function rouvrir(?string $id = null): ?Response
    {
        $this->request->allowMethod('post');

        $galerie = $this->charger($id);
        $galerie->selection_validee_le = null;
        $this->fetchTable('Galeries')->saveOrFail($galerie, ['associated' => []]);

        if ($galerie->client !== null && $galerie->actif && !$galerie->estExpire()) {
            (new Notifieur())->signaler(
                $galerie->client,
                __('Vous pouvez de nouveau modifier votre sélection : {0}', $galerie->nom),
                '/membre/galeries/voir/' . $galerie->id,
            );
        }

        $this->Flash->success(__('La sélection est de nouveau modifiable.'));

        return $this->redirect(['action' => 'favoris', $galerie->id]);
    }

    /**
     * @param string|null $id Identifiant de la galerie.
     * @return \App\Model\Entity\Galerie
     */
    protected function charger(?string $id): Galerie
    {
        /** @var \App\Model\Entity\Galerie|null $galerie */
        $galerie = $this->fetchTable('Galeries')->find()
            ->where(['Galeries.id' => (int)$id])
            ->contain(['Clients'])
            ->first();

        if ($galerie === null) {
            throw new NotFoundException();
        }

        return $galerie;
    }

    /**
     * Prévient le client que sa galerie est prête.
     *
     * Jusqu'ici, composer une livraison n'en avertissait personne : le
     * photographe devait écrire lui-même au client, et retrouver l'adresse de
     * la galerie pour la lui donner.
     *
     * @param string|null $id Identifiant de la galerie.
     * @return \Cake\Http\Response|null
     */
    public function prevenir(?string $id = null): ?Response
    {
        $this->request->allowMethod('post');

        $galerie = $this->fetchTable('Galeries')->find()
            ->where(['Galeries.id' => (int)$id])
            ->contain(['Clients'])
            ->first();

        if ($galerie === null) {
            throw new NotFoundException();
        }

        if ($galerie->client === null || !$galerie->actif) {
            $this->Flash->error(__('Seule une galerie en ligne, attribuée à un client, peut lui être annoncée.'));

            return $this->redirect(['action' => 'index']);
        }

        $lien = Router::url([
            'prefix' => 'Membre',
            'controller' => 'Galeries',
            'action' => 'voir',
            $galerie->id,
        ], true);

        // L'échec d'envoi est signalé au photographe — c'est lui qui agit, il
        // doit savoir que le client n'a rien reçu — mais sans erreur 500.
        try {
            // Ajoutée aux nouveautés sans second courriel : celui de livraison part ici.
            (new Notifieur())->signaler(
                $galerie->client,
                $galerie->etape === EtapeGalerie::Epreuves
                    ? __('Vos épreuves sont à choisir : {0}', $galerie->nom)
                    : __('Vos photos sont prêtes : {0}', $galerie->nom),
                '/membre/galeries/voir/' . $galerie->id,
                false,
            );
            (new GalerieMailer())->send('livraison', [$galerie, $galerie->client, $lien]);
            $this->Flash->success(__('Courriel envoyé à {0}.', $galerie->client->email));
        } catch (Throwable $e) {
            $this->log(
                sprintf('Livraison non annoncée à %s : %s', $galerie->client->email, $e->getMessage()),
                'warning',
            );
            $this->Flash->error(__("Le courriel n'a pas pu être envoyé. Vérifiez la configuration d'envoi."));
        }

        return $this->redirect(['action' => 'index']);
    }

    /**
     * Régénère le jeton, ce qui invalide tous les liens déjà diffusés.
     *
     * @param string|null $id Identifiant de la galerie.
     * @return \Cake\Http\Response|null
     */
    public function revoquer(?string $id = null): ?Response
    {
        $this->request->allowMethod('post');

        $galeries = $this->fetchTable('Galeries');
        $galerie = $galeries->find()->where(['id' => (int)$id])->first();

        if ($galerie === null) {
            throw new NotFoundException();
        }

        $galeries->revoquerLien($galerie);
        $this->Flash->success(__('Nouveau lien généré. Les anciens liens ne fonctionnent plus.'));

        return $this->redirect(['action' => 'index']);
    }

    /**
     * @param string|null $id Identifiant de la galerie.
     * @return \Cake\Http\Response|null
     */
    public function supprimer(?string $id = null): ?Response
    {
        $this->request->allowMethod(['post', 'delete']);

        $table = $this->fetchTable('Galeries');
        $entite = $table->find()->where(['Galeries.id' => (int)$id])->first();

        if ($entite === null) {
            throw new NotFoundException();
        }

        if ($table->delete($entite)) {
            $this->Flash->success(__('Galerie supprimée.'));
        } else {
            $this->Flash->error(__("La galerie n'a pas pu être supprimée."));
        }

        return $this->redirect(['action' => 'index']);
    }
}
