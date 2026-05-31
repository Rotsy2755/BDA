<?php
// Test simple des mots de passe
$adminHash = '$2y$13$okb6UIl0aMVl6sVrHp.C3.OKlDYspFaCQqk2YZC8xZVBYaS8cUOg.';
$userHash = '$2y$13$SA02woq5u1WkxZkkWiVmVuAajBPJ3RhtVF1tbgLCkkGodsUcwIyLi';

echo "=== TEST DES MOTS DE PASSE ===\n\n";

// Tester admin
echo "Test ADMIN:\n";
echo "  Hash en base: " . substr($adminHash, 0, 30) . "...\n";
echo "  Mot de passe: admin123\n";
$isAdminValid = password_verify('admin123', $adminHash);
echo "  Résultat: " . ($isAdminValid ? "✅ VALIDE" : "❌ INVALIDE") . "\n\n";

// Tester user
echo "Test USER:\n";
echo "  Hash en base: " . substr($userHash, 0, 30) . "...\n";
echo "  Mot de passe: user123\n";
$isUserValid = password_verify('user123', $userHash);
echo "  Résultat: " . ($isUserValid ? "✅ VALIDE" : "❌ INVALIDE") . "\n\n";

if ($isAdminValid && $isUserValid) {
    echo "🎉 SUCCÈS! Les deux mots de passe sont VALIDES!\n";
    echo "\nVous pouvez maintenant vous connecter avec:\n";
    echo "  Admin: admin / admin123\n";
    echo "  User: user / user123\n";
} else {
    echo "⚠️ ÉCHEC! Certains mots de passe sont INVALIDES!\n";
}
?>
