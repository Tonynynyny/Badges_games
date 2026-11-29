<?php
/* =========================================================
 *  Ancienne page de connexion : tout se passe maintenant sur index.php.
 * ========================================================= */
$type = $_GET['type'] ?? '';
header('Location: index.php' . (in_array($type, ['joueur', 'admin'], true) ? '?type=' . $type : ''));
exit;
?>
