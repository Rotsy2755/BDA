-- ============================================================================
-- MANUEL D'APPLICATION - Correction Audit Utilisateur
-- ============================================================================
-- Ce fichier contient les commandes SQL à exécuter MANUELLEMENT dans MySQL
-- pour appliquer la correction si le script PHP ne fonctionne pas
-- ============================================================================

-- ÉTAPE 1: Se connecter à MySQL
-- ================================
-- Ouvrez phpMyAdmin, MySQL Workbench, ou votre terminal MySQL
-- Connectez-vous avec: root / (votre mot de passe)

-- ÉTAPE 2: Sélectionner la base de données
-- ==========================================
USE bda_db;

-- ÉTAPE 3: Supprimer les anciens triggers
-- ========================================
DROP TRIGGER IF EXISTS audit_facture_insert;
DROP TRIGGER IF EXISTS audit_facture_update;
DROP TRIGGER IF EXISTS audit_facture_delete;

-- ÉTAPE 4: Créer le trigger INSERT
-- =================================
DELIMITER $$
CREATE TRIGGER audit_facture_insert 
AFTER INSERT ON facture
FOR EACH ROW
BEGIN
    DECLARE user_name VARCHAR(100);
    
    -- Récupérer l'utilisateur connecté depuis la session MySQL (défini par Symfony)
    SET user_name = IFNULL(@current_user, 'Anonyme');
    
    INSERT INTO audit_facture (type_action, date_mise_a_jour, facture_id, nom, date_facture, montant, ancien_montant, montant_nouv, user)
    VALUES ('INSERT', NOW(), NEW.id, NEW.nom, NEW.date_facture, NEW.montant, NULL, NEW.montant, user_name);
END$$
DELIMITER ;

-- ÉTAPE 5: Créer le trigger UPDATE
-- =================================
DELIMITER $$
CREATE TRIGGER audit_facture_update 
BEFORE UPDATE ON facture
FOR EACH ROW
BEGIN
    DECLARE user_name VARCHAR(100);
    
    -- Récupérer l'utilisateur connecté depuis la session MySQL (défini par Symfony)
    SET user_name = IFNULL(@current_user, 'Anonyme');
    
    INSERT INTO audit_facture (type_action, date_mise_a_jour, facture_id, nom, date_facture, montant, ancien_montant, montant_nouv, user)
    VALUES ('UPDATE', NOW(), OLD.id, NEW.nom, NEW.date_facture, NEW.montant, OLD.montant, NEW.montant, user_name);
END$$
DELIMITER ;

-- ÉTAPE 6: Créer le trigger DELETE
-- =================================
DELIMITER $$
CREATE TRIGGER audit_facture_delete 
BEFORE DELETE ON facture
FOR EACH ROW
BEGIN
    DECLARE user_name VARCHAR(100);
    
    -- Récupérer l'utilisateur connecté depuis la session MySQL (défini par Symfony)
    SET user_name = IFNULL(@current_user, 'Anonyme');
    
    INSERT INTO audit_facture (type_action, date_mise_a_jour, facture_id, nom, date_facture, montant, ancien_montant, montant_nouv, user)
    VALUES ('DELETE', NOW(), OLD.id, OLD.nom, OLD.date_facture, OLD.montant, OLD.montant, NULL, user_name);
END$$
DELIMITER ;

-- ÉTAPE 7: Vérifier que les triggers ont été créés
-- ==================================================
SHOW TRIGGERS LIKE 'facture';

-- Vous devriez voir apparaître:
-- | audit_facture_insert | AFTER INSERT  | facture |
-- | audit_facture_update | BEFORE UPDATE | facture |
-- | audit_facture_delete | BEFORE DELETE | facture |

-- ÉTAPE 8: Tester les triggers (Optionnel)
-- =========================================
-- Test manuel sans Symfony (affichera "Anonyme")
INSERT INTO facture (nom, date_facture, montant) VALUES ('TEST-MANUEL', CURDATE(), 100.00);

-- Vérifier l'audit
SELECT * FROM audit_facture ORDER BY id DESC LIMIT 1;
-- Le champ "user" devrait afficher "Anonyme" (car test manuel sans Symfony)

-- Avec Symfony, le user affichera le vrai nom d'utilisateur connecté

-- ============================================================================
-- FIN DU SCRIPT MANUEL
-- ============================================================================
-- Après avoir exécuté ce script:
-- 1. Videz le cache Symfony: php bin/console cache:clear
-- 2. Connectez-vous avec un utilisateur
-- 3. Créez une facture
-- 4. Consultez l'audit - le nom de l'utilisateur devrait apparaître
-- ============================================================================
