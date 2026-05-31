<?php

require __DIR__ . '/vendor/autoload.php';

use Symfony\Component\Dotenv\Dotenv;

$dotenv = new Dotenv();
$dotenv->load(__DIR__ . '/.env');

$databaseUrl = $_ENV['DATABASE_URL'] ?? '';

echo "=== VÉRIFICATION COMPLÈTE ===" . PHP_EOL . PHP_EOL;

// 1. Vérifier DATABASE_URL
echo "1. DATABASE_URL:" . PHP_EOL;
echo "   " . $databaseUrl . PHP_EOL . PHP_EOL;

// 2. Parser DATABASE_URL
if (preg_match('/mysql:\/\/(.*):(.*)@(.*):(\d+)\/(.*)/', $databaseUrl, $matches)) {
    $username = $matches[1];
    $password = $matches[2];
    $host = $matches[3];
    $port = $matches[4];
    $dbname = $matches[5];
    
    echo "2. Informations DB extraites:" . PHP_EOL;
    echo "   Host: $host" . PHP_EOL;
    echo "   Port: $port" . PHP_EOL;
    echo "   DB Name: $dbname" . PHP_EOL;
    echo "   Username: $username" . PHP_EOL;
    echo "   Password: " . (empty($password) ? '(vide)' : '***') . PHP_EOL . PHP_EOL;
    
    // 3. Tenter connexion
    try {
        $pdo = new PDO(
            "mysql:host=$host;port=$port;dbname=$dbname;charset=utf8mb4",
            $username,
            $password,
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
        );
        
        echo "3. Connexion MySQL:" . PHP_EOL;
        echo "   ✅ SUCCÈS!" . PHP_EOL . PHP_EOL;
        
        // 4. Vérifier table users
        $stmt = $pdo->query("SELECT COUNT(*) as count FROM users");
        $count = $stmt->fetch()['count'];
        
        echo "4. Table 'users':" . PHP_EOL;
        echo "   Nombre d'utilisateurs: $count" . PHP_EOL . PHP_EOL;
        
        if ($count > 0) {
            echo "5. Utilisateurs dans la base:" . PHP_EOL;
            $stmt = $pdo->query("SELECT id, username, email FROM users");
            foreach ($stmt as $row) {
                echo "   - ID: {$row['id']}, Username: {$row['username']}, Email: {$row['email']}" . PHP_EOL;
            }
            echo PHP_EOL;
        } else {
            echo "5. ⚠️ AUCUN UTILISATEUR DANS LA BASE!" . PHP_EOL . PHP_EOL;
            echo "   Pour créer les utilisateurs, exécutez:" . PHP_EOL;
            echo "   C:\\wamp64\\bin\\php\\php8.3.6\\php.exe setup_users.php" . PHP_EOL . PHP_EOL;
        }
        
    } catch (PDOException $e) {
        echo "3. Connexion MySQL:" . PHP_EOL;
        echo "   ❌ ÉCHEC!" . PHP_EOL;
        echo "   Erreur: " . $e->getMessage() . PHP_EOL . PHP_EOL;
    }
} else {
    echo "2. ❌ Impossible de parser DATABASE_URL" . PHP_EOL . PHP_EOL;
}

echo "=== FIN DE VÉRIFICATION ===" . PHP_EOL;
