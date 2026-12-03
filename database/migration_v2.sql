-- =====================================================
-- CAMPUS360 V2 - MIGRATION ACADEMIQUE & GOVERNANCE
-- Base : gestion_etudiants
-- =====================================================

USE gestion_etudiants;

-- 1. TABLE DES ANNEES ACADEMIQUES
CREATE TABLE IF NOT EXISTS annees_academiques (
    id INT AUTO_INCREMENT PRIMARY KEY,
    libelle VARCHAR(20) NOT NULL UNIQUE,
    date_debut DATE NULL,
    date_fin DATE NULL,
    statut ENUM('active', 'inactive', 'archivee') NOT NULL DEFAULT 'inactive',
    est_active TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. PARAMETRES DE L'ETABLISSEMENT
CREATE TABLE IF NOT EXISTS parametres_etablissement (
    id INT PRIMARY KEY,
    nom_etablissement VARCHAR(150) NOT NULL DEFAULT 'BEM Tech — CAMPUS360',
    adresse VARCHAR(255) NULL,
    telephone VARCHAR(50) NULL,
    email VARCHAR(150) NULL,
    site_web VARCHAR(150) NULL,
    logo VARCHAR(255) NULL,
    devise VARCHAR(255) NULL,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. JOURNAL D'ACTIVITE
CREATE TABLE IF NOT EXISTS journal_activite (
    id INT AUTO_INCREMENT PRIMARY KEY,
    utilisateur_id INT NULL,
    utilisateur_nom VARCHAR(100) NOT NULL,
    utilisateur_role VARCHAR(30) NULL,
    action VARCHAR(100) NOT NULL,
    type_ressource VARCHAR(60) NOT NULL,
    ressource_id INT NULL,
    details VARCHAR(255) NULL,
    adresse_ip VARCHAR(45) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_journal_date (created_at),
    INDEX idx_journal_user (utilisateur_id),
    INDEX idx_journal_action (action),
    INDEX idx_journal_ressource (type_ressource),
    CONSTRAINT fk_journal_user FOREIGN KEY (utilisateur_id)
        REFERENCES administrateurs(id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
