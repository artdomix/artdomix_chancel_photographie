# Chancel Photographie

Site vitrine et portfolio du photographe **Chancel** — https://chancel.art-domix.fr

Galeries photo, portfolio arborescent, blog, moodboards partageables, galeries
client, back-office d'administration et espace membre.

Réécriture complète du site précédent (CakePHP 3.9, figé en 2021). Voir
[`CLAUDE.md`](CLAUDE.md) pour les conventions et les contraintes du projet.

## Stack

| Élément | Version |
|---|---|
| CakePHP | 5.4 (PHP 8.2+) |
| Base de données | MySQL / MariaDB, InnoDB, `utf8mb4_unicode_ci` |
| CSS | Tailwind 4 (configuration CSS-first, pas de `tailwind.config.js`) |
| Interactivité | HTMX 2 |
| Animation | GSAP 3.15 (ScrollTrigger, Flip) |
| Build | aucun — bibliothèques par CDN |
| Carte | Leaflet + OpenStreetMap |

## Installation

```bash
composer install

cp config/app_local.example.php config/app_local.php
# renseigner Datasources + Security.salt

mysql -e "CREATE DATABASE chancel CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
mysql -e "CREATE DATABASE chancel_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"

bin/cake migrations migrate
bin/cake migrations migrate -p Captcha
bin/cake seeds run ComptesSeed         # comptes d'accès (admin + membre)
bin/cake seeds run DemoSeed            # jeu de démonstration, jamais en production
bin/cake generer_images_demo           # visuels de remplacement pour le jeu de démo

bin/cake server                        # http://localhost:8765
```

### Comptes

`ComptesSeed` crée les deux comptes réels. Il est rejouable : le relancer
réinitialise le mot de passe si celui-ci a été oublié en développement.

| Rôle | Identifiant | Mot de passe initial |
|---|---|---|
| Administrateur | `dodo15@msn.com` | `artdomix` |
| Membre | `Celine.benner@gmail.com` | `artdomix` |

**Ce mot de passe est en clair dans un fichier versionné et ne fait que
8 caractères**, là où le formulaire de changement en exige 12. Il est prévu pour
la première connexion : à changer dès la mise en ligne, depuis
« Mot de passe oublié » qui appliquera la règle des 12 caractères.

`DemoSeed` crée en plus deux comptes de démonstration
(`admin@chancel.test` / `admin-demo-2026` et `client@chancel.test` /
`client-demo-2026`) — **à supprimer avant toute mise en ligne**.

## Assets : pas de build, tout vient d'un CDN

Le projet **n'a ni `package.json`, ni bundler, ni étape de compilation** :
l'hébergement cible n'a pas Node, et un déploiement doit se réduire à un
`git pull`. Concrètement :

- Tailwind, HTMX, GSAP, Leaflet et les polices sont chargés depuis
  `cdn.jsdelivr.net` en **versions épinglées**, déclarées à un seul endroit :
  [`src/View/Helper/AssetsHelper.php`](src/View/Helper/AssetsHelper.php).
  Monter une version se fait là, et nulle part ailleurs.
- Le code du site vit dans `webroot/js/*.js` et `webroot/css/*.css`. Ce sont des
  **sources** : les modifier suffit, il n'y a rien à recompiler. Le JS est écrit
  en script classique (pas de `import` / `export`, les bibliothèques sont des
  globales).
- Tailwind est compilé **dans le navigateur**. `webroot/css/chancel-theme.css`
  est injecté dans un `<style type="text/tailwindcss">` ; `chancel-repli.css`
  est du CSS ordinaire chargé avant, qui tient la page pendant la compilation.

Ce que cela coûte, et qu'il faut accepter en connaissance de cause :

| Conséquence | Détail |
|---|---|
| Compilation à chaque page | Tailwind recompile côté client à chaque chargement — quelques dizaines de ms et un très bref instant sans mise en page. `chancel-repli.css` évite la page blanche, pas le décalage. |
| Dépendance au CDN | Si jsDelivr est injoignable, le site reste lisible et navigable mais perd sa mise en page et ses animations. |
| Adresse IP transmise à un tiers | Les polices passent par Fontsource sur jsDelivr plutôt que par Google Fonts, ce qui évite le point précis relevé par la CNIL, mais reste un appel externe. |

