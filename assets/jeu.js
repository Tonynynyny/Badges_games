/* =========================================================
 *  Simulation du lecteur de badges (côté navigateur)
 *  - un clic (ou la touche correspondant au code du badge) = un badge présenté
 *  - après le dernier badge, la séquence est envoyée au serveur PHP
 *  Le code secret n'est JAMAIS connu du navigateur.
 * ========================================================= */
(function () {
    'use strict';

    var formulaire = document.getElementById('jeu');
    if (!formulaire) {
        return; // autre page que jeu.php : rien à faire
    }

    var taille = parseInt(formulaire.dataset.taille, 10);
    var champ = document.getElementById('proposition');
    var emplacements = formulaire.querySelectorAll('[data-emplacement]');
    var boutons = formulaire.querySelectorAll('#choix button[data-code]');
    var selection = [];
    var envoye = false;

    function bouton(code) {
        return formulaire.querySelector('#choix button[data-code="' + code + '"]');
    }

    function afficher() {
        // Emplacements : badge choisi (sa couleur) ou "?" estompé
        emplacements.forEach(function (zone, i) {
            var code = selection[i];
            if (code === undefined) {
                zone.textContent = '?';
                zone.className = 'badge';
                zone.style.removeProperty('--couleur-badge');
                zone.style.opacity = '0.35';
            } else {
                var source = bouton(code);
                zone.textContent = code;
                zone.className = source.className;
                zone.style.setProperty('--couleur-badge', getComputedStyle(source).getPropertyValue('--couleur-badge'));
                zone.style.opacity = '1';
            }
        });
        // Badges déjà choisis : mis en évidence et désactivés
        boutons.forEach(function (b) {
            var pris = selection.indexOf(b.dataset.code) !== -1;
            b.disabled = pris;
            b.classList.toggle('selectionne', pris);
        });
    }

    function presenter(code) {
        if (envoye || selection.length >= taille || selection.indexOf(code) !== -1) {
            return;
        }
        selection.push(code);
        afficher();
        if (selection.length === taille) {
            envoye = true; // évite le double envoi
            champ.value = selection.join(',');
            formulaire.submit();
        }
    }

    boutons.forEach(function (b) {
        b.addEventListener('click', function () {
            presenter(b.dataset.code);
        });
    });

    // Touche du clavier = code du badge (ex. touche 3 pour le badge 3)
    document.addEventListener('keydown', function (e) {
        if (e.ctrlKey || e.altKey || e.metaKey) {
            return;
        }
        var b = bouton(e.key);
        if (b) {
            presenter(b.dataset.code);
        }
    });

    document.getElementById('annuler').addEventListener('click', function () {
        if (!envoye) {
            selection.pop();
            afficher();
        }
    });

    document.getElementById('effacer').addEventListener('click', function () {
        if (!envoye) {
            selection = [];
            afficher();
        }
    });

    afficher();
})();
