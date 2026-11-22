<?php
require_once __DIR__ . '/includes/app.php';
require_once __DIR__ . '/includes/payment.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit;
}
$raw = file_get_contents('php://input');
if (!is_string($raw) || !verify_stripe_signature($raw, $_SERVER['HTTP_STRIPE_SIGNATURE'] ?? null)) {
    http_response_code(400);
    exit('Signature webhook invalide');
}
$event = json_decode($raw, true);
if (!is_array($event)) {
    http_response_code(400);
    exit('Événement invalide');
}

try {
    $type = (string) ($event['type'] ?? '');
    $object = $event['data']['object'] ?? null;
    if (!is_array($object)) throw new DomainException('Objet webhook absent.');

    if (in_array($type, ['checkout.session.completed', 'checkout.session.async_payment_succeeded'], true)) {
        $orderId = filter_var($object['metadata']['order_id'] ?? null, FILTER_VALIDATE_INT);
        if ($orderId && $orderId > 0 && (($object['payment_status'] ?? '') === 'paid' || $type === 'checkout.session.async_payment_succeeded')) {
            $pdo->beginTransaction();
            $order = $pdo->prepare('SELECT id, total FROM commande WHERE id = ? FOR UPDATE');
            $order->execute([(int) $orderId]);
            $row = $order->fetch();
            if ($row) {
                $expected = (int) round((float) $row['total'] * 100);
                $actual = (int) ($object['amount_total'] ?? -1);
                if ($actual === $expected) {
                    $pdo->prepare("UPDATE paiement SET statut = 'payé', provider_payment_id = ?, provider_checkout_id = ? WHERE id_commande = ?")
                        ->execute([(string) ($object['payment_intent'] ?? ''), (string) ($object['id'] ?? ''), (int) $orderId]);
                    $pdo->prepare("UPDATE commande SET valide = 1, statut = 'payé' WHERE id = ?")->execute([(int) $orderId]);
                }
            }
            $pdo->commit();
        }
    } elseif ($type === 'checkout.session.async_payment_failed' || $type === 'payment_intent.payment_failed') {
        $orderId = filter_var($object['metadata']['order_id'] ?? null, FILTER_VALIDATE_INT);
        if ($orderId && $orderId > 0) {
            $pdo->prepare("UPDATE paiement SET statut = 'refusé' WHERE id_commande = ?")->execute([(int) $orderId]);
            $pdo->prepare("UPDATE commande SET statut = 'paiement_refusé' WHERE id = ?")->execute([(int) $orderId]);
        }
    } elseif ($type === 'charge.refunded') {
        $paymentIntent = (string) ($object['payment_intent'] ?? '');
        $q = $pdo->prepare('SELECT id_commande FROM paiement WHERE provider_payment_id = ? LIMIT 1');
        $q->execute([$paymentIntent]);
        $orderId = $q->fetchColumn();
        if ($orderId !== false) {
            $status = !empty($object['refunded']) ? 'remboursé' : 'remboursé_partiel';
            $pdo->prepare('UPDATE paiement SET statut = ? WHERE id_commande = ?')->execute([$status, (int) $orderId]);
            $pdo->prepare("UPDATE commande SET statut = 'remboursé' WHERE id = ?")->execute([(int) $orderId]);
        }
    }
    http_response_code(200);
    echo 'ok';
} catch (Throwable $exception) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log('Stripe webhook failed: ' . $exception->getMessage());
    http_response_code(500);
    echo 'Webhook processing failed';
}
