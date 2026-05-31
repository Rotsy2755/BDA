<?php

echo "=== TEST DE CONNEXION MYSQL ===" . PHP_EOL . PHP_EOL;

// Test avec les infos directes
try {
    $pdo = new PDO(
        "mysql:host=127.0.0.1;port=3306;dbname=bda_db;charset=utf8mb4",
        "root",
        "",
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
    
    echo "✅ Connexion MySQL: SUCCÈS!" . PHP_EOL . PHP_EOL;
    
    // Vérifier table users
    try {
        $stmt = $pdo->query("SELECT COUNT(*) as count FROM users");
        $count = $stmt->fetch()['count'];
        
        echo "✅ Table 'users' existe: $count utilisateur(s)" . PHP_EOL . PHP_EOL;
        
        if ($count > 0) {
            echo "Utilisateurs:" . PHP_EOL;
            $stmt = $pdo->query("SELECT id, username, email FROM users");
            foreach ($stmt as $row) {
                echo "  - ID: {$row['id']}, Username: {$row['username']}, Email: {$row['email']}" . PHP_EOL;
            }
        } else {
            echo "⚠️ AUCUN UTILISATEUR!" . PHP_EOL;
            echo "Exécutez: C:\\wamp64\\bin\\php\\php8.3.6\\php.exe setup_users.php" . PHP_EOL;
        }
        
    } catch (PDOException $e) {
        echo "❌ Table 'users' n'existe pas!" . PHP_EOL;
        echo "Erreur: " . $e->getMessage() . PHP_EOL . PHP_EOL;
        echo "Importez le fichier create_users.sql via phpMyAdmin" . PHP_EOL;
    }
    
} catch (PDOException $e) {
    echo "❌ Connexion MySQL ÉCHEC!" . PHP_EOL;
    echo "Erreur: " . $e->getMessage() . PHP_EOL . PHP_EOL;
    echo "Vérifiez que:" . PHP_EOL;
    echo "1. WAMP est démarré" . PHP_EOL;
    echo "2. MySQL tourne" . PHP_EOL;
    echo "3. La base 'bda_db' existe" . PHP_EOL;
}

echo PHP_EOL . "=== FIN DU TEST ===" . PHP_EOL;
