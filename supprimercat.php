<?php
require_once __DIR__ . '/includes/app.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit('Méthode non autorisée.');
}
require_valid_csrf();
$rawId = $_POST['id_categorie'] ?? null;
if (!is_string($rawId) || filter_var($rawId, FILTER_VALIDATE_INT) === false || (int) $rawId < 1) {
    http_response_code(400);
    exit('Identifiant de catégorie invalide.');
}
try {
    $delete = $pdo->prepare('DELETE FROM categorie WHERE id_categorie = ?');
    $delete->execute([(int) $rawId]);
    set_flash('success', $delete->rowCount() === 1 ? 'La catégorie a été supprimée.' : 'La catégorie était introuvable.');
} catch (PDOException $exception) {
    if (($exception->errorInfo[1] ?? null) === 1451) {
        set_flash('danger', 'Cette catégorie contient des motos et ne peut pas être supprimée.');
    } else {
        error_log('Category deletion failed: ' . $exception->getMessage());
        set_flash('danger', 'La catégorie n’a pas pu être supprimée.');
    }
}
redirect_to('gestion_categories.php');
