-- ============================================================================
-- CORRIGER LES MOTS DE PASSE - BDA Invoice Audit Application
-- ============================================================================
-- Ce script met à jour les mots de passe avec des hashs VALIDES
-- Exécuter APRÈS avoir importé database_complete_v2.sql
-- ============================================================================

USE bda_db;

-- Vérifier les utilisateurs actuels
SELECT '--- UTILISATEURS ACTUELS ---' AS '';
SELECT id, username, email FROM users;

-- Mettre à jour ADMIN avec le BON hash (admin123)
UPDATE users 
SET password = '$2y$13$okb6UIl0aMVl6sVrHp.C3.OKlDYspFaCQqk2YZC8xZVBYaS8cUOg.'
WHERE username = 'admin';

-- Mettre à jour USER avec le BON hash (user123)
UPDATE users 
SET password = '$2y$13$SA02woq5u1WkxZkkWiVmVuAajBPJ3RhtVF1tbgLCkkGodsUcwIyLi'
WHERE username = 'user';

-- Vérifier la mise à jour
SELECT '--- NOUVEAUX HASHS ---' AS '';
SELECT id, username, SUBSTRING(password, 1, 20) AS 'Hash_debut' FROM users;

SELECT '========================================' AS '';
SELECT '✅ MOTS DE PASSE MIS À JOUR' AS Status;
SELECT '========================================' AS '';
SELECT '' AS '';
SELECT 'Nouveaux identifiants:' AS '';
SELECT 'Admin: admin / admin123' AS '';
SELECT 'User: user / user123' AS '';
SELECT '' AS '';
