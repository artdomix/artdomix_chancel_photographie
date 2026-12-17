/**
 * Choix du mode clair ou sombre, appliqué avant le premier rendu.
 *
 * Chargé de façon bloquante dans le <head> — c'est le seul script du site qui
 * le soit, et il tient en quelques lignes : différé comme les autres, il
 * laisserait la page s'afficher en clair puis basculer en sombre, un éclair
 * blanc à chaque chargement pour qui a choisi le mode sombre.
 *
 * Fichier plutôt que script en ligne : aucune politique de sécurité du contenu
 * n'aura à autoriser de code inline pour lui.
 *
 * Ordre de priorité : le choix fait sur le site, puis la préférence du système.
 */
(function () {
    'use strict';

    var theme = null;

    try {
        theme = window.localStorage.getItem('chancel-theme');
    } catch (e) {
        // Stockage refusé (navigation privée stricte) : on suit le système.
    }

    if (theme !== 'clair' && theme !== 'sombre') {
        theme = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches ? 'sombre' : 'clair';
    }

    document.documentElement.setAttribute('data-theme', theme);
})();
