-- ============================================================================
-- CORRIGER USER DANS AUDIT - Remplacer root par le vrai username
-- ============================================================================
-- Ce script met à jour les triggers pour utiliser une variable de session
-- qui sera définie par Symfony avant chaque opération
-- ============================================================================

USE bda_db;

-- Supprimer les anciens triggers
DROP TRIGGER IF EXISTS audit_facture_insert;
DROP TRIGGER IF EXISTS audit_facture_update;
DROP TRIGGER IF EXISTS audit_facture_delete;

-- ============================================================================
-- NOUVEAUX TRIGGERS - Utilisent @current_user au lieu de USER()
-- ============================================================================

-- Trigger 1: AFTER INSERT
DELIMITER $$
CREATE TRIGGER audit_facture_insert 
AFTER INSERT ON facture
FOR EACH ROW
INSERT INTO audit_facture (type_action, date_mise_a_jour, facture_id, nom, 
    date_facture, montant, ancien_montant, montant_nouv, user)
VALUES ('INSERT', NOW(), NEW.id, NEW.nom, NEW.date_facture, 
    NEW.montant, NULL, NEW.montant, IFNULL(@current_user, 'system'))
$$
DELIMITER ;

-- Trigger 2: BEFORE UPDATE
DELIMITER $$
CREATE TRIGGER audit_facture_update 
BEFORE UPDATE ON facture
FOR EACH ROW
INSERT INTO audit_facture (type_action, date_mise_a_jour, facture_id, nom, 
    date_facture, montant, ancien_montant, montant_nouv, user)
VALUES ('UPDATE', NOW(), OLD.id, NEW.nom, NEW.date_facture, 
    NEW.montant, OLD.montant, NEW.montant, IFNULL(@current_user, 'system'))
$$
DELIMITER ;

-- Trigger 3: BEFORE DELETE
DELIMITER $$
CREATE TRIGGER audit_facture_delete 
BEFORE DELETE ON facture
FOR EACH ROW
INSERT INTO audit_facture (type_action, date_mise_a_jour, facture_id, nom, 
    date_facture, montant, ancien_montant, montant_nouv, user)
VALUES ('DELETE', NOW(), OLD.id, OLD.nom, OLD.date_facture, 
    OLD.montant, OLD.montant, NULL, IFNULL(@current_user, 'system'))
$$
DELIMITER ;

-- ============================================================================
-- VÉRIFICATION
-- ============================================================================

SELECT '========================================' AS '';
SELECT '✅ TRIGGERS MIS À JOUR' AS Status;
SELECT '========================================' AS '';
SHOW TRIGGERS LIKE 'facture';

SELECT '' AS '';
SELECT 'Note: Les triggers utilisent maintenant @current_user' AS '';
SELECT 'Symfony doit définir cette variable avant chaque opération' AS '';
SELECT '' AS '';
