<?php
require __DIR__ . '/vendor/autoload.php';

use Symfony\Component\Dotenv\Dotenv;

$dotenv = new Dotenv();
$dotenv->load(__DIR__ . '/.env');

echo "=== MISE À JOUR DES RÔLES UTILISATEURS ===\n\n";

try {
    $pdo = new PDO(
        "mysql:host=127.0.0.1;port=3306;dbname=bda_db;charset=utf8mb4",
        "root",
        "",
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
    
    echo "✅ Connexion MySQL établie\n\n";
    
    // 1. Mettre à jour admin avec ROLE_ADMIN
    echo "1. Mise à jour de l'utilisateur 'admin'...\n";
    $stmt = $pdo->prepare("UPDATE users SET roles = ? WHERE username = ?");
    $adminRoles = json_encode(['ROLE_ADMIN']);
    $stmt->execute([$adminRoles, 'admin']);
    echo "   ✅ Admin mis à jour avec ROLE_ADMIN\n\n";
    
    // 2. Mettre à jour user avec ROLE_USER
    echo "2. Mise à jour de l'utilisateur 'user'...\n";
    $stmt = $pdo->prepare("UPDATE users SET roles = ? WHERE username = ?");
    $userRoles = json_encode(['ROLE_USER']);
    $stmt->execute([$userRoles, 'user']);
    echo "   ✅ User mis à jour avec ROLE_USER\n\n";
    
    // 3. Vérifier les mises à jour
    echo "3. Vérification des rôles...\n";
    $stmt = $pdo->query("SELECT id, username, email, roles FROM users ORDER BY id");
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($users as $user) {
        $roles = json_decode($user['roles'], true);
        $roleText = implode(', ', $roles);
        echo "   - {$user['username']} ({$user['email']}): {$roleText}\n";
    }
    
    echo "\n✅ Rôles utilisateurs mis à jour avec succès!\n\n";
    
} catch (PDOException $e) {
    echo "❌ Erreur: " . $e->getMessage() . "\n\n";
}

echo "=== FIN DE LA MISE À JOUR ===\n";