Si ces compromis deviennent gênants, l'alternative connue est de recompiler une
feuille Tailwind figée et de la committer : cela supprime la compilation
navigateur, au prix du retour de Node dans la chaîne de développement.

## Vérifications

```bash
vendor/bin/phpunit     # tests
vendor/bin/phpcs       # standard de code CakePHP
vendor/bin/phpcbf      # correction automatique
```

Les tests tournent sur **MySQL**, jamais sur SQLite : le schéma utilise des
`ENUM` et des index `FULLTEXT`, des tests qui passeraient sur un autre moteur ne
prouveraient rien.

## Déploiement sur hébergement mutualisé

L'hébergement cible est un Apache mutualisé **sans Node ni Composer**. Le
déploiement consiste donc à envoyer un projet déjà construit.

### 1. Préparer en local

```bash
composer install --no-dev --optimize-autoloader
```

C'est tout : il n'y a pas d'étape de build (voir « Assets » plus haut).

### 2. Envoyer

À transférer : tout le projet **sauf** `tests/` et `.git/`.
À créer sur le serveur, en écriture pour PHP : `tmp/`, `logs/`,
`webroot/media/photos/`, `storage/originaux/`.

`storage/` doit rester **hors de la racine web** : il contient les originaux,
qui ne sont jamais servis.

### 3. Configurer

```php
// config/app_local.php
'debug' => false,
'Security' => ['salt' => '…'],            // 64 caractères aléatoires, propres au serveur
'App' => ['fullBaseUrl' => 'https://chancel.art-domix.fr'],
```

Puis appliquer le schéma :

```bash
bin/cake migrations migrate
bin/cake migrations migrate -p Captcha
bin/cake schema_cache clear
```

La dernière commande vide le cache de la structure des tables, conservé un an
en production. À relancer après **chaque** migration : une table dont une
colonne ajoutée n'est pas encore connue du cache refuse de se charger, et les
pages qui s'en servent tombent en erreur (les albums, par exemple, après
l'ajout de leurs réglages de présentation).

Si la ligne de commande n'est pas disponible, exporter le schéma depuis un
environnement local (`mysqldump --no-data`) et l'importer via phpMyAdmin, puis
vider le dossier `tmp/cache/models/`.

### 4. Créer les comptes

```bash
bin/cake seeds run ComptesSeed
```

Puis se connecter et **changer immédiatement les deux mots de passe** : celui du
seed est en clair dans le dépôt.

Pour ajouter un compte supplémentaire :

```bash
bin/cake console
```

```php
$users = \Cake\ORM\TableRegistry::getTableLocator()->get('Users');
$u = $users->newEntity(['email' => 'vous@exemple.fr', 'password' => 'phrase de passe longue']);
// `role` n'est pas assignable en masse, volontairement — et il est typé par un enum.
$u->role = \App\Model\Enum\Role::Admin;
$users->saveOrFail($u);
```

### 5. Contenu de départ

```bash
bin/cake seeds run PagesInformationsSeed
bin/cake seeds run VideosSeed
```

Le premier crée les pages Conditions, Poser pour moi, Aide pour les poses et
À propos, reprises du site Inspiration ; le second, les quatre vidéos de
l'ancien site, dont « Backstage shooting R6 », vidéo principale de l'accueil.
Les deux seeds sont rejouables sans risque, avec `--force` (le plugin ne
relance pas de lui-même un seed déjà passé) : une page ou une vidéo déjà
présente n'est jamais écrasée, une modification faite dans l'administration
est donc conservée.

Trois de ces vidéos sont sur Vimeo ; la quatrième, la reprise au piano de
Lucien Hua, est un fichier hébergé par le site. Comme toute image ou vidéo, il
n'est pas dans le dépôt : déposer `lucien-hua.mp4` (56 Mo) par FTP dans
`webroot/media/videos/`. Une vidéo hébergée s'ajoute de même depuis
Administration → Vidéos, plateforme « Fichier vidéo », avec le seul nom du
fichier comme identifiant.

Le portfolio de l'ancien site se reprend avec :

```bash
bin/cake importer_portfolio --simulation   # ce qui serait importé
bin/cake importer_portfolio
```

Ses rubriques (Shooting, Voyage, AutoMoto, Personal, Work) deviennent des
albums racines, ses albums des sous-albums avec leur texte « à propos » et leur
couverture. Ses photos sont téléchargées en 2048 px et passent par le même
import qu'un envoi depuis l'administration. La commande est rejouable : une
photo déjà rangée n'est pas retéléchargée, un album existant est complété sans
être renommé.

