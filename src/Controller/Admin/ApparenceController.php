<?php
declare(strict_types=1);

namespace App\Controller\Admin;

use App\Model\Enum\StyleEntete;
use App\Model\Enum\TypeConfig;
use App\Service\Site\Apparence;
use Cake\Http\Response;

/**
 * Apparence du site public : style d'en-tête, diaporama de l'accueil, bandeau
 * d'annonce, maintenance.
 *
 * Les valeurs vivent dans les réglages (clés `site.entete`, `accueil.*`,
 * `bandeau.*`, `maintenance.*`) : cette page n'est qu'un formulaire lisible par-dessus.
 */
class ApparenceController extends AppController
{
    /**
     * Libellés posés à la création de chaque réglage.
     *
     * @var array<string, array{0: string, 1: \App\Model\Enum\TypeConfig}>
     */
    protected const LIBELLES = [
        Apparence::ENTETE => ['Style de l\'en-tête du site (se choisit dans Apparence)', TypeConfig::Texte],
        Apparence::DIAPORAMA_ALBUM => ['Album du diaporama de l\'accueil (vide : photo la plus récente)', TypeConfig::Nombre],
        Apparence::DIAPORAMA_INTERVALLE => ['Durée de chaque photo du diaporama, en secondes', TypeConfig::Nombre],
        Apparence::DIAPORAMA_TRANSITION => ['Fondu entre deux photos du diaporama, en millisecondes', TypeConfig::Nombre],
        Apparence::DIAPORAMA_ECHELLE => ['Zoom Ken Burns du diaporama (1 = aucun)', TypeConfig::Texte],
        Apparence::BANDEAU_ACTIF => ['Bandeau d\'annonce affiché', TypeConfig::Booleen],
        Apparence::BANDEAU_TEXTE => ['Texte du bandeau d\'annonce', TypeConfig::Texte],
        Apparence::BANDEAU_LIEN => ['Lien du bandeau d\'annonce', TypeConfig::Texte],
        Apparence::BANDEAU_BOUTON => ['Texte du bouton du bandeau', TypeConfig::Texte],
        Apparence::BANDEAU_FIN => ['Dernier jour du bandeau (AAAA-MM-JJ)', TypeConfig::Texte],
        Apparence::MAINTENANCE_ACTIF => ['Site fermé pour maintenance', TypeConfig::Booleen],
        Apparence::MAINTENANCE_TITRE => ['Titre de la page de maintenance', TypeConfig::Texte],
        Apparence::MAINTENANCE_MESSAGE => ['Message de la page de maintenance', TypeConfig::Texte],
    ];

    /**
     * @return \Cake\Http\Response|null
     */
    public function index(): ?Response
    {
        if ($this->request->is('post')) {
            return $this->enregistrer();
        }

        $this->set('valeurs', (new Apparence())->valeurs());
        $this->set('styles', StyleEntete::cases());
        $this->set('albums', $this->fetchTable('Albums')->find('treeList', spacer: '— ')->toArray());
        $diaporama = (new Apparence())->diaporama();
        $this->set('nbDiapos', $diaporama === null ? 0 : $this->fetchTable('AlbumsPhotos')->find()
            ->innerJoinWith('Photos', fn($q) => $q->where(['Photos.actif' => true]))
            ->where(['AlbumsPhotos.album_id' => $diaporama['album_id']])
            ->count());
        $this->set('title', 'Apparence du site');

        return null;
    }

    /**
     * @return \Cake\Http\Response|null
     */
    protected function enregistrer(): ?Response
    {
        $donnees = $this->request->getData();
        $style = StyleEntete::tryFrom((string)($donnees['entete'] ?? '')) ?? StyleEntete::Classique;
        $fin = trim((string)($donnees['bandeau_fin'] ?? ''));
        $lien = trim((string)($donnees['bandeau_lien'] ?? ''));

        if ($fin !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $fin)) {
            $this->Flash->error(__('La date de fin s\'écrit AAAA-MM-JJ.'));

            return $this->redirect(['action' => 'index']);
        }

        if ($lien !== '' && !preg_match('#^(/|https?://)#', $lien)) {
            $this->Flash->error(__('Le lien du bandeau commence par / ou par https://.'));

            return $this->redirect(['action' => 'index']);
        }

        $album = (int)($donnees['diaporama_album'] ?? 0);

        if ($album > 0 && !$this->fetchTable('Albums')->exists(['id' => $album])) {
            $album = 0;
        }

        $valeurs = [
            Apparence::ENTETE => $style->value,
            Apparence::DIAPORAMA_ALBUM => $album > 0 ? (string)$album : '',
            Apparence::DIAPORAMA_INTERVALLE => (string)(int)Apparence::borner(
                (string)($donnees['diaporama_intervalle'] ?? ''),
                Apparence::INTERVALLE,
            ),
            Apparence::DIAPORAMA_TRANSITION => (string)(int)Apparence::borner(
                (string)($donnees['diaporama_transition'] ?? ''),
                Apparence::TRANSITION,
            ),
            Apparence::DIAPORAMA_ECHELLE => (string)round(Apparence::borner(
                (string)($donnees['diaporama_echelle'] ?? ''),
                Apparence::ECHELLE,
            ), 2),
            Apparence::BANDEAU_ACTIF => !empty($donnees['bandeau_actif']) ? '1' : '0',
            Apparence::BANDEAU_TEXTE => mb_substr(trim((string)($donnees['bandeau_texte'] ?? '')), 0, 200),
            Apparence::BANDEAU_LIEN => $lien,
            Apparence::BANDEAU_BOUTON => mb_substr(trim((string)($donnees['bandeau_bouton'] ?? '')), 0, 40),
            Apparence::BANDEAU_FIN => $fin,
            Apparence::MAINTENANCE_ACTIF => !empty($donnees['maintenance_actif']) ? '1' : '0',
            Apparence::MAINTENANCE_TITRE => mb_substr(trim((string)($donnees['maintenance_titre'] ?? '')), 0, 120),
            Apparence::MAINTENANCE_MESSAGE => mb_substr(trim((string)($donnees['maintenance_message'] ?? '')), 0, 1000),
        ];

        /** @var \App\Model\Table\ConfigTable $config */
        $config = $this->fetchTable('Config');
        $config->getConnection()->transactional(function () use ($config, $valeurs): bool {
            foreach ($valeurs as $cle => $valeur) {
                [$libelle, $type] = self::LIBELLES[$cle];
                $config->ecrire($cle, $valeur, $libelle, $type);
            }

            return true;
        });

        $this->Flash->success($valeurs[Apparence::MAINTENANCE_ACTIF] === '1'
            ? __('Apparence enregistrée. Le site est fermé aux visiteurs ; vous le voyez parce que vous êtes connecté.')
            : __('Apparence enregistrée.'));

        return $this->redirect(['action' => 'index']);
    }
}
