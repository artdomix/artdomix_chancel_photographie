<?php
declare(strict_types=1);

namespace App\Controller;

use App\Model\Entity\Article;
use App\Model\Table\ArticlesTable;
use Cake\Event\EventInterface;
use Cake\Http\Exception\NotFoundException;
use Cake\Http\Response;
use Cake\I18n\DateTime;
use Cake\ORM\Query\SelectQuery;

/**
 * Blog public.
 *
 * @property \App\Model\Table\ArticlesTable $Articles
 */
class ArticlesController extends AppController
{
    /**
     * Déclarée explicitement : depuis PHP 8.2, affecter une propriété non
     * déclarée émet une dépréciation.
     *
     * @var \App\Model\Table\ArticlesTable
     */
    protected ArticlesTable $Articles;

    /**
     * @param \Cake\Event\EventInterface $event Événement de démarrage.
     * @return void
     */
    public function beforeFilter(EventInterface $event): void
    {
        parent::beforeFilter($event);

        $this->Articles = $this->fetchTable('Articles');
        $this->autoriserPublic(['index', 'voir', 'commenter']);
    }

    /**
     * @return void
     */
    public function index(): void
    {
        $articles = $this->paginate(
            $this->publies()->contain(['Photos']),
            ['limit' => 10],
        );

        $this->set(compact('articles'));
        $this->set('title', 'Blog — Chancel Photographie');
    }

    /**
     * @param string|null $slug Slug de l'article.
     * @return void
     */
    public function voir(?string $slug = null): void
    {
        if ($slug === null) {
            throw new NotFoundException();
        }

        $article = $this->publies()
            ->where(['Articles.slug' => $slug])
            ->contain([
                'Photos',
                // Seuls les commentaires validés sont exposés : la modération
                // est a priori, un commentaire n'apparaît pas avant relecture.
                'Commentaires' => fn($q) => $q->where(['Commentaires.valide' => true])
                    ->orderBy(['Commentaires.created' => 'ASC']),
            ])
            ->first();

        if ($article === null) {
            throw new NotFoundException(__('Article introuvable.'));
        }

        // Compteur de vues incrémenté en SQL direct : un `save()` toucherait
        // `modified` et ferait remonter l'article comme s'il venait d'être édité.
        $this->Articles->updateAll(
            ['vues = vues + 1'],
            ['id' => $article->id],
        );

        $commentaire = $this->Articles->Commentaires->newEmptyEntity();

        $this->set(compact('article', 'commentaire'));
        $this->set('precedent', $this->voisin($article, false));
        $this->set('suivant', $this->voisin($article, true));
        $this->set('aLireAussi', $this->aLireAussi($article));
        $this->set('title', $article->titre . ' — Chancel Photographie');
    }

    /**
     * Dépôt d'un commentaire.
     *
     * @param string|null $slug Slug de l'article.
     * @return \Cake\Http\Response|null
     */
    public function commenter(?string $slug = null): ?Response
    {
        $this->request->allowMethod('post');

        $article = $this->publies()->where(['Articles.slug' => $slug])->first();

        if ($article === null) {
            throw new NotFoundException();
        }

        $commentaires = $this->Articles->Commentaires;
        $commentaire = $commentaires->newEntity($this->request->getData());
        $commentaire->article_id = $article->id;
        $commentaire->ip = $this->request->clientIp();
        // Jamais publié directement : c'est la porte d'entrée du spam.
        $commentaire->valide = false;

        if ($commentaires->save($commentaire)) {
            $this->Flash->success(__('Merci, votre commentaire sera publié après relecture.'));
        } else {
            $this->Flash->error(__("Le commentaire n'a pas pu être enregistré."));
        }

        return $this->redirect(['action' => 'voir', $slug]);
    }

    /**
     * Article publié juste avant ou juste après, dans l'ordre de parution.
     *
     * À date égale, l'identifiant départage : sans lui, deux articles du même
     * instant se renverraient l'un à l'autre.
     *
     * @param \App\Model\Entity\Article $article Article affiché.
     * @param bool $apres Vrai pour le suivant (plus récent), faux pour le précédent.
     * @return \App\Model\Entity\Article|null
     */
    protected function voisin(Article $article, bool $apres): ?Article
    {
        $sens = $apres ? '>' : '<';

        /** @var \App\Model\Entity\Article|null */
        return $this->publies()
            ->contain(['Photos'])
            ->where(['OR' => [
                ['Articles.publie_le ' . $sens => $article->publie_le],
                ['Articles.publie_le' => $article->publie_le, 'Articles.id ' . $sens => $article->id],
            ]])
            ->orderBy(['Articles.publie_le' => $apres ? 'ASC' : 'DESC', 'Articles.id' => $apres ? 'ASC' : 'DESC'], true)
            ->first();
    }

    /**
     * Trois autres articles, les plus lus d'abord : le précédent et le suivant
     * sont déjà proposés juste au-dessus.
     *
     * @param \App\Model\Entity\Article $article Article affiché.
     * @return list<\App\Model\Entity\Article>
     */
    protected function aLireAussi(Article $article): array
    {
        $exclus = [$article->id];

        foreach ([false, true] as $apres) {
            $voisin = $this->voisin($article, $apres);

            if ($voisin !== null) {
                $exclus[] = $voisin->id;
            }
        }

        return $this->publies()
            ->contain(['Photos'])
            ->where(['Articles.id NOT IN' => $exclus])
            ->orderBy(['Articles.vues' => 'DESC', 'Articles.publie_le' => 'DESC'], true)
            ->limit(3)
            ->all()
            ->toList();
    }

    /**
     * Articles réellement visibles : actifs et dont la date de publication est
     * passée. Un article programmé ne doit pas fuiter avant l'heure.
     *
     * @return \Cake\ORM\Query\SelectQuery
     */
    protected function publies(): SelectQuery
    {
        return $this->Articles->find()
            ->where([
                'Articles.actif' => true,
                'Articles.publie_le IS NOT' => null,
                'Articles.publie_le <=' => new DateTime(),
            ])
            ->orderBy(['Articles.publie_le' => 'DESC']);
    }
}
