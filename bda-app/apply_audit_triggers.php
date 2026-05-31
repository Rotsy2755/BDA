<?php

/**
 * Script de mise à jour des triggers d'audit - Version corrigée
 * Gère correctement les délimiteurs MySQL
 */

require_once __DIR__ . '/vendor/autoload.php';

use Symfony\Component\Dotenv\Dotenv;

echo "==============================================\n";
echo "MISE À JOUR DES TRIGGERS D'AUDIT\n";
echo "==============================================\n\n";

$dotenv = new Dotenv();
$dotenv->load(__DIR__ . '/.env');

$databaseUrl = $_ENV['DATABASE_URL'] ?? null;

if (!$databaseUrl) {
    echo "❌ Erreur: DATABASE_URL non trouvé\n";
    exit(1);
}

$parsed = parse_url($databaseUrl);
$dbHost = $parsed['host'] ?? 'localhost';
$dbPort = $parsed['port'] ?? 3306;
$dbName = ltrim($parsed['path'] ?? '', '/');
$dbUser = $parsed['user'] ?? 'root';
$dbPass = $parsed['pass'] ?? '';

echo "📋 Connexion:\n";
echo "   Hôte: $dbHost:$dbPort\n";
echo "   Base: $dbName\n";
echo "   User: $dbUser\n\n";

try {
    $pdo = new PDO(
        "mysql:host=$dbHost;port=$dbPort;dbname=$dbName;charset=utf8mb4",
        $dbUser,
        $dbPass,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
    
    echo "✅ Connecté à la base de données\n\n";
    
    // Supprimer les anciens triggers
    echo "🗑️  Suppression des anciens triggers...\n";
    $pdo->exec("DROP TRIGGER IF EXISTS audit_facture_insert");
    echo "   ✓ audit_facture_insert\n";
    $pdo->exec("DROP TRIGGER IF EXISTS audit_facture_update");
    echo "   ✓ audit_facture_update\n";
    $pdo->exec("DROP TRIGGER IF EXISTS audit_facture_delete");
    echo "   ✓ audit_facture_delete\n\n";
    
    // Créer le trigger INSERT
    echo "📝 Création du trigger INSERT...\n";
    $pdo->exec("
        CREATE TRIGGER audit_facture_insert 
        AFTER INSERT ON facture
        FOR EACH ROW
        BEGIN
            DECLARE user_name VARCHAR(100);
            SET user_name = IFNULL(@current_user, 'Anonyme');
            INSERT INTO audit_facture (type_action, date_mise_a_jour, facture_id, nom, date_facture, montant, ancien_montant, montant_nouv, user)
            VALUES ('INSERT', NOW(), NEW.id, NEW.nom, NEW.date_facture, NEW.montant, NULL, NEW.montant, user_name);
        END
    ");
    echo "   ✅ audit_facture_insert créé\n\n";
    
    // Créer le trigger UPDATE
    echo "📝 Création du trigger UPDATE...\n";
    $pdo->exec("
        CREATE TRIGGER audit_facture_update 
        BEFORE UPDATE ON facture
        FOR EACH ROW
        BEGIN
            DECLARE user_name VARCHAR(100);
            SET user_name = IFNULL(@current_user, 'Anonyme');
            INSERT INTO audit_facture (type_action, date_mise_a_jour, facture_id, nom, date_facture, montant, ancien_montant, montant_nouv, user)
            VALUES ('UPDATE', NOW(), OLD.id, NEW.nom, NEW.date_facture, NEW.montant, OLD.montant, NEW.montant, user_name);
        END
    ");
    echo "   ✅ audit_facture_update créé\n\n";
    
    // Créer le trigger DELETE
    echo "📝 Création du trigger DELETE...\n";
    $pdo->exec("
        CREATE TRIGGER audit_facture_delete 
        BEFORE DELETE ON facture
        FOR EACH ROW
        BEGIN
            DECLARE user_name VARCHAR(100);
            SET user_name = IFNULL(@current_user, 'Anonyme');
            INSERT INTO audit_facture (type_action, date_mise_a_jour, facture_id, nom, date_facture, montant, ancien_montant, montant_nouv, user)
            VALUES ('DELETE', NOW(), OLD.id, OLD.nom, OLD.date_facture, OLD.montant, OLD.montant, NULL, user_name);
        END
    ");
    echo "   ✅ audit_facture_delete créé\n\n";
    
    // Vérifier les triggers
    echo "✅ Vérification des triggers créés...\n";
    $stmt = $pdo->query("SHOW TRIGGERS LIKE 'facture'");
    $triggers = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "📊 Triggers installés:\n";
    foreach ($triggers as $trigger) {
        echo "   • {$trigger['Trigger']} ({$trigger['Timing']} {$trigger['Event']})\n";
    }
    echo "\n";
    
    echo "==============================================\n";
    echo "✅ MIGRATION TERMINÉE AVEC SUCCÈS!\n";
    echo "==============================================\n\n";
    
    echo "Prochaines étapes:\n";
    echo "1. Vider le cache: php bin/console cache:clear\n";
    echo "2. Connectez-vous avec un utilisateur\n";
    echo "3. Créez/modifiez/supprimez une facture\n";
    echo "4. Consultez l'audit (/audit)\n\n";
    
} catch (PDOException $e) {
    echo "❌ Erreur: " . $e->getMessage() . "\n\n";
    exit(1);
}
