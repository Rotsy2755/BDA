-- ============================================================================
-- TEST FONCTIONNEL - AJOUTER/MODIFIER/SUPPRIMER
-- ============================================================================
-- Ce script teste directement les opérations en SQL pour isoler le problème
-- ============================================================================

USE bda_db;

SELECT '========================================' AS '';
SELECT '🧪 TEST 1: INSERTION MANUELLE' AS Status;
SELECT '========================================' AS '';

-- Test 1: Insertion directe
INSERT INTO facture (nom, date_facture, montant) 
VALUES ('TEST-MANUEL-001', CURDATE(), 123.45);

-- Vérifier résultat
SELECT '--- Facture créée ---' AS '';
SELECT id, nom, DATE_FORMAT(date_facture, '%d/%m/%Y') as date, CONCAT(montant, ' Ar') as montant 
FROM facture 
WHERE nom = 'TEST-MANUEL-001';

SELECT '--- Audit correspondant ---' AS '';
SELECT id, type_action, DATE_FORMAT(date_mise_a_jour, '%d/%m %H:%i') as date, 
       facture_id, nom, CONCAT(montant, ' Ar') as montant, user 
FROM audit_facture 
ORDER BY id DESC LIMIT 1;

-- ============================================================================

SELECT '' AS '';
SELECT '========================================' AS '';
SELECT '🧪 TEST 2: MODIFICATION MANUELLE' AS Status;
SELECT '========================================' AS '';

-- Récupérer l'ID de la facture test
SET @test_id = (SELECT id FROM facture WHERE nom = 'TEST-MANUEL-001');

-- Test 2: Modification
UPDATE facture 
SET montant = 999.99 
WHERE id = @test_id;

-- Vérifier résultat
SELECT '--- Facture modifiée ---' AS '';
SELECT id, nom, CONCAT(montant, ' Ar') as montant 
FROM facture 
WHERE id = @test_id;

SELECT '--- Audit correspondant ---' AS '';
SELECT id, type_action, DATE_FORMAT(date_mise_a_jour, '%d/%m %H:%i') as date, 
       facture_id, nom, CONCAT(ancien_montant, ' Ar') as ancien, 
       CONCAT(montant_nouv, ' Ar') as nouveau, user 
FROM audit_facture 
WHERE type_action = 'UPDATE' 
ORDER BY id DESC LIMIT 1;

-- ============================================================================

SELECT '' AS '';
SELECT '========================================' AS '';
SELECT '🧪 TEST 3: SUPPRESSION MANUELLE' AS Status;
SELECT '========================================' AS '';

-- Test 3: Suppression
DELETE FROM facture WHERE id = @test_id;

-- Vérifier résultat
SELECT '--- Facture supprimée (doit être vide) ---' AS '';
SELECT COUNT(*) as 'Nombre de factures TEST-MANUEL' 
FROM facture 
WHERE nom LIKE 'TEST-MANUEL%';

SELECT '--- Audit correspondant ---' AS '';
SELECT id, type_action, DATE_FORMAT(date_mise_a_jour, '%d/%m %H:%i') as date, 
       facture_id, nom, CONCAT(montant, ' Ar') as montant, user 
FROM audit_facture 
WHERE type_action = 'DELETE' 
ORDER BY id DESC LIMIT 1;

-- ============================================================================

SELECT '' AS '';
SELECT '========================================' AS '';
SELECT '📊 RÉSUMÉ DES OPÉRATIONS' AS Status;
SELECT '========================================' AS '';

SELECT 
    type_action as 'Type',
    COUNT(*) as 'Nombre',
    CASE type_action 
        WHEN 'INSERT' THEN '✅ Insertions'
        WHEN 'UPDATE' THEN '✅ Modifications'
        WHEN 'DELETE' THEN '✅ Suppressions'
    END as 'Statut'
FROM audit_facture
GROUP BY type_action
UNION ALL
SELECT 'TOTAL', COUNT(*), '=== TOTAL ===' 
FROM audit_facture
ORDER BY `Nombre` DESC;

-- ============================================================================

SELECT '' AS '';
SELECT '========================================' AS '';
SELECT '✅ TESTS TERMINÉS' AS Status;
SELECT '========================================' AS '';
SELECT '' AS '';
SELECT 'Si tous les tests ont réussi:' AS '';
SELECT '  ✅ Insertion fonctionne + trigger OK' AS '';
SELECT '  ✅ Modification fonctionne + trigger OK' AS '';
SELECT '  ✅ Suppression fonctionne + trigger OK' AS '';
SELECT '' AS '';
SELECT 'Le problème est donc dans l''interface web Symfony!' AS '';
SELECT '' AS '';
