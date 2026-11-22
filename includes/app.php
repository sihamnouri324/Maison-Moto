<?php
declare(strict_types=1);

if (session_status() !== PHP_SESSION_ACTIVE) {
    ini_set('session.use_strict_mode', '1');
    ini_set('session.cookie_httponly', '1');
    ini_set('session.cookie_samesite', 'Lax');
    session_set_cookie_params([
        'httponly' => true,
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'samesite' => 'Lax',
    ]);
    session_start();
}

require_once __DIR__ . '/../conn.php';

function h(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function product_price_after_discount(array $product): float
{
    $price = (float) ($product['prix'] ?? 0);
    $discount = max(0, min(90, (int) ($product['discount'] ?? 0)));

    return round($price * (100 - $discount) / 100, 2);
}

function csrf_token(): string
{
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . h(csrf_token()) . '">';
}

function require_valid_csrf(): void
{
    $submitted = $_POST['csrf_token'] ?? '';
    if (!is_string($submitted) || !hash_equals(csrf_token(), $submitted)) {
        http_response_code(400);
        exit('Requête expirée ou invalide. Rechargez la page et réessayez.');
    }
}

function current_user(): ?array
{
    return isset($_SESSION['utilisateur']) && is_array($_SESSION['utilisateur'])
        ? $_SESSION['utilisateur']
        : null;
}

function is_admin(): bool
{
    return in_array(current_user()['role'] ?? null, ['admin', 'super_admin'], true);
}

function is_super_admin(): bool
{
    return (current_user()['role'] ?? null) === 'super_admin';
}

function require_super_admin(): void
{
    require_login();
    if (!is_super_admin()) {
        http_response_code(403);
        exit('Accès réservé au super administrateur.');
    }
}

function log_admin_activity(string $action, string $details = '', ?int $subjectId = null): void
{
    global $pdo;
    $user = current_user();
    if ($user === null) {
        return;
    }
    try {
        $stmt = $pdo->prepare(
            'INSERT INTO journal_admin (id_admin, action, details, id_cible, adresse_ip)
             VALUES (?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            (int) $user['id'], $action, $details, $subjectId,
            substr((string) ($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45),
        ]);
    } catch (Throwable $exception) {
        error_log('Unable to write admin audit log: ' . $exception->getMessage());
    }
}

function require_login(): void
{
    global $pdo;

    $user = current_user();
    if ($user === null) {
        $script = basename($_SERVER['SCRIPT_NAME'] ?? 'panier.php');
        $returnTo = match ($script) {
            'admin.php', 'commande.php', 'gestion_categories.php', 'ajouter.php',
            'ajoutercategorie.php', 'modifierpro.php', 'modifiercat.php', 'upload.php',
            'panier.php', 'paiement.php', 'mes_commandes.php', 'mon_compte.php',
            'categorie.php', 'affichercat.php', 'voirarticle.php', 'accueil.php' => $script,
            'supprimercat.php' => 'gestion_categories.php',
            'supprimerpro.php' => 'admin.php',
            'validercom.php', 'validation.php' => 'commande.php',
            default => 'accueil.php',
        };
        if ($script === 'modifierpro.php') {
            $rawId = $_GET['id_produit'] ?? $_GET['id'] ?? null;
            if (is_string($rawId) && filter_var($rawId, FILTER_VALIDATE_INT) !== false && (int) $rawId > 0) {
                $returnTo .= '?id_produit=' . (int) $rawId;
            }
        } elseif ($script === 'modifiercat.php' || $script === 'affichercat.php') {
            $rawId = $_GET['id'] ?? null;
            if (is_string($rawId) && filter_var($rawId, FILTER_VALIDATE_INT) !== false && (int) $rawId > 0) {
                $returnTo .= '?id=' . (int) $rawId;
            }
        }
        header('Location: connexion1.php?retour=' . rawurlencode($returnTo));
        exit;
    }

    $query = $pdo->prepare(
        'SELECT id, nom, login, email, role, suspended_at FROM utilisateur WHERE id = ? LIMIT 1'
    );
    $query->execute([(int) ($user['id'] ?? 0)]);
    $freshUser = $query->fetch();
    if ($freshUser === false) {
        unset($_SESSION['utilisateur']);
        $returnTo = safe_return_target(basename($_SERVER['SCRIPT_NAME'] ?? 'panier.php'));
        header('Location: connexion1.php?retour=' . rawurlencode($returnTo));
        exit;
    }

    if (isset($freshUser['suspended_at']) && $freshUser['suspended_at'] !== null) {
        unset($_SESSION['utilisateur']);
        header('Location: connexion1.php');
        exit;
    }
    $_SESSION['utilisateur'] = $freshUser;
}

function require_admin(): void
{
    require_login();
    if (!is_admin()) {
        http_response_code(403);
        exit('Accès réservé aux administrateurs.');
    }
}

function cart_items(): array
{
    $cart = $_SESSION['panier'] ?? [];
    if (!is_array($cart)) {
        $_SESSION['panier'] = [];
        return [];
    }

    $userId = current_user()['id'] ?? null;
    if ($userId !== null && isset($cart[$userId]) && is_array($cart[$userId])) {
        $cart = $cart[$userId];
        $_SESSION['panier'] = $cart;
    }

    $normalized = [];
    foreach ($cart as $productId => $quantity) {
        if (filter_var($productId, FILTER_VALIDATE_INT) === false
            || (int) $productId < 1
            || filter_var($quantity, FILTER_VALIDATE_INT) === false
            || (int) $quantity < 1) {
            continue;
        }
        $normalized[(int) $productId] = (int) $quantity;
    }
    $_SESSION['panier'] = $normalized;

    return $normalized;
}

function set_flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function take_flash(): ?array
{
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);

    return is_array($flash) ? $flash : null;
}

function redirect_to(string $target): never
{
    header('Location: ' . safe_return_target($target));
    exit;
}

function safe_return_target(string $target): string
{
    $parts = parse_url($target);
    if ($parts === false || isset($parts['scheme']) || isset($parts['host']) || isset($parts['user'])
        || isset($parts['pass']) || isset($parts['fragment'])) {
        return 'accueil.php';
    }

    $page = $parts['path'] ?? '';
    $allowedPages = [
        'accueil.php', 'catalogue.php', 'voirarticle.php', 'categorie.php', 'affichercat.php',
        'panier.php', 'paiement.php', 'mes_commandes.php', 'mon_compte.php', 'admin.php',
        'commande.php', 'gestion_categories.php', 'ajouter.php', 'ajoutercategorie.php',
        'modifierpro.php', 'modifiercat.php', 'upload.php',
    ];
    if (!in_array($page, $allowedPages, true)) {
        return 'accueil.php';
    }

    $query = [];
    if (isset($parts['query'])) {
        parse_str($parts['query'], $query);
    }
    if ($page === 'modifierpro.php') {
        $rawId = $query['id_produit'] ?? $query['id'] ?? null;
        if (!is_string($rawId) && !is_int($rawId)) {
            return 'admin.php';
        }
        $id = filter_var((string) $rawId, FILTER_VALIDATE_INT);
        return $id !== false && $id > 0 ? $page . '?id_produit=' . $id : 'admin.php';
    }
    if ($page === 'modifiercat.php' || $page === 'affichercat.php') {
        $rawId = $query['id'] ?? null;
        if (!is_string($rawId) && !is_int($rawId)) {
            return $page === 'modifiercat.php' ? 'gestion_categories.php' : 'categorie.php';
        }
        $id = filter_var((string) $rawId, FILTER_VALIDATE_INT);
        if ($id === false || $id < 1) {
            return $page === 'modifiercat.php' ? 'gestion_categories.php' : 'categorie.php';
        }
        return $page . '?id=' . $id;
    }
    if ($page === 'commande.php' && isset($query['id'])) {
        $id = filter_var($query['id'], FILTER_VALIDATE_INT);
        if ($id !== false && $id > 0) {
            return $page . '?id=' . $id;
        }
    }

    return $page;
}

function cart_count(): int
{
    return array_sum(cart_items());
}
