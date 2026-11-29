<?php
/* =========================================================
 *  FICHIER : includes/ace.php
 *  Lecture de la base du site d'inscription ACE (PostgreSQL).
 *
 *  - Équipes : table « teams » (id UUID, name, "inviteCode" à 6 caractères)
 *  - Animateurs : table « users » avec "isAdmin" = true
 *    (mot de passe haché en bcrypt par le site ACE → password_verify)
 *
 *  Le Badges Game ne modifie JAMAIS cette base : lecture seule.
 * ========================================================= */

require_once __DIR__ . '/../config.php';

/**
 * Connexion à la base ACE, ouverte seulement quand une page en a besoin
 * (jeu.php et classement.php n'y touchent pas).
 */
function connexionAce(): PDO
{
    static $pdoAce = null;

    if ($pdoAce !== null) {
        return $pdoAce;
    }

    if (!extension_loaded('pdo_pgsql')) {
        throw new RuntimeException(
            "L'extension PHP pdo_pgsql n'est pas activée : impossible de lire la base ACE (PostgreSQL)."
        );
    }

    $dsn = sprintf(
        'pgsql:host=%s;port=%d;dbname=%s',
        ACE_DB_HOST,
        ACE_DB_PORT,
        ACE_DB_NAME
    );

    $pdoAce = new PDO($dsn, ACE_DB_USER, ACE_DB_PASS, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_TIMEOUT            => 5,
    ]);

    return $pdoAce;
}

/**
 * Nettoie un code d'invitation saisi par les joueurs :
 * majuscules, sans espaces (« ab 12cd » → « AB12CD »).
 */
function normaliserCodeInvitation(string $code): string
{
    return strtoupper(preg_replace('/\s+/', '', $code));
}

/**
 * Cherche une équipe ACE à partir de son code d'invitation.
 *
 * @return array|null ['id' => UUID, 'name' => nom] ou null si le code est inconnu
 */
function aceTrouverEquipeParCode(PDO $pdoAce, string $code): ?array
{
    $code = normaliserCodeInvitation($code);

    if (!preg_match('/^[A-Z0-9]{6}$/', $code)) {
        return null;
    }

    $requete = $pdoAce->prepare(
        'SELECT id, name FROM teams WHERE UPPER("inviteCode") = :code LIMIT 1'
    );
    $requete->execute(['code' => $code]);
    $equipe = $requete->fetch();

    return $equipe ?: null;
}

/**
 * Liste toutes les équipes inscrites sur le site ACE (pour l'espace animateur).
 *
 * @return array Liste de ['id', 'name', 'inviteCode']
 */
function aceRecupererEquipes(PDO $pdoAce): array
{
    return $pdoAce
        ->query('SELECT id, name, "inviteCode" FROM teams ORDER BY name')
        ->fetchAll();
}

/**
 * Vérifie un compte animateur : même email et même mot de passe que sur le site ACE,
 * et le compte doit être administrateur ("isAdmin").
 *
 * @return array|null ['id', 'email', 'firstName'] si c'est bon, sinon null
 */
function aceVerifierAdmin(PDO $pdoAce, string $email, string $motDePasse): ?array
{
    $requete = $pdoAce->prepare(
        'SELECT id, email, "firstName", password
         FROM users
         WHERE LOWER(email) = LOWER(:email) AND "isAdmin" = true
         LIMIT 1'
    );
    $requete->execute(['email' => trim($email)]);
    $admin = $requete->fetch();

    if (!$admin || !is_string($admin['password'])) {
        return null;
    }

    // Le site ACE hache avec bcryptjs ($2a$ / $2b$) : même algorithme que $2y$ en PHP.
    $hash = preg_replace('/^\$2b\$/', '$2y$', $admin['password']);

    if (!password_verify($motDePasse, $hash)) {
        return null;
    }

    unset($admin['password']);

    return $admin;
}