Les sous-albums de l'ancien site (GT6 dans Gran turismo) ne figurent pas sur sa
page portfolio. Ils se reprennent un par un, avec le slug de l'album d'ici qui
les reçoit, et qui doit déjà exister :

```bash
bin/cake importer_portfolio --album gt6 --parent gt5
```

⚠️ Elle lit l'ancien site **en ligne** : à lancer avant que le nouveau site ne
le remplace sur le même domaine, ou avec `--source` vers une copie de l'ancien
site. Compter environ 300 Mo de téléchargement et plusieurs dizaines de
minutes de traitement.

Le portfolio d'Inspiration (inspiration.art-domix.fr) devient une collection de
moodboards :

```bash
bin/cake importer_inspiration --simulation     # séries, catégories, images
bin/cake importer_inspiration --serie rouge    # une seule série
bin/cake importer_inspiration --limite 10      # 10 images par série au plus
bin/cake importer_inspiration
bin/cake importer_inspiration --textes         # descriptions et vidéos seules
```

`--textes` complète les moodboards déjà importés avec la description et les
vidéos YouTube ou Vimeo de leur page, sans toucher aux images. Ce qui est déjà
rempli ici n'est jamais remplacé. Les vidéos hébergées par WordPress (MP4) sont
signalées ; `--textes --fichiers` les télécharge dans `webroot/media/videos/`.

Chaque série devient un moodboard **privé**, chaque catégorie une catégorie de
moodboards (Administration → Catégories de moodboards, qui sert aussi de filtre
à la liste des moodboards). Ce sont des planches de référence, souvent faites
d'images d'autres photographes : les photos sont importées **inactives**, hors
du portfolio, de la recherche et du plan du site. `photos.origine` garde leur
adresse d'origine. La commande est donc rejouable : une image déjà importée,
ou présente dans plusieurs séries, n'est téléchargée qu'une fois, et un
moodboard existant garde son thème, sa visibilité et son destinataire.

⚠️ Environ 4 000 images, soit 1 Go à télécharger. Avec les dérivés, compter 6 à
7 Go sur le disque et plusieurs heures de traitement. Sur le mutualisé,
mieux vaut importer en local puis transférer `storage/originaux/` et
`webroot/media/photos/`, avec un dump des tables concernées.

### Checklist de mise en ligne

- [ ] `debug` à `false`
- [ ] `Security.salt` régénéré, différent du développement
- [ ] `App.fullBaseUrl` renseigné — requis par `HostHeaderMiddleware`
- [ ] comptes de démonstration (`*@chancel.test`) supprimés
- [ ] mots de passe des comptes de `ComptesSeed` changés depuis leur valeur initiale
- [ ] `config/app_local.php` **absent du dépôt** (il est gitignoré)
- [ ] `tmp/`, `logs/`, `webroot/media/photos/`, `storage/originaux/` inscriptibles
- [ ] HTTPS actif et redirection vérifiée (`.htaccess` racine)
- [ ] envoi SMTP testé depuis le formulaire de contact
- [ ] Imagick vérifié : `php -r 'var_dump(extension_loaded("imagick"));'` — s'il
      manque, le site utilise GD à la place : les imports sont plus lents, rien
      à modifier
- [ ] `/sitemap.xml` et `/robots.txt` répondent sur le domaine de production
- [ ] page d'accueil ouverte une fois **sans cache** : les appels à
      `cdn.jsdelivr.net` doivent tous répondre 200 (styles et animations)
- [ ] `webroot/media/instagram/` inscriptible, si la publication Instagram sert
- [ ] tâche planifiée `instagram publier` en place (voir ci-dessous)
- [ ] tâche planifiée `rappels envoyer`, une fois par jour (voir « Séances »)
- [ ] texte de l'autorisation de diffusion relu par un juriste, puis saisi dans
      le réglage `diffusion.texte`

## Instagram : préparer, planifier, publier

Administration → **Instagram** prépare des posts — une photo ou un carrousel de
dix photos au plus —, les publie tout de suite ou les planifie. Le bouton
« Préparer un post Instagram » de la fiche d'une photo crée un brouillon déjà
légendé (titre, description, tags en mots-dièse).

