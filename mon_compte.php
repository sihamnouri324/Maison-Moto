<?php
require_once __DIR__ . '/includes/app.php';
require_login();

$user = current_user();
$error = null;
$flash = take_flash();
$name = (string) ($user['nom'] ?? '');
$email = (string) ($user['email'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf();
    $action = $_POST['action'] ?? '';
    $userId = (int) $user['id'];

    if ($action === 'profile') {
        $name = trim((string) ($_POST['nom'] ?? ''));
        $email = trim((string) ($_POST['email'] ?? ''));
        if ($name === '' || mb_strlen($name) > 120
            || !filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 190) {
            $error = 'Vérifiez votre nom et votre adresse e-mail.';
        } else {
            $duplicateQuery = $pdo->prepare(
                'SELECT 1 FROM utilisateur WHERE email = ? AND id <> ? LIMIT 1'
            );
            $duplicateQuery->execute([$email, $userId]);
            if ($duplicateQuery->fetchColumn() !== false) {
                $error = 'Cette adresse e-mail est déjà associée à un autre compte.';
            } else {
                try {
                    $update = $pdo->prepare('UPDATE utilisateur SET nom = ?, email = ? WHERE id = ?');
                    $update->execute([$name, $email, $userId]);
                    $_SESSION['utilisateur']['nom'] = $name;
                    $_SESSION['utilisateur']['email'] = $email;
                    set_flash('success', 'Vos informations ont été mises à jour.');
                    redirect_to('mon_compte.php');
                } catch (PDOException $exception) {
                    if ($exception->getCode() === '23000') {
                        $error = 'Cette adresse e-mail est déjà associée à un autre compte.';
                    } else {
                        error_log('Account profile update failed: ' . $exception->getMessage());
                        $error = 'Vos informations n’ont pas pu être mises à jour.';
                    }
                }
            }
        }
    } elseif ($action === 'password') {
        $currentPassword = $_POST['mot_de_passe_actuel'] ?? '';
        $newPassword = $_POST['nouveau_mot_de_passe'] ?? '';
        $confirmPassword = $_POST['confirmation_mot_de_passe'] ?? '';
        $passwordQuery = $pdo->prepare('SELECT password FROM utilisateur WHERE id = ?');
        $passwordQuery->execute([$userId]);
        $passwordHash = $passwordQuery->fetchColumn();

        if (!is_string($currentPassword) || !is_string($newPassword) || !is_string($confirmPassword)
            || !is_string($passwordHash) || !password_verify($currentPassword, $passwordHash)) {
            $error = 'Le mot de passe actuel est incorrect.';
        } elseif (strlen($newPassword) < 10) {
            $error = 'Le nouveau mot de passe doit contenir au moins 10 caractères.';
        } elseif (!hash_equals($newPassword, $confirmPassword)) {
            $error = 'La confirmation du nouveau mot de passe ne correspond pas.';
        } else {
            try {
                $update = $pdo->prepare('UPDATE utilisateur SET password = ? WHERE id = ?');
                $update->execute([password_hash($newPassword, PASSWORD_DEFAULT), $userId]);
                session_regenerate_id(true);
                set_flash('success', 'Votre mot de passe a été modifié.');
                redirect_to('mon_compte.php');
            } catch (PDOException $exception) {
                error_log('Account password update failed: ' . $exception->getMessage());
                $error = 'Le mot de passe n’a pas pu être modifié.';
            }
        }
    } else {
        http_response_code(400);
        exit('Action de compte invalide.');
    }
}
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Mon compte | Maison Moto</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
<?php include __DIR__ . '/navigation.php'; ?>
<main class="container">
    <header class="mb-4">
        <p class="text-uppercase small fw-bold mb-1" style="color: var(--color-secondary)">Espace personnel</p>
        <h1>Bonjour <?= h($user['nom'] ?? '') ?></h1>
        <p class="text-secondary mb-0">Gérez vos informations et retrouvez vos commandes.</p>
    </header>
    <?php if ($flash !== null): ?>
        <div class="alert alert-<?= h($flash['type']) ?>" role="status"><?= h($flash['message']) ?></div>
    <?php endif; ?>
    <?php if ($error !== null): ?>
        <div class="alert alert-danger" role="alert"><?= h($error) ?></div>
    <?php endif; ?>

    <div class="row g-4">
        <section class="col-12 col-lg-7" aria-labelledby="profile-title">
            <div class="card p-3 p-lg-4 h-100">
                <h2 id="profile-title" class="h4">Informations personnelles</h2>
                <form method="post">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="profile">
                    <label class="form-label" for="account-name">Nom complet</label>
                    <input class="form-control mb-3" id="account-name" name="nom" maxlength="120"
                           value="<?= h($name) ?>" autocomplete="name" required>
                    <label class="form-label" for="account-email">Adresse e-mail</label>
                    <input class="form-control mb-3" id="account-email" name="email" type="email" maxlength="190"
                           value="<?= h($email) ?>" autocomplete="email" required>
                    <p class="small text-secondary">Type de compte : <?= is_admin() ? 'Administrateur' : 'Client' ?></p>
                    <button class="btn btn-primary" type="submit">Enregistrer les informations</button>
                </form>
            </div>
        </section>
        <section class="col-12 col-lg-5" aria-labelledby="password-title">
            <div class="card p-3 p-lg-4 h-100">
                <h2 id="password-title" class="h4">Modifier le mot de passe</h2>
                <form method="post">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="password">
                    <label class="form-label" for="current-password">Mot de passe actuel</label>
                    <input class="form-control mb-3" id="current-password" name="mot_de_passe_actuel"
                           type="password" autocomplete="current-password" required>
                    <label class="form-label" for="new-password">Nouveau mot de passe</label>
                    <input class="form-control mb-3" id="new-password" name="nouveau_mot_de_passe"
                           type="password" minlength="10" autocomplete="new-password" required>
                    <label class="form-label" for="confirm-password">Confirmer le mot de passe</label>
                    <input class="form-control mb-3" id="confirm-password" name="confirmation_mot_de_passe"
                           type="password" minlength="10" autocomplete="new-password" required>
                    <p class="small text-secondary">10 caractères minimum.</p>
                    <button class="btn btn-primary" type="submit">Modifier mon mot de passe</button>
                </form>
            </div>
        </section>
        <div class="col-12">
            <a class="btn btn-outline-primary" href="mes_commandes.php">Consulter mes commandes</a>
        </div>
    </div>
</main>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
