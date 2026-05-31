<?php

/**
 * Script de mise à jour des triggers d'audit
 * 
 * Ce script met à jour les triggers MySQL pour qu'ils capturent
 * le nom d'utilisateur Symfony au lieu de "system"
 */

require_once __DIR__ . '/vendor/autoload.php';

use Symfony\Component\Dotenv\Dotenv;

// Charger la configuration
$dotenv = new Dotenv();
$dotenv->load(__DIR__ . '/.env');

// Récupérer les informations de connexion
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

echo "📋 Informations de connexion:\n";
echo "   Hôte: $dbHost:$dbPort\n";
echo "   Base: $dbName\n";
echo "   User: $dbUser\n\n";

// Connexion à MySQL
try {
    $pdo = new PDO(
        "mysql:host=$dbHost;port=$dbPort;dbname=$dbName;charset=utf8mb4",
        $dbUser,
        $dbPass,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
    
    echo "✅ Connecté à la base de données\n\n";
    
    // Lire le fichier SQL de migration
    $sqlFile = __DIR__ . '/migrations/update_audit_triggers_username.sql';
    
    if (!file_exists($sqlFile)) {
        echo "❌ Erreur: Fichier de migration introuvable: $sqlFile\n";
        exit(1);
    }
    
    $sqlContent = file_get_contents($sqlFile);
    
    // Diviser en requêtes séparées (en ignorant DELIMITER)
    $queries = array_filter(
        array_map('trim', preg_split('/;(?=\s*(?:DROP|CREATE|SHOW|SELECT))/i', $sqlContent))
    );
    
    echo "🔧 Exécution des requêtes...\n\n";
    
    foreach ($queries as $index => $query) {
        if (empty(trim($query))) {
            continue;
        }
        
        // Ignorer les commandes DELIMITER
        if (strpos($query, 'DELIMITER') === 0) {
            continue;
        }
        
        // Nettoyer la requête
        $query = trim(str_replace(['DELIMITER $$', 'DELIMITER ;'], '', $query));
        
        if (empty($query)) {
            continue;
        }
        
        try {
            $pdo->exec($query);
            
            // Afficher le type de requête
            if (stripos($query, 'DROP TRIGGER') === 0) {
                echo "   🗑️  Trigger supprimé\n";
            } elseif (stripos($query, 'CREATE TRIGGER') === 0) {
                preg_match('/CREATE TRIGGER\s+(\w+)/i', $query, $matches);
                $triggerName = $matches[1] ?? 'inconnu';
                echo "   ✅ Trigger créé: $triggerName\n";
            } elseif (stripos($query, 'SHOW TRIGGERS') === 0) {
                echo "   📋 Vérification des triggers...\n";
            }
        } catch (PDOException $e) {
            // Ignorer les erreurs de suppression de triggers qui n'existent pas
            if (strpos($e->getMessage(), "doesn't exist") !== false) {
                echo "   ℹ️  Trigger n'existe pas (ignoré)\n";
            } else {
                throw $e;
            }
        }
    }
    
    echo "\n✅ Migration terminée avec succès!\n\n";
    
    // Vérifier les triggers
    echo "📊 Triggers installés:\n";
    $stmt = $pdo->query("SHOW TRIGGERS LIKE 'facture'");
    $triggers = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($triggers as $trigger) {
        echo "   • {$trigger['Trigger']} ({$trigger['Timing']} {$trigger['Event']})\n";
    }
    
    echo "\n✨ Les triggers sont maintenant configurés pour utiliser le nom d'utilisateur Symfony!\n";
    echo "\n📝 Prochaines étapes:\n";
    echo "   1. Connectez-vous à l'application avec un utilisateur\n";
    echo "   2. Créez, modifiez ou supprimez une facture\n";
    echo "   3. Consultez l'audit - le nom de l'utilisateur devrait apparaître\n\n";
    
} catch (PDOException $e) {
    echo "❌ Erreur de connexion: " . $e->getMessage() . "\n";
    exit(1);
} catch (Exception $e) {
    echo "❌ Erreur: " . $e->getMessage() . "\n";
    exit(1);
}
