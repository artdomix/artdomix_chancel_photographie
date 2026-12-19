/**
 * Back-office — script unique, sans build.
 *
 * Séparé du front : une page publique n'a aucune raison d'embarquer l'uploader
 * ni le réordonnancement. Comme `chancel.js`, ce fichier est un script classique
 * enveloppé dans une IIFE : les bibliothèques arrivent par CDN et exposent des
 * globales, aucun bundler n'intervient.
 */
(function () {
    'use strict';

    document.documentElement.classList.add('js-pret');

    // --------------------------------------------------------------- upload

    /**
     * Import de photos par glisser-déposer.
     *
     * Les fichiers sont envoyés **un par un, en série**. C'est délibéré : sur un
     * hébergement mutualisé, chaque photo mobilise GD pour produire douze
     * dérivés, et lancer vingt requêtes en parallèle ferait tomber le serveur
     * sur une limite de mémoire ou de processus. En série, chaque requête reste
     * courte et l'import d'un lot progresse de façon régulière et prévisible.
     */
    function initUpload() {
        var zone = document.querySelector('[data-upload]');

        if (!zone) {
            return;
        }

        var champ = zone.querySelector('[data-upload-input]');
        var progression = document.querySelector('[data-upload-progression]');
        var barre = document.querySelector('[data-upload-barre]');
        var etat = document.querySelector('[data-upload-etat]');
        var resultats = document.querySelector('[data-upload-resultats]');

        var url = zone.dataset.url;
        var csrf = zone.dataset.csrf;

        var enCours = false;

        zone.addEventListener('click', function () {
            champ.click();
        });

        champ.addEventListener('change', function () {
            envoyerTout(Array.prototype.slice.call(champ.files));
        });

        ['dragenter', 'dragover'].forEach(function (type) {
            zone.addEventListener(type, function (event) {
                event.preventDefault();
                zone.classList.add('border-corail');
            });
        });

        ['dragleave', 'drop'].forEach(function (type) {
            zone.addEventListener(type, function (event) {
                event.preventDefault();
                zone.classList.remove('border-corail');
            });
        });

        zone.addEventListener('drop', function (event) {
            var fichiers = event.dataTransfer ? Array.prototype.slice.call(event.dataTransfer.files) : [];

            envoyerTout(fichiers.filter(function (fichier) {
                return fichier.type.indexOf('image/') === 0;
            }));
        });

        function envoyerTout(fichiers) {
            if (enCours || fichiers.length === 0) {
                return;
            }

            enCours = true;
            resultats.textContent = '';
            barre.style.width = '0';
            progression.classList.remove('hidden');

            // Chaîne de promesses plutôt que `for … await` : le fichier suivant
            // ne part qu'une fois le précédent traité, ce qui est justement le
            // comportement recherché.
            var chaine = Promise.resolve();

            fichiers.forEach(function (fichier, index) {
                chaine = chaine.then(function () {
                    etat.textContent = 'Envoi de ' + fichier.name
                        + ' (' + (index + 1) + ' sur ' + fichiers.length + ')…';

                    return envoyer(fichier);
                }).then(function () {
                    barre.style.width = Math.round(((index + 1) / fichiers.length) * 100) + '%';
                });
            });

            chaine.then(function () {
                etat.textContent = fichiers.length + ' fichier(s) traité(s).';
                enCours = false;
                champ.value = '';
                actualiserSelection();
            });
        }

        /**
         * Écran de sélection : les photos importées viennent d'y être
         * rattachées, la grille affichée est donc périmée. En cas d'échec, la
         * page n'est pas rechargée d'office, les messages disparaîtraient avant
         * d'être lus.
         */
        function actualiserSelection() {
            if (!zone.hasAttribute('data-upload-recharger')
                || !resultats.querySelector('[data-import="ok"]')) {
                return;
            }

            if (!resultats.querySelector('[data-import="echec"]')) {
                window.location.reload();

                return;
            }

            var bouton = document.createElement('button');
            bouton.type = 'button';
            bouton.className = 'ml-3 text-corail underline';
            bouton.textContent = 'Afficher les photos ajoutées';
            bouton.addEventListener('click', function () {
                window.location.reload();
            });
            etat.appendChild(bouton);
        }

        function envoyer(fichier) {
            var donnees = new FormData();
            donnees.append('fichier', fichier);

            return fetch(url, {
                method: 'POST',
                body: donnees,
                headers: {
                    'X-CSRF-Token': csrf,
                    // Le serveur renvoie un fragment plutôt qu'une page entière.
                    'HX-Request': 'true',
                },
            }).then(function (reponse) {
                // Session expirée ou fichier refusé par Apache : la réponse est
                // une page entière, pas une ligne de résultat.
                if (!reponse.ok || reponse.redirected) {
                    throw new Error('envoi refusé par le serveur (' + reponse.status + ')');
                }

                return reponse.text();
            }).then(function (html) {
                resultats.insertAdjacentHTML('beforeend', html);
            }).catch(function (erreur) {
                // Un échec réseau ne doit pas interrompre le lot : la photo
                // suivante a toutes les chances de passer.
                resultats.insertAdjacentHTML(
                    'beforeend',
                    '<li data-import="echec" class="py-2 text-sm text-red-400">✕ ' + echapper(fichier.name)
                        + ' : ' + echapper(erreur.message) + '</li>',
                );
            });
        }
    }

    // ------------------------------------------------------------------ tri

    /**
     * Réordonnancement des photos d'un album à la souris.
     *
     * Utilise l'API HTML5 native de glisser-déposer plutôt qu'une bibliothèque :
     * le besoin se limite à réordonner une grille, et une dépendance de plus
     * serait à suivre à chaque montée de version pour un gain nul.
     *
     * Un contrôle clavier double le geste souris : sans lui, réordonner un album
     * serait impossible pour qui n'utilise pas de souris.
     */
    function initTri() {
        var grille = document.querySelector('[data-tri]');

        if (!grille) {
            return;
        }

        var url = grille.dataset.triUrl;
        var csrf = grille.dataset.csrf;
        var source = null;
        var minuteur;

        function items() {
            return Array.prototype.slice.call(grille.querySelectorAll('[data-tri-item]'));
        }

        items().forEach(function (item) {
            item.draggable = true;

            item.addEventListener('dragstart', function () {
                source = item;
                item.classList.add('opacity-40');
            });

            item.addEventListener('dragend', function () {
                item.classList.remove('opacity-40');
                enregistrer();
            });

            item.addEventListener('dragover', function (event) {
                event.preventDefault();

                if (!source || source === item) {
                    return;
                }

                var rect = item.getBoundingClientRect();
                var apres = event.clientX > rect.left + rect.width / 2;

                item.parentNode.insertBefore(source, apres ? item.nextSibling : item);
            });

            // Flèches gauche/droite : déplace l'élément focalisé d'un cran.
            item.addEventListener('keydown', function (event) {
                if (event.key !== 'ArrowLeft' && event.key !== 'ArrowRight') {
                    return;
                }

                event.preventDefault();

                var liste = items();
                var index = liste.indexOf(item);
                var cible = event.key === 'ArrowLeft' ? index - 1 : index + 1;

                if (cible < 0 || cible >= liste.length) {
                    return;
                }

                if (event.key === 'ArrowLeft') {
                    liste[cible].parentNode.insertBefore(item, liste[cible]);
                } else {
                    liste[cible].parentNode.insertBefore(item, liste[cible].nextSibling);
                }

                item.focus();
                enregistrer();
            });
        });

        function enregistrer() {
            // Regroupe les déplacements successifs : réordonner dix photos ne
            // doit pas produire dix requêtes.
            clearTimeout(minuteur);

            minuteur = setTimeout(function () {
                var ordre = items().map(function (item) {
                    return item.dataset.triItem;
                });

                fetch(url, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-Token': csrf,
                    },
                    body: JSON.stringify({ ordre: ordre }),
                }).then(function (reponse) {
                    var etat = grille.querySelector('[data-tri-etat]')
                        || document.querySelector('[data-tri-etat]');

                    if (etat) {
                        etat.textContent = reponse.ok
                            ? 'Ordre enregistré.'
                            : "L'ordre n'a pas pu être enregistré.";
                    }
                });
            }, 600);
        }
    }

    function echapper(texte) {
        var div = document.createElement('div');
        div.textContent = texte;

        return div.innerHTML;
    }

    // ------------------------------------------------- légende Instagram

    /**
     * Compte les caractères et les mots-dièse d'une légende pendant la saisie.
     *
     * Instagram refuse la publication au-delà de ses limites, mais seulement
     * au moment de publier — parfois des heures plus tard, pour une
     * publication planifiée. Le compteur prévient au moment où l'on écrit.
     * Les règles sont les mêmes que celles du serveur, qui reste seul juge.
     */
    function initCompteurLegende() {
        var champ = document.querySelector('[data-compteur-legende]');
        var sortie = document.querySelector('[data-compteur-sortie]');

        if (!champ || !sortie) {
            return;
        }

        var maxCaracteres = parseInt(champ.dataset.legendeMax, 10) || 2200;
        var maxHashtags = parseInt(champ.dataset.hashtagsMax, 10) || 30;
        var motif;

        try {
            motif = new RegExp('(^|[^\\p{L}\\p{N}_])#[\\p{L}\\p{N}_]+', 'gu');
        } catch (e) {
            // Navigateur sans classes Unicode : approximation ASCII.
            motif = /(^|[^\w])#\w+/g;
        }

        function mettreAJour() {
            // Array.from compte les caractères et non les unités UTF-16 : un
            // émoji compte pour un, comme chez Instagram.
            var caracteres = Array.from(champ.value).length;
            var hashtags = (champ.value.match(motif) || []).length;
            var depasse = caracteres > maxCaracteres || hashtags > maxHashtags;

            sortie.textContent = caracteres + ' / ' + maxCaracteres + ' caractères · '
                + hashtags + ' / ' + maxHashtags + ' mots-dièse';
            sortie.classList.toggle('text-red-400', depasse);
            sortie.classList.toggle('text-gris', !depasse);
        }

        champ.addEventListener('input', mettreAJour);
        mettreAJour();
    }

    // ------------------------------------------------- choix d'une photo

    var fenetrePhotos = null;
    var choixEnCours = null;

    /**
     * Fenêtre de la photothèque : on y voit les photos, on les cherche, on en
     * choisit une. Partagée entre les champs photo des formulaires et le bouton
     * « Photo » de l'éditeur de texte ; chacun lui confie ce qu'il faut faire de
     * la photo choisie.
     *
     * `<dialog>` apporte la modalité, le piège du focus, la touche Échap et le
     * retour du focus sur le bouton d'ouverture. La fenêtre est ajoutée au
     * `<body>`, hors des formulaires : son champ de recherche n'est jamais
     * envoyé avec eux.
     */
    function ouvrirChoixPhoto(url, surChoix) {
        if (typeof window.HTMLDialogElement === 'undefined') {
            return;
        }

        fenetrePhotos = fenetrePhotos || construireFenetrePhotos();
        choixEnCours = surChoix;

        var contenu = fenetrePhotos.querySelector('[data-choix-contenu]');

        contenu.innerHTML = '<p class="py-12 text-center text-gris">Chargement de la photothèque…</p>';
        fenetrePhotos.showModal();

        fetch(url, { headers: { 'HX-Request': 'true' }, credentials: 'same-origin' })
            .then(function (reponse) {
                if (!reponse.ok) {
                    throw new Error(String(reponse.status));
                }

                return reponse.text();
            })
            .then(function (html) {
                contenu.innerHTML = html;

                if (window.htmx) {
                    window.htmx.process(contenu);
                }

                var recherche = contenu.querySelector('input[type="search"]');

                if (recherche) {
                    recherche.focus();
                }
            })
            .catch(function () {
                contenu.innerHTML = '<p class="py-12 text-center text-red-400">La photothèque n’a pas pu être chargée.</p>';
            });
    }

    function construireFenetrePhotos() {
        var fenetre = document.createElement('dialog');

        // `open:flex` : fermé, le `<dialog>` garde le `display: none` du
        // navigateur ; une classe `flex` seule l'afficherait en permanence.
        fenetre.className = 'm-auto h-[min(46rem,88vh)] w-[min(64rem,94vw)] max-w-none flex-col open:flex '
            + 'border border-white/10 bg-noir-clair p-6 text-blanc-casse backdrop:bg-black/75';
        fenetre.setAttribute('aria-labelledby', 'choix-photo-titre');
        fenetre.innerHTML = '<div class="mb-4 flex items-center justify-between gap-6">'
            + '<h2 id="choix-photo-titre" class="font-display text-sm uppercase tracking-titre">Choisir une photo</h2>'
            + '<button type="button" data-choix-fermer class="text-gris hover:text-corail" aria-label="Fermer">✕</button>'
            + '</div>'
            + '<div data-choix-contenu class="flex min-h-0 flex-1 flex-col"></div>';

        fenetre.addEventListener('close', function () {
            choixEnCours = null;
        });

        fenetre.addEventListener('click', function (event) {
            if (event.target === fenetre || event.target.closest('[data-choix-fermer]')) {
                fenetre.close();

                return;
            }

            var bouton = event.target.closest('[data-choix-photo]');

            if (!bouton) {
                return;
            }

            var surChoix = choixEnCours;

            fenetre.close();

            if (surChoix) {
                surChoix({
                    id: bouton.dataset.id,
                    titre: bouton.dataset.titre,
                    alt: bouton.dataset.alt,
                    vignette: bouton.dataset.vignette,
                    image: bouton.dataset.image,
                    largeur: bouton.dataset.largeur,
                    hauteur: bouton.dataset.hauteur,
                });
            }
        });

        document.body.appendChild(fenetre);

        return fenetre;
    }

    /**
     * Champ photo d'un formulaire (l'illustration d'un article) : un aperçu,
     * un bouton qui ouvre la photothèque, un autre qui retire la photo.
     *
     * La liste déroulante d'origine reste dans le formulaire, masquée : c'est
     * elle qui envoie la valeur. Une photo choisie qui n'y figure pas (elle ne
     * liste que les plus récentes) y est ajoutée avant d'être sélectionnée.
     */
    function initSelecteursPhoto() {
        Array.prototype.forEach.call(document.querySelectorAll('[data-selecteur-photo]'), function (bloc) {
            var liste = bloc.querySelector('select');
            var apercu = bloc.querySelector('[data-selecteur-apercu]');
            var image = bloc.querySelector('[data-selecteur-image]');
            var titre = bloc.querySelector('[data-selecteur-titre]');
            var boutons = bloc.querySelector('[data-selecteur-boutons]');
            var choisir = bloc.querySelector('[data-selecteur-choisir]');
            var retirer = bloc.querySelector('[data-selecteur-retirer]');

            if (!liste || typeof window.HTMLDialogElement === 'undefined') {
                return;
            }

            bloc.querySelector('[data-selecteur-liste]').hidden = true;
            boutons.classList.remove('hidden');
            boutons.classList.add('flex');

            choisir.addEventListener('click', function () {
                ouvrirChoixPhoto(bloc.dataset.url, function (photo) {
                    var option = liste.querySelector('option[value="' + CSS.escape(photo.id) + '"]');

                    if (!option) {
                        option = new Option(photo.titre, photo.id);
                        liste.appendChild(option);
                    }

                    liste.value = photo.id;
                    image.src = photo.vignette;
                    titre.textContent = photo.titre;
                    apercu.classList.remove('hidden');
                    if (retirer) {
                        retirer.classList.remove('hidden');
                    }
                    choisir.textContent = 'Changer de photo…';
                    choisir.focus();
                });
            });

            // Absent quand la photo est obligatoire (voir `selecteur_photo.php`).
            if (!retirer) {
                return;
            }

            retirer.addEventListener('click', function () {
                liste.value = '';
                image.removeAttribute('src');
                titre.textContent = '';
                apercu.classList.add('hidden');
                retirer.classList.add('hidden');
                choisir.textContent = 'Choisir dans la photothèque…';
                choisir.focus();
            });
        });
    }

    // ------------------------------------------------------------ éditeur

    /**
     * Summernote sur les champs `data-editeur` (contenu des pages et des
     * articles), quand la page l'a chargé (voir `AssetsHelper::editeur()`).
     *
     * Réglé pour produire un HTML que le site sait habiller (`.prose-chancel`) :
     * paragraphes, titres de niveau 2 et 3, citations, listes et liens. Les
     * photos viennent de la photothèque, jamais d'un envoi direct : Summernote
     * les glisserait sinon dans le texte, encodées en base64, à plusieurs
     * centaines de kilo-octets chacune. Le collage se fait en texte brut, pour
     * ne pas importer les couleurs et les polices d'un traitement de texte, qui
     * deviendraient illisibles dans le mode sombre du site.
     */
    function initEditeurs() {
        var $ = window.jQuery;

        if (!$ || !$.fn || !$.fn.summernote) {
            return;
        }

        var champs = $('textarea[data-editeur]');

        if (champs.length === 0) {
            return;
        }

        var boutonPhoto = function (contexte) {
            // L'adresse de la photothèque est portée par le champ lui-même.
            var urlPhotos = contexte.layoutInfo.note.attr('data-editeur');

            return $.summernote.ui.button({
                contents: '<i class="note-icon-picture"></i>',
                tooltip: 'Photo de la photothèque',
                // Sans conteneur, l'infobulle d'un bouton ajouté ne sait où se
                // placer et lève une erreur au survol.
                container: contexte.options.container || 'body',
                click: function () {
                    contexte.invoke('editor.saveRange');
                    ouvrirChoixPhoto(urlPhotos, function (photo) {
                        var figure = document.createElement('figure');
                        var img = document.createElement('img');

                        img.src = photo.image;
                        img.alt = photo.alt || '';
                        img.width = parseInt(photo.largeur, 10) || 1200;
                        img.height = parseInt(photo.hauteur, 10) || 800;
                        img.loading = 'lazy';
                        figure.appendChild(img);

                        contexte.invoke('editor.restoreRange');
                        insererApresLeBloc(contexte, figure);
                    });
                },
            }).render();
        };

        /**
         * Place la photo après le bloc où se trouve le curseur (après toute la
         * liste s'il est dans une liste), jamais à l'intérieur : une
         * `<figure>` dans un `<p>` n'est pas du HTML valide, et le navigateur
         * couperait le paragraphe en deux à l'affichage.
         *
         * Encadré par `beforeCommand` / `afterCommand` : c'est ce qui inscrit
         * l'ajout dans l'historique d'annulation et le recopie dans le champ
         * d'origine.
         */
        function insererApresLeBloc(contexte, figure) {
            var editable = contexte.layoutInfo.editable[0];
            var selection = window.getSelection();
            var noeud = selection && selection.rangeCount > 0 ? selection.getRangeAt(0).startContainer : null;
            var element = noeud && noeud.nodeType === 1 ? noeud : (noeud ? noeud.parentNode : null);
            var bloc = element && editable.contains(element)
                ? element.closest('p, h2, h3, h4, blockquote, li, figure, pre')
                : null;

            if (!bloc || !editable.contains(bloc)) {
                contexte.invoke('editor.insertNode', figure);

                return;
            }

            var liste = bloc.closest('ul, ol');
            var cible = liste && editable.contains(liste) ? liste : bloc;

            contexte.invoke('editor.beforeCommand');
            cible.insertAdjacentElement('afterend', figure);

            // Un paragraphe vide après une photo en fin de texte, pour pouvoir
            // continuer à écrire dessous.
            if (!figure.nextElementSibling) {
                var suite = document.createElement('p');

                suite.appendChild(document.createElement('br'));
                figure.insertAdjacentElement('afterend', suite);
            }

            contexte.invoke('editor.afterCommand');
        }

        champs.each(function () {
            var champ = $(this);

            champ.summernote({
                lang: 'fr-FR',
                height: 460,
                dialogsInBody: true,
                disableDragAndDrop: true,
                styleTags: [
                    'p',
                    { title: 'Titre', tag: 'h2', className: '', value: 'h2' },
                    { title: 'Sous-titre', tag: 'h3', className: '', value: 'h3' },
                    'blockquote',
                ],
                toolbar: [
                    ['style', ['style']],
                    ['texte', ['bold', 'italic', 'underline', 'clear']],
                    ['listes', ['ul', 'ol']],
                    ['inserer', ['link', 'photo', 'hr']],
                    ['vue', ['codeview', 'undo', 'redo']],
                ],
                buttons: { photo: boutonPhoto },
                callbacks: {
                    onPaste: function (event) {
                        var presse = (event.originalEvent || event).clipboardData;

                        if (!presse) {
                            return;
                        }

                        event.preventDefault();
                        document.execCommand('insertText', false, presse.getData('text/plain'));
                    },
                },
            });
        });

        // En mode code, Summernote ne recopie pas ce qui y a été tapé dans le
        // champ d'origine : on referme le mode code et on recopie avant chaque
        // envoi, sans quoi la dernière modification serait perdue.
        document.addEventListener('submit', function (event) {
            $(event.target).find('textarea[data-editeur]').each(function () {
                var champ = $(this);

                if (champ.summernote('codeview.isActivated')) {
                    champ.summernote('codeview.deactivate');
                }

                champ.val(champ.summernote('code'));
            });
        }, true);
    }

    // ------------------------------------------------------------ lightbox

    var fenetreImage = null;
    var imagesOuvertes = [];
    var rangOuvert = 0;

    /**
     * Toute image de l'administration s'ouvre en grand au clic.
     *
     * Trois exceptions, où le clic a déjà un sens : l'éditeur de texte, où il
     * sélectionne l'image, et les grilles où l'on choisit des photos (dans un
     * bouton), qui portent une loupe `data-agrandir` à la place. Un seul écouteur
     * sur le document : les images chargées ensuite par htmx sont couvertes.
     */
    function initLightbox() {
        if (typeof window.HTMLDialogElement === 'undefined') {
            return;
        }

        document.addEventListener('click', function (event) {
            // Ctrl, Maj ou Cmd : on veut suivre le lien, dans un autre onglet.
            if (event.ctrlKey || event.metaKey || event.shiftKey) {
                return;
            }

            var loupe = event.target.closest('[data-agrandir]');
            var image = loupe ? loupe.parentElement.querySelector('img') : event.target;

            if (image && (loupe || estAgrandissable(image))) {
                event.preventDefault();
                ouvrirImage(image);
            }
        });

        document.addEventListener('keydown', function (event) {
            if ((event.key === 'Enter' || event.key === ' ') && event.target.hasAttribute
                && event.target.hasAttribute('data-image-agrandissable')) {
                event.preventDefault();
                event.stopPropagation();
                ouvrirImage(event.target);
            }
        }, true);

        preparerImages();
        document.addEventListener('htmx:afterSettle', preparerImages);
    }

    function estAgrandissable(image) {
        return image.tagName === 'IMG'
            && !!image.getAttribute('src')
            && !image.closest('button, label, dialog, .note-editor');
    }

    /**
     * Curseur et accès au clavier. Une image dans un lien garde celui du lien.
     */
    function preparerImages() {
        document.querySelectorAll('main img:not([data-image-agrandissable])').forEach(function (image) {
            if (!estAgrandissable(image)) {
                return;
            }

            image.style.cursor = 'zoom-in';

            if (!image.closest('a')) {
                image.setAttribute('data-image-agrandissable', '');
                image.setAttribute('role', 'button');
                image.setAttribute('tabindex', '0');
                image.setAttribute('aria-label', 'Agrandir' + (image.alt ? ' : ' + image.alt : ' la photo'));
            }
        });
    }

    function ouvrirImage(image) {
        fenetreImage = fenetreImage || construireFenetreImage();

        // Dans une grille de choix, on parcourt la grille ; ailleurs, la page.
        var grille = image.closest('[data-choix-photos-resultats], #phototheque');

        imagesOuvertes = grille
            ? Array.prototype.slice.call(grille.querySelectorAll('img'))
            : Array.prototype.slice.call(document.querySelectorAll('main img')).filter(estAgrandissable);
        montrerImage(Math.max(0, imagesOuvertes.indexOf(image)));
        fenetreImage.showModal();
    }

    function montrerImage(rang) {
        rangOuvert = (rang + imagesOuvertes.length) % imagesOuvertes.length;

        var source = imagesOuvertes[rangOuvert];
        var grande = fenetreImage.querySelector('[data-image-grande]');
        var lien = source.closest('a[href]');
        var fiche = fenetreImage.querySelector('[data-image-fiche]');
        var seule = imagesOuvertes.length < 2;

        // Une déclinaison se reconnaît à la fin de son nom. Si la grande manque,
        // on garde celle de la page : mieux vaut petite qu'absente.
        grande.onerror = function () {
            grande.onerror = null;
            grande.src = source.src;
        };
        grande.src = source.src.replace(/-(thumb|grid|content)\.(jpeg|webp|avif)(\?.*)?$/, '-large.$2$3');
        grande.alt = source.alt;

        // Le clic ne suit plus le lien qui entourait l'image : il reste ici.
        fiche.hidden = !lien || lien.href === source.src;
        fiche.href = lien ? lien.href : '#';

        fenetreImage.querySelector('[data-image-rang]').textContent = seule
            ? ''
            : (rangOuvert + 1) + ' / ' + imagesOuvertes.length;
        fenetreImage.querySelectorAll('[data-image-pas]').forEach(function (bouton) {
            bouton.hidden = seule;
        });
    }

    function construireFenetreImage() {
        var fenetre = document.createElement('dialog');
        var bouton = 'h-11 w-11 rounded-full border border-white/30 bg-noir/70 text-xl hover:border-corail hover:text-corail';

        fenetre.className = 'm-0 h-screen max-h-none w-screen max-w-none bg-noir/95 p-0 text-blanc-casse';
        fenetre.setAttribute('aria-label', 'Photo en grand');
        fenetre.innerHTML = '<div data-image-fond class="flex h-full w-full items-center justify-center p-4 md:p-16">'
            + '<img data-image-grande alt="" class="max-h-full max-w-full object-contain">'
            + '</div>'
            + '<p class="absolute left-5 top-6 text-sm text-gris"><span data-image-rang class="tabular-nums"></span>'
            + '<a data-image-fiche hidden class="ml-5 text-blanc-casse underline underline-offset-4 hover:text-corail">Ouvrir la page</a></p>'
            + '<button type="button" data-image-fermer class="absolute right-5 top-4 ' + bouton + '" aria-label="Fermer">✕</button>'
            + '<button type="button" data-image-pas="-1" class="absolute left-4 top-1/2 ' + bouton + '" aria-label="Photo précédente">‹</button>'
            + '<button type="button" data-image-pas="1" class="absolute right-4 top-1/2 ' + bouton + '" aria-label="Photo suivante">›</button>';

        fenetre.addEventListener('click', function (event) {
            var pas = event.target.closest('[data-image-pas]');

            if (pas) {
                montrerImage(rangOuvert + parseInt(pas.dataset.imagePas, 10));
            } else if (event.target.closest('[data-image-fermer]') || event.target.hasAttribute('data-image-fond')) {
                fenetre.close();
            }
        });

        fenetre.addEventListener('keydown', function (event) {
            if (event.key === 'ArrowRight' || event.key === 'ArrowLeft') {
                event.preventDefault();
                montrerImage(rangOuvert + (event.key === 'ArrowRight' ? 1 : -1));
            }
        });

        // L'image est lâchée à la fermeture : la suivante ne s'ouvre pas dessus.
        fenetre.addEventListener('close', function () {
            var grande = fenetre.querySelector('[data-image-grande]');

            grande.onerror = null;
            grande.removeAttribute('src');
        });

        document.body.appendChild(fenetre);

        return fenetre;
    }

    // ---------------------------------------------------- lien à transmettre

    /**
     * Copie ou partage d'un lien. Le presse-papiers n'existe qu'en HTTPS : sans
     * lui, l'adresse est sélectionnée, prête pour Ctrl + C.
     */
    function initLien() {
        var bloc = document.querySelector('[data-lien]');

        if (!bloc) {
            return;
        }

        var champ = bloc.querySelector('[data-lien-adresse]');
        var copier = bloc.querySelector('[data-lien-copier]');
        var partager = bloc.querySelector('[data-lien-partager]');

        function annoncer(texte) {
            copier.textContent = texte;
            document.querySelector('[data-lien-etat]').textContent = texte;
        }

        function selectionner() {
            champ.focus();
            champ.select();
            annoncer('Ctrl + C pour copier');
        }

        copier.addEventListener('click', function () {
            if (navigator.clipboard && window.isSecureContext) {
                navigator.clipboard.writeText(champ.value).then(function () {
                    annoncer('Copié');
                }, selectionner);
            } else {
                selectionner();
            }
        });

        if (navigator.share) {
            partager.hidden = false;
            partager.addEventListener('click', function () {
                // Refermer la fenêtre de partage rejette la promesse : rien à dire.
                navigator.share({ url: champ.value }).catch(function () {});
            });
        }
    }

    // ----------------------------------------------------------- démarrage

    function demarrer() {
        initUpload();
        initTri();
        initCompteurLegende();
        initSelecteursPhoto();
        initEditeurs();
        initLightbox();
        initLien();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', demarrer);
    } else {
        demarrer();
    }
})();
