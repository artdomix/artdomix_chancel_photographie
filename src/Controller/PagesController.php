<?php
declare(strict_types=1);

namespace App\Controller;

use App\Service\Site\Apparence;
use Cake\Core\Configure;
use Cake\Event\EventInterface;
use Cake\Http\Exception\NotFoundException;
use Cake\Http\Response;
use Cake\I18n\DateTime;
use Cake\View\Exception\MissingTemplateException;

/**
 * Accueil et pages éditoriales.
 */
class PagesController extends AppController
{
    /**
     * Photos au plus dans le diaporama de l'accueil.
     */
    protected const DIAPOS_MAX = 12;

    /**
     * @param \Cake\Event\EventInterface $event Événement de démarrage.
     * @return void
     */
    public function beforeFilter(EventInterface $event): void
    {
        parent::beforeFilter($event);

        $this->autoriserPublic(['accueil', 'voir', 'display']);
    }

    /**
     * Page d'accueil.
     *
     * @return void
     */
    public function accueil(): void
    {
        $photos = $this->fetchTable('Photos');
        $albums = $this->fetchTable('Albums');
        /** @var \App\Model\Table\VideosTable $videos */
        $videos = $this->fetchTable('Videos');
        $video = $videos->principale();
        $diaporama = (new Apparence())->diaporama();
        $diapos = $diaporama === null ? [] : $photos->find('actives')
            ->matching('Albums', fn($q) => $q->where(['Albums.id' => $diaporama['album_id']]))
            ->orderBy(['AlbumsPhotos.ordre' => 'ASC', 'Photos.id' => 'ASC'])
            // Au-delà, le visiteur part avant la fin, et chaque photo pèse.
            ->limit(self::DIAPOS_MAX)
            ->all()
            ->toList();

        $this->set([
            // Vidéo choisie dans l'administration des vidéos, et les suivantes
            // pour la colonne « blog vidéo ».
            'video' => $video,
            'autresVideos' => $video === null ? [] : $videos->find()
                ->where(['Videos.actif' => true, 'Videos.id !=' => $video->id])
                ->contain(['Typevideos'])
                ->orderBy(['Videos.created' => 'DESC', 'Videos.id' => 'DESC'])
                ->limit(3)
                ->all(),
            // Photo d'ouverture : la plus récente prise de vue, pas le dernier
            // import — c'est la date de capture qui raconte le travail en cours.
            // Un album de diaporama vide, ou dont aucune photo n'est en ligne,
            // retombe sur cette photo plutôt que de laisser l'ouverture noire.
            'heros' => $diapos[0] ?? $photos->find('actives')->find('chronologique')->first(),
            'diapos' => count($diapos) > 1 ? $diapos : [],
            'diaporama' => $diaporama,
            'selection' => $photos->find('actives')->find('chronologique')->limit(12)->all(),
            'albums' => $albums->find('publics')->find('racines')
                ->contain(['CoverPhotos'])->limit(4)->all(),
            // Chiffres de l'introduction : ce qui est réellement visible, pas ce
            // que contient la base.
            'nbPhotos' => $photos->find('actives')->count(),
            'nbSeries' => $albums->find('publics')->count(),
            'articles' => $this->fetchTable('Articles')->find()
                ->where([
                    'Articles.actif' => true,
                    'Articles.publie_le IS NOT' => null,
                    'Articles.publie_le <=' => new DateTime(),
                ])
                ->orderBy(['Articles.publie_le' => 'DESC'])
                ->contain(['Photos'])
                ->limit(2)
                ->all(),
        ]);

        $this->set('title', 'Chancel Photographie — Portrait, voyage, automobile');
    }

    /**
     * Page éditoriale servie depuis la table `pages`.
     *
     * C'est ce que produit la section « Pages » du back-office. Sans cette
     * action, l'administration écrivait dans une table que le site public ne
     * lisait jamais : les mentions légales saisies restaient invisibles.
     *
     * @param string|null $slug Adresse de la page.
     * @return void
     */
    public function voir(?string $slug = null): void
    {
        if ($slug === null) {
            throw new NotFoundException();
        }

        $page = $this->fetchTable('Pages')->find()
            ->where(['Pages.slug' => $slug, 'Pages.actif' => true])
            ->first();

        if ($page === null) {
            throw new NotFoundException();
        }

        $this->set(compact('page'));
        $this->set('title', $page->titre . ' — Chancel Photographie');
    }

    /**
     * Gabarits statiques livrés avec le code (`templates/Pages/<chemin>.php`).
     *
     * Distinct de `voir()` : celui-ci sert des fichiers versionnés, celui-là des
     * lignes de la base. Conservé pour les pages qui relèvent du code plutôt que
     * de l'édition.
     *
     * @param string ...$path Segments du chemin.
     * @return \Cake\Http\Response|null
     */
    public function display(string ...$path): ?Response
    {
        if ($path === []) {
            return $this->redirect('/');
        }

        try {
            return $this->render(implode('/', $path));
        } catch (MissingTemplateException $e) {
            if (Configure::read('debug')) {
                throw $e;
            }

            throw new NotFoundException();
        }
    }
}
