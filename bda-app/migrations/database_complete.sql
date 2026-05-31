-- ============================================================================
-- BASE DE DONNÉES COMPLÈTE - BDA Invoice Audit Application
-- Sujet 14: Supervision des factures avec triggers MySQL
-- ============================================================================
-- FICHIER UNIQUE - Installation complète en une seule fois
-- Auteur: Tahiriniaina Rotsy | Date: Mars 2026
-- ============================================================================

-- ============================================================================
-- ÉTAPE 1: CRÉER LA BASE DE DONNÉES
-- ============================================================================

DROP DATABASE IF EXISTS bda_db;
CREATE DATABASE IF NOT EXISTS bda_db 
CHARACTER SET utf8mb4 
COLLATE utf8mb4_unicode_ci;

USE bda_db;

-- ============================================================================
-- ÉTAPE 2: CRÉER LES TABLES
-- ============================================================================

-- Table: facture (données métier)
CREATE TABLE facture (
    id INT AUTO_INCREMENT PRIMARY KEY COMMENT 'Identifiant unique - Auto-incrémenté (jamais réutilisé)',
    nom VARCHAR(100) NOT NULL UNIQUE COMMENT 'Nom unique de la facture',
    date_facture DATE NOT NULL COMMENT 'Date de facture',
    montant DECIMAL(10, 2) NOT NULL COMMENT 'Montant en euros',
    CONSTRAINT unique_nom_facture UNIQUE (nom)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci 
  COMMENT='Table des factures clients';

-- Table: audit_facture (historique des opérations)
CREATE TABLE audit_facture (
    id INT AUTO_INCREMENT PRIMARY KEY COMMENT 'Identifiant unique audit',
    type_action VARCHAR(50) NOT NULL COMMENT 'Type: INSERT/UPDATE/DELETE',
    date_mise_a_jour DATETIME NOT NULL COMMENT 'Date et heure opération',
    facture_id INT NOT NULL COMMENT 'ID facture concernée',
    nom VARCHAR(100) NOT NULL COMMENT 'Nom facture',
    date_facture DATE NOT NULL COMMENT 'Date facture',
    montant DECIMAL(10, 2) NOT NULL COMMENT 'Montant actuel',
    ancien_montant DECIMAL(10, 2) NULL COMMENT 'Ancien montant',
    montant_nouv DECIMAL(10, 2) NULL COMMENT 'Nouveau montant',
    user VARCHAR(100) NOT NULL COMMENT 'Utilisateur'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci 
  COMMENT='Table d''audit des opérations';

-- ============================================================================
-- ÉTAPE 3: CRÉER LES 3 TRIGGERS
-- ============================================================================

-- Trigger 1: AFTER INSERT - Enregistre les créations
DELIMITER $$
CREATE TRIGGER audit_facture_insert 
AFTER INSERT ON facture
FOR EACH ROW
INSERT INTO audit_facture (type_action, date_mise_a_jour, facture_id, nom, 
    date_facture, montant, ancien_montant, montant_nouv, user)
VALUES ('INSERT', NOW(), NEW.id, NEW.nom, NEW.date_facture, 
    NEW.montant, NULL, NEW.montant, SUBSTRING_INDEX(USER(), '@', 1))
$$
DELIMITER ;

-- Trigger 2: BEFORE UPDATE - Capture ancien/nouveau montants
DELIMITER $$
CREATE TRIGGER audit_facture_update 
BEFORE UPDATE ON facture
FOR EACH ROW
INSERT INTO audit_facture (type_action, date_mise_a_jour, facture_id, nom, 
    date_facture, montant, ancien_montant, montant_nouv, user)
VALUES ('UPDATE', NOW(), OLD.id, NEW.nom, NEW.date_facture, 
    NEW.montant, OLD.montant, NEW.montant, SUBSTRING_INDEX(USER(), '@', 1))
$$
DELIMITER ;

-- Trigger 3: BEFORE DELETE - Sauvegarde avant suppression
DELIMITER $$
CREATE TRIGGER audit_facture_delete 
BEFORE DELETE ON facture
FOR EACH ROW
INSERT INTO audit_facture (type_action, date_mise_a_jour, facture_id, nom, 
    date_facture, montant, ancien_montant, montant_nouv, user)
VALUES ('DELETE', NOW(), OLD.id, OLD.nom, OLD.date_facture, 
    OLD.montant, OLD.montant, NULL, SUBSTRING_INDEX(USER(), '@', 1))
$$
DELIMITER ;

-- ============================================================================
-- ÉTAPE 4: VÉRIFIER LES TRIGGERS
-- ============================================================================

SELECT '========================================' AS '';
SELECT 'TRIGGERS CRÉÉS AVEC SUCCÈS' AS Status;
SELECT '========================================' AS '';
SHOW TRIGGERS LIKE 'facture';

-- ============================================================================
-- ÉTAPE 5: DONNÉES DE TEST (OPTIONNEL)
-- ============================================================================

INSERT INTO facture (nom, date_facture, montant) VALUES
('FACT-2024-001', '2024-03-20', 1500.00),
('FACT-2024-002', '2024-03-21', 2300.50),
('FACT-2024-003', '2024-03-22', 890.75),
('FACT-2024-004', '2024-03-23', 3200.00),
('FACT-2024-005', '2024-03-24', 1750.25);

-- ============================================================================
-- ÉTAPE 6: AFFICHER RÉSULTATS
-- ============================================================================

SELECT '========================================' AS '';
SELECT 'DONNÉES INSÉRÉES' AS Status;
SELECT '========================================' AS '';

-- Liste des factures
SELECT '--- FACTURES ---' AS '';
SELECT id AS 'ID', nom AS 'Référence', 
       DATE_FORMAT(date_facture, '%d/%m/%Y') AS 'Date', 
       CONCAT(montant, ' €') AS 'Montant' 
FROM facture;

-- Journal d'audit (5 INSERT automatiques)
SELECT '--- AUDIT (5 INSERT) ---' AS '';
SELECT id AS 'ID', type_action AS 'Action', 
       DATE_FORMAT(date_mise_a_jour, '%d/%m %H:%i') AS 'Date',
       facture_id AS 'Facture', nom AS 'Nom',
       CASE WHEN ancien_montant IS NOT NULL THEN CONCAT(ancien_montant, ' €') ELSE '-' END AS 'Ancien',
       CASE WHEN montant_nouv IS NOT NULL THEN CONCAT(montant_nouv, ' €') ELSE '-' END AS 'Nouveau',
       user AS 'User'
FROM audit_facture ORDER BY id DESC;

-- Statistiques
SELECT '========================================' AS '';
SELECT 'STATISTIQUES' AS Status;
SELECT '========================================' AS '';

SELECT 
    type_action AS 'Type d''action',
    COUNT(*) AS 'Nombre',
    CASE type_action 
        WHEN 'INSERT' THEN 'Créations'
        WHEN 'UPDATE' THEN 'Modifications'
        WHEN 'DELETE' THEN 'Suppressions'
    END AS 'Description'
FROM audit_facture
GROUP BY type_action
UNION ALL
SELECT 'TOTAL', COUNT(*), '=== TOTAL ===' FROM audit_facture
ORDER BY `Nombre` DESC;

-- ============================================================================
-- ÉTAPE 7: TEST INTERACTIF (DÉCOMMENTER POUR TESTER)
-- ============================================================================

-- Test 1: Créer une nouvelle facture
-- INSERT INTO facture (nom, date_facture, montant) 
-- VALUES ('TEST-INSERT', CURDATE(), 999.99);
-- SELECT '✓ INSERT testé - Vérifiez audit_facture' AS Result;

-- Test 2: Modifier une facture
-- UPDATE facture SET montant = 1999.99 WHERE nom = 'FACT-2024-001';
-- SELECT '✓ UPDATE testé - Vérifiez audit_facture (ancien/nouveau)' AS Result;

-- Test 3: Supprimer une facture
-- DELETE FROM facture WHERE id = 1;
-- SELECT '✓ DELETE testé - Vérifiez audit_facture' AS Result;

-- ============================================================================
-- FIN DU SCRIPT - BASE DE DONNÉES PRÊTE !
-- ============================================================================

SELECT '' AS '';
SELECT '========================================' AS '';
SELECT '✅ INSTALLATION TERMINÉE' AS Status;
SELECT '========================================' AS '';
SELECT '' AS '';
SELECT 'Prochaines étapes:' AS '';
SELECT '1. Configurer .env avec vos identifiants MySQL' AS '';
SELECT '   DATABASE_URL="mysql://root:@127.0.0.1:3306/bda_db?serverVersion=8.0.32&charset=utf8mb4"' AS '';
SELECT '2. Installer dépendances: composer install' AS '';
SELECT '3. Démarrer Symfony: symfony server:start' AS '';
SELECT '4. Accéder à: http://localhost:8000' AS '';
SELECT '' AS '';
SELECT '📚 Documentation: Consultez README.md' AS '';
SELECT '🧪 Tests: Exécutez GUIDE_DE_TEST.md' AS '';
SELECT '' AS '';
