<?php
require_once __DIR__ . '/includes/app.php';
require_once __DIR__ . '/includes/payment.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Méthode non autorisée.');
}
require_valid_csrf();
if (payment_provider() !== 'simulation') redirect_to('paiement.php');

$items = cart_items();
if ($items === []) redirect_to('panier.php');
$productIds = array_keys($items);
sort($productIds, SORT_NUMERIC);
$placeholders = implode(',', array_fill(0, count($productIds), '?'));

try {
    $pdo->beginTransaction();
    $existing = $pdo->prepare('SELECT id, id_client FROM commande WHERE checkout_token = ? AND id_client = ? FOR UPDATE');
    $checkoutToken = $_SESSION['checkout_token'] ?? bin2hex(random_bytes(32));
    $existing->execute([$checkoutToken, (int) current_user()['id']]);
    $existingOrder = $existing->fetch();
    if ($existingOrder !== false) {
        $pdo->rollBack();
        $_SESSION['checkout_token'] = bin2hex(random_bytes(32));
        header('Location: simulation_payment.php?order=' . (int) $existingOrder['id']);
        exit;
    }

    $query = $pdo->prepare("SELECT id_produit, nom_produit, prix, discount, stock FROM produit WHERE id_produit IN ({$placeholders}) ORDER BY id_produit FOR UPDATE");
    $query->execute($productIds);
    $products = $query->fetchAll();
    if (count($products) !== count($items)) throw new DomainException('Un produit n’est plus disponible.');

    $total = 0.0;
    foreach ($products as $product) {
        $quantity = (int) $items[(int) $product['id_produit']];
        if ($quantity > (int) $product['stock']) throw new DomainException('Stock insuffisant pour « ' . $product['nom_produit'] . ' ».');
        $total += round(product_price_after_discount($product) * $quantity, 2);
    }

    $insert = $pdo->prepare("INSERT INTO commande (id_client, total, checkout_token, statut) VALUES (?, ?, ?, 'en_attente_paiement')");
    $insert->execute([(int) current_user()['id'], number_format($total, 2, '.', ''), $checkoutToken]);
    $orderId = (int) $pdo->lastInsertId();

    $lineInsert = $pdo->prepare('INSERT INTO ligne_commande (id_produit, id_commande, prix, quantite, total) VALUES (?, ?, ?, ?, ?)');
    $paymentInsert = $pdo->prepare("INSERT INTO paiement (id_utilisateur, id_produit, id_commande, montant, mode_paiement, statut, idempotency_key, devise)
        VALUES (?, ?, ?, ?, 'simulation_carte', 'en_attente', ?, 'MAD')");
    $stockUpdate = $pdo->prepare('UPDATE produit SET stock = stock - ? WHERE id_produit = ? AND stock >= ?');

    foreach ($products as $product) {
        $productId = (int) $product['id_produit'];
        $quantity = (int) $items[$productId];
        $unit = product_price_after_discount($product);
        $lineTotal = round($unit * $quantity, 2);
        $lineInsert->execute([$productId, $orderId, number_format($unit, 2, '.', ''), $quantity, number_format($lineTotal, 2, '.', '')]);
        $paymentKey = 'simulation_' . $checkoutToken . '_product_' . $productId;
        $paymentInsert->execute([(int) current_user()['id'], $productId, $orderId, number_format($lineTotal, 2, '.', ''), $paymentKey]);
        $stockUpdate->execute([$quantity, $productId, $quantity]);
        if ($stockUpdate->rowCount() !== 1) throw new DomainException('Le stock a changé pendant le paiement.');
    }

    $pdo->commit();
    $_SESSION['panier'] = [];
    $_SESSION['checkout_token'] = bin2hex(random_bytes(32));
    header('Location: simulation_payment.php?order=' . $orderId);
    exit;
} catch (Throwable $exception) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log('Simulation checkout failed: ' . $exception->getMessage());
    set_flash('danger', $exception->getMessage());
    redirect_to('panier.php');
}
