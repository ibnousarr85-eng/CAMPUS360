-- =====================================================
-- CAMPUS360
-- SYSTEME DE GESTION ACADEMIQUE
-- Base de donnees : gestion_etudiants
-- =====================================================

CREATE DATABASE IF NOT EXISTS gestion_etudiants
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;

USE gestion_etudiants;


-- =====================================================
-- 1. TABLE DES ADMINISTRATEURS
-- =====================================================

CREATE TABLE IF NOT EXISTS administrateurs (

    id INT AUTO_INCREMENT PRIMARY KEY,

    nom VARCHAR(100) NOT NULL,

    email VARCHAR(150) NOT NULL UNIQUE,

    mot_de_passe VARCHAR(255) NOT NULL,

    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP

) ENGINE=InnoDB;


-- =====================================================
-- 2. TABLE DES FILIERES
-- =====================================================

CREATE TABLE IF NOT EXISTS filieres (

    id INT AUTO_INCREMENT PRIMARY KEY,

    nom VARCHAR(100) NOT NULL UNIQUE,

    description TEXT,

    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP

) ENGINE=InnoDB;


-- =====================================================
-- 3. TABLE DES ETUDIANTS
-- =====================================================

CREATE TABLE IF NOT EXISTS etudiants (

    id INT AUTO_INCREMENT PRIMARY KEY,

    matricule VARCHAR(50) NOT NULL UNIQUE,

    nom VARCHAR(100) NOT NULL,

    prenom VARCHAR(100) NOT NULL,

    sexe ENUM('Masculin', 'Feminin') NOT NULL,

    date_naissance DATE,

    email VARCHAR(150) UNIQUE,

    telephone VARCHAR(30),

    adresse VARCHAR(255),

    filiere_id INT NOT NULL,

    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_etudiant_filiere

    FOREIGN KEY (filiere_id)

    REFERENCES filieres(id)

    ON UPDATE CASCADE

    ON DELETE RESTRICT

) ENGINE=InnoDB;


-- =====================================================
-- 4. TABLE DES MATIERES
-- =====================================================

CREATE TABLE IF NOT EXISTS matieres (

    id INT AUTO_INCREMENT PRIMARY KEY,

    nom VARCHAR(150) NOT NULL,

    coefficient DECIMAL(5,2) NOT NULL DEFAULT 1,

    filiere_id INT NOT NULL,

    CONSTRAINT fk_matiere_filiere

    FOREIGN KEY (filiere_id)

    REFERENCES filieres(id)

    ON UPDATE CASCADE

    ON DELETE RESTRICT

) ENGINE=InnoDB;


-- =====================================================
-- 5. TABLE DES NOTES
-- =====================================================

CREATE TABLE IF NOT EXISTS notes (

    id INT AUTO_INCREMENT PRIMARY KEY,

    etudiant_id INT NOT NULL,

    matiere_id INT NOT NULL,

    note DECIMAL(5,2) NOT NULL,

    semestre VARCHAR(30) NOT NULL,

    date_saisie TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT chk_note

    CHECK (note >= 0 AND note <= 20),

    CONSTRAINT fk_note_etudiant

    FOREIGN KEY (etudiant_id)

    REFERENCES etudiants(id)

    ON UPDATE CASCADE

    ON DELETE CASCADE,

    CONSTRAINT fk_note_matiere

    FOREIGN KEY (matiere_id)

    REFERENCES matieres(id)

    ON UPDATE CASCADE

    ON DELETE CASCADE,

    CONSTRAINT unique_note

    UNIQUE (etudiant_id, matiere_id, semestre)

) ENGINE=InnoDB;


-- =====================================================
-- 6. INDEX POUR OPTIMISER LES RECHERCHES
-- =====================================================

CREATE INDEX idx_etudiant_nom
ON etudiants(nom, prenom);

CREATE INDEX idx_etudiant_filiere
ON etudiants(filiere_id);

CREATE INDEX idx_matiere_filiere
ON matieres(filiere_id);

CREATE INDEX idx_note_etudiant
ON notes(etudiant_id);

CREATE INDEX idx_note_semestre
ON notes(semestre);


-- =====================================================
-- FIN DU SCRIPT CAMPUS360
-- =====================================================