### Ce qu'il faut côté Instagram

- un compte Instagram **professionnel** (créateur ou entreprise) ;
- une application Meta autorisée à publier, et un **jeton d'accès longue
  durée** pour ce compte ;
- l'identifiant numérique du compte (`ig-user-id`).

Ces trois éléments vont dans `config/app_local.php`, section `Instagram`
(modèle dans `app_local.example.php`). Le bouton « Vérifier la connexion » de
l'écran Instagram confirme qu'ils sont acceptés.

Instagram **télécharge lui-même** les images depuis le site : la publication
ne peut fonctionner que depuis une adresse joignable sur Internet
(`App.fullBaseUrl` ou `Instagram.urlPublique`), jamais depuis un poste local.
Les images envoyées sont préparées dans `webroot/media/instagram/` — JPEG de
1 080 px, entre 4:5 et 1,91:1, avec marges ou recadrage au choix — puis
supprimées une fois le post en ligne.

### La tâche planifiée

Un mutualisé n'a pas de processus permanent : les publications planifiées
partent quand une tâche cron lance cette commande, toutes les 5 à 10 minutes.

```bash
php /chemin/du/site/bin/cake.php instagram publier
```

Sans tâche planifiée, l'écran Instagram signale les publications en retard et
propose de les publier à la main. Une publication interrompue en cours d'envoi
passe en échec, avec la consigne de vérifier sur Instagram qu'elle n'est pas
déjà en ligne avant de réessayer : la relancer seule risquerait un doublon.

Le jeton longue durée **expire** (environ 60 jours pour un jeton « Instagram
Login ») : à renouveler dans `app_local.php` avant échéance, sinon les
publications passent en échec avec le message d'Instagram.

## Séances : de la candidature à la diffusion

1. **Candidature** acceptée → « Créer la séance » prépare la séance, un moodboard
   privé partagé avec le modèle et une liste à cocher.
2. **Dates** : depuis la séance, jusqu'à trois propositions. Le modèle en choisit
   une, confirme ou décline dans son espace. Déplacer la séance annule sa
   confirmation.
3. **Rendu** : une galerie reliée à la séance, à l'étape « Épreuves », se choisit
   mais ne se télécharge pas. Une fois la sélection validée, « Favoris » crée la
   galerie des photos finales, hors ligne.
4. **Diffusion** : le modèle signe une autorisation par séance, puis accepte ou
   refuse chaque photo. Un refus bloque l'envoi sur Instagram ; sur le site, il
   est signalé (tableau de bord, album, photo) et se règle dans « Accords de
   diffusion ». Une absence de réponse avertit sans bloquer.
   Les photos y sont rangées par album, chacun avec son « Accepter celles de
   cet album ».
5. **Où sont mes photos ?** : depuis son espace, le modèle voit les albums,
   les articles et les publications Instagram où il paraît, et demande le
   retrait d'une photo d'un endroit précis. Les demandes se traitent dans
   Administration → « Demandes de retrait » ; pour un album, la photo s'y
   retire d'un clic, et le modèle est prévenu de la suite.

Les rappels — séance à sept jours puis la veille, galerie qui ferme sous sept
jours — partent d'une tâche cron quotidienne :

```bash
php /chemin/du/site/bin/cake.php rappels envoyer
```

`--dry-run` les liste sans rien envoyer.

## Apparence du site

Administration → **Apparence du site** règle, sans toucher au code :

- **l'en-tête** : huit dispositions reprises d'Ohio (classique, rubriques à
  droite ou à gauche, logo au centre, deux étages, barre latérale, bande
  latérale étroite, minimal). Sur mobile, toutes reviennent au logo et au
  bouton « Menu » ;
- **un bandeau d'annonce** : une pastille en bas de l'écran, avec un lien
  facultatif et une date de fin après laquelle il disparaît seul. Le visiteur
  peut le fermer ; il revient si le texte change ;
- **la maintenance** : les visiteurs voient une page « bientôt de retour »
  (code 503). Un administrateur connecté continue de voir le site, et
  l'administration comme la connexion restent ouvertes.

Les valeurs sont rangées dans les réglages (`site.entete`, `bandeau.*`,
`maintenance.*`).

