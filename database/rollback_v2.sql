-- =====================================================
-- CAMPUS360 V2 - SCRIPT DE ROLLBACK (REVERSIBILITE)
-- =====================================================

USE gestion_etudiants;

ALTER TABLE notes DROP FOREIGN KEY fk_note_annee;
ALTER TABLE notes ADD UNIQUE KEY unique_note (etudiant_id, matiere_id, semestre);
ALTER TABLE notes DROP INDEX unique_note_annee;
ALTER TABLE notes DROP COLUMN annee_academique_id;

DROP TABLE IF EXISTS journal_activite;
DROP TABLE IF EXISTS parametres_etablissement;
DROP TABLE IF EXISTS annees_academiques;

ALTER TABLE administrateurs
    DROP COLUMN role,
    DROP COLUMN actif,
    DROP COLUMN derniere_connexion;
