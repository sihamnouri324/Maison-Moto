<?php
require_once __DIR__ . '/includes/app.php';
require_admin();

$stats = [
    'ventes' => (float) $pdo->query("SELECT COALESCE(SUM(total),0) FROM commande WHERE valide = 1")->fetchColumn(),
    'commandes' => (int) $pdo->query('SELECT COUNT(*) FROM commande')->fetchColumn(),
    'produits' => (int) $pdo->query('SELECT COUNT(*) FROM produit')->fetchColumn(),
    'clients' => (int) $pdo->query("SELECT COUNT(*) FROM utilisateur WHERE role = 'client'")->fetchColumn(),
];
$recentPayments = $pdo->query(
    'SELECT pa.id, pa.id_commande, pa.montant, pa.mode_paiement, pa.statut, pa.date_creation,
            u.nom
     FROM paiement pa INNER JOIN utilisateur u ON u.id = pa.id_utilisateur
     ORDER BY pa.date_creation DESC, pa.id DESC LIMIT 8'
)->fetchAll();
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Dashboard Administration</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
<?php include __DIR__ . '/includes/navbar.php'; ?>
<main class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div><p class="text-uppercase small mb-1">Administration</p><h1>Dashboard</h1></div>
        <?php if (is_super_admin()): ?><span class="badge text-bg-danger">Super Admin</span><?php endif; ?>
    </div>
    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-lg-3"><div class="card p-3"><small>Chiffre d'affaires validé</small><h2 class="h4 mb-0"><?= number_format($stats['ventes'], 2, ',', ' ') ?> MAD</h2></div></div>
        <div class="col-sm-6 col-lg-3"><div class="card p-3"><small>Commandes</small><h2 class="h4 mb-0"><?= $stats['commandes'] ?></h2></div></div>
        <div class="col-sm-6 col-lg-3"><div class="card p-3"><small>Produits</small><h2 class="h4 mb-0"><?= $stats['produits'] ?></h2></div></div>
        <div class="col-sm-6 col-lg-3"><div class="card p-3"><small>Clients</small><h2 class="h4 mb-0"><?= $stats['clients'] ?></h2></div></div>
    </div>
    <div class="row g-3 mb-4">
        <div class="col-md-4"><a class="btn btn-primary w-100" href="commande.php">Gérer les commandes</a></div>
        <div class="col-md-4"><a class="btn btn-primary w-100" href="admin_transactions.php">Transactions et remboursements</a></div>
        <?php if (is_super_admin()): ?>
        <div class="col-md-4"><a class="btn btn-dark w-100" href="admin_users.php">Gérer tous les utilisateurs</a></div>
        <?php endif; ?>
        <div class="col-md-4"><a class="btn btn-outline-primary w-100" href="ajouter.php">Ajouter un produit</a></div>
        <div class="col-md-4"><a class="btn btn-outline-primary w-100" href="gestion_categories.php">Gérer les catégories</a></div>
        <div class="col-md-4"><a class="btn btn-outline-primary w-100" href="listemoto.php">Gérer les produits</a></div>
        <?php if (is_super_admin()): ?>
        <div class="col-md-4"><a class="btn btn-outline-dark w-100" href="admin_settings.php">Paramètres plateforme</a></div>
        <div class="col-md-4"><a class="btn btn-outline-dark w-100" href="admin_logs.php">Journal d’activité</a></div>
        <?php endif; ?>
    </div>
    <h2 class="h4">Derniers paiements</h2>
    <div class="table-responsive"><table class="table align-middle"><thead><tr><th>Commande</th><th>Client</th><th>Montant</th><th>Mode</th><th>Statut</th><th>Date</th></tr></thead><tbody>
    <?php foreach ($recentPayments as $payment): ?><tr><td>#<?= (int) $payment['id_commande'] ?></td><td><?= h($payment['nom']) ?></td><td><?= number_format((float) $payment['montant'], 2, ',', ' ') ?> MAD</td><td><?= h($payment['mode_paiement']) ?></td><td><?= h($payment['statut']) ?></td><td><?= h($payment['date_creation']) ?></td></tr><?php endforeach; ?>
    </tbody></table></div>
</main>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