Côté albums, cinq grilles s'ajoutent aux mises en page des photos (cartes
légendées, titre au survol, colonnes décalées, liste avec photo au survol,
carrousel), et la case « Filtres » d'un album ajoute au-dessus de sa grille
des boutons par série et par tag, qui trient sans recharger la page. Sur un
album qui a des séries, elle ajoute sous elles la grille de toutes leurs
photos.

## Réglages du site public

Depuis Administration → **Réglages**, quelques clés pilotent le thème :

- `diffusion.texte` : texte que les modèles signent pour la diffusion de leurs
  photos. Absent, un texte provisoire est proposé. Ce qui est déjà signé ne
  change pas.
- `reseaux.instagram`, `reseaux.facebook`, `reseaux.linkedin`,
  `reseaux.youtube`, `reseaux.vimeo`, `reseaux.behance` : adresses complètes
  (`https://…`) des profils, affichées dans le menu, la barre latérale et le
  pied de page. Une clé absente ou une adresse invalide n'affiche rien.

Les **séances** (Administration → Shootings) et leurs **modèles** cochés « en
ligne » apparaissent sur `/seances`. Un modèle retiré n'y est plus nommé. Une
séance peut être reliée à plusieurs albums ; seuls les albums publics sont montrés.

Un **livre** (Administration → Livres) peut se feuilleter : coller le lien ou le code
d'intégration de Yumpu dans « Lecteur Yumpu » ajoute un bouton à sa page. Yumpu n'est
contacté qu'au clic.

### Vidéo de l'accueil

L'accueil présente une vidéo dans un bloc « Blog vidéo » : une grande
couverture avec son bouton de lecture, et les trois vidéos suivantes à côté.
Elle se choisit dans Administration → **Vidéos**, case « Vidéo principale de
l'accueil » : une seule à la fois, cocher une vidéo la retire de la précédente.
Sans vidéo cochée, c'est la plus récente qui s'affiche. La couverture est la
vignette de la vidéo ; à défaut, une photo de la sélection. Le lecteur s'ouvre
en fenêtre et ne contacte YouTube ou Vimeo qu'au clic.

### Présentation des albums

Chaque album se règle dans Administration → **Albums**, rubrique
« Présentation ». Ces réglages reprennent ceux du portfolio du thème Ohio :

- **ouverture de la page** : couverture encadrée, couverture plein écran, écran
  partagé ou version sobre. Sans photo de couverture, la page s'ouvre toujours
  en version sobre ;
- **liste des albums enfants**, proposée seulement si l'album en a : cartes
  décalées, grille alignée, titres sur l'image, liste interactive (la couverture
  apparaît au survol du nom), rangées alternées, carrousel ou plein écran ;
- **mise en page des photos** : quatre grilles (mosaïque en colonnes, grille
  régulière recadrée en 4:5, grille métro, rangées justifiées) qui se chargent
  au fil du défilement, et trois scènes qui montrent la série d'un seul tenant
  (défilement horizontal, diaporama plein écran, écran partagé) ;
- pour les grilles : **colonnes** (2 à 5 sur grand écran, toujours 2 sur
  mobile), **effet au survol** (zoom, voile, noir et blanc, inclinaison en
  relief, aucun) et **apparition** (fondu, depuis la gauche ou la droite,
  rideau, bascule, zoom, aucune).

La page `/portfolio` a le même choix que la liste des albums enfants, en haut de
Administration → **Albums** (réglage `portfolio.presentation`). En bas de chaque
album, deux liens mènent à la série précédente et à la suivante du même parent,
dans l'ordre des albums.

Les valeurs par défaut redonnent la page d'origine. Les recadrages ne touchent
que les vignettes : la lightbox et la fiche montrent la photo entière.

### Thèmes des moodboards

Huit thèmes d'animation, au choix dans le formulaire du moodboard : mosaïque
animée, mur en parallaxe, carrousel épinglé, grille cinétique, et quatre repris
d'Ohio — diaporama plein écran, écran partagé, cartes en relief, bandeaux
défilants. Chacun reste lisible sans JavaScript et se fige pour qui a demandé
moins d'animations.

### Vidéos d'un moodboard

Le champ « Vidéos » du formulaire, dans l'administration comme dans `/membre`,
reçoit un lien **YouTube** ou **Vimeo** par ligne (12 au plus), y compris les Shorts,
les liens de partage et les vidéos Vimeo non répertoriées. Une vidéo déposée par
FTP dans `webroot/media/videos/` s'ajoute par son chemin : `/media/videos/film.mp4`.

