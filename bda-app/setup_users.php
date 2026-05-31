<?php

/**
 * Script pour créer/mettre à jour les utilisateurs avec les bons mots de passe hachés
 * Exécutez ce fichier après avoir activé pdo_mysql
 */

echo "==============================================\n";
echo "  CRÉATION DES UTILISATEURS AVEC BONS HASHES\n";
echo "==============================================\n\n";

// Charger .env
$env_path = __DIR__ . '/.env';
if (!file_exists($env_path)) {
    echo "❌ Fichier .env non trouvé\n";
    exit(1);
}

$env_content = file_get_contents($env_path);
preg_match('/DATABASE_URL="([^"]+)"/', $env_content, $matches);

if (!$matches) {
    echo "❌ DATABASE_URL non trouvée dans .env\n";
    exit(1);
}

$database_url = $matches[1];
$dsn = parse_url($database_url);

$db_host = $dsn['host'] ?? 'localhost';
$db_port = $dsn['port'] ?? '3306';
$db_user = $dsn['user'] ?? 'root';
$db_pass = array_key_exists('pass', $dsn) ? urldecode($dsn['pass']) : '';
$db_name = ltrim($dsn['path'] ?? '', '/');

echo "Connexion à MySQL...\n";
echo "  Host: $db_host:$db_port\n";
echo "  Database: $db_name\n";
echo "  User: $db_user\n\n";

try {
    // Connexion PDO
    $pdo = new PDO(
        "mysql:host=$db_host;port=$db_port;dbname=$db_name;charset=utf8mb4",
        $db_user,
        $db_pass,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
    
    echo "✅ Connecté avec succès!\n\n";
    
    // Vérifier si la table users existe
    $result = $pdo->query("SHOW TABLES LIKE 'users'");
    if ($result->rowCount() == 0) {
        echo "❌ Table 'users' n'existe pas!\n";
        echo "Exécutez d'abord create_users.sql dans phpMyAdmin\n\n";
        exit(1);
    }
    
    echo "✓ Table 'users' trouvée\n\n";
    
    // Hacher les mots de passe avec la méthode de Symfony
    $admin_password = 'admin123';
    $user_password = 'user123';
    
    // Utiliser password_hash de PHP (compatible avec Symfony)
    $hashed_admin = password_hash($admin_password, PASSWORD_ARGON2ID);
    $hashed_user = password_hash($user_password, PASSWORD_ARGON2ID);
    
    echo "Mots de passe hachés:\n";
    echo "  admin123 → " . substr($hashed_admin, 0, 50) . "...\n";
    echo "  user123  → " . substr($hashed_user, 0, 50) . "...\n\n";
    
    // Supprimer les anciens utilisateurs s'ils existent
    echo "Nettoyage des anciens utilisateurs...\n";
    $pdo->exec("DELETE FROM users WHERE username IN ('admin', 'user')");
    echo "✅ Anciens utilisateurs supprimés\n\n";
    
    // Insérer le nouvel utilisateur admin
    echo "Création de l'utilisateur 'admin'...\n";
    $stmt = $pdo->prepare("
        INSERT INTO users (username, email, password, roles, created_at) 
        VALUES (:username, :email, :password, :roles, NOW())
    ");
    
    $stmt->execute([
        'username' => 'admin',
        'email' => 'admin@bda.com',
        'password' => $hashed_admin,
        'roles' => json_encode(['ROLE_ADMIN']),
    ]);
    
    echo "✅ Admin créé avec succès!\n";
    echo "   Username: admin\n";
    echo "   Password: admin123\n";
    echo "   Email: admin@bda.com\n\n";
    
    // Insérer le nouvel utilisateur user
    echo "Création de l'utilisateur 'user'...\n";
    $stmt->execute([
        'username' => 'user',
        'email' => 'user@bda.com',
        'password' => $hashed_user,
        'roles' => json_encode(['ROLE_USER']),
    ]);
    
    echo "✅ User créé avec succès!\n";
    echo "   Username: user\n";
    echo "   Password: user123\n";
    echo "   Email: user@bda.com\n\n";
    
    // Vérification finale
    echo "==============================================\n";
    echo "  VÉRIFICATION FINALE\n";
    echo "==============================================\n\n";
    
    $stmt = $pdo->query("SELECT id, username, email, roles FROM users ORDER BY id");
    $users = $stmt->fetchAll();
    
    echo "Utilisateurs dans la base:\n";
    foreach ($users as $u) {
        $roles_data = json_decode($u['roles'], true);
        $roles = is_array($roles_data) ? implode(', ', $roles_data) : $u['roles'];
        echo "  ✓ {$u['username']} ({$u['email']}) - Rôles: $roles\n";
    }
    
    echo "\n==============================================\n";
    echo "  ✅ SUCCÈS! TOUS LES UTILISATEURS SONT PRÊTS\n";
    echo "==============================================\n\n";
    
    echo "Vous pouvez maintenant tester la connexion:\n\n";
    echo "1. Lancez le serveur:\n";
    echo "   C:\\wamp64\\bin\\php\\php8.3.6\\php.exe -S localhost:8000 -t public\n\n";
    echo "2. Ouvrez: http://localhost:8000/login\n\n";
    echo "3. Connectez-vous avec:\n";
    echo "   Username: admin\n";
    echo "   Password: admin123\n\n";
    echo "OU\n\n";
    echo "   Username: user\n";
    echo "   Password: user123\n\n";
    echo "==============================================\n";
    
} catch (PDOException $e) {
    echo "\n❌ Erreur de base de données:\n";
    echo "   " . $e->getMessage() . "\n\n";
    echo "Vérifiez que:\n";
    echo "  1. pdo_mysql est activé (php -m | findstr pdo_mysql)\n";
    echo "  2. MySQL tourne (WAMP démarré)\n";
    echo "  3. La base bda_db existe\n";
    echo "  4. Les identifiants dans .env sont corrects\n\n";
    exit(1);
} catch (Exception $e) {
    echo "\n❌ Erreur:\n";
    echo "   " . $e->getMessage() . "\n\n";
    exit(1);
}
