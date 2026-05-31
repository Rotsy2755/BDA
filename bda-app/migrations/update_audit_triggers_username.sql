-- Mise à jour des triggers d'audit pour utiliser le nom d'utilisateur Symfony
-- Ce script met à jour les triggers existants pour capturer le bon utilisateur

-- Supprimer les anciens triggers
DROP TRIGGER IF EXISTS audit_facture_insert;
DROP TRIGGER IF EXISTS audit_facture_update;
DROP TRIGGER IF EXISTS audit_facture_delete;

-- Recréer le trigger INSERT avec le bon utilisateur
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

-- Recréer le trigger UPDATE avec le bon utilisateur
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

-- Recréer le trigger DELETE avec le bon utilisateur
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

-- Vérifier que les triggers ont été créés
SHOW TRIGGERS LIKE 'facture';

SELECT 'Triggers mis à jour avec succès!' AS status;
