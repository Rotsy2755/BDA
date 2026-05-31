<?php
// Script pour recréer les triggers MySQL
require __DIR__.'/vendor/autoload.php';
use Symfony\Component\Dotenv\Dotenv;

$dotenv = new Dotenv();
$dotenv->load(__DIR__.'/.env');

echo "=== CRÉATION DES TRIGGERS ===\n\n";

try {
    // Connexion à la base
    $pdo = new PDO(
        'mysql:host=127.0.0.1;dbname=bda_db',
        'root',
        ''
    );
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "✅ Connecté à bda_db\n\n";
    
    // Supprimer anciens triggers s'ils existent
    echo "Suppression des anciens triggers...\n";
    $triggers = ['audit_facture_insert', 'audit_facture_update', 'audit_facture_delete'];
    foreach ($triggers as $trigger) {
        try {
            $pdo->exec("DROP TRIGGER IF EXISTS $trigger");
            echo "  - $trigger supprimé (si existait)\n";
        } catch (Exception $e) {
            // Ignore si n'existe pas
        }
    }
    
    echo "\nCréation des nouveaux triggers...\n\n";
    
    // Trigger 1: AFTER INSERT
    echo "1. Création audit_facture_insert...\n";
    $sql = "CREATE TRIGGER audit_facture_insert 
            AFTER INSERT ON facture
            FOR EACH ROW
            INSERT INTO audit_facture (type_action, date_mise_a_jour, facture_id, nom, 
                date_facture, montant, ancien_montant, montant_nouv, user)
            VALUES ('INSERT', NOW(), NEW.id, NEW.nom, NEW.date_facture, 
                NEW.montant, NULL, NEW.montant, SUBSTRING_INDEX(USER(), '@', 1))";
    $pdo->exec($sql);
    echo "   ✅ audit_facture_insert créé\n\n";
    
    // Trigger 2: BEFORE UPDATE
    echo "2. Création audit_facture_update...\n";
    $sql = "CREATE TRIGGER audit_facture_update 
            BEFORE UPDATE ON facture
            FOR EACH ROW
            INSERT INTO audit_facture (type_action, date_mise_a_jour, facture_id, nom, 
                date_facture, montant, ancien_montant, montant_nouv, user)
            VALUES ('UPDATE', NOW(), OLD.id, NEW.nom, NEW.date_facture, 
                NEW.montant, OLD.montant, NEW.montant, SUBSTRING_INDEX(USER(), '@', 1))";
    $pdo->exec($sql);
    echo "   ✅ audit_facture_update créé\n\n";
    
    // Trigger 3: BEFORE DELETE
    echo "3. Création audit_facture_delete...\n";
    $sql = "CREATE TRIGGER audit_facture_delete 
            BEFORE DELETE ON facture
            FOR EACH ROW
            INSERT INTO audit_facture (type_action, date_mise_a_jour, facture_id, nom, 
                date_facture, montant, ancien_montant, montant_nouv, user)
            VALUES ('DELETE', NOW(), OLD.id, OLD.nom, OLD.date_facture, 
                OLD.montant, OLD.montant, NULL, SUBSTRING_INDEX(USER(), '@', 1))";
    $pdo->exec($sql);
    echo "   ✅ audit_facture_delete créé\n\n";
    
    // Vérifier
    echo "Vérification des triggers créés...\n";
    $stmt = $pdo->query('SHOW TRIGGERS FROM bda_db');
    $triggers = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "✅ Triggers présents dans bda_db:\n";
    foreach ($triggers as $trigger) {
        echo "  - {$trigger['Trigger']} ({$trigger['Timing']}: {$trigger['Event']})\n";
    }
    
    echo "\n=== SUCCÈS ===\n";
    echo count($triggers) . " triggers créés avec succès!\n\n";
    
    // Test rapide
    echo "Test rapide: Création d'une facture test...\n";
    $pdo->exec("INSERT INTO facture (nom, date_facture, montant) VALUES ('TEST-TRIGGER', CURDATE(), 999.99)");
    echo "✅ Facture créée\n";
    
    // Vérifier audit
    $count = $pdo->query('SELECT COUNT(*) FROM audit_facture')->fetchColumn();
    echo "✅ Entrées audit: $count (devrait être > 0)\n";
    
    if ($count > 0) {
        echo "\n🎉 LES TRIGGERS FONCTIONNENT MAINTENANT!\n";
        echo "L'audit est automatique et opérationnel.\n";
    } else {
        echo "\n❌ Problème: Les triggers ne semblent pas fonctionner.\n";
    }
    
} catch (PDOException $e) {
    echo "❌ Erreur: " . $e->getMessage() . "\n";
}
