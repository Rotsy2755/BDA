-- Migration pour créer les tables et triggers d'audit
-- Exécuter ce script SQL dans MySQL

-- Supprimer les anciens triggers s'ils existent
DROP TRIGGER IF EXISTS audit_facture_insert;
DROP TRIGGER IF EXISTS audit_facture_update;
DROP TRIGGER IF EXISTS audit_facture_delete;

-- Créer la table facture
CREATE TABLE IF NOT EXISTS facture (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(100) NOT NULL,
    date_facture DATE NOT NULL,
    montant DECIMAL(10, 2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Créer la table audit_facture
CREATE TABLE IF NOT EXISTS audit_facture (
    id INT AUTO_INCREMENT PRIMARY KEY,
    type_action VARCHAR(50) NOT NULL,
    date_mise_a_jour DATETIME NOT NULL,
    facture_id INT NOT NULL,
    nom VARCHAR(100) NOT NULL,
    date_facture DATE NOT NULL,
    montant DECIMAL(10, 2) NOT NULL,
    ancien_montant DECIMAL(10, 2) NULL,
    montant_nouv DECIMAL(10, 2) NULL,
    user VARCHAR(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Trigger pour INSERT (après l'insertion)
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

-- Trigger pour UPDATE (avant la mise à jour pour capturer l'ancien montant)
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

-- Trigger pour DELETE (avant la suppression)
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

-- Afficher les triggers créés
SHOW TRIGGERS LIKE 'facture';
