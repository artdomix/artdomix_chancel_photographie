/**
 * Front public — script unique, sans build.
 *
 * Écrit en JavaScript classique plutôt qu'en modules ES : les bibliothèques
 * arrivent par CDN et exposent des variables globales (`gsap`, `htmx`, `L`).
 * Aucun bundler n'est donc nécessaire, ce qui était l'objectif — le projet doit
 * pouvoir être développé et déployé sans Node.
 *
 * Le fichier est enveloppé dans une IIFE pour ne rien laisser fuiter dans la
 * portée globale au-delà de ce qui est voulu.
 *
 * Toutes les animations passent par `gsap.matchMedia()` : la branche
 * `prefers-reduced-motion: reduce` remet chaque élément dans son état final, et
 * rien ne bouge pour qui a demandé qu'on ne le fasse pas.
 */
(function () {
    'use strict';

    var REQUETE_ANIME = '(prefers-reduced-motion: no-preference)';
    var REQUETE_REDUIT = '(prefers-reduced-motion: reduce)';

    var reduit = window.matchMedia(REQUETE_REDUIT).matches;
    var gsapDispo = typeof window.gsap !== 'undefined';
    var mm = null;

    if (gsapDispo) {
        if (window.ScrollTrigger) {
            window.gsap.registerPlugin(window.ScrollTrigger);
        }
        if (window.Flip) {
            window.gsap.registerPlugin(window.Flip);
        }
        mm = window.gsap.matchMedia();
    }

    /**
     * Signale au CSS que le JS a pris la main. Tant que cette classe est absente,
     * les éléments animés restent visibles : une page reste lisible même si le
     * CDN ne répond pas.
     */
    document.documentElement.classList.add('js-pret');

    function chaque(liste, fonction) {
        Array.prototype.forEach.call(liste, fonction);
    }

    // ------------------------------------------------------ mode d'affichage

    function initTheme() {
        var boutons = document.querySelectorAll('[data-theme-bascule]');

        function appliquer(theme) {
            var sombre = theme === 'sombre';

            document.documentElement.setAttribute('data-theme', theme);

            chaque(boutons, function (bouton) {
                bouton.setAttribute('aria-pressed', String(sombre));

                if (bouton.hasAttribute('aria-label')) {
                    bouton.setAttribute('aria-label', sombre ? 'Activer le mode clair' : 'Activer le mode sombre');
                }

                var libelle = bouton.querySelector('[data-theme-libelle]');

                if (libelle) {
                    libelle.textContent = sombre ? 'Mode clair' : 'Mode sombre';
                }
            });
        }

        appliquer(document.documentElement.getAttribute('data-theme') === 'sombre' ? 'sombre' : 'clair');

        chaque(boutons, function (bouton) {
            bouton.addEventListener('click', function () {
                var suivant = document.documentElement.getAttribute('data-theme') === 'sombre' ? 'clair' : 'sombre';

                appliquer(suivant);

                try {
                    window.localStorage.setItem('chancel-theme', suivant);
                } catch (e) {
                    // Stockage refusé : le choix vaut pour la page en cours.
                }
            });
        });
    }

    // --------------------------------------------------------------- en-tête

    /**
     * L'en-tête prend un fond au premier défilement, se retire quand on
     * descend et revient dès qu'on remonte — le comportement « sticky » d'Ohio.
     */
    function initEntete() {
        var entete = document.querySelector('[data-barre]');
        var haut = document.querySelector('[data-haut]');
        var anneau = document.querySelector('[data-haut-progression]');

        if (!entete) {
            return;
        }

        var dernier = window.scrollY;
        var enAttente = false;
        var perimetre = anneau ? parseFloat(anneau.getAttribute('stroke-dasharray')) : 0;

        function mettreAJour() {
            var y = window.scrollY;
            var menuOuvert = document.body.classList.contains('menu-ouvert');

            entete.classList.toggle('est-defile', y > 40);

            if (!menuOuvert) {
                entete.classList.toggle('est-cache', y > 420 && y > dernier);
            }

            if (haut) {
                haut.toggleAttribute('data-visible', y > 600);
            }

            if (anneau) {
                var total = document.documentElement.scrollHeight - window.innerHeight;
                var progression = total > 0 ? Math.min(1, y / total) : 0;

                anneau.setAttribute('stroke-dashoffset', String(perimetre * (1 - progression)));
            }

            dernier = y;
            enAttente = false;
        }

        window.addEventListener('scroll', function () {
            if (!enAttente) {
                enAttente = true;
                window.requestAnimationFrame(mettreAJour);
            }
        }, { passive: true });

        if (haut) {
            haut.addEventListener('click', function () {
                window.scrollTo({ top: 0, behavior: reduit ? 'auto' : 'smooth' });
                var lien = document.querySelector('[data-barre] a');

                if (lien) {
                    lien.focus({ preventScroll: true });
                }
            });
        }

        // Entrée de clavier : l'en-tête masqué réapparaît dès qu'il reçoit le focus.
        entete.addEventListener('focusin', function () {
            entete.classList.remove('est-cache');
        });

        mettreAJour();
    }

    // ------------------------------------------------------ menu plein écran

    function initMenu() {
        var bascule = document.querySelector('[data-menu-bascule]');
        var panneau = document.querySelector('[data-menu-panneau]');

        if (!bascule || !panneau) {
            return;
        }

        var fermeture = panneau.querySelector('[data-menu-fermer]');

        function focusables() {
            return Array.prototype.filter.call(
                panneau.querySelectorAll('a[href], button:not([disabled])'),
                function (el) {
                    return el.offsetParent !== null;
                },
            );
        }

        function ouvrir() {
            panneau.hidden = false;
            bascule.setAttribute('aria-expanded', 'true');
            document.body.classList.add('menu-ouvert');
            document.body.style.overflow = 'hidden';

            if (mm) {
                var items = panneau.querySelectorAll('[data-menu-item]');

                mm.add(REQUETE_ANIME, function () {
                    window.gsap.fromTo(panneau, { opacity: 0 }, { opacity: 1, duration: 0.35, ease: 'power2.out' });
                    window.gsap.fromTo(items,
                        { opacity: 0, y: 36 },
                        { opacity: 1, y: 0, duration: 0.7, ease: 'power3.out', stagger: 0.04, delay: 0.08 });
                });
                mm.add(REQUETE_REDUIT, function () {
                    window.gsap.set([panneau, items], { opacity: 1, y: 0 });
                });
            }

            (fermeture || focusables()[0]).focus();
        }

        function fermer(rendreLeFocus) {
            panneau.hidden = true;
            bascule.setAttribute('aria-expanded', 'false');
            document.body.classList.remove('menu-ouvert');
            document.body.style.overflow = '';

            if (rendreLeFocus) {
                bascule.focus();
            }
        }

        bascule.addEventListener('click', function () {
            if (panneau.hidden) {
                ouvrir();
            } else {
                fermer(true);
            }
        });

        if (fermeture) {
            fermeture.addEventListener('click', function () {
                fermer(true);
            });
        }

        document.addEventListener('keydown', function (event) {
            if (panneau.hidden) {
                return;
            }

            if (event.key === 'Escape') {
                event.preventDefault();
                fermer(true);
            } else if (event.key === 'Tab') {
                // Le focus reste dans le menu tant qu'il couvre la page.
                var liste = focusables();
                var premier = liste[0];
                var dernier = liste[liste.length - 1];

                if (event.shiftKey && document.activeElement === premier) {
                    event.preventDefault();
                    dernier.focus();
                } else if (!event.shiftKey && document.activeElement === dernier) {
                    event.preventDefault();
                    premier.focus();
                }
            }
        });
    }

    // ------------------------------------------------------------- curseur

    /**
     * Un point et un anneau qui suivent la souris, l'anneau grandissant sur ce
     * qui se clique et s'ouvrant sur un mot (« Voir ») au-dessus des photos.
     *
     * Purement décoratif : le curseur du système reste affiché, rien n'est
     * créé sur un écran tactile ni pour qui refuse les animations.
     */
    function initCurseur() {
        if (!gsapDispo || reduit || !window.matchMedia('(pointer: fine)').matches) {
            return;
        }

        var point = document.createElement('div');
        var anneau = document.createElement('div');

        point.className = 'curseur curseur-point';
        anneau.className = 'curseur curseur-anneau';
        point.setAttribute('aria-hidden', 'true');
        anneau.setAttribute('aria-hidden', 'true');
        document.body.appendChild(point);
        document.body.appendChild(anneau);

        window.gsap.set([point, anneau], { opacity: 0 });

        var pointX = window.gsap.quickTo(point, 'x', { duration: 0.12, ease: 'power3' });
        var pointY = window.gsap.quickTo(point, 'y', { duration: 0.12, ease: 'power3' });
        var anneauX = window.gsap.quickTo(anneau, 'x', { duration: 0.5, ease: 'power3' });
        var anneauY = window.gsap.quickTo(anneau, 'y', { duration: 0.5, ease: 'power3' });
        var visible = false;

        document.addEventListener('pointermove', function (event) {
            if (event.pointerType !== 'mouse') {
                return;
            }

            if (!visible) {
                visible = true;
                window.gsap.to([point, anneau], { opacity: 1, duration: 0.3 });
            }

            pointX(event.clientX);
            pointY(event.clientY);
            anneauX(event.clientX);
            anneauY(event.clientY);
        }, { passive: true });

        document.addEventListener('pointerleave', function () {
            visible = false;
            window.gsap.to([point, anneau], { opacity: 0, duration: 0.3 });
        });

        document.addEventListener('pointerover', function (event) {
            var cible = event.target.closest('[data-curseur], a, button, [role="button"], input, textarea, select');

            anneau.classList.remove('est-survol', 'est-texte');
            anneau.textContent = '';

            if (!cible) {
                return;
            }

            if (cible.dataset.curseur) {
                anneau.classList.add('est-texte');
                anneau.textContent = cible.dataset.curseur;
            } else {
                anneau.classList.add('est-survol');
            }
        });
    }

    // ---------------------------------------------------------- animations

    /**
     * Découpe un texte en mots enveloppés, pour les révéler un à un.
     *
     * Les mots restent du texte ordinaire dans la page : un lecteur d'écran
     * lit la phrase entière, sans rien savoir du découpage.
     */
    function decouperMots(element) {
        if (element.dataset.decoupe) {
            return element.querySelectorAll('[data-mot]');
        }

        element.dataset.decoupe = '1';

        var mots = element.textContent.trim().split(/\s+/);

        element.textContent = '';

        mots.forEach(function (mot, rang) {
            var enveloppe = document.createElement('span');
            var interieur = document.createElement('span');

            // Marge basse compensée : la fenêtre de révélation laisse passer
            // les jambages (g, p, q) que la hauteur de ligne serrée couperait.
            enveloppe.className = 'inline-block overflow-hidden align-top pb-[0.14em] -mb-[0.14em]';
            interieur.className = 'inline-block';
            interieur.setAttribute('data-mot', '');
            interieur.textContent = mot;
            enveloppe.appendChild(interieur);
            element.appendChild(enveloppe);

            if (rang < mots.length - 1) {
                element.appendChild(document.createTextNode(' '));
            }
        });

        return element.querySelectorAll('[data-mot]');
    }

    function initAnimations(racine) {
        racine = racine || document;

        var cibles = racine.querySelectorAll('[data-anim]:not([data-anim-pret])');

        if (cibles.length === 0) {
            return;
        }

        // Marqué tout de suite : un échange htmx peut relancer l'init sur un
        // nœud déjà traité.
        chaque(cibles, function (el) {
            el.setAttribute('data-anim-pret', '');
        });

        // Sans GSAP — CDN indisponible —, on remet les éléments à leur état
        // final plutôt que de les laisser invisibles.
        if (!mm) {
            chaque(cibles, function (el) {
                el.style.opacity = '1';
                el.style.transform = 'none';
            });

            return;
        }

        var liste = Array.prototype.slice.call(cibles);

        mm.add(REQUETE_ANIME, function () {
            liste.forEach(function (element) {
                switch (element.dataset.anim) {
                    case 'grille':
                        animerGrille(element);
                        break;
                    case 'mots':
                        animerMots(element);
                        break;
                    case 'image':
                        animerImage(element);
                        break;
                    case 'parallaxe':
                        animerParallaxe(element);
                        break;
                    case 'heros':
                        animerHeros(element);
                        break;
                    case 'nom':
                        animerNom(element);
                        break;
                    default:
                        animerApparition(element);
                }
            });
        });

        mm.add(REQUETE_REDUIT, function () {
            liste.forEach(function (element) {
                window.gsap.set(element, { opacity: 1, y: 0, clearProps: 'transform,clipPath' });
                window.gsap.set(element.querySelectorAll('[data-anim-item], [data-mot], img'), {
                    opacity: 1,
                    y: 0,
                    clearProps: 'transform,clipPath',
                });
            });
        });
    }

    /**
     * Apparitions possibles d'une grille, reprises des effets d'entrée d'Ohio
     * et choisies album par album (`data-apparition`). Chaque effet ne décrit
     * que son état de départ : l'arrivée s'en déduit, tout revient à zéro et à
     * pleine opacité, si bien qu'aucun effet ne peut finir de travers.
     */
    var APPARITIONS = {
        'fondu-haut': { opacity: 0, y: 60 },
        'fondu-gauche': { opacity: 0, x: -60 },
        'fondu-droite': { opacity: 0, x: 60 },
        'glissement': { clipPath: 'inset(100% 0% 0% 0%)', y: 40 },
        'bascule': { opacity: 0, rotationX: -75, transformPerspective: 1400, transformOrigin: '50% 100%' },
        'zoom': { opacity: 0, scale: 0.8 },
    };

    var ARRIVEES = { opacity: 1, x: 0, y: 0, rotationX: 0, scale: 1, clipPath: 'inset(0% 0% 0% 0%)' };

    function animerGrille(grille) {
        // Seuls les éléments de premier niveau sont animés. Une case de galerie
        // client marque à la fois la case et la vignette qu'elle contient : les
        // deux s'animaient l'une sur l'autre, et le bouton « Retenir », posé
        // dans la case, apparaissait avant la photo.
        var items = grille.querySelectorAll('[data-anim-item]:not([data-anim-item] [data-anim-item])');
        var effet = grille.dataset.apparition || 'fondu-haut';

        if (grille.classList.contains('survol--relief')) {
            incliner(grille);
        }

        if (items.length === 0 || effet === 'aucune') {
            return;
        }

        var depart = APPARITIONS[effet] || APPARITIONS['fondu-haut'];
        var arrivee = {
            duration: 1,
            ease: 'power3.out',
            stagger: { amount: Math.min(0.6, items.length * 0.06) },
            scrollTrigger: { trigger: grille, start: 'top 88%', once: true },
            // Plus rien d'inline une fois arrivé : l'inclinaison et le zoom au
            // survol n'ont pas à composer avec une transformation résiduelle.
            clearProps: 'transform,clipPath',
        };

        Object.keys(depart).forEach(function (propriete) {
            if (Object.prototype.hasOwnProperty.call(ARRIVEES, propriete)) {
                arrivee[propriete] = ARRIVEES[propriete];
            }
        });

        window.gsap.fromTo(items, depart, arrivee);
    }

    /**
     * Inclinaison en relief, l'effet « tilt » d'Ohio : le cadre de la photo
     * penche vers le pointeur et un reflet le suit.
     *
     * Réservée à une vraie souris : au doigt, il n'y a pas de sortie de survol
     * et la photo resterait penchée. Le cadre est mesuré à l'entrée du
     * pointeur, encore droit : mesuré penché, il fausserait la position.
     */
    function incliner(grille) {
        if (!window.matchMedia('(hover: hover) and (pointer: fine)').matches) {
            return;
        }

        chaque(grille.querySelectorAll('.cadre:not([data-relief])'), function (cadre) {
            var cible = cadre.closest('[data-lightbox]') || cadre;
            var reflet = document.createElement('span');
            var tournerX = window.gsap.quickTo(cadre, 'rotationX', { duration: 0.5, ease: 'power3' });
            var tournerY = window.gsap.quickTo(cadre, 'rotationY', { duration: 0.5, ease: 'power3' });
            var boite = null;

            reflet.className = 'relief-reflet';
            reflet.setAttribute('aria-hidden', 'true');
            cadre.appendChild(reflet);
            cadre.setAttribute('data-relief', '');
            window.gsap.set(cadre, { transformPerspective: 900 });

            cible.addEventListener('pointerenter', function () {
                // Le visiteur a pu demander moins de mouvement depuis le
                // chargement de la page.
                if (window.matchMedia(REQUETE_REDUIT).matches) {
                    return;
                }

                boite = cadre.getBoundingClientRect();
                cadre.classList.add('est-incline');
            });

            cible.addEventListener('pointermove', function (event) {
                if (!boite) {
                    return;
                }

                var x = Math.min(1, Math.max(0, (event.clientX - boite.left) / boite.width));
                var y = Math.min(1, Math.max(0, (event.clientY - boite.top) / boite.height));

                tournerY((x - 0.5) * 10);
                tournerX((0.5 - y) * 10);
                cadre.style.setProperty('--reflet-x', (x * 100).toFixed(1) + '%');
                cadre.style.setProperty('--reflet-y', (y * 100).toFixed(1) + '%');
            });

            cible.addEventListener('pointerleave', function () {
                boite = null;
                tournerX(0);
                tournerY(0);
                cadre.classList.remove('est-incline');
            });
        });
    }

    function animerApparition(element) {
        window.gsap.fromTo(element,
            { opacity: 0, y: 32 },
            {
                opacity: 1,
                y: 0,
                duration: 0.9,
                ease: 'power3.out',
                scrollTrigger: { trigger: element, start: 'top 90%', once: true },
            });
    }

    function animerMots(element) {
        var mots = decouperMots(element);

        window.gsap.fromTo(mots,
            { yPercent: 110 },
            {
                yPercent: 0,
                duration: 0.9,
                ease: 'power4.out',
                stagger: 0.025,
                scrollTrigger: { trigger: element, start: 'top 85%', once: true },
            });
    }

    function animerImage(element) {
        window.gsap.fromTo(element,
            { clipPath: 'inset(12% 8% 12% 8% round 1.5rem)', opacity: 0.4 },
            {
                clipPath: 'inset(0% 0% 0% 0% round 0.875rem)',
                opacity: 1,
                duration: 1.3,
                ease: 'power3.inOut',
                scrollTrigger: { trigger: element, start: 'top 85%', once: true },
            });
    }

    function animerParallaxe(element) {
        var image = element.querySelector('img');

        if (!image || !window.ScrollTrigger) {
            return;
        }

        window.gsap.fromTo(image,
            { yPercent: -8, scale: 1.16 },
            {
                yPercent: 8,
                scale: 1.16,
                ease: 'none',
                scrollTrigger: { trigger: element, start: 'top bottom', end: 'bottom top', scrub: true },
            });
    }

    /**
     * Ouverture de l'accueil : l'image se pose en se resserrant, le titre
     * monte ligne à ligne.
     *
     * Avec un diaporama, chaque photo entre en fondu puis grossit lentement
     * (effet Ken Burns) jusqu'à la suivante. Tout est décrit d'avance dans une
     * chronologie qui boucle : créée dans `matchMedia`, elle s'arrête d'elle-même
     * si le visiteur demande moins d'animations.
     */
    function animerHeros(element) {
        var diaporama = element.querySelector('[data-heros-diaporama]');
        var image = element.querySelector('[data-heros-image] img');
        var lignes = element.querySelectorAll('[data-heros-ligne]');
        var suite = element.querySelectorAll('[data-heros-suite]');
        var chronologie = window.gsap.timeline({ defaults: { ease: 'power4.out' } });

        if (diaporama) {
            animerDiaporama(diaporama);
        } else if (image) {
            chronologie.fromTo(image, { scale: 1.18 }, { scale: 1, duration: 2.2, ease: 'power3.out' }, 0);
        }

        var cadre = diaporama || image;

        if (cadre && window.ScrollTrigger) {
            window.gsap.to(cadre, {
                yPercent: 12,
                ease: 'none',
                scrollTrigger: { trigger: element, start: 'top top', end: 'bottom top', scrub: true },
            });
        }

        chronologie.fromTo(lignes, { yPercent: 110 }, { yPercent: 0, duration: 1.3, stagger: 0.12 }, 0.25);
        chronologie.fromTo(suite, { opacity: 0, y: 24 }, { opacity: 1, y: 0, duration: 1, stagger: 0.1 }, 0.8);
    }

    function animerDiaporama(diaporama) {
        var diapos = diaporama.querySelectorAll('[data-heros-diapo]');
        var intervalle = parseFloat(diaporama.dataset.intervalle) || 6;
        var fondu = (parseFloat(diaporama.dataset.transition) || 1500) / 1000;
        var echelle = parseFloat(diaporama.dataset.echelle) || 1.2;
        var boucle = window.gsap.timeline({ repeat: -1 });
        var n = diapos.length;

        chaque(diapos, function (diapo, rang) {
            var debut = rang * intervalle;
            var precedente = diapos[(rang + n - 1) % n];

            // La photo qui arrive passe au-dessus de celle qui part, qu'on
            // n'efface qu'une fois le fondu fini : jamais de fond noir entre deux.
            boucle.set(precedente, { zIndex: 1 }, debut);
            boucle.set(diapo, { zIndex: 2 }, debut);
            boucle.fromTo(diapo, { opacity: 0 }, { opacity: 1, duration: fondu, ease: 'power1.inOut', immediateRender: false }, debut);
            // Le zoom dure jusqu'à la fin du fondu suivant : il ne s'arrête pas
            // pendant que la photo s'efface.
            boucle.fromTo(diapo.querySelector('img'), { scale: 1 }, {
                scale: echelle,
                duration: intervalle + fondu,
                ease: 'none',
                immediateRender: false,
            }, debut);

            if (n > 1) {
                boucle.set(precedente, { opacity: 0 }, debut + fondu);
            }
        });
    }

    function animerNom(element) {
        var texte = element.querySelector('span');

        if (!texte) {
            return;
        }

        window.gsap.fromTo(texte,
            { yPercent: 60, opacity: 0 },
            {
                yPercent: 0,
                opacity: 1,
                duration: 1.4,
                ease: 'power4.out',
                scrollTrigger: { trigger: element, start: 'top 95%', once: true },
            });
    }

    // ------------------------------------------------------------ lightbox

    var etatLightbox = null;

    function initLightbox(racine) {
        racine = racine || document;

        var items = racine.querySelectorAll('[data-lightbox]:not([data-lightbox-pret])');

        chaque(items, function (item) {
            item.setAttribute('data-lightbox-pret', '');
            item.addEventListener('click', function (event) {
                event.preventDefault();
                ouvrirLightbox(item);
            });
        });

        if (!document.body.dataset.lightboxClavier) {
            document.body.dataset.lightboxClavier = '1';
            document.addEventListener('keydown', auClavierLightbox);
        }
    }

    function elementsGalerie(item) {
        var galerie = item.closest('[data-galerie]') || document;

        return Array.prototype.slice.call(galerie.querySelectorAll('[data-lightbox]'));
    }

    function ouvrirLightbox(item) {
        if (etatLightbox) {
            return;
        }

        var image = item.querySelector('img');

        if (!image) {
            return;
        }

        var elements = elementsGalerie(item);
        var conteneur = construireLightbox(item, elements.indexOf(item) + 1, elements.length);
        var origine = image.parentElement;
        var marqueur = document.createComment('lightbox-origine');

        origine.insertBefore(marqueur, image);

        var avant = (gsapDispo && window.Flip) ? window.Flip.getState(image) : null;
        var classes = image.className;

        image.className = 'max-h-[82vh] max-w-[90vw] w-auto h-auto rounded-lg object-contain';
        conteneur.querySelector('[data-lightbox-scene]').appendChild(image);
        document.body.appendChild(conteneur);
        document.body.style.overflow = 'hidden';

        etatLightbox = {
            conteneur: conteneur,
            image: image,
            classes: classes,
            marqueur: marqueur,
            item: item,
            elements: elements,
        };

        // L'image plein écran doit rester nette : on force la variante la plus
        // grande, préparée par le serveur.
        if (image.dataset.lightboxSrc && image.src !== image.dataset.lightboxSrc) {
            image.src = image.dataset.lightboxSrc;
            image.removeAttribute('srcset');
            image.removeAttribute('sizes');
        }

        if (avant) {
            window.Flip.from(avant, {
                duration: reduit ? 0 : 0.6,
                ease: 'power3.inOut',
                absolute: true,
                scale: false,
            });
        }

        conteneur.querySelector('[data-lightbox-fermer]').focus();
    }

    function fermerLightbox() {
        if (!etatLightbox) {
            return;
        }

        var etat = etatLightbox;
        var avant = (gsapDispo && window.Flip) ? window.Flip.getState(etat.image) : null;

        etat.image.className = etat.classes;
        etat.marqueur.parentElement.insertBefore(etat.image, etat.marqueur);
        etat.marqueur.remove();

        if (avant) {
            window.Flip.from(avant, {
                duration: reduit ? 0 : 0.5,
                ease: 'power3.inOut',
                absolute: true,
                scale: false,
                onComplete: function () {
                    etat.conteneur.remove();
                },
            });
        } else {
            etat.conteneur.remove();
        }

        document.body.style.overflow = '';
        etatLightbox = null;

        // Le focus revient sur la vignette d'où l'on vient, pas en haut de page.
        etat.item.focus({ preventScroll: true });
    }

    function naviguerLightbox(pas) {
        if (!etatLightbox) {
            return;
        }

        var elements = etatLightbox.elements;
        var index = elements.indexOf(etatLightbox.item);

        if (index === -1) {
            return;
        }

        var suivant = elements[(index + pas + elements.length) % elements.length];

        fermerLightbox();
        ouvrirLightbox(suivant);
    }

    function auClavierLightbox(event) {
        if (!etatLightbox) {
            return;
        }

        if (event.key === 'Escape') {
            event.preventDefault();
            fermerLightbox();
        } else if (event.key === 'ArrowRight') {
            event.preventDefault();
            naviguerLightbox(1);
        } else if (event.key === 'ArrowLeft') {
            event.preventDefault();
            naviguerLightbox(-1);
        } else if (event.key === 'Tab') {
            // Le focus reste enfermé dans la lightbox tant qu'elle est ouverte.
            piegerFocus(event);
        }
    }

    function piegerFocus(event) {
        var focusables = etatLightbox.conteneur.querySelectorAll('button, a[href]');

        if (focusables.length === 0) {
            return;
        }

        var premier = focusables[0];
        var dernier = focusables[focusables.length - 1];

        if (event.shiftKey && document.activeElement === premier) {
            event.preventDefault();
            dernier.focus();
        } else if (!event.shiftKey && document.activeElement === dernier) {
            event.preventDefault();
            premier.focus();
        }
    }

    function construireLightbox(item, rang, total) {
        var legende = item.dataset.lightboxLegende || '';
        var fiche = item.dataset.lightboxFiche || '';
        var conteneur = document.createElement('div');
        var bouton = 'flex h-12 w-12 items-center justify-center rounded-full border border-white/20 text-white transition-colors hover:border-white hover:bg-white hover:text-[#111013]';

        // Fond sombre quel que soit le mode : une photo se regarde sur du noir.
        conteneur.className = 'fixed inset-0 z-[70] flex items-center justify-center text-white';
        conteneur.setAttribute('role', 'dialog');
        conteneur.setAttribute('aria-modal', 'true');
        conteneur.setAttribute('aria-label', legende || 'Photo en plein écran');
        conteneur.innerHTML = ''
            + '<div data-lightbox-fond class="absolute inset-0 bg-[#0b0b0c]/95 backdrop-blur-sm"></div>'
            + '<div data-lightbox-scene class="relative flex max-h-[82vh] max-w-[90vw] items-center justify-center"></div>'
            + '<div class="absolute inset-x-0 top-0 flex items-center justify-between px-6 py-5 text-sm">'
            + '<span class="tabular-nums text-white/60">' + rang + ' / ' + total + '</span>'
            + '<button type="button" data-lightbox-fermer class="' + bouton + '" aria-label="Fermer">&#10005;</button>'
            + '</div>'
            + '<div class="absolute inset-x-0 bottom-0 flex flex-wrap items-center justify-between gap-4 px-6 py-6 text-sm">'
            + '<p class="max-w-xl text-white/80">' + escaper(legende) + '</p>'
            // Passage de la lightbox à la fiche : celle-ci porte le texte, les
            // métadonnées et l'adresse partageable. Un lien, et non un bouton :
            // il doit s'ouvrir dans un nouvel onglet au clic du milieu.
            + (fiche
                ? '<a class="inline-flex items-center gap-2 font-medium text-white hover:text-[#e85356]" href="'
                    + escaperAttribut(fiche) + '">Voir la fiche <span aria-hidden="true">→</span></a>'
                : '')
            + '</div>'
            + '<button type="button" data-lightbox-precedent class="absolute left-4 top-1/2 -translate-y-1/2 ' + bouton + '" aria-label="Photo précédente">&#8249;</button>'
            + '<button type="button" data-lightbox-suivant class="absolute right-4 top-1/2 -translate-y-1/2 ' + bouton + '" aria-label="Photo suivante">&#8250;</button>';

        conteneur.querySelector('[data-lightbox-fond]').addEventListener('click', fermerLightbox);
        conteneur.querySelector('[data-lightbox-fermer]').addEventListener('click', fermerLightbox);
        conteneur.querySelector('[data-lightbox-precedent]').addEventListener('click', function () {
            naviguerLightbox(-1);
        });
        conteneur.querySelector('[data-lightbox-suivant]').addEventListener('click', function () {
            naviguerLightbox(1);
        });

        return conteneur;
    }

    /**
     * Échappe une valeur destinée à un attribut HTML.
     *
     * `escaper` passe par `textContent`, qui laisse intacts les guillemets : sans
     * distinction, une URL en contenant un sortirait de l'attribut.
     */
    function escaperAttribut(valeur) {
        return String(valeur).replace(/&/g, '&amp;').replace(/"/g, '&quot;').replace(/</g, '&lt;');
    }

    function escaper(texte) {
        var div = document.createElement('div');
        div.textContent = texte;

        return div.innerHTML;
    }

    // -------------------------------------------------------------- partage

    /**
     * Bouton « Copier le lien » de la barre de partage. Le presse-papiers
     * n'est disponible qu'en HTTPS (ou en local) : sans lui, le bouton
     * sélectionne l'adresse pour une copie manuelle.
     */
    function initCopie(racine) {
        chaque((racine || document).querySelectorAll('[data-copier]'), function (bouton) {
            bouton.addEventListener('click', function () {
                var valeur = bouton.getAttribute('data-copier');
                var etat = bouton.querySelector('[data-copier-etat]') || bouton;
                var initial = etat.textContent;

                function confirmer(texte) {
                    etat.textContent = texte;
                    window.setTimeout(function () {
                        etat.textContent = initial;
                    }, 2000);
                }

                if (navigator.clipboard && window.isSecureContext) {
                    navigator.clipboard.writeText(valeur).then(function () {
                        confirmer('Lien copié');
                    }, function () {
                        window.prompt('Copiez le lien :', valeur);
                    });
                } else {
                    window.prompt('Copiez le lien :', valeur);
                }
            });
        });
    }

    // --------------------------------------------------------------- carte

    function initCarte() {
        var conteneur = document.getElementById('carte');

        // Leaflet n'est chargé que sur la page carte : ailleurs, `L` est absent
        // et il n'y a rien à faire.
        if (!conteneur || typeof window.L === 'undefined') {
            return;
        }

        var points = [];

        try {
            points = JSON.parse(conteneur.dataset.carte || '[]');
        } catch (e) {
            return;
        }

        if (points.length === 0) {
            return;
        }

        var carte = window.L.map(conteneur, { scrollWheelZoom: false });

        window.L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '&copy; OpenStreetMap',
            maxZoom: 18,
        }).addTo(carte);

        var marqueurs = points.map(function (point) {
            return window.L.marker([point.lat, point.lng])
                .addTo(carte)
                .bindPopup('<a href="' + escaperAttribut(point.url) + '"><img src="' + escaperAttribut(point.vignette)
                    + '" alt="" width="160" style="border-radius:8px"><br>' + escaper(point.titre) + '</a>');
        });

        // Cadrage sur l'ensemble des points, avec une marge pour que les
        // marqueurs des bords ne soient pas collés au cadre.
        carte.fitBounds(window.L.featureGroup(marqueurs).getBounds(), { padding: [40, 40] });
    }

    // -------------------------------------------------------------- vidéo

    var fenetreVideo = null;

    /**
     * Lecteur vidéo en fenêtre, ouvert par un lien `[data-video-popup]` : le
     * bouton vidéo d'Ohio.
     *
     * Le lecteur (iframe, ou `<video>` pour une vidéo hébergée ici) n'est créé
     * qu'à l'ouverture et détruit à la fermeture : rien n'est demandé à YouTube
     * ou Vimeo avant le clic, et la vidéo s'arrête vraiment quand la fenêtre
     * se ferme. `<dialog>` apporte la modalité, le
     * piège du focus, la touche Échap et le retour du focus sur le lien.
     * Le lien garde son adresse : sans JavaScript, ou avec un clic du milieu,
     * il mène à la page de la vidéo.
     */
    function initVideos(racine) {
        racine = racine || document;

        if (typeof window.HTMLDialogElement === 'undefined') {
            return;
        }

        chaque(racine.querySelectorAll('[data-video-popup]:not([data-video-pret])'), function (lien) {
            lien.setAttribute('data-video-pret', '');
            lien.addEventListener('click', function (event) {
                // Ctrl, Maj ou clic du milieu : le visiteur veut la page.
                if (event.ctrlKey || event.metaKey || event.shiftKey || event.button !== 0) {
                    return;
                }

                event.preventDefault();
                ouvrirVideo(lien.dataset.videoSrc, lien.dataset.videoTitre || '');
            });
        });
    }

    function construireFenetreVideo() {
        var fenetre = document.createElement('dialog');
        var fermer = document.createElement('button');

        fenetre.className = 'fenetre-video';
        fenetre.innerHTML = '<div class="fenetre-video-cadre" data-video-cadre></div>';

        fermer.type = 'button';
        fermer.className = 'fenetre-video-fermer';
        fermer.setAttribute('aria-label', 'Fermer le lecteur');
        fermer.innerHTML = '<span aria-hidden="true">✕</span>';
        fermer.addEventListener('click', function () {
            fenetre.close();
        });
        fenetre.appendChild(fermer);

        // Un clic sur le fond, hors du lecteur, ferme aussi.
        fenetre.addEventListener('click', function (event) {
            if (event.target === fenetre) {
                fenetre.close();
            }
        });

        fenetre.addEventListener('close', function () {
            fenetre.querySelector('[data-video-cadre]').innerHTML = '';
        });

        document.body.appendChild(fenetre);

        return fenetre;
    }

    function ouvrirVideo(source, titre) {
        // Seules ces origines sont lues : les lecteurs de YouTube et de Vimeo,
        // celui de Yumpu pour feuilleter un livre, et les vidéos hébergées par
        // le site, dans son dossier de médias.
        var plateforme = /^https:\/\/(www\.youtube-nocookie\.com\/|player\.vimeo\.com\/|www\.yumpu\.com\/[a-z]{2}\/embed\/)/
            .test(source || '');
        var fichier = /^(\/[\w.-]+)*\/media\/videos\/[\w.-]+\.(mp4|webm)$/.test(source || '');

        if (!plateforme && !fichier) {
            return;
        }

        fenetreVideo = fenetreVideo || construireFenetreVideo();

        var lecteur;

        if (fichier) {
            lecteur = document.createElement('video');
            lecteur.controls = true;
            lecteur.autoplay = true;
            lecteur.playsInline = true;
        } else {
            lecteur = document.createElement('iframe');
            lecteur.allow = 'autoplay; fullscreen; picture-in-picture; encrypted-media';
            lecteur.setAttribute('allowfullscreen', '');
            lecteur.referrerPolicy = 'strict-origin-when-cross-origin';
        }

        lecteur.src = source;
        lecteur.title = titre;

        fenetreVideo.setAttribute('aria-label', titre);
        fenetreVideo.querySelector('[data-video-cadre]').appendChild(lecteur);
        fenetreVideo.showModal();

        // Lancée dans la foulée du clic, la lecture d'un fichier n'est pas
        // bloquée par le navigateur. S'il la refuse quand même, les commandes
        // du lecteur restent là : rien à signaler au visiteur.
        if (fichier && typeof lecteur.play === 'function') {
            var lecture = lecteur.play();

            if (lecture && typeof lecture.catch === 'function') {
                lecture.catch(function () {});
            }
        }
    }

    // ----------------------------------------------------------- carrousel

    /**
     * Flèches d'un carrousel de séries. La piste défile sans elles, au doigt, au
     * clavier ou à la molette : elles ne paraissent que si le script est là et
     * qu'il y a de quoi défiler.
     */
    function initCarrousels(racine) {
        chaque((racine || document).querySelectorAll('[data-carrousel]:not([data-carrousel-pret])'), function (bloc) {
            var piste = bloc.querySelector('[data-carrousel-piste]');
            var fleches = bloc.querySelector('[data-carrousel-fleches]');
            var boutons = bloc.querySelectorAll('[data-carrousel-pas]');

            bloc.setAttribute('data-carrousel-pret', '');

            function mettreAJour() {
                var reste = piste.scrollWidth - piste.clientWidth;

                fleches.hidden = reste <= 1;
                boutons[0].disabled = piste.scrollLeft <= 1;
                boutons[1].disabled = piste.scrollLeft >= reste - 1;
            }

            chaque(boutons, function (bouton) {
                bouton.addEventListener('click', function () {
                    var carte = piste.firstElementChild;
                    var ecart = parseFloat(window.getComputedStyle(piste).columnGap) || 0;

                    piste.scrollBy({
                        left: Number(bouton.dataset.carrouselPas) * (carte.offsetWidth + ecart),
                        behavior: reduit ? 'auto' : 'smooth',
                    });
                });
            });

            piste.addEventListener('scroll', mettreAJour, { passive: true });
            window.addEventListener('resize', mettreAJour);
            mettreAJour();
        });
    }

    // ------------------------------------------------- liste, photo au survol

    /**
     * L'aperçu d'une liste « photo au survol » suit la souris. Il est posé par
     * des variables CSS sur la liste : le CSS décide seul de l'afficher, et
     * rien ne bouge sur un écran tactile, où il n'y a pas de survol.
     */
    function initListeSurvol(racine) {
        chaque((racine || document).querySelectorAll('[data-liste-survol]:not([data-liste-survol-pret])'), function (liste) {
            var enAttente = false;
            var x = 0;
            var y = 0;

            liste.setAttribute('data-liste-survol-pret', '');

            function poser() {
                // L'aperçu (20rem de large, en 4:5) reste dans la fenêtre.
                var largeur = 320;
                var hauteur = 400;

                liste.style.setProperty('--apercu-x', Math.min(x + 32, window.innerWidth - largeur - 16) + 'px');
                liste.style.setProperty('--apercu-y', Math.max(16, Math.min(y - hauteur / 2, window.innerHeight - hauteur - 16)) + 'px');
                enAttente = false;
            }

            liste.addEventListener('mousemove', function (event) {
                x = event.clientX;
                y = event.clientY;

                if (!enAttente) {
                    enAttente = true;
                    window.requestAnimationFrame(poser);
                }
            });
        });
    }

    // ---------------------------------------------------- bandeau d'annonce

    /**
     * Le bandeau fermé reste fermé tant que son texte ne change pas : sa clé,
     * calculée côté serveur, est notée dans le navigateur.
     */
    function initBandeau() {
        var bandeau = document.querySelector('[data-bandeau]');
        var memoire = 'chancel-bandeau-ferme';

        if (!bandeau) {
            return;
        }

        try {
            if (window.localStorage.getItem(memoire) === bandeau.dataset.bandeau) {
                bandeau.remove();

                return;
            }
        } catch (e) {
            // Stockage refusé (navigation privée stricte) : le bandeau reste.
        }

        bandeau.querySelector('[data-bandeau-fermer]').addEventListener('click', function () {
            try {
                window.localStorage.setItem(memoire, bandeau.dataset.bandeau);
            } catch (e) {
                // Rien à retenir : il reviendra à la page suivante.
            }

            bandeau.remove();
        });
    }

    // ----------------------------------------------------------- démarrage

    function demarrer() {
        initTheme();
        initBandeau();
        initEntete();
        initMenu();
        initCurseur();
        initCarte();
        initAnimations();
        initLightbox();
        initVideos();
        initCarrousels();
        initListeSurvol();
        initCopie();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', demarrer);
    } else {
        demarrer();
    }

    // Après un échange htmx, seul le fragment remplacé est ré-animé : rejouer
    // l'ensemble ferait clignoter la page déjà en place.
    document.addEventListener('htmx:afterSwap', function (event) {
        initAnimations(event.detail.target);
        initLightbox(event.detail.target);
        initCarrousels(event.detail.target);
        initListeSurvol(event.detail.target);
    });

    // La grille suivante d'un défilement infini arrive en `outerHTML` : la
    // cible a disparu, c'est le nouveau contenu qu'il faut traiter.
    document.addEventListener('htmx:afterSettle', function (event) {
        var parent = event.detail.elt && event.detail.elt.parentElement ? event.detail.elt.parentElement : document;

        initAnimations(parent);
        initLightbox(parent);
        initCarrousels(parent);
        initListeSurvol(parent);

        if (window.ScrollTrigger) {
            window.ScrollTrigger.refresh();
        }
    });
})();
