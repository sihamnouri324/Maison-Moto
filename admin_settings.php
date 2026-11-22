<?php
require_once __DIR__ . '/includes/app.php';
require_super_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf();
    $allowed = ['nom_plateforme','devise','email_contact'];
    $upsert = $pdo->prepare('INSERT INTO parametres_plateforme (cle, valeur) VALUES (?, ?) ON DUPLICATE KEY UPDATE valeur = VALUES(valeur)');
    foreach ($allowed as $key) {
        $value = trim((string) ($_POST[$key] ?? ''));
        $upsert->execute([$key, $value]);
    }
    log_admin_activity('update_settings', 'Paramètres de plateforme modifiés.');
    set_flash('success', 'Paramètres enregistrés.');
    redirect_to('admin_settings.php');
}
$rows = $pdo->query('SELECT cle, valeur FROM parametres_plateforme')->fetchAll();
$settings = [];
foreach ($rows as $row) $settings[$row['cle']] = $row['valeur'];
$flash = take_flash();
?>
<!doctype html><html lang="fr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Paramètres</title><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"></head><body><?php include __DIR__ . '/includes/navbar.php'; ?><main class="container py-4"><a href="admin.php" class="btn btn-outline-secondary mb-3">← Dashboard</a><h1>Paramètres de la plateforme</h1><?php if ($flash): ?><div class="alert alert-<?= h($flash['type']) ?>"><?= h($flash['message']) ?></div><?php endif; ?><form method="post" class="card p-4"><?= csrf_field() ?><label class="form-label">Nom de la plateforme</label><input class="form-control mb-3" name="nom_plateforme" value="<?= h($settings['nom_plateforme'] ?? 'Maison Moto') ?>" maxlength="100"><label class="form-label">Devise affichée</label><input class="form-control mb-3" name="devise" value="<?= h($settings['devise'] ?? 'MAD') ?>" maxlength="10"><label class="form-label">E-mail de contact</label><input type="email" class="form-control mb-3" name="email_contact" value="<?= h($settings['email_contact'] ?? '') ?>" maxlength="190"><button class="btn btn-primary">Enregistrer</button></form></main></body></html>
