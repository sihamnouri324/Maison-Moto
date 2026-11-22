<?php
require_once __DIR__ . '/includes/app.php';
require_admin();
$rawId = $_GET['id'] ?? null;
$order = null;
$lines = [];
if ($rawId !== null) {
    if (!is_string($rawId) || filter_var($rawId, FILTER_VALIDATE_INT) === false || (int) $rawId < 1) {
        http_response_code(400);
        exit('Identifiant de commande invalide.');
    }
    $query = $pdo->prepare(
        'SELECT c.id, c.id_client, c.total, c.date_creation, c.valide, u.nom, u.login, u.email
         FROM commande c INNER JOIN utilisateur u ON u.id = c.id_client
         WHERE c.id = ?'
    );
    $query->execute([(int) $rawId]);
    $order = $query->fetch();
    if ($order === false) {
        http_response_code(404);
        exit('Commande introuvable.');
    }
    $lineQuery = $pdo->prepare(
        'SELECT lc.id, lc.prix, lc.quantite, lc.total, p.nom_produit
         FROM ligne_commande lc LEFT JOIN produit p ON p.id_produit = lc.id_produit
         WHERE lc.id_commande = ? ORDER BY lc.id'
    );
    $lineQuery->execute([(int) $rawId]);
    $lines = $lineQuery->fetchAll();
} else {
    $orders = $pdo->query(
        'SELECT c.id, c.total, c.date_creation, c.valide, u.nom, u.login
         FROM commande c INNER JOIN utilisateur u ON u.id = c.id_client
         ORDER BY c.date_creation DESC, c.id DESC'
    )->fetchAll();
}
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Administration des commandes</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
<?php include __DIR__ . '/includes/navbar.php'; ?>
<main class="container py-4">
    <?php if ($order === null): ?>
        <h1 class="mb-4">Commandes clients</h1>
        <div class="table-responsive">
            <table class="table table-striped table-hover">
                <thead><tr><th>N°</th><th>Client</th><th>Date</th><th>Total</th><th>Statut</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($orders as $row): ?>
                    <tr>
                        <td><?= (int) $row['id'] ?></td>
                        <td><?= h($row['nom'] . ' (' . $row['login'] . ')') ?></td>
                        <td><?= h($row['date_creation']) ?></td>
                        <td><?= number_format((float) $row['total'], 2, ',', ' ') ?> MAD</td>
                        <td><?= (int) $row['valide'] === 1 ? 'Validée' : 'En attente' ?></td>
                        <td><a class="btn btn-sm btn-primary" href="commande.php?id=<?= (int) $row['id'] ?>">Détails</a></td>
                    </tr>
                <?php endforeach; ?>
                <?php if ($orders === []): ?><tr><td colspan="6">Aucune commande.</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <a href="commande.php" class="btn btn-outline-secondary mb-3">← Toutes les commandes</a>
        <h1>Commande n°<?= (int) $order['id'] ?></h1>
        <p>Client : <?= h($order['nom'] . ' (' . $order['email'] . ')') ?></p>
        <p>Date : <?= h($order['date_creation']) ?> · Total : <strong><?= number_format((float) $order['total'], 2, ',', ' ') ?> MAD</strong></p>
        <p>Statut : <?= (int) $order['valide'] === 1 ? 'Validée' : 'En attente' ?></p>
        <div class="table-responsive">
            <table class="table table-striped table-hover">
                <thead><tr><th>Moto</th><th>Prix unitaire</th><th>Quantité</th><th>Total</th></tr></thead>
                <tbody>
                <?php foreach ($lines as $line): ?>
                    <tr>
                        <td><?= h($line['nom_produit'] ?? 'Moto indisponible') ?></td>
                        <td><?= number_format((float) $line['prix'], 2, ',', ' ') ?> MAD</td>
                        <td><?= (int) $line['quantite'] ?></td>
                        <td><?= number_format((float) $line['total'], 2, ',', ' ') ?> MAD</td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <form method="post" action="validercom.php" class="d-inline">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= (int) $order['id'] ?>">
            <input type="hidden" name="etat" value="<?= (int) $order['valide'] === 1 ? 0 : 1 ?>">
            <button class="btn btn-<?= (int) $order['valide'] === 1 ? 'outline-danger' : 'success' ?>" type="submit">
                <?= (int) $order['valide'] === 1 ? 'Annuler la validation' : 'Valider la commande' ?>
            </button>
        </form>
    <?php endif; ?>
</main>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
