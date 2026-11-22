<?php
require_once __DIR__ . '/includes/app.php';

if (current_user() !== null) {
    redirect_to('accueil.php');
}
$error = null;
$duplicateAccount = false;
$nom = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf();
    $nom = trim((string) ($_POST['nom'] ?? ''));
    $email = trim((string) ($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';
    if ($nom === '' || mb_strlen($nom) > 120
        || !filter_var($email, FILTER_VALIDATE_EMAIL)
        || mb_strlen($email) > 190
        || !is_string($password)
        || strlen($password) < 10) {
        $error = 'Vérifiez le nom, l’e-mail et saisissez un mot de passe d’au moins 10 caractères.';
    } else {
        $login = 'client_' . bin2hex(random_bytes(16));
        try {
            $insert = $pdo->prepare(
                'INSERT INTO utilisateur (nom, login, email, password, role) VALUES (?, ?, ?, ?, ?)'
            );
            $insert->execute([$nom, $login, $email, password_hash($password, PASSWORD_DEFAULT), 'client']);
            session_regenerate_id(true);
            $_SESSION['utilisateur'] = [
                'id' => (int) $pdo->lastInsertId(),
                'nom' => $nom,
                'login' => $login,
                'email' => $email,
                'role' => 'client',
            ];
            $_SESSION['checkout_token'] = bin2hex(random_bytes(32));
            redirect_to('accueil.php');
        } catch (PDOException $exception) {
            if ($exception->getCode() === '23000') {
                $duplicateQuery = $pdo->prepare(
                    'SELECT
                        EXISTS(SELECT 1 FROM utilisateur WHERE email = ?) AS email_exists'
                );
                $duplicateQuery->execute([$email]);
                $duplicates = $duplicateQuery->fetch();
                $duplicateAccount = true;
                if ((int) $duplicates['email_exists'] === 1) {
                    $error = 'Cette adresse e-mail est déjà associée à un compte.';
                } else {
                    error_log('Registration failed due to a non-email unique constraint.');
                    $duplicateAccount = false;
                    $error = 'La création du compte a échoué. Réessayez.';
                }
            } else {
                error_log('Registration failed: ' . $exception->getMessage());
                $error = 'La création du compte a échoué. Réessayez.';
            }
        }
    }
}
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Inscription</title>
    <link rel="stylesheet" href="index.css">
    <link rel="stylesheet" href="auth.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="auth-page auth-register-page">
<div class="auth-background-image" aria-hidden="true"></div>
<?php include __DIR__ . '/navigation.php'; ?>
<div class="form">
    <h2>Créer un compte</h2>
    <?php if ($error !== null): ?>
        <div class="alert alert-danger" role="alert">
            <?= h($error) ?>
            <?php if ($duplicateAccount): ?>
                <br><a href="connexion1.php" class="alert-link">Vous avez déjà un compte ? Connectez-vous ici.</a>
            <?php endif; ?>
        </div>
    <?php endif; ?>
    <form method="post">
        <?= csrf_field() ?>
        <input id="nom" name="nom" type="text" placeholder="Nom complet" maxlength="120"
               value="<?= h($nom) ?>" required aria-label="Nom complet">
        <input id="email" name="email" type="email" placeholder="E-mail" maxlength="190"
               value="<?= h($email) ?>" required aria-label="E-mail">
        <input id="password" name="password" type="password" placeholder="Mot de passe"
               minlength="10" autocomplete="new-password" required aria-label="Mot de passe">
        <button class="btnn" type="submit">Créer mon compte</button>
        <p class="link">10 caractères minimum</p>
        <p class="link">Déjà inscrit ?<br><a href="connexion1.php">Se connecter</a></p>
    </form>
    <p class="link"><a href="accueil.php">Retour à l’accueil</a></p>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
