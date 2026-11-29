<?php
/* =========================================================
 *  Connexion d'une équipe avec son code d'invitation ACE
 *  (le code à 6 caractères reçu lors de l'inscription sur le site ACE).
 *  Première connexion : la partie est créée et le chrono démarre.
 * ========================================================= */

require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/fonctions.php';
require_once __DIR__ . '/includes/ace.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

$code = normaliserCodeInvitation((string) ($_POST['code_equipe'] ?? ''));

if (!preg_match('/^[A-Z0-9]{6}$/', $code)) {
    header('Location: index.php?type=joueur&erreur=code');
    exit;
}

// Recherche de l'équipe sur le site ACE
try {
    $equipe = aceTrouverEquipeParCode(connexionAce(), $code);
} catch (Throwable $e) {
    error_log('[Badges Game] Base ACE injoignable : ' . $e->getMessage());
    header('Location: index.php?type=joueur&erreur=ace');
    exit;
}

if ($equipe === null) {
    header('Location: index.php?type=joueur&erreur=code');
    exit;
}

// Partie de l'équipe dans le Badges Game (créée à la première connexion)
$partie = recupererPartieParEquipeAce($pdo, (string) $equipe['id']);

if ($partie === null) {
    $secret = genererCombinaisonSecrete(recupererCodesBadges($pdo), TAILLE_COMBINAISON);
    $partie = creerPartiePourEquipeAce($pdo, (string) $equipe['id'], (string) $equipe['name'], $secret);
} elseif ($partie['statut'] === 'en_attente') {
    // Ancienne partie préparée à l'avance : le chrono démarre maintenant
    demarrerPartie($pdo, (int) $partie['id']);
} elseif ($partie['statut'] !== 'en_cours') {
    header('Location: index.php?type=joueur&erreur=terminee');
    exit;
}

// Connexion de l'équipe (on repart d'une session propre)
session_regenerate_id(true);

$_SESSION = [
    'role'       => 'joueur',
    'id_partie'  => (int) $partie['id'],
    'nom_equipe' => $partie['nom_equipe'],
];

header('Location: jeu.php');
exit;
?>
