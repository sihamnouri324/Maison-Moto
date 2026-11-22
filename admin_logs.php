<?php
require_once __DIR__ . '/includes/app.php';
require_super_admin();
$logs = $pdo->query('SELECT j.id, j.action, j.details, j.id_cible, j.adresse_ip, j.date_creation, u.nom
    FROM journal_admin j LEFT JOIN utilisateur u ON u.id = j.id_admin
    ORDER BY j.date_creation DESC, j.id DESC LIMIT 500')->fetchAll();
?>
<!doctype html><html lang="fr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Journal d’activité</title><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"></head><body><?php include __DIR__ . '/includes/navbar.php'; ?><main class="container py-4"><a href="admin.php" class="btn btn-outline-secondary mb-3">← Dashboard</a><h1>Journal d’activité</h1><div class="table-responsive"><table class="table"><thead><tr><th>Date</th><th>Administrateur</th><th>Action</th><th>Détails</th><th>Cible</th><th>IP</th></tr></thead><tbody><?php foreach ($logs as $log): ?><tr><td><?= h($log['date_creation']) ?></td><td><?= h($log['nom']) ?></td><td><?= h($log['action']) ?></td><td><?= h($log['details']) ?></td><td><?= h($log['id_cible']) ?></td><td><?= h($log['adresse_ip']) ?></td></tr><?php endforeach; ?></tbody></table></div></main></body></html>
