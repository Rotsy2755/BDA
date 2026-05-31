# 🔧 DÉBOGAGE - AJOUTER/MODIFIER/SUPPRIMER

## 📋 PROBLÈME SIGNALÉ

**Utilisateur:** "Voici toutes les fonctionnalités qui ne fonctionnent pas encore (ajouter, modifier et supprimer)."

---

## ✅ ÉTAT ACTUEL DU CODE

### **1. Contrôleur (FactureController.php)**

Le contrôleur est CORRECTEMENT implémenté:

```php
// ✅ AJOUTER - Ligne 34-66
#[Route('/new', name: 'app_facture_new', methods: ['GET', 'POST'])]
public function new(Request $request, EntityManagerInterface $entityManager): Response
{
    if ($this->isGranted('ROLE_ADMIN')) {
        // Redirection admin
    }
    
    $facture = new Facture();
    $form = $this->createForm(FactureType::class, $facture);
    $form->handleRequest($request);

    if ($form->isSubmitted() && $form->isValid()) {
        try {
            $entityManager->persist($facture);
            $entityManager->flush();
            $this->addFlash('success', 'Facture créée avec succès!');
            return $this->redirectToRoute('app_facture_index');
        } catch (\Exception $e) {
            $this->addFlash('error', 'Erreur lors de la création.');
        }
    }

    return $this->render('facture/new.html.twig', [...]);
}
```

```php
// ✅ MODIFIER - Ligne 82-112
#[Route('/{id}/edit', name: 'app_facture_edit', methods: ['GET', 'POST'])]
public function edit(...): Response
{
    if ($this->isGranted('ROLE_ADMIN')) {
        // Redirection admin
    }
    
    $form = $this->createForm(FactureType::class, $facture);
    $form->handleRequest($request);

    if ($form->isSubmitted() && $form->isValid()) {
        try {
            $entityManager->flush();
            $this->addFlash('success', 'Facture modifiée avec succès!');
            return $this->redirectToRoute('app_facture_index');
        } catch (\Exception $e) {
            $this->addFlash('error', 'Erreur lors de la modification.');
        }
    }

    return $this->render('facture/edit.html.twig', [...]);
}
```

```php
// ✅ SUPPRIMER - Ligne 114-131
#[Route('/{id}', name: 'app_facture_delete', methods: ['POST'])]
public function delete(Request $request, Facture $facture, ...): Response
{
    if ($this->isGranted('ROLE_ADMIN')) {
        // Redirection admin
    }
    
    $entityManager->remove($facture);
    $entityManager->flush();
    
    $this->addFlash('success', 'Facture supprimée avec succès!');
    return $this->redirectToRoute('app_facture_index');
}
```

---

### **2. Formulaire (FactureType.php)**

Le formulaire est CORRECT:

```php
$builder
    ->add('nom', TextType::class, [
        'label' => 'Nom de la facture',
        'attr' => ['placeholder' => 'Ex: FACT-2024-001']
    ])
    ->add('date_facture', DateType::class, [
        'label' => 'Date de facture',
        'widget' => 'single_text'
    ])
    ->add('montant', MoneyType::class, [
        'label' => 'Montant',
        'currency' => 'EUR',  // ⚠️ À changer si besoin
        'scale' => 2
    ])
;
```

---

### **3. Templates**

✅ `templates/facture/index.html.twig` - Affiche la liste avec boutons
✅ `templates/facture/new.html.twig` - Formulaire d'ajout
✅ `templates/facture/edit.html.twig` - Formulaire de modification
✅ Modal de suppression présent dans index.html.twig

---

## 🔍 DIAGNOSTIC

### **Problèmes potentiels:**

#### **1. Erreurs silencieuses**

Les try/catch dans le contrôleur peuvent masquer des erreurs:

```php
try {
    $entityManager->persist($facture);
    $entityManager->flush();
} catch (\Exception $e) {
    $this->addFlash('error', 'Une erreur est survenue...');
    // ❌ L'erreur n'est pas loguée!
}
```

**Solution:** Ajouter du logging

---

#### **2. Token CSRF invalide**

Le formulaire de suppression utilise un token CSRF:

```twig
<form method="post" action="{{ path('app_facture_delete', {'id': facture.id}) }}">
    <input type="hidden" name="_token" value="{{ csrf_token('delete' ~ facture.id) }}">
```

**Problème possible:**
- Token expiré
- Session perdue
- Problème de configuration CSRF

---

#### **3. Trigger MySQL qui échoue**

Si le trigger échoue, toute l'opération échoue:

```sql
CREATE TRIGGER audit_facture_insert 
AFTER INSERT ON facture
FOR EACH ROW
INSERT INTO audit_facture (...) VALUES (...);
```

**Problèmes possibles:**
- Trigger mal défini
- Variable @current_user inexistante
- Permissions MySQL insuffisantes

---

#### **4. Doctrine Subscriber problématique**

Le subscriber SetCurrentUserSubscriber peut causer des erreurs silencieuses.

**Solution:** Supprimé (déjà fait)

---

## 🛠️ SOLUTIONS

### **Solution 1: Tester sans triggers**

Désactiver temporairement les triggers pour isoler le problème:

