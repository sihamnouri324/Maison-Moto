<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/conn.php';

$email = getenv('SUPER_ADMIN_EMAIL') ?: '';
$login = getenv('SUPER_ADMIN_LOGIN') ?: '';
$name = getenv('SUPER_ADMIN_NAME') ?: 'Super Administrateur';
$password = getenv('SUPER_ADMIN_PASSWORD') ?: '';

foreach ([$argv[$i] ?? null] as $unused) {
}
for ($i = 1; $i < count($argv); $i++) {
    if ($argv[$i] === '--email' && isset($argv[$i + 1])) $email = $argv[++$i];
    elseif ($argv[$i] === '--login' && isset($argv[$i + 1])) $login = $argv[++$i];
    elseif ($argv[$i] === '--name' && isset($argv[$i + 1])) $name = $argv[++$i];
    elseif ($argv[$i] === '--password' && isset($argv[$i + 1])) $password = $argv[++$i];
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $login === '' || strlen($password) < 14) {
    fwrite(STDERR, "Usage: php scripts/create_super_admin.php --email ... --login ... --password ...\nThe password must contain at least 14 characters.\n");
    exit(1);
}

try {
    $stmt = $pdo->prepare('SELECT id FROM utilisateur WHERE email = ? OR login = ? LIMIT 1');
    $stmt->execute([$email, $login]);
    $existing = $stmt->fetch();
    if ($existing !== false) {
        $update = $pdo->prepare("UPDATE utilisateur SET role = 'super_admin', suspended_at = NULL WHERE id = ?");
        $update->execute([(int) $existing['id']]);
        echo "Le compte existant est devenu super_admin.\n";
        exit;
    }

    $insert = $pdo->prepare(
        "INSERT INTO utilisateur (nom, login, email, password, role)
         VALUES (?, ?, ?, ?, 'super_admin')"
    );
    $insert->execute([$name, $login, $email, password_hash($password, PASSWORD_DEFAULT)]);
    echo "Super Admin créé avec succès.\n";
} catch (Throwable $exception) {
    fwrite(STDERR, 'Création impossible: ' . $exception->getMessage() . PHP_EOL);
    exit(1);
}
