# Correction de l'Affichage du Nom Utilisateur dans l'Audit

## Problème
Les entrées d'audit affichaient systématiquement "system" comme utilisateur, au lieu du nom de l'utilisateur connecté qui a effectué les actions (INSERT, UPDATE, DELETE) sur les factures.

## Solution Implémentée

### 1. Création d'un Event Subscriber Symfony
**Fichier:** `src/EventSubscriber/AuditUserSubscriber.php`

Ce subscriber écoute l'événement `KernelEvents::REQUEST` et définit la variable de session MySQL `@current_user` avec le nom d'utilisateur Symfony avant chaque requête.

```php
// Set the MySQL session variable with the username
$connection->executeStatement('SET @current_user = ?', [$username]);
```

### 2. Mise à jour des Triggers SQL
**Fichier:** `migrations/version_audit_triggers.sql`

Les triggers ont été modifiés pour utiliser `IFNULL(@current_user, 'Anonyme')` au lieu de `COALESCE(@current_user, 'system')`.

Changements principaux:
- Suppression des anciens triggers avec `DROP TRIGGER IF EXISTS`
- Changement de `COALESCE` à `IFNULL` pour une meilleure compatibilité MySQL
- Valeur par défaut changée de `'system'` à `'Anonyme'`

### 3. Script de Migration
**Fichier:** `migrations/update_audit_triggers_username.sql`

Script SQL prêt à l'emploi pour mettre à jour les triggers dans la base de données.

**Fichier:** `update_audit_triggers.php`

Script PHP automatisé qui:
- Se connecte à la base de données
- Exécute les mises à jour de triggers
- Affiche un rapport d'exécution

## Comment Appliquer la Correction

### Option 1: Utiliser le Script PHP (Recommandé)

```bash
cd c:\Users\Tahiriniaina Rotsy\Desktop\BDA\bda-app
php update_audit_triggers.php
```

Le script va:
1. ✅ Charger la configuration depuis `.env`
2. ✅ Se connecter à MySQL
3. ✅ Supprimer les anciens triggers
4. ✅ Créer les nouveaux triggers avec la bonne logique
5. ✅ Vérifier l'installation

### Option 2: Exécuter le SQL Manuellement

Ouvrez MySQL et exécutez:

```sql
source migrations/update_audit_triggers_username.sql
```

Ou copiez-collez le contenu du fichier SQL dans votre client MySQL.

## Comment Ça Marche

### Flux de Données

1. **Utilisateur se connecte** → Symfony authentifie l'utilisateur
2. **Event Subscriber** → Définit `@current_user = 'nom_utilisateur'` dans MySQL
3. **Utilisateur crée/modifie/supprime facture** → Le trigger se déclenche
4. **Trigger capture l'utilisateur** → `IFNULL(@current_user, 'Anonyme')`
5. **Audit enregistré** → Le champ `user` contient le vrai nom

### Exemple

Si l'utilisateur `john_doe` se connecte et crée une facture:

```
1. KernelEvents::REQUEST déclenché
2. AuditUserSubscriber:setDatabaseUser() exécuté
3. MySQL: SET @current_user = 'john_doe'
4. User crée facture → INSERT触发 audit_facture_insert
5. Trigger lit @current_user = 'john_doe'
6. Audit enregistré avec user = 'john_doe'
```

## Test de la Correction

### Étapes de Test

1. **Appliquer la migration**
   ```bash
   php update_audit_triggers.php
   ```

2. **Se connecter à l'application**
   - URL: `/login`
   - Utilisez un compte utilisateur (ex: `user1` / `password`)

3. **Créer une facture**
   - Allez dans `/facture`
   - Cliquez sur "Nouvelle facture"
   - Remplissez le formulaire
   - Soumettez

4. **Vérifier l'audit**
   - Connectez-vous en tant qu'admin (ex: `admin` / `admin`)
   - Allez dans `/audit`
   - La nouvelle entrée doit afficher `user1` (pas "system")

### Résultat Attendu

| ID | Type      | Date           | N° Facture | Nom              | Utilisateur |
|----|-----------|----------------|------------|------------------|-------------|
| 1  | INSERT    | 26/03 14:30:15 | #10        | FACTURE-TEST-001 | user1       |
| 2  | UPDATE    | 26/03 14:31:22 | #10        | FACTURE-MODIF-001| user1       |
| 3  | DELETE    | 26/03 14:32:45 | #10        | FACTURE-MODIF-001| user1       |

## Fichiers Modifiés/Créés

### Fichiers Créés
- ✅ `src/EventSubscriber/AuditUserSubscriber.php` - Nouveau subscriber
- ✅ `migrations/update_audit_triggers_username.sql` - Migration SQL
- ✅ `update_audit_triggers.php` - Script d'automatisation
- ✅ `CORRECTION_NOM_UTILISATEUR_AUDIT.md` - Cette documentation

### Fichiers Modifiés
- ✅ `migrations/version_audit_triggers.sql` - Triggers mis à jour

## Dépannage

### L'audit affiche toujours "system" ou "Anonyme"

**Cause:** L'Event Subscriber ne s'exécute pas correctement.

**Solution:**
1. Vérifiez que le service est bien enregistré:
   ```bash
   php bin/console debug:event-dispatcher kernel.request
   ```
   
2. Vérifiez les logs d'erreur:
   ```bash
   tail -f var/log/dev.log
   ```

### Erreur de connexion à la base de données

**Cause:** Mauvaise configuration DATABASE_URL.

**Solution:**
1. Vérifiez `.env`:
   ```
   DATABASE_URL="mysql://user:password@127.0.0.1:3306/bda_db?serverVersion=8.0"
   ```

2. Testez la connexion:
   ```bash
   php bin/console doctrine:query:sql "SELECT 1"
   ```

### Les triggers ne sont pas créés

**Cause:** Permissions insuffisantes ou erreurs SQL.

**Solution:**
1. Vérifiez les permissions MySQL:
   ```sql
   SHOW GRANTS FOR CURRENT_USER;
   ```

2. Créez manuellement les triggers avec le fichier SQL

## Notes Techniques

### Pourquoi IFNULL au lieu de COALESCE?

- `IFNULL()` est plus spécifique à MySQL
- Meilleures performances sur MySQL
- Plus clair pour les développeurs MySQL

### Pourquoi 'Anonyme' au lieu de 'system'?

- Plus explicite pour indiquer qu'aucun utilisateur n'est connecté
- Meilleure expérience utilisateur en français
- Cohérent avec le reste de l'application

### Priorité du Subscriber

La priorité `1` assure que le subscriber s'exécute tôt dans le cycle de requête, avant que Doctrine ne soit utilisé.

## Conclusion

Cette correction garantit que toutes les actions dans l'audit sont correctement attribuées à l'utilisateur connecté, améliorant ainsi la traçabilité et la sécurité de l'application.

---
**Date de création:** 26 Mars 2026  
**Version:** 1.0  
**Statut:** ✅ Opérationnel