```sql
USE bda_db;

DROP TRIGGER IF EXISTS audit_facture_insert;
DROP TRIGGER IF EXISTS audit_facture_update;
DROP TRIGGER IF EXISTS audit_facture_delete;

SELECT 'Triggers désactivés' AS Status;
```

Puis tester:
1. Créer une facture
2. Modifier une facture
3. Supprimer une facture

**Si ça marche:** Le problème vient des triggers  
**Si ça ne marche pas:** Le problème est ailleurs

---

### **Solution 2: Activer les logs d'erreurs**

Modifier le contrôleur pour logger les erreurs:

```php
catch (\Exception $e) {
    // Logger l'erreur
    error_log("Erreur création facture: " . $e->getMessage());
    error_log("Stack trace: " . $e->getTraceAsString());
    
    $this->addFlash('error', 'Erreur: ' . $e->getMessage());
}
```

---

### **Solution 3: Vérifier la base de données**

Exécuter ces commandes SQL:

```sql
-- Vérifier que la table facture existe
SHOW TABLES LIKE 'facture';

-- Vérifier que la table audit_facture existe
SHOW TABLES LIKE 'audit_facture';

-- Vérifier les triggers
SHOW TRIGGERS LIKE 'facture';

-- Vérifier les permissions
SHOW GRANTS FOR CURRENT_USER();
```

---

## 🧪 PROCÉDURE DE TEST

### **Test 1: Ajout manuel en SQL**

```sql
USE bda_db;

-- Tester INSERT direct
INSERT INTO facture (nom, date_facture, montant) 
VALUES ('TEST-INSERT', CURDATE(), 999.99);

-- Vérifier
SELECT * FROM facture ORDER BY id DESC LIMIT 1;
SELECT * FROM audit_facture ORDER BY id DESC LIMIT 1;
```

**Résultat attendu:**
- ✅ Facture créée
- ✅ Ligne dans audit_facture

---

### **Test 2: Ajout via interface web**

1. Login: `user` / `user123`
2. Cliquer sur "Nouvelle facture"
3. Remplir:
   - Nom: TEST-WEB-001
   - Date: aujourd'hui
   - Montant: 100.00
4. Soumettre

**Résultat attendu:**
- ✅ Message de succès
- ✅ Redirection vers liste
- ✅ Nouvelle facture visible

---

### **Test 3: Modification**

1. Dans la liste, cliquer sur ✏️
2. Modifier le montant: 150.00
3. Soumettre

**Résultat attendu:**
- ✅ Message de succès
- ✅ Montant modifié
- ✅ Ligne UPDATE dans audit

---

### **Test 4: Suppression**

1. Dans la liste, cliquer sur 🗑️
2. Confirmer dans la modale

**Résultat attendu:**
- ✅ Message de succès
- ✅ Facture disparue
- ✅ Ligne DELETE dans audit

---

## 📊 CHECKLIST DE DÉBOGAGE

### **Vérifications de base:**

- [ ] Serveur Symfony démarré
- [ ] Base de données accessible
- [ ] Utilisateur connecté avec ROLE_USER
- [ ] Cache vidé (`php bin/console cache:clear`)

### **Vérifications avancées:**

- [ ] Logs Symfony (`var/log/dev.log`)
- [ ] Logs MySQL
- [ ] Triggers installés
- [ ] Tables facture et audit_facture existent
- [ ] Permissions utilisateur OK

### **Vérifications frontend:**

- [ ] JavaScript activé dans le navigateur
- [ ] Pas d'erreurs dans la console (F12)
- [ ] Bootstrap chargé (pour les modales)
- [ ] FontAwesome chargé (pour les icônes)

---

## 💡 COMMANDES UTILES

### **Vider le cache:**
```bash
cd "c:\Users\Tahiriniaina Rotsy\Desktop\BDA\bda-app"
C:\wamp64\bin\php\php8.3.6\php.exe bin/console cache:clear
```

### **Voir les logs:**
```bash
Get-Content var/log/dev.log -Tail 50 -Wait
```

### **Tester la BDD:**
```bash
Get-Content migrations/test_functionalite.sql | C:\wamp64\bin\mysql\mysql8.3.0\bin\mysql.exe -u root
```

---

## 🎯 PROCHAINES ÉTAPES

1. **Identifier le problème exact:**
   - Quelle fonctionnalité échoue ?
   - Quel message d'erreur ?
   - Quand l'erreur se produit-elle ?

2. **Consulter les logs:**
   - `var/log/dev.log`
   - Console du navigateur (F12)
   - Logs MySQL

3. **Tester chaque fonctionnalité individuellement:**
   - Ajout
   - Modification  
   - Suppression

4. **Isoler la cause:**
   - Code Symfony ?
   - Triggers MySQL ?
   - Formulaire ?
   - Template ?

---

**EN ATTENTE DES INFORMATIONS UTILISATEUR POUR DIAGNOSTIQUER PLUS PRÉCISÉMENT!**

---

**Date:** Mars 2026  
**Version:** 23.4.0 (Debugging CRUD Operations)  
**Statut:** 🔍 EN COURS D'INVESTIGATION
