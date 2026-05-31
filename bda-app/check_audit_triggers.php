<?php

/**
 * Script de vérification et application des triggers d'audit
 */

require_once __DIR__ . '/vendor/autoload.php';

use Symfony\Component\Dotenv\Dotenv;

echo "==============================================\n";
echo "VÉRIFICATION DES TRIGGERS D'AUDIT\n";
echo "==============================================\n\n";

// Charger la configuration
$dotenv = new Dotenv();
$dotenv->load(__DIR__ . '/.env');

$databaseUrl = $_ENV['DATABASE_URL'] ?? null;

if (!$databaseUrl) {
    echo "❌ Erreur: DATABASE_URL non trouvé dans le fichier .env\n";
    exit(1);
}

// Parser l'URL de la base de données
$parsed = parse_url($databaseUrl);
$dbHost = $parsed['host'] ?? 'localhost';
$dbPort = $parsed['port'] ?? 3306;
$dbName = ltrim($parsed['path'] ?? '', '/');
$dbUser = $parsed['user'] ?? 'root';
$dbPass = $parsed['pass'] ?? '';

echo "📋 Connexion à MySQL:\n";
echo "   Hôte: $dbHost:$dbPort\n";
echo "   Base: $dbName\n";
echo "   User: $dbUser\n\n";

try {
    $pdo = new PDO(
        "mysql:host=$dbHost;port=$dbPort;charset=utf8mb4",
        $dbUser,
        $dbPass,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
    
    echo "✅ Connecté à MySQL\n\n";
    
    // Vérifier si la base existe
    $stmt = $pdo->query("SHOW DATABASES LIKE '$dbName'");
    if ($stmt->rowCount() === 0) {
        echo "❌ La base de données '$dbName' n'existe pas!\n";
        echo "   Créez-la d'abord avec: CREATE DATABASE $dbName;\n\n";
        exit(1);
    }
    
    // Sélectionner la base
    $pdo->exec("USE $dbName");
    echo "✅ Base de données sélectionnée\n\n";
    
    // Vérifier les triggers
    echo "🔍 Vérification des triggers...\n";
    $stmt = $pdo->query("SHOW TRIGGERS LIKE 'facture'");
    $triggers = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($triggers)) {
        echo "❌ AUCUN TRIGGER TROUVÉ!\n\n";
        echo "Les triggers doivent être créés.\n";
        $createTriggers = true;
    } else {
        echo "✅ Triggers trouvés:\n";
        foreach ($triggers as $trigger) {
            echo "   • {$trigger['Trigger']} ({$trigger['Timing']} {$trigger['Event']})\n";
        }
        echo "\n";
        
        // Vérifier si les triggers utilisent IFNULL ou COALESCE
        $firstTrigger = $triggers[0];
        $statement = $firstTrigger['STATEMENT'] ?? '';
        
        if (strpos($statement, 'IFNULL(@current_user') !== false) {
            echo "✅ Les triggers utilisent IFNULL(@current_user, 'Anonyme') - CORRECT\n\n";
            $createTriggers = false;
        } elseif (strpos($statement, 'COALESCE(@current_user') !== false || strpos($statement, "'system'") !== false) {
            echo "⚠️  Les triggers utilisent encore 'system' - MISE À JOUR RECOMMANDÉE\n\n";
            $createTriggers = true;
        } else {
            echo "❌ Format des triggers inconnu\n\n";
            $createTriggers = true;
        }
    }
    
    // Vérifier la table audit_facture
    echo "📊 Vérification de la table audit_facture...\n";
    $stmt = $pdo->query("SHOW TABLES LIKE 'audit_facture'");
    if ($stmt->rowCount() === 0) {
        echo "❌ La table 'audit_facture' n'existe pas!\n";
        echo "   Elle sera créée par le script de migration.\n\n";
    } else {
        echo "✅ La table 'audit_facture' existe\n";
        
        // Compter les entrées
        $stmt = $pdo->query("SELECT COUNT(*) as count FROM audit_facture");
        $count = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
        echo "   Nombre d'entrées: $count\n\n";
    }
    
    // Vérifier la table facture
    echo "📊 Vérification de la table facture...\n";
    $stmt = $pdo->query("SHOW TABLES LIKE 'facture'");
    if ($stmt->rowCount() === 0) {
        echo "❌ La table 'facture' n'existe pas!\n\n";
    } else {
        echo "✅ La table 'facture' existe\n";
        
        $stmt = $pdo->query("SELECT COUNT(*) as count FROM facture");
        $count = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
        echo "   Nombre de factures: $count\n\n";
    }
    
    // Proposition de correction
    if ($createTriggers) {
        echo "==============================================\n";
        echo "ACTION REQUISE\n";
        echo "==============================================\n\n";
        echo "Les triggers doivent être créés/mis à jour.\n\n";
        echo "Option 1: Exécuter le script de migration automatique\n";
        echo "   Commande: php update_audit_triggers.php\n\n";
        echo "Option 2: Exécuter manuellement dans MySQL\n";
        echo "   Fichier: migrations/update_audit_triggers_username.sql\n\n";
        echo "Option 3: Utiliser phpMyAdmin\n";
        echo "   Importez: migrations/update_audit_triggers_username.sql\n\n";
    } else {
        echo "==============================================\n";
        echo "✅ TOUT EST CONFIGURÉ CORRECTEMENT\n";
        echo "==============================================\n\n";
        echo "Les triggers sont bien configurés pour capturer l'utilisateur connecté.\n\n";
        echo "Pour tester:\n";
        echo "1. Connectez-vous avec un utilisateur\n";
        echo "2. Créez/modifiez/supprimez une facture\n";
        echo "3. Consultez l'audit (/audit)\n";
        echo "4. Le nom de l'utilisateur devrait apparaître\n\n";
    }
    
} catch (PDOException $e) {
    echo "❌ Erreur de connexion MySQL: " . $e->getMessage() . "\n\n";
    echo "Vérifiez que:\n";
    echo "1. MySQL est en cours d'exécution (XAMPP/WAMP)\n";
    echo "2. Les identifiants dans .env sont corrects\n";
    echo "3. La base de données existe\n\n";
    exit(1);
} catch (Exception $e) {
    echo "❌ Erreur: " . $e->getMessage() . "\n\n";
    exit(1);
}
