<?php
require_once __DIR__ . '/includes/app.php';
require_once __DIR__ . '/includes/payment.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Méthode non autorisée.');
}
require_valid_csrf();

$items = cart_items();
if ($items === []) {
    set_flash('warning', 'Votre panier est vide.');
    redirect_to('panier.php');
}

$userId = (int) current_user()['id'];
$productIds = array_keys($items);
sort($productIds, SORT_NUMERIC);
$placeholders = implode(',', array_fill(0, count($productIds), '?'));

try {
    $pdo->beginTransaction();
    $query = $pdo->prepare("SELECT id_produit, nom_produit, prix, discount, stock FROM produit WHERE id_produit IN ({$placeholders}) ORDER BY id_produit FOR UPDATE");
    $query->execute($productIds);
    $products = $query->fetchAll();
    if (count($products) !== count($items)) throw new DomainException('Un produit n’est plus disponible.');

    $total = 0.0;
    $lineItems = [];
    foreach ($products as $product) {
        $id = (int) $product['id_produit'];
        $quantity = (int) $items[$id];
        if ($quantity > (int) $product['stock']) throw new DomainException('Stock insuffisant pour « ' . $product['nom_produit'] . ' ».');
        $unit = product_price_after_discount($product);
        $lineTotal = round($unit * $quantity, 2);
        $total += $lineTotal;
        $lineItems[] = ['name' => $product['nom_produit'], 'amount' => (int) round($unit * 100), 'quantity' => $quantity];
    }

    $checkoutToken = bin2hex(random_bytes(32));
    $orderInsert = $pdo->prepare('INSERT INTO commande (id_client, total, checkout_token, statut) VALUES (?, ?, ?, ?)');
    $orderInsert->execute([$userId, number_format($total, 2, '.', ''), $checkoutToken, 'en_attente_paiement']);
    $orderId = (int) $pdo->lastInsertId();

    $lineInsert = $pdo->prepare('INSERT INTO ligne_commande (id_produit, id_commande, prix, quantite, total) VALUES (?, ?, ?, ?, ?)');
    $paymentInsert = $pdo->prepare("INSERT INTO paiement (id_utilisateur, id_produit, id_commande, montant, mode_paiement, statut, idempotency_key, devise)
        VALUES (?, ?, ?, ?, 'carte_bancaire', 'en_attente', ?, 'MAD')");
    $stockUpdate = $pdo->prepare('UPDATE produit SET stock = stock - ? WHERE id_produit = ? AND stock >= ?');

    foreach ($products as $product) {
        $id = (int) $product['id_produit'];
        $quantity = (int) $items[$id];
        $unit = product_price_after_discount($product);
        $lineTotal = round($unit * $quantity, 2);
        $lineInsert->execute([$id, $orderId, number_format($unit, 2, '.', ''), $quantity, number_format($lineTotal, 2, '.', '')]);
        $paymentKey = 'stripe_' . $checkoutToken . '_product_' . $id;
        $paymentInsert->execute([$userId, $id, $orderId, number_format($lineTotal, 2, '.', ''), $paymentKey]);
        $stockUpdate->execute([$quantity, $id, $quantity]);
        if ($stockUpdate->rowCount() !== 1) throw new DomainException('Le stock a changé pendant le paiement.');
    }

    $scheme = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' ? 'https' : 'http';
    $base = $scheme . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\');
    $fields = [
        'mode' => 'payment',
        'success_url' => $base . '/card_success.php?session_id={CHECKOUT_SESSION_ID}',
        'cancel_url' => $base . '/card_cancel.php?order=' . $orderId,
        'client_reference_id' => (string) $orderId,
        'metadata[order_id]' => (string) $orderId,
        'metadata[checkout_token]' => $checkoutToken,
    ];
    foreach ($lineItems as $i => $item) {
        $fields["line_items[$i][price_data][currency]"] = 'mad';
        $fields["line_items[$i][price_data][unit_amount]"] = (string) $item['amount'];
        $fields["line_items[$i][price_data][product_data][name]"] = $item['name'];
        $fields["line_items[$i][quantity]"] = (string) $item['quantity'];
    }

    $session = stripe_request('POST', '/checkout/sessions', $fields, 'checkout_' . $checkoutToken);
    if (empty($session['id']) || empty($session['url'])) throw new RuntimeException('Le prestataire n’a pas fourni de page de paiement.');

    $updatePayment = $pdo->prepare("UPDATE paiement SET provider_checkout_id = ? WHERE id_commande = ?");
    $updatePayment->execute([$session['id'], $orderId]);
    $pdo->commit();
    $_SESSION['panier'] = [];
    $_SESSION['checkout_token'] = bin2hex(random_bytes(32));
    header('Location: ' . $session['url']);
    exit;
} catch (Throwable $exception) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log('Card checkout failed: ' . $exception->getMessage());
    set_flash('danger', 'Le paiement par carte n’a pas pu être initialisé. ' . (string) $exception->getMessage());
    redirect_to('paiement.php');
}
