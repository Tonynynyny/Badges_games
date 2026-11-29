<?php
/* =========================================================
 *  Page de jeu : l'équipe retrouve l'ordre secret des badges.
 *  - le secret reste côté serveur (base), il n'est JAMAIS affiché ici
 *  - jeu.js envoie la proposition (ex. "3,1,4,2") dans le champ caché
 * ========================================================= */
session_start();
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/logique.php';
require_once __DIR__ . '/includes/fonctions.php';

$h = fn($texte) => htmlspecialchars((string) $texte, ENT_QUOTES, 'UTF-8');

// 1. Une partie doit être ouverte en session
$idPartie = (int) ($_SESSION['id_partie'] ?? 0);
$partie   = $idPartie > 0 ? recupererPartie($pdo, $idPartie) : null;
if ($partie === null) {
    header('Location: index.php');
    exit;
}

$badges      = recupererTousLesBadges($pdo);
$codesBadges = array_map('strval', array_column($badges, 'code_badge'));
$couleurs    = array_column($badges, 'couleur', 'code_badge');
$secret      = decoderCombinaisonTexte($partie['combinaison_secrete']);
$erreur      = null;

// Couleur d'un badge : lue dans la base (D3). Si elle manque, la classe badge-<code> du CSS prend le relais.
$attrBadge = function (string $code, string $extra = '') use ($h, $couleurs): string {
    $classe  = trim('badge badge-' . $h($code) . ' ' . $extra);
    $couleur = $couleurs[$code] ?? '';
    return 'class="' . $classe . '"' . ($couleur !== '' ? ' style="--couleur-badge: ' . $h($couleur) . '"' : '');
};

// 2. Traitement de l'essai envoyé
$historique     = recupererHistoriqueTentatives($pdo, $idPartie);
$limiteAtteinte = MAX_TENTATIVES > 0 && count($historique) >= MAX_TENTATIVES;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $partie['statut'] === 'en_cours' && !$limiteAtteinte) {
    $proposition = array_map('strval', explode(',', (string) ($_POST['proposition'] ?? '')));

    $valide = count($proposition) === TAILLE_COMBINAISON
        && count(array_unique($proposition)) === TAILLE_COMBINAISON
        && count(array_diff($proposition, $codesBadges)) === 0;

    if (!$valide) {
        $erreur = "Proposition invalide : choisissez " . TAILLE_COMBINAISON . " badges différents.";
    } else {
        $nbCorrects = compterBadgesCorrects($proposition, $secret);
        enregistrerTentative($pdo, $idPartie, $proposition, $nbCorrects);
        if (estCombinaisonGagnante($nbCorrects, TAILLE_COMBINAISON)) {
            declarerVictoirePartie($pdo, $idPartie);
        }
        // Redirection : évite le renvoi du formulaire en actualisant la page
        header('Location: jeu.php');
        exit;
    }
}

$statut = $partie['statut'];
$titre  = 'Jeu';
require_once __DIR__ . '/includes/haut.php';
?>
<h1>Interface de décryptage des badges</h1>
<p>Équipe : <strong><?= $h($partie['nom_equipe']) ?></strong></p>

<?php if ($statut === 'gagne'): ?>
    <p class="message message-succes">
        Bravo, ordre trouvé<?= $partie['temps_secondes'] !== null ? ' en ' . (int) $partie['temps_secondes'] . ' secondes' : '' ?> !
    </p>
    <p><a class="bouton" href="classement.php">Voir le classement</a></p>

<?php elseif ($statut === 'perdu' || $statut === 'abandon'): ?>
    <p class="message message-erreur">La partie est terminée. Rapprochez-vous de l'animateur.</p>

<?php elseif ($statut === 'en_attente'): ?>
    <p class="message">La partie n'a pas encore démarré. Rapprochez-vous de l'animateur.</p>

<?php else: ?>
    <?php if ($erreur !== null): ?>
        <p class="message message-erreur"><?= $h($erreur) ?></p>
    <?php endif; ?>

    <?php if ($limiteAtteinte): ?>
        <p class="message message-erreur">Nombre maximum d'essais atteint. Rapprochez-vous de l'animateur.</p>
    <?php else: ?>
        <form id="jeu" class="carte" method="post" action="jeu.php" data-taille="<?= TAILLE_COMBINAISON ?>">
            <p>Cliquez sur les <?= TAILLE_COMBINAISON ?> badges, dans l'ordre que vous pensez être le bon.</p>
            <input type="hidden" name="proposition" id="proposition" value="">

            <!-- Votre proposition en cours -->
            <div class="rangee-badges" aria-live="polite">
                <?php for ($i = 1; $i <= TAILLE_COMBINAISON; $i++): ?>
                    <span class="badge" data-emplacement>?</span>
                <?php endfor; ?>
            </div>

            <hr>

            <!-- Les badges disponibles -->
            <div class="rangee-badges" id="choix">
                <?php foreach ($badges as $b): ?>
                    <button type="button" <?= $attrBadge((string) $b['code_badge']) ?> data-code="<?= $h($b['code_badge']) ?>">
                        <?= $h($b['code_badge']) ?>
                    </button>
                <?php endforeach; ?>
            </div>

            <p>
                <button type="button" id="annuler" class="bouton bouton-secondaire">Annuler le dernier</button>
                <button type="button" id="effacer" class="bouton bouton-secondaire">Tout effacer</button>
            </p>
        </form>
    <?php endif; ?>
<?php endif; ?>

<h2>Historique des essais</h2>
<?php if (count($historique) === 0): ?>
    <p class="vide">Aucun essai pour le moment.</p>
<?php else: ?>
    <div class="tableau-conteneur">
        <table class="tableau">
            <thead>
                <tr><th>#</th><th>Proposition</th><th class="nombre">Bien placés</th></tr>
            </thead>
            <tbody>
            <?php foreach ($historique as $n => $essai): ?>
                <tr>
                    <td><?= $n + 1 ?></td>
                    <td>
                        <?php foreach (decoderCombinaisonTexte($essai['combinaison_proposee']) as $code): ?>
                            <span <?= $attrBadge((string) $code, 'badge-petit') ?>><?= $h($code) ?></span>
                        <?php endforeach; ?>
                    </td>
                    <td class="nombre"><?= (int) $essai['nb_corrects'] ?> / <?= TAILLE_COMBINAISON ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
<?php require_once __DIR__ . '/includes/bas.php'; ?>
