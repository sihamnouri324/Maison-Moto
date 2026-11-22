<?php
require_once __DIR__ . '/includes/app.php';
require_once __DIR__ . '/includes/payment.php';
require_super_admin();

$error = null;
$flash = take_flash();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf();
    $orderId = filter_var($_POST['order_id'] ?? null, FILTER_VALIDATE_INT);
    if (!$orderId || $orderId < 1) {
        http_response_code(400);
        exit('Commande invalide.');
    }
    $q = $pdo->prepare('SELECT provider_payment_id FROM paiement WHERE id_commande = ? AND provider_payment_id IS NOT NULL AND provider_payment_id <> ? LIMIT 1');
    $q->execute([(int) $orderId, '']);
    $paymentIntent = $q->fetchColumn();
    if (!$paymentIntent) {
        $error = 'Aucun paiement Stripe associé à cette commande.';
    } else {
        try {
            stripe_request('POST', '/refunds', ['payment_intent' => (string) $paymentIntent], 'refund_' . $orderId);
            $pdo->prepare("UPDATE paiement SET statut = 'remboursé' WHERE id_commande = ?")->execute([(int) $orderId]);
            $pdo->prepare("UPDATE commande SET statut = 'remboursé' WHERE id = ?")->execute([(int) $orderId]);
            log_admin_activity('refund', 'Remboursement demandé.', (int) $orderId);
            set_flash('success', 'Demande de remboursement envoyée au prestataire.');
            redirect_to('admin_transactions.php');
        } catch (Throwable $exception) {
            $error = 'Remboursement impossible: ' . $exception->getMessage();
            error_log('Refund failed: ' . $exception->getMessage());
        }
    }
}

$payments = $pdo->query(
    'SELECT pa.id, pa.id_commande, pa.montant, pa.mode_paiement, pa.statut, pa.provider_payment_id,
            pa.provider_checkout_id, pa.idempotency_key, pa.date_creation, u.nom, u.email
     FROM paiement pa INNER JOIN utilisateur u ON u.id = pa.id_utilisateur
     ORDER BY pa.date_creation DESC, pa.id DESC'
)->fetchAll();
?>
<!doctype html><html lang="fr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Transactions</title><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"></head>
<body><?php include __DIR__ . '/includes/navbar.php'; ?><main class="container py-4"><a href="admin.php" class="btn btn-outline-secondary mb-3">← Dashboard</a><h1>Transactions</h1>
<?php if ($error): ?><div class="alert alert-danger"><?= h($error) ?></div><?php endif; ?><?php if ($flash): ?><div class="alert alert-<?= h($flash['type']) ?>"><?= h($flash['message']) ?></div><?php endif; ?>
<div class="table-responsive"><table class="table align-middle"><thead><tr><th>Date</th><th>Commande</th><th>Client</th><th>Montant</th><th>Mode</th><th>Statut</th><th>Prestataire</th><th>Action</th></tr></thead><tbody>
<?php foreach ($payments as $payment): ?><tr><td><?= h($payment['date_creation']) ?></td><td>#<?= (int) $payment['id_commande'] ?></td><td><?= h($payment['nom']) ?><br><small><?= h($payment['email']) ?></small></td><td><?= number_format((float) $payment['montant'], 2, ',', ' ') ?> MAD</td><td><?= h($payment['mode_paiement']) ?></td><td><?= h($payment['statut']) ?></td><td><small><?= h($payment['provider_payment_id'] ?: $payment['provider_checkout_id']) ?></small></td><td><?php if ($payment['statut'] === 'payé' && !empty($payment['provider_payment_id'])): ?><form method="post" onsubmit="return confirm('Rembourser intégralement cette commande ?')"><?= csrf_field() ?><input type="hidden" name="order_id" value="<?= (int) $payment['id_commande'] ?>"><button class="btn btn-sm btn-danger">Rembourser</button></form><?php endif; ?></td></tr><?php endforeach; ?>
</tbody></table></div></main></body></html>
