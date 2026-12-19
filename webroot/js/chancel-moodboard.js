/**
 * Thèmes d'animation des moodboards.
 *
 * Les huit thèmes tiennent dans un seul fichier. Sans bundler il n'y a plus de
 * découpage automatique, et charger huit fichiers séparés pour n'en exécuter
 * qu'un coûterait plus en requêtes que ce que l'ensemble pèse (quelques Ko).
 * Les quatre derniers reprennent des présentations de portfolio du thème Ohio.
 * Le thème effectivement appliqué vient de `data-theme`, posé par le serveur
 * d'après la colonne `moodboards.theme`.
 *
 * Le fichier s'initialise seul plutôt que d'être appelé par `chancel.js` : les
 * deux scripts sont en `defer` et rien ne garantit lequel s'exécute en premier.
 */
(function () {
    'use strict';

    var THEMES = {
        'mosaique-flip': mosaiqueFlip,
        'mur-parallaxe': murParallaxe,
        'carrousel-pinne': carrouselPinne,
        'grille-cinetique': grilleCinetique,
        'diaporama-plein-ecran': diaporamaPleinEcran,
        'ecran-partage': ecranPartage,
        'cartes-relief': cartesRelief,
        'bandeaux-defilants': bandeauxDefilants,
    };

    /**
     * Mosaïque : les vignettes partent groupées au centre puis rejoignent leur
     * place dans la grille.
     *
     * C'est la technique FLIP (First, Last, Invert, Play) appliquée à la main :
     * la position d'arrivée est celle que donne le CSS, on mesure l'écart avec
     * le point de départ et on anime cet écart jusqu'à zéro. L'animation finit
     * donc toujours sur la grille du CSS, à pleine opacité.
     *
     * Pas de `Flip.from()` ici. Il anime de l'état mémorisé vers l'état courant,
     * et l'état courant était celui de départ : vignettes réduites, à opacité
     * nulle. Les photos apparaissaient puis s'effaçaient.
     *
     * Les vignettes sont révélées par lots, au fil du défilement, et chaque lot
     * se déploie depuis son propre centre. La mesure se fait quand le lot entre
     * à l'écran : la mise en page est alors définitive, alors qu'au chargement
     * du script Tailwind n'a pas forcément fini de compiler.
     */
    function mosaiqueFlip(scene, items, contexte) {
        var gsap = window.gsap;

        // Enregistrée dans le contexte de `matchMedia` : les animations créées
        // plus tard, dans le rappel, seront annulées avec le reste si le
        // visiteur passe en mouvement réduit.
        var deployer = contexte.add('deployer', function (lot) {
            var boites = lot.map(function (item) {
                return item.getBoundingClientRect();
            });
            var gauche = Infinity;
            var haut = Infinity;
            var droite = -Infinity;
            var bas = -Infinity;

            boites.forEach(function (boite) {
                gauche = Math.min(gauche, boite.left);
                haut = Math.min(haut, boite.top);
                droite = Math.max(droite, boite.right);
                bas = Math.max(bas, boite.bottom);
            });

            var centreX = (gauche + droite) / 2;
            var centreY = (haut + bas) / 2;

            gsap.fromTo(lot,
                {
                    opacity: 0,
                    scale: 0.6,
                    x: function (i) {
                        return centreX - (boites[i].left + boites[i].width / 2);
                    },
                    y: function (i) {
                        return centreY - (boites[i].top + boites[i].height / 2);
                    },
                    rotation: function (i) {
                        return (i % 3 - 1) * 4;
                    },
                },
                {
                    opacity: 1,
                    scale: 1,
                    x: 0,
                    y: 0,
                    rotation: 0,
                    duration: 1.1,
                    ease: 'power3.out',
                    stagger: { amount: Math.min(0.5, lot.length * 0.06), from: 'center' },
                });
        });

        var lots = window.ScrollTrigger.batch(items, {
            start: 'top 92%',
            once: true,
            onEnter: deployer,
        });

        // Survol : la vignette passe au premier plan sans bousculer ses voisines.
        // `overwrite` reprend la main sur l'échelle si le survol arrive pendant
        // le déploiement, au lieu de laisser deux animations se la disputer.
        var survols = [];

        Array.prototype.forEach.call(items, function (item) {
            var entrer = function () {
                gsap.to(item, { scale: 1.04, zIndex: 10, duration: 0.4, ease: 'power2.out', overwrite: 'auto' });
            };
            var sortir = function () {
                gsap.to(item, { scale: 1, zIndex: 1, duration: 0.4, ease: 'power2.out', overwrite: 'auto' });
            };

            item.addEventListener('mouseenter', entrer);
            item.addEventListener('mouseleave', sortir);

            survols.push(function () {
                item.removeEventListener('mouseenter', entrer);
                item.removeEventListener('mouseleave', sortir);
            });
        });

        return function () {
            lots.forEach(function (declencheur) {
                declencheur.kill();
            });
            survols.forEach(function (retirer) {
                retirer();
            });
        };
    }

    /**
     * Mur en parallaxe : les colonnes défilent à des vitesses différentes.
     *
     * L'effet est piloté par le scroll plutôt que par une durée, pour que le
     * visiteur garde le contrôle du rythme — une animation autonome sur un mur
     * de photos donne vite le tournis.
     */
    function murParallaxe(scene, items) {
        var gsap = window.gsap;
        var colonnes = scene.querySelectorAll('[data-moodboard-colonne]');
        var declencheurs = [];

        gsap.set(items, { opacity: 1 });

        Array.prototype.forEach.call(colonnes, function (colonne, index) {
            // Les colonnes paires montent, les impaires descendent : le décalage
            // crée la profondeur sans que rien ne sorte du cadre.
            var amplitude = index % 2 === 0 ? -80 : 60;

            declencheurs.push(gsap.to(colonne, {
                y: amplitude,
                ease: 'none',
                scrollTrigger: {
                    trigger: scene,
                    start: 'top bottom',
                    end: 'bottom top',
                    scrub: 0.6,
                },
            }).scrollTrigger);
        });

        var apparition = gsap.fromTo(items,
            { opacity: 0, y: 40 },
            {
                opacity: 1,
                y: 0,
                duration: 0.9,
                ease: 'power3.out',
                stagger: { amount: 0.8, from: 'start' },
                scrollTrigger: { trigger: scene, start: 'top 85%', once: true },
            });

        return function () {
            declencheurs.forEach(function (declencheur) {
                if (declencheur) {
                    declencheur.kill();
                }
            });

            if (apparition.scrollTrigger) {
                apparition.scrollTrigger.kill();
            }

            apparition.kill();
        };
    }

    /**
     * Carrousel horizontal épinglé : la section reste fixe pendant que les
     * photos défilent latéralement, au rythme du scroll vertical.
     *
     * Volontairement désactivé sous 768 px : sur un écran étroit, immobiliser la
     * page pour imposer un défilement horizontal est plus déroutant qu'élégant,
     * et cela casse le geste de scroll attendu sur mobile.
     */
    function carrouselPinne(scene, items) {
        var gsap = window.gsap;
        var piste = scene.querySelector('[data-moodboard-piste]');

        gsap.set(items, { opacity: 1 });

        if (!piste || window.innerWidth < 768) {
            // Repli : simple révélation en cascade, la piste défile nativement.
            var simple = gsap.fromTo(items,
                { opacity: 0, x: 40 },
                {
                    opacity: 1,
                    x: 0,
                    duration: 0.7,
                    ease: 'power2.out',
                    stagger: 0.08,
                    scrollTrigger: { trigger: scene, start: 'top 85%', once: true },
                });

            return function () {
                if (simple.scrollTrigger) {
                    simple.scrollTrigger.kill();
                }

                simple.kill();
            };
        }

        // Le gabarit laisse la piste défilable : c'est ce qui garde les photos
        // de droite accessibles quand le mouvement est réduit ou que GSAP manque.
        // Ici c'est la translation qui fait défiler ; un défilement natif
        // rognerait la piste à la largeur de l'écran pendant qu'elle glisse.
        piste.style.overflowX = 'visible';

        function distance() {
            // Mesuré sur la dernière vignette plutôt que par `scrollWidth`, qui
            // ignore la marge droite d'une piste sans défilement natif : la
            // dernière photo finissait collée au bord de l'écran. Les deux
            // boîtes portent la même translation, leur écart n'en dépend pas.
            var dernier = items[items.length - 1];
            var fin = dernier.getBoundingClientRect().right - piste.getBoundingClientRect().left
                + parseFloat(window.getComputedStyle(piste).paddingRight || '0');

            // Une sélection qui tient dans la largeur n'a rien à faire défiler :
            // une distance négative épinglerait la section à rebours.
            return Math.max(0, fin - scene.offsetWidth);
        }

        var animation = gsap.to(piste, {
            x: function () {
                return -distance();
            },
            ease: 'none',
            scrollTrigger: {
                trigger: scene,
                start: 'top top',
                // La hauteur de scroll épinglée correspond à la largeur à
                // parcourir : le défilement horizontal avance donc au même
                // rythme que le vertical.
                end: function () {
                    return '+=' + distance();
                },
                pin: true,
                scrub: 0.8,
                anticipatePin: 1,
                invalidateOnRefresh: true,
            },
        });

        return function () {
            if (animation.scrollTrigger) {
                animation.scrollTrigger.kill();
            }

            animation.kill();
            piste.style.overflowX = '';
        };
    }

    /**
     * Grille cinétique : les vignettes se révèlent par un masque qui s'ouvre et
     * réagissent légèrement à la position de la souris.
     *
     * La réaction au pointeur passe par `quickTo`, qui réutilise la même
     * animation au lieu d'en créer une à chaque `mousemove` — sans quoi le
     * ramasse-miettes travaillerait en continu pendant tout le survol.
     */
    function grilleCinetique(scene, items) {
        var gsap = window.gsap;

        var revelation = gsap.fromTo(items,
            { opacity: 0, clipPath: 'inset(0 0 100% 0)', y: 30 },
            {
                opacity: 1,
                clipPath: 'inset(0 0 0% 0)',
                y: 0,
                duration: 1,
                ease: 'power3.out',
                stagger: { amount: 0.7, grid: 'auto', from: 'start' },
                scrollTrigger: { trigger: scene, start: 'top 82%', once: true },
            });

        var deplacements = new Map();

        Array.prototype.forEach.call(items, function (item) {
            deplacements.set(item, {
                x: gsap.quickTo(item, 'x', { duration: 0.6, ease: 'power3' }),
                y: gsap.quickTo(item, 'y', { duration: 0.6, ease: 'power3' }),
            });
        });

        function surMouvement(event) {
            var rect = scene.getBoundingClientRect();
            var ratioX = (event.clientX - rect.left) / rect.width - 0.5;
            var ratioY = (event.clientY - rect.top) / rect.height - 0.5;

            Array.prototype.forEach.call(items, function (item, index) {
                // Amplitude alternée : les vignettes ne bougent pas toutes à
                // l'identique, ce qui donne l'impression de plans superposés.
                var force = (index % 3 + 1) * 6;
                var cible = deplacements.get(item);

                cible.x(-ratioX * force);
                cible.y(-ratioY * force);
            });
        }

        function surSortie() {
            Array.prototype.forEach.call(items, function (item) {
                var cible = deplacements.get(item);

                cible.x(0);
                cible.y(0);
            });
        }

        scene.addEventListener('mousemove', surMouvement);
        scene.addEventListener('mouseleave', surSortie);

        return function () {
            scene.removeEventListener('mousemove', surMouvement);
            scene.removeEventListener('mouseleave', surSortie);

            if (revelation.scrollTrigger) {
                revelation.scrollTrigger.kill();
            }

            revelation.kill();
        };
    }

    /**
     * Numéro sur deux chiffres, comme les compteurs de diaporama d'Ohio.
     */
    function numeroter(rang) {
        return rang < 10 ? '0' + rang : String(rang);
    }

    /**
     * Diaporama plein écran : chaque photo occupe l'écran, la suivante glisse
     * par-dessus.
     *
     * L'empilement lui-même est du CSS (`position: sticky`). Le thème y ajoute
     * deux effets liés au défilement : la photo qui arrive s'ouvre depuis son
     * centre, celle qu'elle recouvre recule et s'assombrit. Tout est en `scrub` :
     * c'est le visiteur qui donne le rythme, rien ne bouge sans lui.
     */
    function diaporamaPleinEcran(scene, items) {
        var gsap = window.gsap;
        var diapos = Array.prototype.slice.call(scene.querySelectorAll('[data-diapo]'));
        var animations = [];

        gsap.set(items, { opacity: 1 });

        // Les déclencheurs se repèrent sur la scène, pas sur les diapositives :
        // une diapositive collée en haut de l'écran n'est plus à sa place dans
        // la page, et ScrollTrigger la mesurerait au mauvais endroit si la page
        // était rechargée en cours de lecture. Toutes font la hauteur de
        // l'écran, la position de la n-ième s'en déduit.
        function repere(rang, bordEcran) {
            return function () {
                return 'top+=' + (rang * diapos[0].offsetHeight) + ' ' + bordEcran;
            };
        }

        diapos.forEach(function (diapo, index) {
            var item = diapo.querySelector('[data-moodboard-item]');

            if (item) {
                animations.push(gsap.fromTo(item,
                    { clipPath: 'inset(12% 12% 12% 12%)', scale: 1.08 },
                    {
                        clipPath: 'inset(0% 0% 0% 0%)',
                        scale: 1,
                        ease: 'none',
                        scrollTrigger: {
                            trigger: scene,
                            start: repere(index, 'bottom'),
                            end: repere(index, '15%'),
                            scrub: 0.5,
                            invalidateOnRefresh: true,
                        },
                    }));
            }

            if (diapos[index + 1]) {
                animations.push(gsap.timeline({
                    scrollTrigger: {
                        trigger: scene,
                        start: repere(index + 1, 'bottom'),
                        end: repere(index + 1, 'top'),
                        scrub: 0.5,
                        invalidateOnRefresh: true,
                    },
                })
                    .to(diapo.querySelector('[data-diapo-contenu]'), { scale: 0.88, ease: 'none' }, 0)
                    .to(diapo.querySelector('[data-diapo-voile]'), { opacity: 0.6, ease: 'none' }, 0));
            }
        });

        return function () {
            animations.forEach(function (animation) {
                if (animation.scrollTrigger) {
                    animation.scrollTrigger.kill();
                }

                animation.kill();
            });
        };
    }

    /**
     * Révélation d'une photo à la manière d'Ohio : le cadre s'ouvre de bas en
     * haut pendant que l'image, légèrement agrandie, reprend sa taille.
     *
     * L'image a une transition CSS sur `transform` (le zoom au survol) : elle
     * est suspendue le temps de l'animation, sinon chaque image de GSAP
     * relancerait une transition et l'effet traînerait.
     */
    function reveler(item, declencheur) {
        var gsap = window.gsap;
        var cadre = item.querySelector('.cadre');
        var image = cadre ? cadre.querySelector('img') : null;

        if (!cadre) {
            return null;
        }

        var animation = gsap.timeline({
            scrollTrigger: declencheur,
            onComplete: function () {
                gsap.set(cadre, { clearProps: 'clipPath' });

                if (image) {
                    gsap.set(image, { clearProps: 'transform,transition' });
                }
            },
        });

        animation.fromTo(cadre,
            { clipPath: 'inset(100% 0% 0% 0%)' },
            { clipPath: 'inset(0% 0% 0% 0%)', duration: 1.2, ease: 'power4.out' },
            0);

        if (image) {
            gsap.set(image, { transition: 'none' });
            animation.fromTo(image, { scale: 1.3 }, { scale: 1, duration: 1.6, ease: 'power3.out' }, 0);
        }

        return animation;
    }

    /**
     * Écran partagé : les photos défilent à droite, un panneau fixe à gauche
     * affiche le numéro, le titre et la note de celle qui passe au centre.
     *
     * Le panneau n'existe que piloté : la classe `est-pilote` le fait
     * apparaître (sur grand écran) et masque visuellement les légendes, qu'il
     * remplace. Sans le thème, chaque photo garde sa légende dessous.
     */
    function ecranPartage(scene, items) {
        var gsap = window.gsap;
        var numero = scene.querySelector('[data-partage-numero]');
        var titre = scene.querySelector('[data-partage-titre]');
        var note = scene.querySelector('[data-partage-note]');
        var progression = scene.querySelector('[data-partage-progression]');
        var total = items.length;
        var courant = -1;
        var animations = [];

        if (!numero || !titre || !note || !progression) {
            return undefined;
        }

        scene.classList.add('est-pilote');
        gsap.set(items, { opacity: 1 });
        gsap.set(progression, { scaleX: 0 });

        function afficher(index) {
            if (index === courant) {
                return;
            }

            // Le numéro monte quand on avance, descend quand on revient.
            var sens = index > courant ? 1 : -1;
            var item = items[index];

            courant = index;
            numero.textContent = numeroter(index + 1);
            titre.textContent = item.dataset.titre || '';
            note.textContent = item.dataset.note || '';

            gsap.fromTo(numero, { yPercent: 100 * sens }, { yPercent: 0, duration: 0.7, ease: 'power3.out', overwrite: true });
            gsap.fromTo([titre, note],
                { opacity: 0, y: 14 * sens },
                { opacity: 1, y: 0, duration: 0.5, stagger: 0.06, ease: 'power2.out', overwrite: true });
            gsap.to(progression, { scaleX: (index + 1) / total, duration: 0.7, ease: 'power3.out', overwrite: true });
        }

        Array.prototype.forEach.call(items, function (item, index) {
            animations.push(window.ScrollTrigger.create({
                trigger: item,
                start: 'top center',
                end: 'bottom center',
                onToggle: function (self) {
                    if (self.isActive) {
                        afficher(index);
                    }
                },
            }));

            var revelation = reveler(item, { trigger: item, start: 'top 85%', once: true });

            if (revelation) {
                animations.push(revelation);
            }
        });

        afficher(0);

        return function () {
            animations.forEach(function (animation) {
                if (animation.scrollTrigger) {
                    animation.scrollTrigger.kill();
                }

                animation.kill();
            });

            scene.classList.remove('est-pilote');
            gsap.set([numero, titre, note, progression], { clearProps: 'all' });
        };
    }

    /**
     * Cartes en relief : les photos basculent en place à leur arrivée (l'entrée
     * « flip up » d'Ohio), puis s'inclinent sous la souris avec un reflet qui
     * suit le pointeur (son effet « tilt »).
     *
     * L'inclinaison ne s'installe que pour une vraie souris : au doigt, elle
     * n'aurait ni début ni fin et figerait la carte de travers.
     */
    function cartesRelief(scene, items, contexte) {
        var gsap = window.gsap;

        var basculer = contexte.add('basculer', function (lot) {
            gsap.fromTo(lot,
                { opacity: 0, y: 70, rotationX: -65, transformPerspective: 1200, transformOrigin: '50% 100%' },
                {
                    opacity: 1,
                    y: 0,
                    rotationX: 0,
                    duration: 1.2,
                    ease: 'power3.out',
                    stagger: 0.09,
                    // Plus de transformation résiduelle : la carte redevient
                    // un élément ordinaire, sans contexte 3D à entretenir.
                    clearProps: 'transform',
                });
        });

        var lots = window.ScrollTrigger.batch(items, {
            start: 'top 90%',
            once: true,
            onEnter: basculer,
        });

        var retraits = [];

        if (window.matchMedia('(hover: hover) and (pointer: fine)').matches) {
            Array.prototype.forEach.call(items, function (item) {
                var relief = item.querySelector('[data-relief]');

                if (!relief) {
                    return;
                }

                var tournerX = gsap.quickTo(relief, 'rotationX', { duration: 0.5, ease: 'power3' });
                var tournerY = gsap.quickTo(relief, 'rotationY', { duration: 0.5, ease: 'power3' });
                var boite = null;

                gsap.set(relief, { transformPerspective: 900 });

                // Mesurée à l'entrée, carte encore droite : une boîte mesurée
                // en cours d'inclinaison fausserait la position du pointeur.
                var entrer = function () {
                    boite = relief.getBoundingClientRect();
                    relief.classList.add('est-incline');
                };
                var bouger = function (event) {
                    if (!boite) {
                        return;
                    }

                    var x = Math.min(1, Math.max(0, (event.clientX - boite.left) / boite.width));
                    var y = Math.min(1, Math.max(0, (event.clientY - boite.top) / boite.height));

                    tournerY((x - 0.5) * 12);
                    tournerX((0.5 - y) * 12);
                    relief.style.setProperty('--reflet-x', (x * 100).toFixed(1) + '%');
                    relief.style.setProperty('--reflet-y', (y * 100).toFixed(1) + '%');
                };
                var sortir = function () {
                    boite = null;
                    tournerX(0);
                    tournerY(0);
                    relief.classList.remove('est-incline');
                };

                relief.addEventListener('pointerenter', entrer);
                relief.addEventListener('pointermove', bouger);
                relief.addEventListener('pointerleave', sortir);

                retraits.push(function () {
                    relief.removeEventListener('pointerenter', entrer);
                    relief.removeEventListener('pointermove', bouger);
                    relief.removeEventListener('pointerleave', sortir);
                    relief.classList.remove('est-incline');
                    gsap.set(relief, { clearProps: 'transform' });
                });
            });
        }

        return function () {
            lots.forEach(function (declencheur) {
                declencheur.kill();
            });
            retraits.forEach(function (retirer) {
                retirer();
            });
        };
    }

    /**
     * Bandeaux défilants : des rangées de photos qui tournent en boucle, en
     * sens alternés, comme les bandeaux de texte d'Ohio. Le défilement de la
     * page les accélère, et les fait repartir dans l'autre sens quand on
     * remonte ; le survol d'une rangée la ralentit jusqu'à l'arrêt, le temps de
     * choisir une photo.
     *
     * La boucle repose sur des copies des photos, ajoutées derrière les
     * originales. Les copies sont muettes (`aria-hidden`, hors tabulation) et
     * ne figurent pas dans la lightbox : un clic sur une copie ouvre l'original.
     *
     * Le mouvement passe par le ticker de GSAP plutôt que par une animation
     * répétée : une animation infinie jouée à l'envers s'arrête à son début,
     * alors qu'ici le sens change à chaque remontée.
     */
    function bandeauxDefilants(scene, items) {
        var gsap = window.gsap;
        var VITESSE = 36;
        var visible = false;
        var direction = 1;
        var elan = 1;
        var elanCible = 1;

        gsap.set(items, { opacity: 1 });

        var rangees = Array.prototype.map.call(scene.querySelectorAll('[data-bandeau]'), function (bandeau) {
            var piste = bandeau.querySelector('[data-bandeau-piste]');

            return {
                bandeau: bandeau,
                piste: piste,
                originaux: Array.prototype.slice.call(piste.querySelectorAll('[data-moodboard-item]')),
                sens: parseFloat(bandeau.dataset.sens) || -1,
                copies: [],
                motif: 0,
                decalage: 0,
                allure: 1,
                arret: false,
                placer: gsap.quickSetter(piste, 'x', 'px'),
            };
        });

        function ajouterJeu(rangee) {
            rangee.originaux.forEach(function (item) {
                var copie = item.cloneNode(true);
                var bouton = copie.querySelector('[data-lightbox]');
                var original = item.querySelector('[data-lightbox]');

                copie.removeAttribute('data-moodboard-item');
                copie.setAttribute('data-bandeau-copie', '');
                copie.setAttribute('aria-hidden', 'true');

                if (bouton) {
                    bouton.removeAttribute('data-lightbox');
                    bouton.removeAttribute('data-lightbox-pret');
                    bouton.setAttribute('tabindex', '-1');
                    bouton.addEventListener('click', function () {
                        if (original) {
                            original.click();
                        }
                    });
                }

                rangee.piste.appendChild(copie);
                rangee.copies.push(copie);
            });
        }

        // Mesure la longueur d'un tour (de la première photo à sa première
        // copie, écart compris) et ajoute des copies jusqu'à couvrir la
        // largeur visible. Relancée à chaque `refresh` de ScrollTrigger, donc
        // au chargement complet et au redimensionnement : au premier passage,
        // Tailwind n'a pas forcément fini de compiler la mise en page.
        function mesurer() {
            rangees.forEach(function (rangee) {
                if (rangee.originaux.length === 0) {
                    return;
                }

                if (rangee.copies.length === 0) {
                    ajouterJeu(rangee);
                }

                var motif = rangee.copies[0].offsetLeft - rangee.originaux[0].offsetLeft;

                if (motif <= 0) {
                    return;
                }

                rangee.motif = motif;

                var jeux = rangee.copies.length / rangee.originaux.length;
                var besoin = Math.ceil(rangee.bandeau.clientWidth / motif);

                while (jeux < besoin) {
                    ajouterJeu(rangee);
                    jeux += 1;
                }
            });
        }

        function avancer(temps, delta) {
            if (!visible) {
                return;
            }

            var secondes = Math.min(delta, 100) / 1000;

            // L'élan retombe doucement après un coup de molette.
            elanCible += (1 - elanCible) * 0.05;
            elan += (elanCible - elan) * 0.12;

            rangees.forEach(function (rangee) {
                if (!rangee.motif) {
                    return;
                }

                rangee.allure += ((rangee.arret ? 0 : 1) - rangee.allure) * 0.08;
                rangee.decalage += VITESSE * secondes * rangee.sens * direction * elan * rangee.allure;
                rangee.placer(gsap.utils.wrap(-rangee.motif, 0, rangee.decalage));
            });
        }

        var retraits = [];

        rangees.forEach(function (rangee) {
            // La rangée devient une fenêtre sur la boucle : plus de défilement
            // natif, ni de marge intérieure, qui laisserait un vide au
            // raccord.
            rangee.bandeau.style.overflowX = 'hidden';
            rangee.piste.style.paddingInline = '0';

            var arreter = function (event) {
                if (event.type === 'focusin' || event.pointerType === 'mouse') {
                    rangee.arret = true;
                }
            };
            var repartir = function () {
                rangee.arret = false;
            };

            rangee.bandeau.addEventListener('pointerenter', arreter);
            rangee.bandeau.addEventListener('pointerleave', repartir);
            rangee.bandeau.addEventListener('focusin', arreter);
            rangee.bandeau.addEventListener('focusout', repartir);

            retraits.push(function () {
                rangee.bandeau.removeEventListener('pointerenter', arreter);
                rangee.bandeau.removeEventListener('pointerleave', repartir);
                rangee.bandeau.removeEventListener('focusin', arreter);
                rangee.bandeau.removeEventListener('focusout', repartir);
                rangee.copies.forEach(function (copie) {
                    copie.remove();
                });
                rangee.bandeau.style.overflowX = '';
                rangee.piste.style.paddingInline = '';
                gsap.set(rangee.piste, { clearProps: 'transform' });
            });
        });

        mesurer();
        window.ScrollTrigger.addEventListener('refresh', mesurer);

        var suivi = window.ScrollTrigger.create({
            trigger: scene,
            start: 'top bottom',
            end: 'bottom top',
            onToggle: function (self) {
                visible = self.isActive;
            },
            onUpdate: function (self) {
                direction = self.direction;
                elanCible = 1 + Math.min(Math.abs(self.getVelocity()) / 250, 8);
            },
        });

        visible = suivi.isActive;
        gsap.ticker.add(avancer);

        var entree = gsap.fromTo(rangees.map(function (rangee) {
            return rangee.bandeau;
        }),
        {
            opacity: 0,
            x: function (i) {
                return rangees[i].sens * -120;
            },
        },
        {
            opacity: 1,
            x: 0,
            duration: 1.2,
            ease: 'power3.out',
            stagger: 0.12,
            scrollTrigger: { trigger: scene, start: 'top 85%', once: true },
        });

        return function () {
            gsap.ticker.remove(avancer);
            window.ScrollTrigger.removeEventListener('refresh', mesurer);
            suivi.kill();

            if (entree.scrollTrigger) {
                entree.scrollTrigger.kill();
            }

            entree.kill();
            retraits.forEach(function (retirer) {
                retirer();
            });
        };
    }

    function init() {
        var scene = document.querySelector('[data-moodboard]');

        if (!scene) {
            return;
        }

        var items = scene.querySelectorAll('[data-moodboard-item]');

        // Le CSS masque les vignettes une fois `js-pret` posée. Si GSAP n'a pas
        // pu être chargé, personne ne les révélera : on annule le masquage nous-
        // mêmes plutôt que de servir une sélection vide.
        if (!window.gsap || !window.ScrollTrigger) {
            Array.prototype.forEach.call(items, function (item) {
                item.style.opacity = '1';
            });

            return;
        }

        var gsap = window.gsap;
        var appliquer = THEMES[scene.dataset.theme] || THEMES['mosaique-flip'];

        // `registerPlugin` est idempotent : l'appeler ici évite de dépendre de
        // l'ordre d'exécution avec `chancel.js`, qui l'a probablement déjà fait.
        gsap.registerPlugin(window.ScrollTrigger);

        gsap.matchMedia().add(
            {
                anime: '(prefers-reduced-motion: no-preference)',
                reduit: '(prefers-reduced-motion: reduce)',
            },
            function (context) {
                // Branche « mouvement réduit » : le moodboard doit rester
                // consultable et complet. On remet donc les éléments à leur état
                // final au lieu de les laisser à l'opacité 0 posée par le CSS.
                if (!context.conditions.anime) {
                    gsap.set(items, { opacity: 1, clearProps: 'transform' });

                    return;
                }

                return appliquer(scene, items, context);
            },
        );
    }

    /**
     * Envoi de photos par le destinataire, depuis son espace membre.
     *
     * Les fichiers partent un par un, en série, comme à l'import de l'admin :
     * chaque photo mobilise GD pour une douzaine de dérivés, et vingt requêtes
     * parallèles feraient tomber le mutualisé sur une limite de mémoire. Une
     * fois le lot traité, la page est rechargée pour que la scène, animée et
     * mise en page par le serveur, montre les nouvelles photos.
     *
     * Sans ce script, le formulaire part tel quel (bouton dans `<noscript>`).
     */
    function initDepot() {
        var formulaire = document.querySelector('[data-depot-moodboard]');

        if (!formulaire) {
            return;
        }

        var zone = formulaire.querySelector('[data-depot-zone]');
        var champ = formulaire.querySelector('[data-depot-input]');
        var progression = formulaire.querySelector('[data-depot-progression]');
        var barre = formulaire.querySelector('[data-depot-barre]');
        var etat = formulaire.querySelector('[data-depot-etat]');
        var resultats = formulaire.querySelector('[data-depot-resultats]');
        var enCours = false;

        formulaire.addEventListener('submit', function (event) {
            event.preventDefault();
            envoyerTout(Array.prototype.slice.call(champ.files));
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
            progression.classList.remove('hidden');

            var reussis = 0;
            var chaine = Promise.resolve();

            fichiers.forEach(function (fichier, index) {
                chaine = chaine.then(function () {
                    etat.textContent = 'Envoi de ' + fichier.name
                        + ' (' + (index + 1) + ' sur ' + fichiers.length + ')…';

                    return envoyer(fichier);
                }).then(function (ok) {
                    reussis += ok ? 1 : 0;
                    barre.style.width = Math.round(((index + 1) / fichiers.length) * 100) + '%';
                });
            });

            chaine.then(function () {
                enCours = false;
                champ.value = '';

                if (reussis === 0) {
                    etat.textContent = 'Aucune photo n\'a pu être ajoutée.';

                    return;
                }

                etat.textContent = reussis + ' photo(s) ajoutée(s). Mise à jour du moodboard…';
                // Un court délai laisse lire le compte rendu, échecs compris.
                window.setTimeout(function () {
                    window.location.reload();
                }, reussis === fichiers.length ? 600 : 2500);
            });
        }

        function envoyer(fichier) {
            var donnees = new FormData();
            donnees.append('fichier', fichier);

            return fetch(formulaire.action, {
                method: 'POST',
                body: donnees,
                credentials: 'same-origin',
                headers: {
                    'X-CSRF-Token': formulaire.dataset.csrf,
                    // Le serveur renvoie alors une ligne de compte rendu, et non
                    // une redirection vers la page entière.
                    'HX-Request': 'true',
                },
            }).then(function (reponse) {
                return reponse.text().then(function (html) {
                    resultats.insertAdjacentHTML('beforeend', html);

                    return reponse.ok;
                });
            }).catch(function () {
                // Un échec réseau n'interrompt pas le lot : la photo suivante a
                // toutes les chances de passer.
                var ligne = document.createElement('li');
                ligne.className = 'py-2 text-sm text-red-400';
                ligne.textContent = '✕ ' + fichier.name + ' : envoi interrompu.';
                resultats.appendChild(ligne);

                return false;
            });
        }
    }

    /**
     * « Commenter cette photo » : choisit la photo dans le formulaire et y mène.
     *
     * Les boutons arrivent masqués, ils ne feraient rien sans script.
     */
    function initCitations() {
        var formulaire = document.getElementById('commenter');

        if (!formulaire) {
            return;
        }

        document.querySelectorAll('[data-citer]').forEach(function (bouton) {
            bouton.hidden = false;
            bouton.addEventListener('click', function () {
                var choix = formulaire.querySelector('input[name="photo_id"][value="' + bouton.dataset.citer + '"]');
                var texte = formulaire.querySelector('textarea');

                if (choix) {
                    choix.checked = true;
                    choix.closest('details').open = true;
                }

                // Le focus fait défiler la page sans animation : rien à garder
                // pour qui a demandé moins de mouvement.
                texte.focus();
            });
        });
    }

    /**
     * Première vidéo du moodboard : elle démarre seule, sans le son, sauf pour
     * qui a demandé moins d'animations — le lecteur l'attend alors à l'arrêt.
     */
    function initVideoVedette() {
        var bloc = document.querySelector('[data-video-vedette]');

        if (!bloc) {
            return;
        }

        var calme = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        var fichier = bloc.hasAttribute('data-fichier');
        var lecteur = document.createElement(fichier ? 'video' : 'iframe');

        lecteur.className = 'absolute inset-0 h-full w-full';
        lecteur.title = bloc.dataset.titre;

        if (fichier) {
            lecteur.controls = true;
            lecteur.playsInline = true;
            lecteur.muted = true;
            lecteur.autoplay = !calme;
            lecteur.preload = 'metadata';
            lecteur.src = bloc.dataset.srcArret;
            bloc.appendChild(lecteur);

            return;
        }

        lecteur.allow = 'autoplay; fullscreen; picture-in-picture; encrypted-media';
        lecteur.setAttribute('allowfullscreen', '');
        // YouTube refuse de lire une vidéo s'il ne sait pas d'où on l'appelle.
        lecteur.referrerPolicy = 'strict-origin-when-cross-origin';
        lecteur.src = calme ? bloc.dataset.srcArret : bloc.dataset.srcAuto;
        bloc.appendChild(lecteur);
    }

    // Hauteur de chaque intégration : elles n'épousent pas leur contenu.
    var HAUTEURS_POSTS = { instagram: 640, facebook: 600, tiktok: 740 };

    /**
     * Posts des réseaux sociaux, chargés au clic seulement : avant, le visiteur
     * n'a rien demandé à Meta ni à TikTok.
     */
    function initPosts() {
        var section = document.querySelector('[data-posts]');

        if (!section) {
            return;
        }

        var accord = section.querySelector('[data-posts-accord]');
        accord.style.display = '';

        section.querySelector('[data-posts-afficher]').addEventListener('click', function () {
            var cadres = [];

            // Instagram annonce la hauteur réelle de son contenu.
            window.addEventListener('message', function (event) {
                if (event.origin !== 'https://www.instagram.com' || typeof event.data !== 'string') {
                    return;
                }

                var message;

                try {
                    message = JSON.parse(event.data);
                } catch (erreur) {
                    return;
                }

                var hauteur = message && message.type === 'MEASURE' && message.details
                    ? Number(message.details.height)
                    : 0;

                cadres.forEach(function (cadre) {
                    if (hauteur > 0 && cadre.contentWindow === event.source) {
                        cadre.height = Math.min(Math.ceil(hauteur), 1600);
                    }
                });
            });

            section.querySelectorAll('[data-post]').forEach(function (bloc) {
                if (!/^https:\/\/www\.(instagram|facebook|tiktok)\.com\//.test(bloc.dataset.src)) {
                    return;
                }

                var cadre = document.createElement('iframe');

                cadre.className = 'block w-full bg-white';
                cadre.title = bloc.dataset.titre;
                cadre.height = HAUTEURS_POSTS[bloc.dataset.post];
                cadre.allow = 'encrypted-media; fullscreen; picture-in-picture';
                cadre.setAttribute('allowfullscreen', '');
                cadre.referrerPolicy = 'strict-origin-when-cross-origin';
                // Instagram est mis à sa hauteur juste après : sa barre de
                // défilement ne ferait que rogner le post.
                cadre.scrolling = bloc.dataset.post === 'instagram' ? 'no' : 'auto';
                cadre.src = bloc.dataset.src;
                cadres.push(cadre);
                bloc.appendChild(cadre);
            });

            accord.remove();

            // Le bouton disparaît : le focus va au premier post.
            if (cadres.length > 0) {
                cadres[0].focus({ preventScroll: true });
            }
        });
    }

    window.ChancelMoodboard = { init: init };

    function demarrer() {
        init();
        initDepot();
        initCitations();
        initVideoVedette();
        initPosts();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', demarrer);
    } else {
        demarrer();
    }
})();
