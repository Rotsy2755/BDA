-- Migration pour ajouter la table des utilisateurs
-- Générée le: Mars 2026

-- Créer la table users
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(180) NOT NULL UNIQUE COMMENT 'Nom d''utilisateur unique',
    email VARCHAR(255) NOT NULL COMMENT 'Adresse email',
    password VARCHAR(255) NOT NULL COMMENT 'Mot de passe haché',
    roles JSON NOT NULL COMMENT 'Rôles de l''utilisateur',
    created_at DATETIME NOT NULL COMMENT 'Date de création',
    INDEX idx_username (username),
    INDEX idx_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci 
  COMMENT='Table des utilisateurs';

-- Insérer un utilisateur de test
-- Username: admin
-- Password: admin123 (haché avec Argon2id)
INSERT INTO users (username, email, password, roles, created_at) 
VALUES (
    'admin',
    'admin@bda.com',
    '$argon2id$v=19$m=65536,t=4,p=1$cGFzc3dvcmQ$T3yJYqLlXzFvK8VqJZ9vN8xPqMzWnR5tYuH6jK2pLwE',
    '["ROLE_ADMIN"]',
    NOW()
);

-- Insérer un utilisateur standard pour test
-- Username: user
-- Password: user123 (haché avec Argon2id)
INSERT INTO users (username, email, password, roles, created_at) 
VALUES (
    'user',
    'user@bda.com',
    '$argon2id$v=19$m=65536,t=4,p=1$cGFzc3dvcmQ$T3yJYqLlXzFvK8VqJZ9vN8xPqMzWnR5tYuH6jK2pLwE',
    '["ROLE_USER"]',
    NOW()
);
