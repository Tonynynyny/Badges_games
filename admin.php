<?php
/* =========================================================
 *  Espace animateur : équipes inscrites sur le site ACE et leur partie
 *  (avec le code secret, pour aider un joueur bloqué)
 *  et remise à zéro entre deux sessions.
 *  Les équipes ne se créent plus ici : elles viennent du site ACE.
 * ========================================================= */
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/fonctions.php';
require_once __DIR__ . '/includes/ace.php';

verifierAdmin();

// ---------- Actions (POST → redirection → GET) ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if (!verifierJetonCsrf($_POST['csrf'] ?? null)) {
        $_SESSION['flash'] = ['erreur', 'Session expirée, veuillez réessayer.'];
    } elseif ($action === 'reinitialiser') {
        $_SESSION['flash'] = reinitialiserToutesLesParties($pdo)
            ? ['succes', 'Toutes les parties ont été supprimées.']
            : ['erreur', 'La remise à zéro a échoué.'];
    } elseif ($action === 'terminer') {
        $idPartie = (int) ($_POST['id_partie'] ?? 0);
        $_SESSION['flash'] = declarerAbandonPartie($pdo, $idPartie)
            ? ['succes', 'La partie a été terminée.']
            : ['erreur', "Cette partie n'était pas en cours."];
    }

    header('Location: admin.php');
    exit;
}

$parties = recupererToutesLesParties($pdo);
$flash   = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

// ---------- Équipes du site ACE ----------
$equipesAce = [];
$erreurAce  = false;
try {
    $equipesAce = aceRecupererEquipes(connexionAce());
} catch (Throwable $e) {
    error_log('[Badges Game] Base ACE injoignable : ' . $e->getMessage());
    $erreurAce = true;
}

// Une ligne par équipe ACE, avec sa partie si elle a déjà joué
$partiesParEquipe = [];
foreach ($parties as $partie) {
    if ($partie['id_equipe_ace'] !== null) {
        $partiesParEquipe[$partie['id_equipe_ace']] = $partie;
    }
}

$lignes = [];
foreach ($equipesAce as $equipe) {
    $lignes[] = [
        'nom'    => $equipe['name'],
        'code'   => $equipe['inviteCode'],
        'partie' => $partiesParEquipe[$equipe['id']] ?? null,
    ];
    unset($partiesParEquipe[$equipe['id']]);
}
// Parties sans équipe ACE correspondante (anciennes équipes locales, équipe supprimée sur ACE...)
foreach ($parties as $partie) {
    if ($partie['id_equipe_ace'] === null || isset($partiesParEquipe[$partie['id_equipe_ace']])) {
        $lignes[] = ['nom' => $partie['nom_equipe'], 'code' => null, 'partie' => $partie];
    }
}

// ---------- Statistiques ----------
$nbEquipes = count($lignes);
$nbJouees  = count($parties);
$nbEnCours = count(array_filter($parties, fn($p) => in_array($p['statut'], ['en_attente', 'en_cours'], true)));
$gagnees   = array_filter($parties, fn($p) => $p['statut'] === 'gagne');
$nbGagnees = count($gagnees);
$meilleurTemps = $gagnees ? min(array_map(fn($p) => (int) $p['temps_secondes'], $gagnees)) : null;

$libellesStatut = [
    'en_attente' => 'En attente',
    'en_cours'   => 'En cours',
    'gagne'    => 'Gagnée',
    'abandon'  => 'Terminée (perdue)',
    'pas_jouee'  => 'Pas encore jouée',
];

$titre = 'Espace animateur';
require __DIR__ . '/includes/haut.php';
?>

<h1>Espace animateur</h1>
<p class="texte-doux">
    Connecté en tant que <strong><?= htmlspecialchars($_SESSION['identifiant_admin'] ?? '') ?></strong>.
</p>

<?php if ($flash !== null): ?>
    <div class="message <?= $flash[0] === 'erreur' ? 'message-erreur' : 'message-succes' ?>" role="status">
        <?= htmlspecialchars($flash[1]) ?>
    </div>
<?php endif; ?>

<?php if ($erreurAce): ?>
    <div class="message message-erreur" role="alert">
        La base du site ACE est injoignable : la liste des équipes inscrites ne peut pas s'afficher
        (seules les parties déjà commencées sont visibles). Vérifiez la section « Base du site ACE » de config.php.
    </div>
