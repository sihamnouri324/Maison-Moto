<?php
require_once __DIR__ . '/includes/app.php';
require_once __DIR__ . '/includes/payment.php';
require_login();

$sessionId = $_GET['session_id'] ?? '';
if (!is_string($sessionId) || $sessionId === '') {
    http_response_code(400);
    exit('Session de paiement invalide.');
}

try {
    $session = stripe_request('GET', '/checkout/sessions/' . rawurlencode($sessionId));
    $orderId = filter_var($session['metadata']['order_id'] ?? null, FILTER_VALIDATE_INT);
    if (!$orderId || $orderId < 1) throw new DomainException('Commande inconnue.');

    $q = $pdo->prepare('SELECT id, id_client, total FROM commande WHERE id = ?');
    $q->execute([(int) $orderId]);
    $order = $q->fetch();
    if (!$order || (int) $order['id_client'] !== (int) current_user()['id']) throw new DomainException('Accès à cette commande refusé.');

    $expected = (int) round((float) $order['total'] * 100);
    $actual = (int) ($session['amount_total'] ?? -1);
    if (($session['payment_status'] ?? '') !== 'paid' || $actual !== $expected) {
        throw new DomainException('Le paiement n’a pas été confirmé pour le montant exact de la commande.');
    }

    $pdo->beginTransaction();
    $pdo->prepare("UPDATE paiement SET statut = 'payé', provider_payment_id = ? WHERE id_commande = ?")
        ->execute([(string) ($session['payment_intent'] ?? ''), (int) $orderId]);
    $pdo->prepare("UPDATE commande SET valide = 1, statut = 'payé' WHERE id = ?")
        ->execute([(int) $orderId]);
    $pdo->commit();
    $_SESSION['panier'] = [];
    header('Location: confirmation_commande.php?id=' . (int) $orderId);
    exit;
} catch (Throwable $exception) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log('Card success verification failed: ' . $exception->getMessage());
    set_flash('danger', 'Le paiement n’a pas pu être confirmé. Consultez vos commandes.');
    redirect_to('mes_commandes.php');
}
