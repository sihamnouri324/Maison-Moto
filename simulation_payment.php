<?php
require_once __DIR__ . '/includes/app.php';
require_once __DIR__ . '/includes/payment.php';
require_login();
if (payment_provider() !== 'simulation') redirect_to('paiement.php');

$orderId = filter_var($_GET['order'] ?? null, FILTER_VALIDATE_INT);
if (!$orderId || $orderId < 1) redirect_to('panier.php');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf();
    $outcome = (string) ($_POST['outcome'] ?? '');
    if (!in_array($outcome, ['success', 'refused', 'cancel'], true)) {
        http_response_code(400);
        exit('Résultat de simulation invalide.');
    }

    try {
        $pdo->beginTransaction();
        $query = $pdo->prepare('SELECT id, id_client, total, valide, statut FROM commande WHERE id = ? AND id_client = ? FOR UPDATE');
        $query->execute([(int) $orderId, (int) current_user()['id']]);
        $order = $query->fetch();
        if (!$order) throw new DomainException('Commande introuvable.');

        if ($outcome === 'success' && $order['statut'] === 'en_attente_paiement') {
            $pdo->prepare("UPDATE paiement SET statut = 'payé', provider_payment_id = ? WHERE id_commande = ?")
                ->execute(['SIM-' . strtoupper(bin2hex(random_bytes(6))), (int) $orderId]);
            $pdo->prepare("UPDATE commande SET valide = 1, statut = 'payé' WHERE id = ?")
                ->execute([(int) $orderId]);
            $pdo->commit();
            header('Location: confirmation_commande.php?id=' . (int) $orderId);
            exit;
        }

        if (in_array($outcome, ['refused', 'cancel'], true) && $order['statut'] === 'en_attente_paiement') {
            $lines = $pdo->prepare('SELECT id_produit, quantite FROM ligne_commande WHERE id_commande = ?');
            $lines->execute([(int) $orderId]);
            $restore = $pdo->prepare('UPDATE produit SET stock = stock + ? WHERE id_produit = ?');
            foreach ($lines->fetchAll() as $line) $restore->execute([(int) $line['quantite'], (int) $line['id_produit']]);
            $paymentStatus = $outcome === 'refused' ? 'refusé' : 'annule';
            $pdo->prepare('UPDATE paiement SET statut = ? WHERE id_commande = ?')->execute([$paymentStatus, (int) $orderId]);
            $pdo->prepare('UPDATE commande SET statut = ? WHERE id = ?')->execute([$outcome === 'refused' ? 'paiement_refusé' : 'annule', (int) $orderId]);
            $pdo->commit();
            set_flash($outcome === 'refused' ? 'danger' : 'warning', $outcome === 'refused' ? 'Paiement simulation refusé.' : 'Paiement simulation annulé.');
            redirect_to('panier.php');
        }

        $pdo->rollBack();
        header('Location: confirmation_commande.php?id=' . (int) $orderId);
        exit;
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        error_log('Simulation result failed: ' . $exception->getMessage());
        set_flash('danger', 'Le résultat du paiement n’a pas pu être enregistré.');
        redirect_to('mes_commandes.php');
    }
}

$query = $pdo->prepare('SELECT id, total, statut FROM commande WHERE id = ? AND id_client = ?');
$query->execute([(int) $orderId, (int) current_user()['id']]);
$order = $query->fetch();
if (!$order || $order['statut'] !== 'en_attente_paiement') redirect_to('mes_commandes.php');
?>
<!doctype html><html lang="fr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Paiement carte — simulation</title><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"></head>
<body><?php include __DIR__ . '/includes/navbar.php'; ?><main class="container py-5"><div class="card p-4 mx-auto" style="max-width:620px"><span class="badge text-bg-warning mb-3 align-self-start">MODE SIMULATION — aucun débit réel</span><h1 class="h3">Paiement Visa / Mastercard</h1><p class="text-secondary">Cette interface simule le prestataire. Aucune carte, aucun CVV et aucun identifiant bancaire ne sont demandés ou enregistrés.</p><p class="fs-5">Montant vérifié : <strong><?= number_format((float) $order['total'], 2, ',', ' ') ?> MAD</strong></p><form method="post"><?= csrf_field() ?><input type="hidden" name="outcome" value="success"><button class="btn btn-primary w-100 mb-2">Simuler un paiement accepté</button></form><form method="post"><?= csrf_field() ?><input type="hidden" name="outcome" value="refused"><button class="btn btn-outline-danger w-100 mb-2">Simuler un paiement refusé</button></form><form method="post"><?= csrf_field() ?><input type="hidden" name="outcome" value="cancel"><button class="btn btn-outline-secondary w-100">Annuler le paiement</button></form></div></main></body></html>
