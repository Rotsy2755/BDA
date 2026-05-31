# Guide Rapide - Correction Audit Utilisateur

## 🚀 Application de la Correction

### Étape 1: Démarrer MySQL
Assurez-vous que MySQL est en cours d'exécution sur votre machine.

### Étape 2: Exécuter la Migration SQL

**Option A: Via phpMyAdmin ou MySQL Workbench**
1. Ouvrez votre outil de gestion MySQL
2. Connectez-vous à la base `bda_db`
3. Exécutez le contenu du fichier:
   ```
   migrations/update_audit_triggers_username.sql
   ```

**Option B: Via ligne de commande MySQL**
```bash
mysql -u root -p bda_db < migrations/update_audit_triggers_username.sql
```

**Option C: Via le script PHP (quand MySQL est disponible)**
```bash
php update_audit_triggers.php
```

### Étape 3: Vider le Cache Symfony
```bash
php bin/console cache:clear
```

## ✅ Vérification

### 1. Vérifier les Triggers dans MySQL
```sql
SHOW TRIGGERS LIKE 'facture';
```

Vous devriez voir 3 triggers:
- `audit_facture_insert` (AFTER INSERT)
- `audit_facture_update` (BEFORE UPDATE)
- `audit_facture_delete` (BEFORE DELETE)

### 2. Tester avec un Utilisateur

1. **Connectez-vous** avec un utilisateur (ex: `user1`)
2. **Créez une facture** dans l'interface
3. **Consultez l'audit** (en tant qu'admin)
4. **Vérifiez** que le nom `user1` apparaît (pas "system")

## 🔍 Comment Ça Marche

### Avant la Correction
```
Utilisateur → Action → Trigger → @current_user = NULL → user = 'system' ❌
```

### Après la Correction
```
Utilisateur → Login → Event Subscriber → SET @current_user = 'user1'
                          ↓
                    Action → Trigger → @current_user = 'user1' → user = 'user1' ✅
```

## 📁 Fichiers Importants

| Fichier | Rôle |
|---------|------|
| `src/EventSubscriber/AuditUserSubscriber.php` | Définit @current_user avant chaque requête |
| `migrations/update_audit_triggers_username.sql` | Met à jour les triggers MySQL |
| `update_audit_triggers.php` | Script d'automatisation |

## 🐛 Problèmes Courants

### MySQL n'est pas démarré
**Solution:** Démarrez le service MySQL ou utilisez XAMPP/WAMP

### Erreur de permissions
**Solution:** Utilisez un compte MySQL avec privilèges CREATE TRIGGER

### L'audit affiche toujours "system"
**Solution:** 
1. Videz le cache: `php bin/console cache:clear`
2. Reconnectez-vous pour initialiser la session
3. Réessayez l'action

## 📊 Résultat Final

Dans la page audit (`/audit`), vous verrez maintenant:

| ID | Type   | Date       | N° Facture | Nom         | Utilisateur |
|----|--------|------------|------------|-------------|-------------|
| 15 | INSERT | 26/03 15:00 | #10        | FACTURE-001 | **user1**   |
| 16 | UPDATE | 26/03 15:05 | #10        | FACTURE-002 | **user1**   |
| 17 | DELETE | 26/03 15:10 | #10        | FACTURE-002 | **user1**   |

Au lieu de:
| ID | Type   | Date       | N° Facture | Nom         | Utilisateur |
|----|--------|------------|------------|-------------|-------------|
| 15 | INSERT | 26/03 15:00 | #10        | FACTURE-001 | ~~system~~  |
| 16 | UPDATE | 26/03 15:05 | #10        | FACTURE-002 | ~~system~~  |
| 17 | DELETE | 26/03 15:10 | #10        | FACTURE-002 | ~~system~~  |

## 🎯 Prochaines Étapes

1. ✅ Appliquer la migration SQL
2. ✅ Vider le cache Symfony
3. ✅ Tester avec un utilisateur réel
4. ✅ Vérifier l'audit

---
**Besoin d'aide?** Consultez `CORRECTION_NOM_UTILISATEUR_AUDIT.md` pour plus de détails.
