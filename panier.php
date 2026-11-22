<?php
require_once __DIR__ . '/includes/app.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf();

    if (isset($_POST['vider'])) {
        $_SESSION['panier'] = [];
        set_flash('success', 'Votre panier a été vidé.');
        redirect_to('panier.php');
    }

    if (isset($_POST['commander'])) {
        require_login();
        $items = cart_items();
        if ($items === []) {
            set_flash('warning', 'Votre panier est vide.');
            redirect_to('panier.php');
        }

        if (!isset($_SESSION['checkout_token'])) {
            $_SESSION['checkout_token'] = bin2hex(random_bytes(32));
        }
        $checkoutToken = $_SESSION['checkout_token'];
        $userId = (int) current_user()['id'];
        $productIds = array_keys($items);
        sort($productIds, SORT_NUMERIC);
        $placeholders = implode(',', array_fill(0, count($productIds), '?'));

        try {
            $pdo->beginTransaction();

            $existingOrder = $pdo->prepare(
                'SELECT id, id_client FROM commande WHERE checkout_token = ? FOR UPDATE'
            );
            $existingOrder->execute([$checkoutToken]);
            $existingOrderRow = $existingOrder->fetch();
            if ($existingOrderRow !== false) {
                if ((int) $existingOrderRow['id_client'] === $userId) {
                    $pdo->rollBack();
                    $_SESSION['panier'] = [];
                    $_SESSION['checkout_token'] = bin2hex(random_bytes(32));
                    header('Location: confirmation_commande.php?id=' . (int) $existingOrderRow['id']);
                    exit;
                }
                $checkoutToken = bin2hex(random_bytes(32));
                $_SESSION['checkout_token'] = $checkoutToken;
            }

            $productQuery = $pdo->prepare(
                "SELECT id_produit, nom_produit, prix, discount, stock, image
                 FROM produit WHERE id_produit IN ({$placeholders})
                 ORDER BY id_produit FOR UPDATE"
            );
            $productQuery->execute($productIds);
            $products = $productQuery->fetchAll();
            if (count($products) !== count($items)) {
                throw new DomainException('Un ou plusieurs produits ne sont plus disponibles. Vérifiez votre panier.');
            }

            $total = 0.0;
            foreach ($products as $product) {
                $quantity = $items[(int) $product['id_produit']];
                if ($quantity > (int) $product['stock']) {
                    throw new DomainException(
                        'Stock insuffisant pour « ' . $product['nom_produit'] . ' » : '
                        . (int) $product['stock'] . ' disponible(s).'
                    );
                }
                $total += round(product_price_after_discount($product) * $quantity, 2);
            }

            $orderInsert = $pdo->prepare(
                'INSERT INTO commande (id_client, total, checkout_token) VALUES (?, ?, ?)'
            );
            $orderInsert->execute([$userId, number_format($total, 2, '.', ''), $checkoutToken]);
            $orderId = (int) $pdo->lastInsertId();

            $lineInsert = $pdo->prepare(
                'INSERT INTO ligne_commande (id_produit, id_commande, prix, quantite, total)
                 VALUES (?, ?, ?, ?, ?)'
            );
            $paymentInsert = $pdo->prepare(
                'INSERT INTO paiement (id_utilisateur, id_produit, id_commande, montant, mode_paiement, statut)
                 VALUES (?, ?, ?, ?, ?, ?)'
            );
            $stockUpdate = $pdo->prepare(
                'UPDATE produit SET stock = stock - ? WHERE id_produit = ? AND stock >= ?'
            );
            foreach ($products as $product) {
                $productId = (int) $product['id_produit'];
                $quantity = $items[$productId];
                $unitPrice = product_price_after_discount($product);
                $lineTotal = round($unitPrice * $quantity, 2);
                $lineInsert->execute([
                    $productId,
                    $orderId,
                    number_format($unitPrice, 2, '.', ''),
                    $quantity,
                    number_format($lineTotal, 2, '.', ''),
                ]);
                $paymentInsert->execute([
                    $userId,
                    $productId,
                    $orderId,
                    number_format($lineTotal, 2, '.', ''),
                    'paiement_a_la_livraison',
                    'en_attente',
                ]);
                $stockUpdate->execute([$quantity, $productId, $quantity]);
                if ($stockUpdate->rowCount() !== 1) {
                    throw new DomainException('Le stock a changé pendant la commande. Réessayez.');
                }
            }

            $pdo->commit();
            $_SESSION['panier'] = [];
            $_SESSION['checkout_token'] = bin2hex(random_bytes(32));
            header('Location: confirmation_commande.php?id=' . $orderId);
            exit;
        } catch (DomainException $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            set_flash('danger', $exception->getMessage());
            redirect_to('panier.php');
        } catch (PDOException $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $driverError = $exception->errorInfo[1] ?? null;
            if ($exception->getCode() === '23000' && $driverError === 1062) {
                $duplicateOrder = $pdo->prepare(
                    'SELECT id, id_client FROM commande WHERE checkout_token = ?'
                );
                $duplicateOrder->execute([$checkoutToken]);
                $duplicateOrderRow = $duplicateOrder->fetch();
                if ($duplicateOrderRow !== false && (int) $duplicateOrderRow['id_client'] === $userId) {
                    $_SESSION['panier'] = [];
                    $_SESSION['checkout_token'] = bin2hex(random_bytes(32));
                    header('Location: confirmation_commande.php?id=' . (int) $duplicateOrderRow['id']);
                    exit;
                }
            }
            error_log('Order checkout failed: ' . $exception->getMessage());
            set_flash('danger', 'La commande n’a pas pu être enregistrée. Réessayez dans un instant.');
            redirect_to('panier.php');
        }
    }
}

