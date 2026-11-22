<?php
require_once __DIR__ . '/includes/app.php';
require_once __DIR__ . '/includes/payment.php';
require_login();

$items = cart_items();
if ($items === []) {
    set_flash('warning', 'Votre panier est vide.');
    redirect_to('panier.php');
}

$productIds = array_keys($items);
$placeholders = implode(',', array_fill(0, count($productIds), '?'));
$productQuery = $pdo->prepare(
    "SELECT id_produit, nom_produit, prix, discount, stock, image
     FROM produit WHERE id_produit IN ({$placeholders}) ORDER BY nom_produit"
);
$productQuery->execute($productIds);
$products = $productQuery->fetchAll();

if (count($products) !== count($items)) {
    set_flash('warning', 'Une ou plusieurs motos ne sont plus disponibles. Vérifiez votre panier.');
    redirect_to('panier.php');
}

$total = 0.0;
foreach ($products as $product) {
    $productId = (int) $product['id_produit'];
    $quantity = $items[$productId];
    if ($quantity > (int) $product['stock']) {
        set_flash(
            'warning',
            'Stock insuffisant pour « ' . $product['nom_produit'] . ' » : '
            . (int) $product['stock'] . ' disponible(s).'
        );
        redirect_to('panier.php');
    }
    $total += round(product_price_after_discount($product) * $quantity, 2);
}
?>
<!doctype html>
<html lang="fr">
<head>
    <?php include __DIR__ . '/head.php'; ?>
    <title>Paiement à la livraison</title>
</head>
<body>
<?php include __DIR__ . '/navigation.php'; ?>
<main class="container py-4">
    <h1 class="h3 mb-4">Confirmer ma commande</h1>
    <p>Le paiement sera effectué à la livraison. Aucun paiement en ligne ne sera demandé.</p>
    <div class="table-responsive">
        <table class="table">
            <thead>
            <tr><th>Moto</th><th>Prix unitaire</th><th>Quantité</th><th>Sous-total</th></tr>
            </thead>
            <tbody>
            <?php foreach ($products as $product):
                $quantity = $items[(int) $product['id_produit']];
                $unitPrice = product_price_after_discount($product);
                $lineTotal = round($unitPrice * $quantity, 2);
                ?>
                <tr>
                    <td>
                        <?php if (!empty($product['image'])): ?>
                            <img width="80" src="<?= h($product['image']) ?>" alt="<?= h($product['nom_produit']) ?>">
                        <?php endif; ?>
                        <?= h($product['nom_produit']) ?>
                    </td>
                    <td><?= number_format($unitPrice, 2, ',', ' ') ?> MAD</td>
                    <td><?= $quantity ?></td>
                    <td><?= number_format($lineTotal, 2, ',', ' ') ?> MAD</td>
                </tr>
            <?php endforeach; ?>
            </tbody>
            <tfoot>
            <tr><th colspan="3" class="text-end">Total à payer à la livraison</th>
                <th><?= number_format($total, 2, ',', ' ') ?> MAD</th></tr>
            </tfoot>
        </table>
    </div>
    <p><strong>Modes disponibles :</strong> Paiement à la livraison ou paiement en ligne.</p>
    <form method="post" action="panier.php" class="d-inline">
        <?= csrf_field() ?>
        <button type="submit" class="btn btn-success" name="commander" value="1">
            Confirmer la commande à la livraison
        </button>
    </form>
    <?php if (payment_provider() === 'simulation'): ?>
    <form method="post" action="simulation_checkout.php" class="d-inline">
        <?= csrf_field() ?>
        <button type="submit" class="btn btn-primary">
            Tester le paiement Visa / Mastercard
        </button>
    </form>
    <?php elseif (payment_provider() === 'stripe' && stripe_secret_key() !== ''): ?>
    <form method="post" action="card_checkout.php" class="d-inline">
        <?= csrf_field() ?>
        <button type="submit" class="btn btn-primary">
            Payer par carte Visa / Mastercard
        </button>
    </form>
    <?php else: ?>
    <button type="button" class="btn btn-outline-secondary" disabled>Paiement en ligne non configuré</button>
    <?php endif; ?>
    <a href="panier.php" class="btn btn-outline-secondary">Retour au panier</a>
</main>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
