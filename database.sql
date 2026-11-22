CREATE DATABASE IF NOT EXISTS ventevoiture_app
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;
USE ventevoiture_app;

CREATE TABLE IF NOT EXISTS utilisateur (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    nom VARCHAR(120) NOT NULL,
    login VARCHAR(80) NOT NULL,
    email VARCHAR(190) NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('client', 'admin', 'super_admin') NOT NULL DEFAULT 'client',
    suspended_at TIMESTAMP NULL DEFAULT NULL,
    date_creation TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_utilisateur_login (login),
    UNIQUE KEY uq_utilisateur_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS categorie (
    id_categorie INT UNSIGNED NOT NULL AUTO_INCREMENT,
    libelle VARCHAR(120) NOT NULL,
    description TEXT NULL,
    icone VARCHAR(100) NULL,
    date_creation TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id_categorie),
    UNIQUE KEY uq_categorie_libelle (libelle)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS marque (
    id_marque INT UNSIGNED NOT NULL AUTO_INCREMENT,
    nom_marque VARCHAR(120) NOT NULL,
    annee_d_annonce SMALLINT UNSIGNED NULL,
    pays_origine VARCHAR(120) NULL,
    PRIMARY KEY (id_marque),
    UNIQUE KEY uq_marque_nom (nom_marque)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS produit (
    id_produit INT UNSIGNED NOT NULL AUTO_INCREMENT,
    nom_produit VARCHAR(180) NOT NULL,
    description TEXT NULL,
    prix DECIMAL(12,2) NOT NULL,
    discount TINYINT UNSIGNED NOT NULL DEFAULT 0,
    stock INT UNSIGNED NOT NULL DEFAULT 0,
    id_categorie INT UNSIGNED NULL,
    id_marque INT UNSIGNED NULL,
    image VARCHAR(255) NULL,
    date_creation TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id_produit),
    KEY idx_produit_categorie (id_categorie),
    KEY idx_produit_marque (id_marque),
    CONSTRAINT chk_produit_prix CHECK (prix >= 0),
    CONSTRAINT chk_produit_discount CHECK (discount <= 90),
    CONSTRAINT fk_produit_categorie FOREIGN KEY (id_categorie)
        REFERENCES categorie (id_categorie) ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT fk_produit_marque FOREIGN KEY (id_marque)
        REFERENCES marque (id_marque) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS commande (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    id_client INT UNSIGNED NOT NULL,
    total DECIMAL(12,2) NOT NULL,
    date_creation TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    valide TINYINT(1) NOT NULL DEFAULT 0,
    checkout_token CHAR(64) NULL,
    statut VARCHAR(40) NOT NULL DEFAULT 'en_attente',
    PRIMARY KEY (id),
    UNIQUE KEY uq_commande_checkout_token (checkout_token),
    KEY idx_commande_client_date (id_client, date_creation),
    CONSTRAINT chk_commande_total CHECK (total >= 0),
    CONSTRAINT fk_commande_client FOREIGN KEY (id_client)
        REFERENCES utilisateur (id) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS ligne_commande (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    id_produit INT UNSIGNED NOT NULL,
    id_commande INT UNSIGNED NOT NULL,
    prix DECIMAL(12,2) NOT NULL,
    quantite INT UNSIGNED NOT NULL,
    total DECIMAL(12,2) NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_ligne_commande_produit (id_commande, id_produit),
    KEY idx_ligne_produit (id_produit),
    CONSTRAINT chk_ligne_prix CHECK (prix >= 0),
    CONSTRAINT chk_ligne_quantite CHECK (quantite > 0),
    CONSTRAINT chk_ligne_total CHECK (total >= 0),
    CONSTRAINT fk_ligne_produit FOREIGN KEY (id_produit)
        REFERENCES produit (id_produit) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_ligne_commande FOREIGN KEY (id_commande)
        REFERENCES commande (id) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Conservée pour compatibilité avec l'ancien écran de paiement; aucun paiement n'est
-- déclaré "payé" par le panier, car aucun prestataire de paiement n'est intégré.
CREATE TABLE IF NOT EXISTS paiement (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    id_utilisateur INT UNSIGNED NOT NULL,
    id_produit INT UNSIGNED NOT NULL,
    id_commande INT UNSIGNED NULL,
    montant DECIMAL(12,2) NOT NULL,
    mode_paiement VARCHAR(40) NOT NULL DEFAULT 'à définir',
    statut VARCHAR(40) NOT NULL DEFAULT 'en attente',
    provider_payment_id VARCHAR(191) NULL,
    provider_checkout_id VARCHAR(191) NULL,
    idempotency_key VARCHAR(191) NULL,
    devise VARCHAR(10) NOT NULL DEFAULT 'MAD',
    provider_payload TEXT NULL,
    date_creation TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_paiement_commande (id_commande),
    UNIQUE KEY uq_paiement_idempotency (idempotency_key),
    CONSTRAINT chk_paiement_montant CHECK (montant >= 0),
    CONSTRAINT fk_paiement_utilisateur FOREIGN KEY (id_utilisateur)
        REFERENCES utilisateur (id) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_paiement_produit FOREIGN KEY (id_produit)
        REFERENCES produit (id_produit) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_paiement_commande FOREIGN KEY (id_commande)
        REFERENCES commande (id) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS journal_admin (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS parametres_plateforme (
    cle VARCHAR(100) NOT NULL,
    valeur TEXT NULL,
    date_modification TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (cle)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO utilisateur (nom, login, email, password, role) VALUES
    ('Administrateur', 'admin', 'admin@vente-motos.local',
     '$2y$10$E0mRUiF4O/LMYXjdkXNxaOwZpn/9ZOYWt1qDUlEUXAlEvU9Ke6mI2', 'admin'),
    ('Client de démonstration', 'client', 'client@vente-motos.local',
     '$2y$10$rFdByZVXyH6zIIslzNV4a.Q10r9w5vwgqLpFVFkK2YYupzPqwVIne', 'client');

INSERT IGNORE INTO categorie (id_categorie, libelle, description) VALUES
    (1, 'Tourisme', 'Motos conçues pour les longues distances.'),
    (2, 'Sportive', 'Motos sportives et performantes.'),
    (3, 'Roadster', 'Motos polyvalentes pour la ville et la route.'),
    (4, 'Aventure', 'Motos adaptées aux voyages et aux routes variées.');

INSERT IGNORE INTO marque (id_marque, nom_marque, annee_d_annonce, pays_origine) VALUES
    (1, 'BMW', 2025, 'Allemagne'),
    (2, 'Yamaha', 2025, 'Japon'),
    (3, 'Benelli', 2025, 'Italie');

INSERT IGNORE INTO produit
    (id_produit, nom_produit, description, prix, stock, id_categorie, id_marque, image)
VALUES
    (1, 'BMW R 1250 RT', 'Moto de tourisme confortable pour les longs trajets.', 189000.00, 5, 1, 1, 'image/bmw-r1250_rt-828744.png'),
    (4, 'BMW S1000RR', 'Moto sportive de haute performance.', 245000.00, 4, 2, 1, 'image/D_NQ_NP_972271-MLM79127221234_092024-O-moto-bmw-s1000rr-112-aleacion-zincabscaucho.webp'),
    (5, 'Yamaha MT-10', 'Roadster puissant, agile et moderne.', 175000.00, 6, 3, 2, 'image/nouveautes-motos-yamaha-2021-mt-10_hd.jpg'),
    (7, 'Yamaha Y-AI Concept', 'Concept futuriste Yamaha.', 220000.00, 2, 2, 2, 'image/Yamaha-Y-AI-concept.jpg'),
    (8, 'BMW Touring', 'Routière moderne équipée pour les longues distances.', 198000.00, 3, 1, 1, 'image/WhatsApp Image 2025-06-24 at 16.39.36_d98f69d6.jpg'),
    (9, 'BMW GS Adventure', 'Moto polyvalente pour les voyages et les pistes.', 205000.00, 5, 4, 1, 'image/images (3).jpeg');
