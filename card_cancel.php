<?php
require_once __DIR__ . '/includes/app.php';
require_login();

$id = filter_var($_GET['order'] ?? null, FILTER_VALIDATE_INT);
if (!$id || $id < 1) redirect_to('panier.php');

try {
    $pdo->beginTransaction();
    $q = $pdo->prepare('SELECT id, statut FROM commande WHERE id = ? AND id_client = ? FOR UPDATE');
    $q->execute([(int) $id, (int) current_user()['id']]);
    $order = $q->fetch();
    if ($order && $order['statut'] === 'en_attente_paiement') {
        $lines = $pdo->prepare('SELECT id_produit, quantite FROM ligne_commande WHERE id_commande = ?');
        $lines->execute([(int) $id]);
        $restore = $pdo->prepare('UPDATE produit SET stock = stock + ? WHERE id_produit = ?');
        foreach ($lines->fetchAll() as $line) $restore->execute([(int) $line['quantite'], (int) $line['id_produit']]);
        $pdo->prepare("UPDATE paiement SET statut = 'annule' WHERE id_commande = ?")->execute([(int) $id]);
        $pdo->prepare("UPDATE commande SET statut = 'annule' WHERE id = ?")->execute([(int) $id]);
    }
    $pdo->commit();
} catch (Throwable $exception) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log('Card cancellation failed: ' . $exception->getMessage());
}
set_flash('warning', 'Paiement annulé. Vous pouvez recommencer votre commande.');
redirect_to('panier.php');
