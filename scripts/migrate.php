<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/conn.php';

function columnExists(PDO $pdo, string $table, string $column): bool
{
    $stmt = $pdo->prepare('SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?');
    $stmt->execute([$table, $column]);
    return $stmt->fetchColumn() !== false;
}

try {
    $pdo->exec("ALTER TABLE utilisateur MODIFY role ENUM('client','admin','super_admin') NOT NULL DEFAULT 'client'");
    if (!columnExists($pdo, 'utilisateur', 'suspended_at')) {
        $pdo->exec('ALTER TABLE utilisateur ADD COLUMN suspended_at TIMESTAMP NULL DEFAULT NULL AFTER role');
    }
    if (!columnExists($pdo, 'commande', 'statut')) {
        $pdo->exec("ALTER TABLE commande ADD COLUMN statut VARCHAR(40) NOT NULL DEFAULT 'en_attente' AFTER valide");
    }

    foreach ([
        'provider_payment_id' => 'VARCHAR(191) NULL',
        'provider_checkout_id' => 'VARCHAR(191) NULL',
        'idempotency_key' => 'VARCHAR(191) NULL',
        'devise' => "VARCHAR(10) NOT NULL DEFAULT 'MAD'",
        'provider_payload' => 'TEXT NULL',
    ] as $column => $definition) {
        if (!columnExists($pdo, 'paiement', $column)) {
            $pdo->exec("ALTER TABLE paiement ADD COLUMN {$column} {$definition}");
        }
    }

    $index = $pdo->query("SHOW INDEX FROM paiement WHERE Key_name = 'uq_paiement_idempotency'")->fetch();
    if ($index === false) {
        $pdo->exec('CREATE UNIQUE INDEX uq_paiement_idempotency ON paiement (idempotency_key)');
    }

    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS journal_admin (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            id_admin INT UNSIGNED NOT NULL,
            action VARCHAR(100) NOT NULL,
            details TEXT NULL,
            id_cible INT UNSIGNED NULL,
            adresse_ip VARCHAR(45) NULL,
            date_creation TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY idx_journal_admin_admin (id_admin),
            KEY idx_journal_admin_date (date_creation),
            CONSTRAINT fk_journal_admin_user FOREIGN KEY (id_admin)
                REFERENCES utilisateur (id) ON UPDATE CASCADE ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );

    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS parametres_plateforme (
            cle VARCHAR(100) NOT NULL,
            valeur TEXT NULL,
            date_modification TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (cle)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );

    echo "Migration terminée.\n";
} catch (Throwable $exception) {
    fwrite(STDERR, 'Migration échouée: ' . $exception->getMessage() . PHP_EOL);
    exit(1);
}