<?php endif; ?>

<div class="statistiques">
    <div class="carte"><span class="chiffre"><?= $nbEquipes ?></span> équipe<?= $nbEquipes > 1 ? 's' : '' ?></div>
    <div class="carte"><span class="chiffre"><?= $nbJouees ?></span> ont commencé</div>
    <div class="carte"><span class="chiffre"><?= $nbEnCours ?></span> en cours</div>
    <div class="carte"><span class="chiffre"><?= $nbGagnees ?></span> gagnée<?= $nbGagnees > 1 ? 's' : '' ?></div>
    <div class="carte">
        <span class="chiffre"><?= $meilleurTemps !== null ? formaterTemps($meilleurTemps) : '—' ?></span>
        meilleur temps
    </div>
</div>

<p class="texte-doux">
    Les équipes viennent du site ACE. Elles se connectent avec leur <strong>code d'invitation</strong>
    (colonne « Code équipe ») ; le chrono démarre à leur première connexion.
</p>

<h2 class="titre-section">Équipes</h2>

<?php if (empty($lignes)): ?>
    <div class="carte vide"><p>Aucune équipe pour le moment.</p></div>
<?php else: ?>
    <div class="tableau-conteneur">
        <table class="tableau">
            <thead>
                <tr>
                    <th>Équipe</th>
                    <th>Code équipe</th>
                    <th>Statut</th>
                    <th>Code secret</th>
                    <th class="nombre">Essais</th>
                    <th class="nombre">Temps</th>
                    <th>Début</th>
                    <th></th>
                </tr>
            </thead>

            <tbody>
                <?php foreach ($lignes as $ligne): ?>
                    <?php
                        $partie = $ligne['partie'];
                        $statut = $partie['statut'] ?? 'pas_jouee';
                    ?>
                    <tr>
                        <td><?= htmlspecialchars($ligne['nom']) ?></td>
                        <td class="code-equipe"><?= $ligne['code'] !== null ? htmlspecialchars($ligne['code']) : '—' ?></td>
                        <td><?= htmlspecialchars($libellesStatut[$statut] ?? $statut) ?></td>
                        <td class="code-secret">
                            <?php if ($partie !== null): ?>
                                <?php foreach (decoderCombinaisonTexte($partie['combinaison_secrete']) as $code): ?>
                                    <span class="badge badge-petit badge-<?= htmlspecialchars($code) ?>"><?= htmlspecialchars($code) ?></span>
                                <?php endforeach; ?>
                            <?php else: ?>
                                —
                            <?php endif; ?>
                        </td>
                        <td class="nombre"><?= $partie !== null ? (int) $partie['nb_essais'] : '—' ?></td>
                        <td class="nombre">
                            <?= ($partie['temps_secondes'] ?? null) !== null ? formaterTemps((int) $partie['temps_secondes']) : '—' ?>
                        </td>
                        <td>
                            <?= $partie !== null && $partie['statut'] !== 'en_attente'
                                ? htmlspecialchars(date('d/m H:i', strtotime($partie['date_debut'])))
                                : '—' ?>
                        </td>
                        <td>
                            <?php if ($partie !== null && in_array($partie['statut'], ['en_attente', 'en_cours'], true)): ?>
                                <form method="POST" action="admin.php"
                                      onsubmit="return confirm('Terminer la partie de cette équipe ?');">
                                    <input type="hidden" name="csrf" value="<?= jetonCsrf() ?>">
                                    <input type="hidden" name="action" value="terminer">
                                    <input type="hidden" name="id_partie" value="<?= (int) $partie['id'] ?>">
                                    <button type="submit" class="bouton bouton-secondaire bouton-petit">Terminer</button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>

<div class="carte zone-danger">
    <h2>Remise à zéro</h2>
    <p>Supprime toutes les parties et tous les essais du Badges Game (à faire entre deux sessions). Les équipes du site ACE ne sont pas touchées et pourront rejouer. Irréversible.</p>
    <form method="POST" action="admin.php"
          onsubmit="return confirm('Supprimer définitivement toutes les parties ?');">
        <input type="hidden" name="csrf" value="<?= jetonCsrf() ?>">
        <input type="hidden" name="action" value="reinitialiser">
        <button type="submit" class="bouton bouton-danger">Tout remettre à zéro</button>
    </form>
</div>

<?php require __DIR__ . '/includes/bas.php'; ?>
