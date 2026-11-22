<?php
require_once __DIR__ . '/includes/app.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit('Méthode non autorisée.');
}
require_valid_csrf();
$rawId = $_POST['id_produit'] ?? $_POST['id'] ?? null;
if (!is_string($rawId) || filter_var($rawId, FILTER_VALIDATE_INT) === false || (int) $rawId < 1) {
    set_flash('danger', 'La moto sélectionnée est invalide.');
    redirect_to('panier.php');
}
$cart = cart_items();
unset($cart[(int) $rawId]);
$_SESSION['panier'] = $cart;
set_flash('success', 'La moto a été retirée du panier.');
redirect_to('panier.php');
