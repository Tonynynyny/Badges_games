<?php
/* =========================================================
 *  Page d'accueil (option B : l'équipe tape son nom,
 *  le secret est tiré, la partie est créée, puis redirection vers jeu.php).
 * ========================================================= */
session_start();
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/logique.php';
require_once __DIR__ . '/includes/fonctions.php';

$h      = fn($texte) => htmlspecialchars((string) $texte, ENT_QUOTES, 'UTF-8');
$erreur = null;
$nom    = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nom = trim((string) ($_POST['nom_equipe'] ?? ''));

    if ($nom === '') {
        $erreur = "Entrez le nom de votre équipe.";
    } elseif (mb_strlen($nom) > 100) {
        $erreur = "Le nom de l'équipe est trop long (100 caractères maximum).";
    } else {
        // Tirage du secret côté serveur : il ne sera jamais envoyé au navigateur
        $codes  = array_map('strval', array_column(recupererTousLesBadges($pdo), 'code_badge'));
        $secret = genererCombinaisonSecrete($codes, TAILLE_COMBINAISON);

        if (count($secret) !== TAILLE_COMBINAISON) {
            $erreur = "Impossible de préparer la partie : pas assez de badges en base.";
        } else {
            $idPartie = creerNouvellePartie($pdo, $nom, $secret);
            if ($idPartie > 0) {
                $_SESSION['id_partie'] = $idPartie;
                header('Location: jeu.php');
                exit;
            }
            $erreur = "Impossible de créer la partie. Réessayez ou prévenez l'animateur.";
        }
    }
}

$titre = 'Accueil';
require_once __DIR__ . '/includes/haut.php';
?>
<h1>Escape Game - Épreuve des Badges</h1>

<p>Retrouvez l'<strong>ordre secret de <?= (int) TAILLE_COMBINAISON ?> badges</strong>.
Après chaque essai, la machine indique seulement combien de badges sont à la bonne place.</p>

<?php if ($erreur !== null): ?>
    <p class="message message-erreur"><?= $h($erreur) ?></p>
<?php endif; ?>

<form class="carte" method="post" action="index.php">
    <label for="nom_equipe">Nom de votre équipe</label>
    <input type="text" id="nom_equipe" name="nom_equipe" maxlength="100"
           value="<?= $h($nom) ?>" required autofocus>
    <button type="submit" class="bouton">Commencer l'épreuve</button>
</form>

<?php if (!empty($_SESSION['id_partie'])): ?>
    <p><a href="jeu.php">Reprendre ma partie en cours</a></p>
<?php endif; ?>
<p><a href="classement.php">Voir le classement</a></p>
<?php require_once __DIR__ . '/includes/bas.php'; ?>