$items = cart_items();
$products = [];
$total = 0.0;
if ($items !== []) {
    $productIds = array_keys($items);
    $placeholders = implode(',', array_fill(0, count($productIds), '?'));
    $productQuery = $pdo->prepare(
        "SELECT id_produit, nom_produit, prix, discount, stock, image
         FROM produit WHERE id_produit IN ({$placeholders}) ORDER BY nom_produit"
    );
    $productQuery->execute($productIds);
    $products = $productQuery->fetchAll();
    $availableIds = array_fill_keys(
        array_map(static fn(array $product): int => (int) $product['id_produit'], $products),
        true
    );
    $removedItems = count($items) - count(array_intersect_key($items, $availableIds));
    if ($removedItems > 0) {
        $items = array_intersect_key($items, $availableIds);
        $_SESSION['panier'] = $items;
        if (!isset($_SESSION['flash'])) {
            set_flash('warning', 'Les motos supprimées du catalogue ont été retirées du panier.');
        }
    }
    foreach ($products as $product) {
        $total += round(
            product_price_after_discount($product) * ($items[(int) $product['id_produit']] ?? 0),
            2
        );
    }
}
$flash = take_flash();
?>
<!doctype html>
<html lang="fr">
<head>
    <?php include __DIR__ . '/head.php'; ?>
    <title>Mon panier</title>
</head>
<body>
<?php include __DIR__ . '/navigation.php'; ?>
<div class="container py-2">
    <h4>Panier (<?= count($items) ?>)</h4>
    <?php if ($flash !== null): ?>
        <div class="alert alert-<?= h($flash['type']) ?>" role="status"><?= h($flash['message']) ?></div>
    <?php endif; ?>

    <?php if ($items === [] || $products === []): ?>
        <div class="alert alert-warning" role="alert">Votre panier est vide !</div>
        <a class="btn btn-primary" href="voirarticle.php">Continuer mes achats</a>
    <?php else: ?>
        <div class="container">
            <div class="row">
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                        <tr>
                            <th scope="col">#</th>
                            <th scope="col">Image</th>
                            <th scope="col">Libelle</th>
                            <th scope="col">Quantité</th>
                            <th scope="col">Prix</th>
                            <th scope="col">Total</th>
                            <th scope="col">Opérations</th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($products as $product):
                            $productId = (int) $product['id_produit'];
                            $quantity = $items[$productId] ?? 0;
                            $unitPrice = product_price_after_discount($product);
                            $lineTotal = round($unitPrice * $quantity, 2);
                            ?>
                            <tr>
                                <td><?= $productId ?></td>
                                <td>
                                    <?php if (!empty($product['image'])): ?>
                                        <img width="80px" src="<?= h($product['image']) ?>"
                                             alt="<?= h($product['nom_produit']) ?>">
                                    <?php endif; ?>
                                </td>
                                <td><?= h($product['nom_produit']) ?></td>
                                <td>
                                    <form method="post" class="counter d-flex" action="ajouter_panier.php">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="id_produit" value="<?= $productId ?>">
                                        <input type="hidden" name="action" value="modifier">
                                        <input type="hidden" name="retour" value="panier.php">
                                        <input class="form-control" value="<?= $quantity ?>" type="number"
                                               name="quantite" min="1" max="<?= (int) $product['stock'] ?>" required>
                                        <button class="btn btn-success btn-sm" type="submit">Modifier</button>
                                    </form>
                                </td>
                                <td><?= number_format($unitPrice, 2, ',', ' ') ?> MAD</td>
                                <td><?= number_format($lineTotal, 2, ',', ' ') ?> MAD</td>
                                <td>
                                    <form method="post" action="supprimerpanier.php">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="id_produit" value="<?= $productId ?>">
                                        <button class="btn btn-danger btn-sm" type="submit">Supprimer</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                        <tfoot>
                        <tr>
                            <td colspan="5" align="right"><strong>Total</strong></td>
                            <td colspan="2"><?= number_format($total, 2, ',', ' ') ?> MAD</td>
                        </tr>
                        <tr>
                            <td colspan="7" align="right">
                                <a href="voirarticle.php" class="btn btn-primary">Continuer mes achats</a>
                                <form method="post" class="d-inline"
                                      onsubmit="return confirm('Voulez vous vraiment vider le panier ?')">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn btn-danger" name="vider" value="1">Vider le panier</button>
                                </form>
                                <a href="paiement.php" class="btn btn-success">Passer la commande</a>
                            </td>
                        </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
