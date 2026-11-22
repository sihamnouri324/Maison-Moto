<?php
require_once __DIR__ . '/includes/app.php';
require_super_admin();

$error = null;
$flash = take_flash();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf();
    $action = $_POST['action'] ?? '';
    $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
    if (!$id || $id < 1) {
        http_response_code(400);
        exit('Utilisateur invalide.');
    }
    if ((int) $id === (int) current_user()['id'] && in_array($action, ['delete', 'suspend'], true)) {
        $error = 'Vous ne pouvez pas suspendre ou supprimer votre propre compte.';
    } else {
        try {
            if ($action === 'suspend') {
                $pdo->prepare('UPDATE utilisateur SET suspended_at = COALESCE(suspended_at, CURRENT_TIMESTAMP) WHERE id = ?')->execute([$id]);
                log_admin_activity('suspend_user', 'Compte utilisateur suspendu.', (int) $id);
            } elseif ($action === 'restore') {
                $pdo->prepare('UPDATE utilisateur SET suspended_at = NULL WHERE id = ?')->execute([$id]);
                log_admin_activity('restore_user', 'Compte utilisateur réactivé.', (int) $id);
            } elseif ($action === 'role') {
                $role = $_POST['role'] ?? '';
                if (!in_array($role, ['client', 'admin', 'super_admin'], true)) throw new DomainException('Rôle invalide.');
                $pdo->prepare('UPDATE utilisateur SET role = ? WHERE id = ?')->execute([$role, $id]);
                log_admin_activity('change_role', 'Nouveau rôle: ' . $role, (int) $id);
            } elseif ($action === 'delete') {
                $pdo->prepare('DELETE FROM utilisateur WHERE id = ?')->execute([$id]);
                log_admin_activity('delete_user', 'Utilisateur supprimé.', (int) $id);
            } else {
                throw new DomainException('Action invalide.');
            }
            set_flash('success', 'Utilisateur mis à jour.');
            redirect_to('admin_users.php');
        } catch (Throwable $exception) {
            $error = 'Cette opération n’a pas pu être effectuée.';
            error_log('Admin user action failed: ' . $exception->getMessage());
        }
    }
}

$users = $pdo->query('SELECT id, nom, login, email, role, suspended_at, date_creation FROM utilisateur ORDER BY date_creation DESC')->fetchAll();
?>
<!doctype html><html lang="fr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Gestion des utilisateurs</title><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"></head>
<body><?php include __DIR__ . '/includes/navbar.php'; ?><main class="container py-4">
<a href="admin.php" class="btn btn-outline-secondary mb-3">← Dashboard</a><h1>Utilisateurs</h1>
<?php if ($error): ?><div class="alert alert-danger"><?= h($error) ?></div><?php endif; ?>
<?php if ($flash): ?><div class="alert alert-<?= h($flash['type']) ?>"><?= h($flash['message']) ?></div><?php endif; ?>
<div class="table-responsive"><table class="table align-middle"><thead><tr><th>Nom</th><th>Identifiant</th><th>E-mail</th><th>Rôle</th><th>État</th><th>Actions</th></tr></thead><tbody>
<?php foreach ($users as $user): ?><tr><td><?= h($user['nom']) ?></td><td><?= h($user['login']) ?></td><td><?= h($user['email']) ?></td><td><form method="post" class="d-flex gap-2"><?= csrf_field() ?><input type="hidden" name="action" value="role"><input type="hidden" name="id" value="<?= (int) $user['id'] ?>"><select name="role" class="form-select form-select-sm" aria-label="Rôle"><option value="client" <?= $user['role']==='client'?'selected':'' ?>>Client</option><option value="admin" <?= $user['role']==='admin'?'selected':'' ?>>Admin</option><option value="super_admin" <?= $user['role']==='super_admin'?'selected':'' ?>>Super Admin</option></select><button class="btn btn-sm btn-outline-primary">OK</button></form></td><td><?= $user['suspended_at'] ? '<span class="badge text-bg-danger">Suspendu</span>' : '<span class="badge text-bg-success">Actif</span>' ?></td><td><?php if ((int) $user['id'] !== (int) current_user()['id']): ?><form method="post" class="d-inline"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $user['id'] ?>"><button name="action" value="<?= $user['suspended_at']?'restore':'suspend' ?>" class="btn btn-sm btn-warning"><?= $user['suspended_at']?'Réactiver':'Suspendre' ?></button></form> <form method="post" class="d-inline" onsubmit="return confirm('Supprimer définitivement cet utilisateur ?')"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $user['id'] ?>"><button name="action" value="delete" class="btn btn-sm btn-danger">Supprimer</button></form><?php endif; ?></td></tr><?php endforeach; ?>
</tbody></table></div></main></body></html>
