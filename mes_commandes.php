<?php
require_once __DIR__ . '/includes/app.php';
require_login();

$statusFilter = $_GET['statut'] ?? 'all';
if (!is_string($statusFilter) || !in_array($statusFilter, ['all', 'pending', 'confirmed'], true)) {
    $statusFilter = 'all';
}
$statusCondition = $statusFilter === 'pending' ? ' AND c.valide = 0'
    : ($statusFilter === 'confirmed' ? ' AND c.valide = 1' : '');
$query = $pdo->prepare(
    'SELECT c.id, c.total, c.date_creation, c.valide,
            (SELECT paiement.statut FROM paiement
             WHERE paiement.id_commande = c.id ORDER BY paiement.id LIMIT 1) AS statut_paiement,
            lc.id_produit, lc.prix, lc.quantite, lc.total AS total_ligne, p.nom_produit
     FROM commande c
     LEFT JOIN ligne_commande lc ON lc.id_commande = c.id
     LEFT JOIN produit p ON p.id_produit = lc.id_produit
     WHERE c.id_client = ?'
    . $statusCondition
    . ' ORDER BY c.date_creation DESC, c.id DESC, lc.id'
);
$query->execute([(int) current_user()['id']]);
$rows = $query->fetchAll();
$orders = [];
foreach ($rows as $row) {
    $orderId = (int) $row['id'];
    if (!isset($orders[$orderId])) {
        $orders[$orderId] = [
            'total' => $row['total'],
            'date' => $row['date_creation'],
            'valide' => $row['valide'],
            'statut_paiement' => $row['statut_paiement'],
            'lines' => [],
        ];
    }
    if ($row['id_produit'] !== null) {
        $orders[$orderId]['lines'][] = $row;
    }
}
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Mes commandes | Maison Moto</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
<?php include __DIR__ . '/includes/navbar.php'; ?>
<main class="container">
    <header class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
        <div>
            <p class="text-uppercase small fw-bold mb-1" style="color: var(--color-secondary)">Votre historique</p>
            <h1 class="mb-0">Mes commandes</h1>
        </div>
        <form method="get" class="d-flex align-items-center gap-2">
            <label class="form-label mb-0" for="order-status">Afficher</label>
            <select class="form-select" id="order-status" name="statut" onchange="this.form.submit()">
                <option value="all" <?= $statusFilter === 'all' ? 'selected' : '' ?>>Toutes</option>
                <option value="pending" <?= $statusFilter === 'pending' ? 'selected' : '' ?>>En attente</option>
                <option value="confirmed" <?= $statusFilter === 'confirmed' ? 'selected' : '' ?>>Validées</option>
            </select>
        </form>
    </header>
    <?php if ($orders === []): ?>
        <div class="card p-4">
            <h2 class="h5">Aucune commande dans cette sélection</h2>
            <p class="text-secondary">Vos commandes enregistrées apparaîtront ici.</p>
            <a class="btn btn-primary align-self-start" href="voirarticle.php">Découvrir le catalogue</a>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead>
                <tr>
                    <th>Commande</th><th>Date</th><th>Produits</th><th>Total</th>
                    <th>Statut</th><th>Paiement</th><th></th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($orders as $orderId => $order): ?>
                    <tr>
                        <th scope="row">#<?= (int) $orderId ?></th>
                        <td><?= h($order['date']) ?></td>
                        <td>
                            <?php foreach ($order['lines'] as $line): ?>
                                <div><?= h($line['nom_produit'] ?? 'Moto supprimée') ?> × <?= (int) $line['quantite'] ?>
                                    — <?= number_format((float) $line['total_ligne'], 2, ',', ' ') ?> MAD</div>
                            <?php endforeach; ?>
                        </td>
                        <td class="text-nowrap"><?= number_format((float) $order['total'], 2, ',', ' ') ?> MAD</td>
                        <td>
                            <span class="badge <?= (int) $order['valide'] === 1 ? 'text-bg-success' : 'text-bg-warning' ?>">
                                <?= (int) $order['valide'] === 1 ? 'Validée' : 'En attente' ?>
                            </span>
                        </td>
                        <td><?= ($order['statut_paiement'] ?? '') === 'en_attente'
                            ? 'À la livraison'
                            : h($order['statut_paiement'] ?? 'Indisponible') ?></td>
                        <td><a class="btn btn-sm btn-outline-primary"
                               href="confirmation_commande.php?id=<?= (int) $orderId ?>">Voir les détails</a></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</main>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
