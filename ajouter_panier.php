<?php
require_once __DIR__ . '/includes/app.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit('Méthode non autorisée.');
}
require_valid_csrf();

$rawId = $_POST['id_produit'] ?? $_POST['id'] ?? null;
$rawQuantity = $_POST['quantite'] ?? $_POST['qty'] ?? null;
$action = $_POST['action'] ?? 'modifier';
$returnTo = $_POST['retour'] ?? 'panier.php';
if (!is_string($rawId) || filter_var($rawId, FILTER_VALIDATE_INT) === false || (int) $rawId < 1) {
    set_flash('danger', 'La moto sélectionnée est invalide.');
    redirect_to(is_string($returnTo) ? $returnTo : 'panier.php');
}
$productId = (int) $rawId;

if (!in_array($action, ['ajouter', 'modifier'], true)
    || !is_string($rawQuantity)
    || filter_var($rawQuantity, FILTER_VALIDATE_INT) === false
    || (int) $rawQuantity < 0
    || ($action === 'ajouter' && (int) $rawQuantity < 1)) {
    set_flash('danger', 'Veuillez saisir une quantité entière valide.');
    redirect_to(is_string($returnTo) ? $returnTo : 'panier.php');
}
$quantity = (int) $rawQuantity;
if ($action === 'modifier' && $quantity === 0) {
    $cart = cart_items();
    unset($cart[$productId]);
    $_SESSION['panier'] = $cart;
    set_flash('success', 'La moto a été retirée du panier.');
    redirect_to(is_string($returnTo) ? $returnTo : 'panier.php');
}

$productQuery = $pdo->prepare('SELECT stock FROM produit WHERE id_produit = ?');
$productQuery->execute([$productId]);
$stock = $productQuery->fetchColumn();
if ($stock === false) {
    set_flash('danger', 'Cette moto n’existe plus dans le catalogue.');
    redirect_to(is_string($returnTo) ? $returnTo : 'catalogue.php');
}

$cart = cart_items();
$requestedQuantity = $action === 'ajouter'
    ? ($cart[$productId] ?? 0) + $quantity
    : $quantity;
if ($requestedQuantity > (int) $stock) {
    set_flash('danger', 'La quantité demandée dépasse le stock disponible (' . (int) $stock . ').');
    redirect_to(is_string($returnTo) ? $returnTo : 'panier.php');
}

$cart[$productId] = $requestedQuantity;
$_SESSION['panier'] = $cart;
set_flash('success', 'La quantité du panier a été mise à jour.');
redirect_to(is_string($returnTo) ? $returnTo : 'panier.php');