- La **première** ouvre le moodboard en grand, à côté du titre. Elle démarre seule
  et sans le son, ou reste à l'arrêt pour qui a demandé moins d'animations.
- Les suivantes sont des vignettes au-dessus des photos, lues dans une fenêtre.
- Changer l'ordre des lignes change la vidéo mise en valeur.

Seuls la plateforme et l'identifiant sont gardés (table `moodboard_videos`). Ces
vidéos n'apparaissent ni dans `/videos`, ni sur l'accueil.

### Posts Instagram, Facebook et TikTok d'un moodboard

Le champ « Posts » reçoit un lien par ligne (12 au plus), dans l'administration
comme dans `/membre`. Les posts s'affichent sous les photos.

- Ils ne se chargent **qu'après un clic** sur « Afficher les posts » : leurs
  intégrations peuvent déposer des cookies. Sans JavaScript, il reste les liens.
- Seuls les posts **publics** s'affichent ; pour un compte privé ou un post
  supprimé, on voit le message du réseau.
- Les liens courts des applications (`vm.tiktok.com`, `facebook.com/share`) sont
  suivis à l'enregistrement. Si le réseau refuse, le formulaire demande l'adresse
  complète.
- L'adresse gardée (table `moodboard_posts`) est recomposée, sans paramètre de
  suivi.

### Photos envoyées par le destinataire

Le destinataire d'un moodboard (le membre choisi dans le champ « Membre destinataire »)
peut, depuis son espace `/membre`, y verser ses propres images d'inspiration et
retirer n'importe quelle photo du moodboard, y compris celles du photographe.

- Les photos envoyées passent par le même pipeline que l'import de l'admin,
  une par requête. Elles sont enregistrées **inactives**, avec l'auteur dans
  `photos.user_id` : elles n'apparaissent ni au portfolio, ni dans la
  recherche, ni dans le plan du site, seulement dans le moodboard.
- Un membre peut envoyer au plus **40 photos par moodboard**
  (`Membre\MoodboardsController::MAX_PHOTOS_MEMBRE`).
- Retirer une photo du photographe la sort seulement du moodboard. Retirer une
  photo envoyée par un membre l'efface, fichiers compris, sauf si le
  photographe l'a activée ou rangée ailleurs (album, galerie, autre moodboard).
- Un moodboard public reste visible par tous les membres, mais seul son
  destinataire peut le modifier.

### Types de moodboard et membres assignés

Trois types : **préparation de séance** (par défaut), **inspiration** et **coup de
cœur**. Les moodboards importés par `importer_inspiration` sont d'inspiration.

| | Voir et commenter | Photos | Titre, thème | Type, membres, suppression |
|---|---|---|---|---|
| Créateur | oui | oui | oui | oui |
| Destinataire | oui | oui | en préparation | non |
| Membre assigné | oui | en préparation | en préparation | non |
| Modèle d'une séance liée | oui | non | non | non |

- Un membre crée jusqu'à 20 moodboards depuis `/membre`, toujours privés, et y
  assigne d'autres membres par leur adresse e-mail (10 au plus). Le photographe
  assigne depuis le formulaire du moodboard.
- Un commentaire peut citer une photo du moodboard. Ceux des participants
  paraissent aussitôt ; les autres attendent la validation dans
  Administration → Retours des membres.

### Espace des modèles

Une fiche modèle se relie à un compte membre (Administration → Modèles, champ
« Compte membre »). La personne retrouve alors dans `/membre` :

- **Mes séances** : heure, adresse exacte, tenue, maquillage, moodboard et liste à
  cocher, remplis dans Administration → Shootings. Rien de cela ne paraît sur le
  site, et une séance à venir n'y est jamais montrée, même « en ligne » ;
- **Ma fiche** : présentation, Instagram et site, publiés après validation. La
  page `/modeles/{slug}` demande l'accord de la personne, qu'elle peut retirer ;
- **Mes poses** : ses favoris de tous les moodboards encore accessibles.

Les nouveautés (moodboard, réponse, séance, fiche) s'affichent dans l'espace membre
et partent par e-mail, sauf si le membre a coupé les alertes dans « Mon compte ».
Pour un moodboard ou une séance, l'envoi est déclenché par le photographe.

