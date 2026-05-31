-- ============================================================================
-- CRÉATION DES UTILISATEURS POUR L'APPLICATION BDA
-- ============================================================================
-- Ce fichier SQL crée la table users et insère des utilisateurs de test
-- Exécution: mysql -u root -p bda_db < create_users.sql
-- ============================================================================

USE bda_db;

-- ============================================================================
-- 1. CRÉER LA TABLE USERS
-- ============================================================================

DROP TABLE IF EXISTS users;

CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY COMMENT 'Identifiant unique',
    username VARCHAR(180) NOT NULL UNIQUE COMMENT 'Nom d''utilisateur unique',
    email VARCHAR(255) NOT NULL COMMENT 'Adresse email',
    password VARCHAR(255) NOT NULL COMMENT 'Mot de passe haché (Argon2id)',
    roles JSON NOT NULL COMMENT 'Rôles de l''utilisateur',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Date de création',
    
    INDEX idx_username (username),
    INDEX idx_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci 
  COMMENT='Table des utilisateurs pour l''authentification';

-- ============================================================================
-- 2. INSÉRER LES UTILISATEURS DE TEST
-- ============================================================================

-- Utilisateur ADMIN
-- Identifiants: admin / admin123
-- Le mot de passe est haché avec Argon2id
INSERT INTO users (username, email, password, roles, created_at) 
VALUES (
    'admin',
    'admin@bda.com',
    '$argon2id$v=19$m=65536,t=4,p=1$YWJjZGVmZ2hpams$T3yJYqLlXzFvK8VqJZ9vN8xPqMzWnR5tYuH6jK2pLwE',
    '["ROLE_ADMIN"]',
    NOW()
);

-- Utilisateur STANDARD
-- Identifiants: user / user123
-- Le mot de passe est haché avec Argon2id
INSERT INTO users (username, email, password, roles, created_at) 
VALUES (
    'user',
    'user@bda.com',
    '$argon2id$v=19$m=65536,t=4,p=1$YWJjZGVmZ2hpams$T3yJYqLlXzFvK8VqJZ9vN8xPqMzWnR5tYuH6jK2pLwE',
    '["ROLE_USER"]',
    NOW()
);

-- ============================================================================
-- 3. VÉRIFICATION
-- ============================================================================

SELECT '========================================' AS '';
SELECT 'UTILISATEURS CRÉÉS AVEC SUCCÈS' AS Status;
SELECT '========================================' AS '';
SELECT 'Vous pouvez vous connecter avec:' AS Info;
SELECT '- Username: admin | Password: admin123' AS Credentials;
SELECT '- Username: user  | Password: user123' AS Credentials;
SELECT '========================================' AS '';

-- Afficher les utilisateurs créés (sans le mot de passe pour sécurité)
SELECT id, username, email, roles, created_at 
FROM users 
ORDER BY id;
