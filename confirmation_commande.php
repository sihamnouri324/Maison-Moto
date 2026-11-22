<?php
require_once __DIR__ . '/includes/app.php';
require_login();

$rawId = $_GET['id'] ?? null;
if (!is_string($rawId) || filter_var($rawId, FILTER_VALIDATE_INT) === false || (int) $rawId < 1) {
    http_response_code(400);
    exit('Identifiant de commande invalide.');
}

$orderQuery = $pdo->prepare(
    'SELECT id, total, date_creation FROM commande WHERE id = ? AND id_client = ?'
);
$orderQuery->execute([(int) $rawId, (int) current_user()['id']]);
$order = $orderQuery->fetch();
if ($order === false) {
    http_response_code(404);
    exit('Commande introuvable.');
}

$lineQuery = $pdo->prepare(
    'SELECT lc.prix, lc.quantite, lc.total, p.nom_produit
     FROM ligne_commande lc LEFT JOIN produit p ON p.id_produit = lc.id_produit
     WHERE lc.id_commande = ? ORDER BY lc.id'
);
$lineQuery->execute([(int) $rawId]);
$lines = $lineQuery->fetchAll();

$paymentQuery = $pdo->prepare(
    'SELECT mode_paiement, statut FROM paiement WHERE id_commande = ? ORDER BY id LIMIT 1'
);
$paymentQuery->execute([(int) $rawId]);
$payment = $paymentQuery->fetch();
?>
<!doctype html>
<html lang="fr">
<head>
    <?php include __DIR__ . '/head.php'; ?>
    <title>Confirmation de commande</title>
</head>
<body>
<?php include __DIR__ . '/navigation.php'; ?>
<main class="container py-4">
    <div class="alert alert-success" role="status">
        <h1 class="h3">Commande confirmée</h1>
        <p class="mb-0">Votre commande n°<?= (int) $order['id'] ?> a bien été enregistrée.</p>
    </div>
    <p>Date : <?= h($order['date_creation']) ?></p>
    <div class="table-responsive">
        <table class="table">
            <thead><tr><th>Moto</th><th>Prix unitaire</th><th>Quantité</th><th>Sous-total</th></tr></thead>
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
            <tfoot>
            <tr><th colspan="3" class="text-end">Total</th>
                <th><?= number_format((float) $order['total'], 2, ',', ' ') ?> MAD</th></tr>
            </tfoot>
        </table>
    </div>
    <p><strong>Mode de paiement :</strong>
        <?= ($payment['mode_paiement'] ?? '') === 'paiement_a_la_livraison'
            ? 'Paiement à la livraison'
            : (($payment['mode_paiement'] ?? '') === 'carte_bancaire' ? 'Carte bancaire Visa / Mastercard'
            : (($payment['mode_paiement'] ?? '') === 'simulation_carte' ? 'Carte bancaire — simulation Visa / Mastercard' : 'Informations de paiement indisponibles')) ?>
    </p>
    <p><strong>Statut du paiement :</strong>
        <?= h(match ($payment['statut'] ?? '') {
            'en_attente' => 'En attente de paiement à la livraison',
            'payé' => 'Payé',
            'en_attente_paiement' => 'En attente de confirmation',
            'refusé' => 'Refusé',
            'annule' => 'Annulé',
            'remboursé' => 'Remboursé',
            default => 'Non disponible',
        }) ?>
    </p>
    <a href="mes_commandes.php" class="btn btn-primary">Voir mes commandes</a>
    <a href="voirarticle.php" class="btn btn-outline-secondary">Continuer mes achats</a>
</main>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
