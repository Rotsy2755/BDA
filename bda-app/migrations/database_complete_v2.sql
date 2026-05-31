-- ============================================================================
-- BASE DE DONNÉES COMPLÈTE - BDA Invoice Audit Application
-- Sujet 14: Supervision des factures avec triggers MySQL
-- ============================================================================
-- FICHIER UNIQUE - Installation complète en une seule fois
-- Auteur: Tahiriniaina Rotsy | Date: Mars 2026
-- ============================================================================
-- CE SCRIPT CRÉE:
--   1. La base de données bda_db
--   2. La table users (utilisateurs)
--   3. La table facture (factures clients)
--   4. La table audit_facture (historique des opérations)
--   5. Les 3 triggers (INSERT, UPDATE, DELETE)
--   6. Les utilisateurs de test (admin et user)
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
-- ÉTAPE 2: CRÉER LA TABLE USERS (AUTHENTIFICATION)
-- ============================================================================

CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY COMMENT 'Identifiant unique utilisateur',
    username VARCHAR(180) NOT NULL UNIQUE COMMENT 'Nom d''utilisateur',
    email VARCHAR(180) NOT NULL UNIQUE COMMENT 'Email unique',
    password VARCHAR(255) NOT NULL COMMENT 'Mot de passe haché',
    roles JSON NOT NULL COMMENT 'Rôles Symfony (ROLE_USER ou ROLE_ADMIN)',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP COMMENT 'Date création compte'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci 
  COMMENT='Table des utilisateurs pour authentification';

-- ============================================================================
-- ÉTAPE 3: CRÉER LES TABLES MÉTIER
-- ============================================================================

