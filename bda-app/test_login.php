<?php
// Test des identifiants de connexion
require_once 'vendor/autoload.php';

use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasher;
use App\Entity\User;

// Chemin vers le kernel Symfony
$kernel = new \App\Kernel('dev', true);
$kernel->boot();
$container = $kernel->getContainer();

// Récupérer le service password_hasher
$passwordHasher = $container->get('security.password_hasher');

// Hashtags attendus
$adminHash = '$2y$13$okb6UIl0aMVl6sVrHp.C3.OKlDYspFaCQqk2YZC8xZVBYaS8cUOg.';
$userHash = '$2y$13$SA02woq5u1WkxZkkWiVmVuAajBPJ3RhtVF1tbgLCkkGodsUcwIyLi';

echo "=== TEST DES MOTS DE PASSE ===\n\n";

// Tester admin
echo "Test ADMIN:\n";
echo "  Hash en base: " . substr($adminHash, 0, 30) . "...\n";
echo "  Mot de passe: admin123\n";
$isAdminValid = password_verify('admin123', $adminHash);
echo "  Vérification: " . ($isAdminValid ? "✅ VALIDE" : "❌ INVALIDE") . "\n\n";

// Tester user
echo "Test USER:\n";
echo "  Hash en base: " . substr($userHash, 0, 30) . "...\n";
echo "  Mot de passe: user123\n";
$isUserValid = password_verify('user123', $userHash);
echo "  Vérification: " . ($isUserValid ? "✅ VALIDE" : "❌ INVALIDE") . "\n\n";

if ($isAdminValid && $isUserValid) {
    echo "🎉 TOUS LES MOTS DE PASSE SONT VALIDES!\n";
} else {
    echo "⚠️ CERTAINS MOTS DE PASSE SONT INVALIDES!\n";
}
?>
