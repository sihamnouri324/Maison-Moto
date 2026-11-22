<?php
$rawId = $_GET['id_produit'] ?? $_GET['id'] ?? null;
if (!is_string($rawId) || filter_var($rawId, FILTER_VALIDATE_INT) === false || (int) $rawId < 1) {
    http_response_code(400);
    exit('Identifiant de moto invalide.');
}
header('Location: modifierpro.php?id_produit=' . (int) $rawId);
exit;