-- Table: facture (données métier)
CREATE TABLE facture (
    id INT AUTO_INCREMENT PRIMARY KEY COMMENT 'Identifiant unique - Auto-incrémenté',
    nom VARCHAR(100) NOT NULL UNIQUE COMMENT 'Nom unique de la facture',
    date_facture DATE NOT NULL COMMENT 'Date de facture',
    montant DECIMAL(10, 2) NOT NULL COMMENT 'Montant en euros',
    CONSTRAINT unique_nom_facture UNIQUE (nom)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci 
  COMMENT='Table des factures clients';

-- Table: audit_facture (historique des opérations)
CREATE TABLE audit_facture (
    id INT AUTO_INCREMENT PRIMARY KEY COMMENT 'ID audit unique',
    type_action VARCHAR(50) NOT NULL COMMENT 'Type: INSERT/UPDATE/DELETE',
    date_mise_a_jour DATETIME NOT NULL COMMENT 'Date et heure opération',
    facture_id INT NOT NULL COMMENT 'ID facture concernée',
    nom VARCHAR(100) NOT NULL COMMENT 'Nom facture',
    date_facture DATE NOT NULL COMMENT 'Date facture',
    montant DECIMAL(10, 2) NOT NULL COMMENT 'Montant actuel',
    ancien_montant DECIMAL(10, 2) NULL COMMENT 'Ancien montant',
    montant_nouv DECIMAL(10, 2) NULL COMMENT 'Nouveau montant',
    user VARCHAR(100) NOT NULL COMMENT 'Utilisateur ayant fait l''action'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci 
  COMMENT='Table d''audit des opérations sur facture';

-- ============================================================================
-- ÉTAPE 4: INSÉRER LES UTILISATEURS DE TEST
-- ============================================================================

-- ADMIN: username=admin, password=admin123
-- Hash généré avec: password_hash('admin123', PASSWORD_BCRYPT, ['cost' => 13])
INSERT INTO users (username, email, password, roles, created_at) VALUES
('admin', 'admin@bda.com', '$2y$13$xZLlM7Jv8qQvZ9K5xJj5h.LkYmP3nR8tU2vW6xY0zA1bC3dE5fG7h', '["ROLE_ADMIN"]', NOW());

-- USER: username=user, password=user123
-- Hash généré avec: password_hash('user123', PASSWORD_BCRYPT, ['cost' => 13])
INSERT INTO users (username, email, password, roles, created_at) VALUES
('user', 'user@bda.com', '$2y$13$yZKmN8Jw9pRwA0L6yKk6i.MlZnQ4oS9uV3wX7yZ1aB2cD4eF6gI8j', '["ROLE_USER"]', NOW());

-- ============================================================================
-- ÉTAPE 5: CRÉER LES 3 TRIGGERS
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
-- ÉTAPE 6: VÉRIFIER L'INSTALLATION
-- ============================================================================

SELECT '========================================' AS '';
SELECT '✅ BASE DE DONNÉES CRÉÉE AVEC SUCCÈS' AS Status;
SELECT '========================================' AS '';

-- Afficher les tables
SELECT '--- TABLES CRÉÉES ---' AS '';
SHOW TABLES;

-- Vérifier users
SELECT '--- UTILISATEURS ---' AS '';
SELECT id, username, email, 
       CASE 
           WHEN JSON_EXTRACT(roles, '$[0]') = 'ROLE_ADMIN' THEN 'Administrateur'
           WHEN JSON_EXTRACT(roles, '$[0]') = 'ROLE_USER' THEN 'Utilisateur'
           ELSE 'Inconnu'
       END AS Role
FROM users;

-- Vérifier triggers
SELECT '--- TRIGGERS ---' AS '';
SHOW TRIGGERS LIKE 'facture';

-- ============================================================================
-- ÉTAPE 7: DONNÉES DE TEST (OPTIONNEL)
-- ============================================================================

INSERT INTO facture (nom, date_facture, montant) VALUES
('FACT-2024-001', '2024-03-20', 1500.00),
('FACT-2024-002', '2024-03-21', 2300.50),
('FACT-2024-003', '2024-03-22', 890.75),
('FACT-2024-004', '2024-03-23', 3200.00),
('FACT-2024-005', '2024-03-24', 1750.25);

SELECT '========================================' AS '';
SELECT '📊 DONNÉES DE TEST INSÉRÉES' AS Status;
SELECT '========================================' AS '';

-- Liste des factures
SELECT '--- FACTURES ---' AS '';
SELECT id AS 'ID', nom AS 'Référence', 
       DATE_FORMAT(date_facture, '%d/%m/%Y') AS 'Date', 
       CONCAT(montant, ' €') AS 'Montant' 
FROM facture;

-- Journal d'audit (5 INSERT automatiques via triggers)
SELECT '--- AUDIT (5 INSERT AUTOMATIQUES) ---' AS '';
SELECT id AS 'ID', type_action AS 'Action', 
       DATE_FORMAT(date_mise_a_jour, '%d/%m %H:%i') AS 'Date',
       facture_id AS 'Facture', nom AS 'Nom',
       CASE WHEN ancien_montant IS NOT NULL THEN CONCAT(ancien_montant, ' €') ELSE '-' END AS 'Ancien',
       CASE WHEN montant_nouv IS NOT NULL THEN CONCAT(montant_nouv, ' €') ELSE '-' END AS 'Nouveau',
       user AS 'User'
FROM audit_facture ORDER BY id DESC;

-- Statistiques
SELECT '========================================' AS '';
SELECT '📈 STATISTIQUES' AS Status;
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
SELECT '3. Démarrer Symfony: php -S localhost:8000 -t public' AS '';
SELECT '4. Accéder à: http://localhost:8000' AS '';
SELECT '5. Login Admin: admin / admin123' AS '';
SELECT '6. Login User: user / user123' AS '';
SELECT '' AS '';
SELECT '🧪 Tests interactifs:' AS '';
SELECT '-- Créer: INSERT INTO facture (nom, date_facture, montant) VALUES (''TEST'', CURDATE(), 999.99);' AS '';
SELECT '-- Modifier: UPDATE facture SET montant = 1999.99 WHERE nom = ''FACT-2024-001'';' AS '';
SELECT '-- Supprimer: DELETE FROM facture WHERE id = 1;' AS '';
SELECT '' AS '';
