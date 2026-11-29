<?php
/* =========================================================
 *  Page d'accueil = page de connexion
 *  - une équipe : code d'invitation de son équipe sur le site ACE
 *  - un animateur : email + mot de passe d'un compte admin du site ACE
 *  Les équipes et les animateurs viennent de la base du site ACE.
 * ========================================================= */
session_start();

// Déjà connecté : on envoie directement au bon endroit
$role = $_SESSION['role'] ?? '';
if ($role === 'joueur') {
    header('Location: jeu.php');
    exit;
}
if ($role === 'admin') {
    header('Location: admin.php');
    exit;
}

// Type de connexion choisi : joueur ou administrateur.
$type = $_GET['type'] ?? null;

// Message d'erreur éventuellement transmis après une tentative de connexion.
$erreur = $_GET['erreur'] ?? '';

// On n'accepte que les deux types de connexion prévus.
if (!in_array($type, ['joueur', 'admin'], true)) {
    $type = null;
}

$titre = 'Connexion';
require_once __DIR__ . '/includes/haut.php';
?>

<h1>Escape Game - Épreuve des Badges</h1>

<?php if ($type === null): ?>
    <div class="carte">
        <h2>Le principe</h2>
        <p>
            Une machine cache un <strong>ordre secret de 4 badges</strong>.
            Passez les badges devant le lecteur dans l'ordre de votre choix :
            la machine vous dit seulement <strong>combien sont à la bonne position</strong>.
            À vous de déduire l'ordre exact le plus vite possible !
        </p>
    </div>
<?php endif; ?>

<p>Qui se connecte ?</p>

<!-- Choix du type de connexion -->
<form method="GET" action="index.php" class="actions">
    <button type="submit" name="type" value="joueur"
            class="bouton <?= $type === 'joueur' ? '' : 'bouton-secondaire' ?>">
        Une équipe
    </button>

    <button type="submit" name="type" value="admin"
            class="bouton <?= $type === 'admin' ? '' : 'bouton-secondaire' ?>">
        L'animateur
    </button>
</form>

<!-- Formulaire de connexion joueur -->
<?php if ($type === 'joueur'): ?>

    <div class="carte">
        <h2>Connexion de l'équipe</h2>

        <?php if ($erreur === 'code'): ?>
            <div class="message message-erreur" role="alert">
                Code d'équipe inconnu. Vérifiez les 6 caractères (lettres et chiffres).
            </div>
        <?php elseif ($erreur === 'terminee'): ?>
            <div class="message message-erreur" role="alert">
                Votre équipe a déjà terminé cette épreuve.
            </div>
        <?php elseif ($erreur === 'ace'): ?>
            <div class="message message-erreur" role="alert">
                Connexion impossible pour le moment. Prévenez l'animateur.
            </div>
        <?php endif; ?>

        <form action="connexion_joueur.php" method="POST">
            <label for="code_equipe">Code de votre équipe :</label>
            <input
                type="text"
                id="code_equipe"
                name="code_equipe"
                maxlength="10"
                autocomplete="off"
                autocapitalize="characters"
                spellcheck="false"
                placeholder="Ex : A1B2C3"
                style="text-transform: uppercase; letter-spacing: 0.2em"
                required
                autofocus
            >

            <div>
                <button type="submit" class="bouton">Commencer l'épreuve</button>
            </div>
        </form>

        <p class="texte-doux">
            C'est le code d'invitation à 6 caractères de votre équipe sur le site ACE
            (le même que pour inviter vos coéquipiers).
            Le chrono démarre dès votre première connexion.
        </p>
    </div>

<!-- Formulaire de connexion administrateur -->
<?php elseif ($type === 'admin'): ?>

    <div class="carte">
        <h2>Connexion animateur</h2>

        <?php if ($erreur === 'identifiants'): ?>
            <div class="message message-erreur" role="alert">
                Email ou mot de passe incorrect, ou ce compte n'est pas administrateur sur le site ACE.
            </div>
        <?php elseif ($erreur === 'ace'): ?>
            <div class="message message-erreur" role="alert">
                La base du site ACE est injoignable. Vérifiez la section « Base du site ACE » de config.php.
            </div>
        <?php endif; ?>

        <form action="connexion_admin.php" method="POST">
            <label for="email">Email (compte admin du site ACE) :</label>
            <input
                type="email"
                id="email"
                name="email"
                autocomplete="username"
                required
                autofocus
            >

            <label for="mdp">Mot de passe :</label>
            <input
                type="password"
                id="mdp"
                name="mdp"
                autocomplete="current-password"
                required
            >

            <div>
                <button type="submit" class="bouton">Se connecter</button>
            </div>
        </form>
    </div>

<?php endif; ?>

<?php require_once __DIR__ . '/includes/bas.php'; ?>
