<?php
require __DIR__ . '/vendor/autoload.php';

use Symfony\Component\Dotenv\Dotenv;

$dotenv = new Dotenv();
$dotenv->load(__DIR__ . '/.env');

echo "=== VÉRIFICATION COMPLÈTE DU PROJET ===\n\n";

// 1. Vérifier DATABASE_URL
echo "1. DATABASE_URL: " . ($_ENV['DATABASE_URL'] ?? 'NON CONFIGURÉ') . "\n\n";

// 2. Tester connexion MySQL
try {
    $pdo = new PDO(
        "mysql:host=127.0.0.1;port=3306;dbname=bda_db;charset=utf8mb4",
        "root",
        "",
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
    
    echo "2. ✅ Connexion MySQL: SUCCÈS!\n\n";
    
    // 3. Vérifier table users
    try {
        $stmt = $pdo->query("SELECT COUNT(*) as count FROM users");
        $count = $stmt->fetch()['count'];
        
        echo "3. ✅ Table 'users': $count utilisateur(s)\n\n";
        
        if ($count > 0) {
            echo "4. Utilisateurs dans la base:\n";
            $stmt = $pdo->query("SELECT id, username, email FROM users");
            foreach ($stmt as $row) {
                echo "   - ID: {$row['id']}, Username: {$row['username']}, Email: {$row['email']}\n";
            }
            echo "\n";
        } else {
            echo "4. ⚠️ AUCUN UTILISATEUR DANS LA BASE!\n";
            echo "   Exécutez: C:\\wamp64\\bin\\php\\php8.3.6\\php.exe setup_users.php\n\n";
        }
        
    } catch (PDOException $e) {
        echo "3. ❌ Table 'users' n'existe pas!\n";
        echo "   Erreur: " . $e->getMessage() . "\n\n";
        echo "   Importez le fichier create_users.sql via phpMyAdmin\n\n";
    }
    
} catch (PDOException $e) {
    echo "2. ❌ Connexion MySQL ÉCHEC!\n";
    echo "   Erreur: " . $e->getMessage() . "\n\n";
    echo "   Vérifiez que:\n";
    echo "   1. WAMP est démarré\n";
    echo "   2. MySQL tourne\n";
    echo "   3. La base 'bda_db' existe\n\n";
}

echo "=== FIN DE VÉRIFICATION ===\n";