### Lien de connexion sans mot de passe

Administration → Comptes → « Lien de connexion » crée un lien `/acces/{jeton}` à
transmettre au membre. Il ressert pendant 3 jours ; chaque ouverture donne une
session de 6 heures. Un nouveau lien annule le précédent et ferme ses sessions, une
révocation aussi. Jamais pour un administrateur. Le lien n'est affiché qu'une fois :
la base n'en garde que l'empreinte. Durées dans `Service\Compte\LienConnexion`.

### Candidatures

`/candidature` reçoit les demandes des modèles, protégé par le captcha. Les photos
(5 au plus, 8 Mo chacune) restent dans `storage/candidatures/`, hors de `webroot/`,
et sont effacées avec la candidature. Accepter crée le compte membre, une fiche
modèle hors ligne, et envoie un lien pour choisir son mot de passe. Sur
l'hébergeur, `post_max_size` doit valoir au moins 45 Mo.

### Photos similaires

Sous chaque photo : celles qui partagent ses tags, puis celles des albums voisins,
puis les plus proches par la couleur dominante. Taguer les photos améliore donc
directement ces suggestions.

### Favoris dans un moodboard

Depuis `/membre`, tout membre qui voit un moodboard peut mettre ses photos en
favori (bouton étoile, table `moodboard_favoris`). Ses favoris passent en tête du
moodboard, dans la scène animée comme dans la liste, en gardant entre eux
l'ordre du photographe. Le classement est **personnel** : il ne change rien pour
le photographe, pour les autres membres ni pour le lien de partage `/m/{jeton}`.

## Dépannage

### « Missing or invalid CSRF cookie »

Le jeton CSRF est **signé avec `Security.salt`**. Changer le salt invalide donc
d'un coup tous les cookies déjà posés dans les navigateurs — et comme
`config/app_local.php` n'est pas versionné, chaque installation génère le sien.

C'est la cause la plus fréquente de cette erreur. Trois déclencheurs typiques :

- première installation après un clone, avec un onglet déjà ouvert ;
- `Security.salt` régénéré ou `app_local.php` recopié ;
- onglet resté ouvert très longtemps.

**Solution : vider les cookies du site**, ou ouvrir une fenêtre de navigation
privée. Le site répond dans ce cas par une page 403 : la requête est rejetée
et le visiteur doit recharger le formulaire avant de le renvoyer.

Si l'erreur persiste avec des cookies neufs, vérifier que `Security.salt` est
bien identique entre les processus PHP servant le site (un seul
`config/app_local.php`, pas de variable d'environnement `SECURITY_SALT`
concurrente).

### Boucle de redirection sur un hébergement mutualisé

Sur la plupart des mutualisés, TLS est terminé par un répartiteur en amont :
Apache reçoit du HTTP en clair et `%{HTTPS}` vaut `off` même quand le visiteur
est bien en HTTPS. Le `.htaccess` tient compte de `X-Forwarded-Proto`,
`X-Forwarded-SSL` et du port 443 avant de rediriger, précisément pour éviter
cette boucle. Si l'hébergeur utilise un autre en-tête, l'ajouter aux conditions.

Penser aussi à renseigner `App.fullBaseUrl` en `https://…` : c'est lui qui
détermine les URL absolues (plan de site, e-mails, liens de partage).

## Points non vérifiables hors production

Six éléments n'ont pas pu être testés pendant le développement et sont à
contrôler au premier déploiement :

1. la version exacte de MySQL de l'hébergeur (le code s'en tient au
   dénominateur commun MySQL 5.7 / 8 / MariaDB) ;
2. la présence d'Imagick, et son support du WebP, sur le serveur ;
3. la réécriture d'URL Apache et la redirection HTTPS ;
4. l'envoi SMTP réel ;
5. le chargement effectif des assets CDN — l'environnement de développement
   n'avait pas d'accès sortant vers `cdn.jsdelivr.net`, les URL ont donc été
   construites d'après les paquets npm officiels mais jamais appelées ;
6. la publication Instagram réelle : l'enchaînement est testé contre un faux
   client, mais aucun appel n'a été fait à l'API de Meta (compte, jeton,
   version d'API `v23.0` par défaut et quotas restent à valider en production).

## Licence

Code sous licence MIT. **Les photographies ne le sont pas** : tous droits
réservés à Chancel.
