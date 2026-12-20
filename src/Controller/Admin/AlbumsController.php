<?php
declare(strict_types=1);

namespace App\Controller\Admin;

use App\Model\Entity\Album;
use App\Model\Enum\EtatDiffusion;
use App\Model\Enum\PresentationSeries;
use App\Model\Enum\UsageDiffusion;
use App\Model\Enum\VisibiliteAlbum;
use App\Service\Diffusion\AccordsDiffusion;
use Cake\Http\Exception\NotFoundException;
use Cake\Http\Response;

/**
 * Gestion de l'arbre des albums et de l'ordre des photos.
 */
class AlbumsController extends AppController
{
    /**
     * @return void
     */
    public function index(): void
    {
        // `threaded` restitue la hiérarchie complète en une requête, grâce aux
        // bornes lft/rght du TreeBehavior.
        // La couverture est ce que le site public montre de chaque série : la
        // voir ici évite d'ouvrir chaque album pour découvrir qu'il n'en a pas.
        $albums = $this->fetchTable('Albums')->find('threaded')
            ->contain(['CoverPhotos'])
            ->orderBy(['Albums.lft' => 'ASC'])
            ->all();

        /** @var \App\Model\Table\ConfigTable $config */
        $config = $this->fetchTable('Config');

        $this->set(compact('albums'));
        $this->set('presentation', $config->presentationPortfolio());
        $this->set('title', 'Albums');
    }

    /**
     * Enregistre la présentation des séries sur `/portfolio`.
     *
     * @return \Cake\Http\Response|null
     */
    public function presentation(): ?Response
    {
        $this->request->allowMethod('post');

        /** @var \App\Model\Table\ConfigTable $config */
        $config = $this->fetchTable('Config');
        $choix = PresentationSeries::tryFrom((string)$this->request->getData('presentation'));

        if ($choix !== null && $config->definirPresentationPortfolio($choix)) {
            $this->Flash->success(__('Page portfolio : {0}.', $choix->label()));
        } else {
            $this->Flash->error(__("La présentation n'a pas pu être enregistrée."));
        }

        return $this->redirect(['action' => 'index']);
    }

    /**
     * Création ou édition selon la présence d'un identifiant.
     *
     * @param string|null $id Identifiant de l'album, ou null pour une création.
     * @return \Cake\Http\Response|null
     */
    public function modifier(?string $id = null): ?Response
    {
        $albums = $this->fetchTable('Albums');

        // Un album neuf n'a ni photos ni bornes d'arbre : le TreeBehavior les
        // pose à l'enregistrement, d'après le `parent_id` choisi.
        $album = $id === null
            ? $albums->newEmptyEntity()
            : $albums->find()
                ->where(['Albums.id' => (int)$id])
                ->contain(['Photos' => fn($q) => $q->orderBy(['AlbumsPhotos.ordre' => 'ASC'])])
                ->first();

        if ($album === null) {
            throw new NotFoundException();
        }

        if ($this->request->is(['post', 'put', 'patch'])) {
            $albums->patchEntity($album, $this->request->getData());

            if ($albums->save($album)) {
                $this->Flash->success(__('Album enregistré.'));
                $this->signalerRefus($album);

                return $this->redirect(['action' => 'index']);
            }

            $this->Flash->error(__("L'album n'a pas pu être enregistré."));
        }

        $parents = $albums->find('treeList', spacer: ' — ');

        // L'album lui-même est retiré de la liste des parents possibles : se
        // choisir soi-même comme parent corromprait l'arbre. À la création il
        // n'a pas encore d'identifiant, la restriction ne s'applique pas.
        if (!$album->isNew()) {
            $parents->where(['Albums.id !=' => $album->id]);
        }

        // Sans album enfant, il n'y a pas de liste de séries à présenter.
        $this->set('aEnfants', !$album->isNew() && $albums->exists(['parent_id' => $album->id]));
        $this->set('etatsDiffusion', $this->etatsDiffusion($album));
        $this->set('album', $album);
        $this->set('parents', $parents->toArray());
        $this->set('title', $album->isNew() ? 'Nouvel album' : 'Modifier un album');

        return null;
    }

    /**
     * @param \App\Model\Entity\Album $album Album, photos chargées ou non.
     * @return array<int, \App\Model\Enum\EtatDiffusion>
     */
    protected function etatsDiffusion(Album $album): array
    {
        $ids = array_map(fn($photo): int => $photo->id, $album->photos ?? []);

        return (new AccordsDiffusion())->etats(array_values($ids), UsageDiffusion::Site);
    }

    /**
     * Mettre un album en ligne montre toutes ses photos, y compris celles que
     * leur modèle a refusées : c'est le moment de le dire.
     *
     * @param \App\Model\Entity\Album $album Album enregistré.
     * @return void
     */
    protected function signalerRefus(Album $album): void
    {
        if (!$album->actif || $album->visibilite !== VisibiliteAlbum::Public) {
            return;
        }

        $refusees = array_filter(
            $this->etatsDiffusion($album),
            fn(EtatDiffusion $etat): bool => $etat === EtatDiffusion::Refuse,
        );

        if ($refusees !== []) {
            $this->Flash->warning(__(
                'Cet album public contient {0} photo(s) refusée(s) par leur modèle. Voyez « Accords de diffusion ».',
                count($refusees),
            ));
        }
    }

    /**
     * Supprime un album.
     *
     * Le `TreeBehavior` réordonne les bornes des voisins, et la clé étrangère de
     * `parent_id` est en `ON DELETE CASCADE` : supprimer une branche emporte ses
     * sous-albums. La confirmation du gabarit le dit explicitement, parce que la
     * liste ne montre pas d'un coup d'œil combien d'enfants sont concernés.
     *
     * Les photos, elles, survivent : elles ne sont liées que par la table de
     * jonction `albums_photos`.
     *
     * @param string|null $id Identifiant de l'album.
     * @return \Cake\Http\Response|null
     */
    public function supprimer(?string $id = null): ?Response
    {
        $this->request->allowMethod(['post', 'delete']);

        $albums = $this->fetchTable('Albums');
        $album = $albums->find()->where(['Albums.id' => (int)$id])->first();

        if ($album === null) {
            throw new NotFoundException();
        }

        if ($albums->delete($album)) {
            $this->Flash->success(__('Album supprimé.'));
        } else {
            $this->Flash->error(__("L'album n'a pas pu être supprimé."));
        }

        return $this->redirect(['action' => 'index']);
    }

    /**
     * Déplace un album d'un cran dans la fratrie.
     *
     * Passe par les méthodes du TreeBehavior : écrire `lft`/`rght` à la main
     * corromprait le jeu de nœuds imbriqués.
     *
     * @param string|null $id Identifiant de l'album.
     * @param string|null $sens `haut` ou `bas`.
     * @return \Cake\Http\Response|null
     */
    public function deplacer(?string $id = null, ?string $sens = null): ?Response
    {
        $this->request->allowMethod('post');

        $albums = $this->fetchTable('Albums');
        $album = $albums->find()->where(['id' => (int)$id])->first();

        if ($album === null) {
            throw new NotFoundException();
        }

        $sens === 'haut' ? $albums->moveUp($album) : $albums->moveDown($album);

        return $this->redirect(['action' => 'index']);
    }
}
