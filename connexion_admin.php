<?php
/* =========================================================
 *  Connexion animateur avec un compte administrateur du site ACE
 *  (même email et même mot de passe que sur le site d'inscription).
 * ========================================================= */

require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/fonctions.php';
require_once __DIR__ . '/includes/ace.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

$email      = trim((string) ($_POST['email'] ?? ''));
$motDePasse = (string) ($_POST['mdp'] ?? '');

if ($email === '' || $motDePasse === '') {
    header('Location: index.php?type=admin&erreur=identifiants');
    exit;
}

try {
    $admin = aceVerifierAdmin(connexionAce(), $email, $motDePasse);
} catch (Throwable $e) {
    error_log('[Badges Game] Base ACE injoignable : ' . $e->getMessage());
    header('Location: index.php?type=admin&erreur=ace');
    exit;
}

if ($admin === null) {
    header('Location: index.php?type=admin&erreur=identifiants');
    exit;
}

// Connexion réussie (on repart d'une session propre)
session_regenerate_id(true);

$_SESSION = [
    'role'              => 'admin',
    'id_admin'          => (string) $admin['id'],
    'identifiant_admin' => trim(($admin['firstName'] ?? '') . ' (' . $admin['email'] . ')'),
];

header('Location: admin.php');
exit;
?>
