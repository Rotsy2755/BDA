-- ============================================================================
-- SOLUTION SIMPLE - Utiliser username depuis Symfony
-- ============================================================================
-- Cette approche utilise des événements Doctrine pour mettre à jour 
-- le champ user APRÈS l'insertion via trigger
-- ============================================================================

USE bda_db;

-- Vérifier les triggers actuels
SELECT '--- TRIGGERS ACTUELS ---' AS '';
SHOW TRIGGERS LIKE 'facture';

-- Mettre à jour pour utiliser le username de la session
DROP TRIGGER IF EXISTS audit_facture_insert;
DROP TRIGGER IF EXISTS audit_facture_update;
DROP TRIGGER IF EXISTS audit_facture_delete;

DELIMITER $$

-- Trigger INSERT - Utilise COALESCE avec @current_user ou extrait depuis USER()
CREATE TRIGGER audit_facture_insert 
AFTER INSERT ON facture
FOR EACH ROW
BEGIN
    DECLARE v_user VARCHAR(100);
    SET v_user = IFNULL(@current_user, SUBSTRING_INDEX(USER(), '@', 1));
    INSERT INTO audit_facture (type_action, date_mise_a_jour, facture_id, nom, 
        date_facture, montant, ancien_montant, montant_nouv, user)
    VALUES ('INSERT', NOW(), NEW.id, NEW.nom, NEW.date_facture, 
        NEW.montant, NULL, NEW.montant, v_user);
END$$

DELIMITER ;

DELIMITER $$

-- Trigger UPDATE
CREATE TRIGGER audit_facture_update 
BEFORE UPDATE ON facture
FOR EACH ROW
BEGIN
    DECLARE v_user VARCHAR(100);
    SET v_user = IFNULL(@current_user, SUBSTRING_INDEX(USER(), '@', 1));
    INSERT INTO audit_facture (type_action, date_mise_a_jour, facture_id, nom, 
        date_facture, montant, ancien_montant, montant_nouv, user)
    VALUES ('UPDATE', NOW(), OLD.id, NEW.nom, NEW.date_facture, 
        NEW.montant, OLD.montant, NEW.montant, v_user);
END$$

DELIMITER ;

DELIMITER $$

-- Trigger DELETE
CREATE TRIGGER audit_facture_delete 
BEFORE DELETE ON facture
FOR EACH ROW
BEGIN
    DECLARE v_user VARCHAR(100);
    SET v_user = IFNULL(@current_user, SUBSTRING_INDEX(USER(), '@', 1));
    INSERT INTO audit_facture (type_action, date_mise_a_jour, facture_id, nom, 
        date_facture, montant, ancien_montant, montant_nouv, user)
    VALUES ('DELETE', NOW(), OLD.id, OLD.nom, OLD.date_facture, 
        OLD.montant, OLD.montant, NULL, v_user);
END$$

DELIMITER ;

SELECT '========================================' AS '';
SELECT '✅ TRIGGERS MIS À JOUR' AS Status;
SELECT '========================================' AS '';
SHOW TRIGGERS LIKE 'facture';
