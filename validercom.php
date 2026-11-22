<?php
require_once __DIR__ . '/includes/app.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit('Méthode non autorisée.');
}
require_valid_csrf();
$rawId = $_POST['id'] ?? null;
$rawStatus = $_POST['etat'] ?? null;
if (!is_string($rawId) || filter_var($rawId, FILTER_VALIDATE_INT) === false || (int) $rawId < 1
    || !is_string($rawStatus) || !in_array($rawStatus, ['0', '1'], true)) {
    http_response_code(400);
    exit('Données de validation invalides.');
}
$update = $pdo->prepare('UPDATE commande SET valide = ?, statut = ? WHERE id = ?');
$update->execute([(int) $rawStatus, ((int) $rawStatus === 1 ? 'validée' : 'en_attente'), (int) $rawId]);
log_admin_activity('update_order_status', 'Statut de validation: ' . $rawStatus, (int) $rawId);
header('Location: commande.php?id=' . (int) $rawId);
exit;
