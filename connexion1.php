<?php
require_once __DIR__ . '/includes/app.php';

if (current_user() !== null) {
    redirect_to('accueil.php');
}

$error = null;
$identifier = '';
$returnTo = $_GET['retour'] ?? $_POST['retour'] ?? 'accueil.php';
if (!is_string($returnTo)) {
    $returnTo = 'accueil.php';
}
$returnTo = safe_return_target($returnTo);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf();
    $identifier = trim((string) ($_POST['identifiant'] ?? ''));
    $password = $_POST['password'] ?? '';
    if ($identifier === '' || !is_string($password)) {
        $error = 'Identifiant ou mot de passe invalide.';
    } else {
        $query = $pdo->prepare(
            'SELECT id, nom, login, email, password, role, suspended_at
             FROM utilisateur WHERE email = ? OR login = ? LIMIT 1'
        );
        $query->execute([$identifier, $identifier]);
        $user = $query->fetch();
        if ($user === false || !password_verify($password, $user['password'])) {
            $error = 'Identifiant ou mot de passe incorrect.';
        } elseif (!empty($user['suspended_at'])) {
            $error = 'Ce compte est suspendu.';
        } else {
            session_regenerate_id(true);
            unset($user['password']);
            $_SESSION['utilisateur'] = $user;
            $_SESSION['checkout_token'] = bin2hex(random_bytes(32));
            if (str_starts_with($returnTo, 'admin')
                || str_starts_with($returnTo, 'commande.php')
                || str_starts_with($returnTo, 'gestion_categories.php')
                || str_starts_with($returnTo, 'ajouter')
                || str_starts_with($returnTo, 'modifier')
                || str_starts_with($returnTo, 'upload.php')) {
                if (!in_array($user['role'], ['admin', 'super_admin'], true)) {
                    $returnTo = 'accueil.php';
                }
            }
            redirect_to($returnTo);
        }
    }
}
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Connexion</title>
    <link rel="stylesheet" href="index.css">
    <link rel="stylesheet" href="auth.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="auth-page">
<div class="auth-background-image" aria-hidden="true"></div>
<?php include __DIR__ . '/navigation.php'; ?>
<div class="form">
    <h2>Login Here</h2>
    <?php if ($error !== null): ?><div class="alert alert-danger" role="alert"><?= h($error) ?></div><?php endif; ?>
    <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="retour" value="<?= h($returnTo) ?>">
        <input id="identifiant" name="identifiant" type="text" placeholder="E-mail ou identifiant"
               autocomplete="username" value="<?= h($identifier) ?>" required aria-label="E-mail ou identifiant">
        <input id="password" type="password" name="password" placeholder="Mot de passe"
               autocomplete="current-password" required aria-label="Mot de passe">
        <button class="btnn" type="submit">Se connecter</button>
        <p class="link">Pas encore de compte ?<br><a href="inscription.php">Créer un compte</a></p>
    </form>
    <p class="link"><a href="accueil.php">Retour à l’accueil</a></p>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
