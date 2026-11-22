<?php
require_once __DIR__ . '/includes/app.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit('Méthode non autorisée.');
}
require_valid_csrf();
$rawId = $_POST['id_produit'] ?? null;
if (!is_string($rawId) || filter_var($rawId, FILTER_VALIDATE_INT) === false || (int) $rawId < 1) {
    http_response_code(400);
    exit('Identifiant de moto invalide.');
}
try {
    $delete = $pdo->prepare('DELETE FROM produit WHERE id_produit = ?');
    $delete->execute([(int) $rawId]);
    set_flash('success', $delete->rowCount() === 1 ? 'La moto a été supprimée.' : 'La moto était introuvable.');
} catch (PDOException $exception) {
    if (($exception->errorInfo[1] ?? null) === 1451) {
        set_flash('danger', 'Cette moto figure dans une commande et ne peut pas être supprimée.');
    } else {
        error_log('Product deletion failed: ' . $exception->getMessage());
        set_flash('danger', 'La moto n’a pas pu être supprimée.');
    }
}
redirect_to('catalogue.php');
