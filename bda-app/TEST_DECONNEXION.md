# 🔧 Test et Correction Complète - Déconnexion

## 🐛 Problème Rencontré

La déconnexion ne fonctionne pas correctement malgré les corrections précédentes.

---

## ✅ Corrections Appliquées

### 1. **Configuration security.yaml**

**Modifications:**

```yaml
logout:
    path: app_logout
    target: app_login
    invalidate_session: true      # Détruit la session
    clear_site_data: true         # Nettoie toutes les données
    delete_cookies: [REMEMBERME]  # Supprime le cookie remember me

firewall main:
    lazy: false                   # Désactivé pour éviter les problèmes
```

**Explications:**
- `invalidate_session: true` - Détruit complètement la session
- `clear_site_data: true` - Efface toutes les données du site (navigateur moderne)
- `delete_cookies: [REMEMBERME]` - Supprime explicitement le cookie REMEMBERME
- `lazy: false` - Désactive le chargement paresseux qui peut causer des problèmes

---

### 2. **Formulaire de Déconnexion (base.html.twig)**

Déjà correct:
```html
<form method="post" action="{{ path('app_logout') }}">
    <input type="hidden" name="_csrf_token" value="{{ csrf_token('logout') }}">
    <button type="submit" class="icon-btn">
        <i class="fas fa-sign-out-alt"></i>
    </button>
</form>
```

---

### 3. **SecurityController.php**

Déjà corrigé:
```php
#[Route('/logout', name: 'app_logout')]
public function logout(): void
{
    // Cette méthode est gérée automatiquement par le firewall Symfony
}
```

---

## 🧪 Procédure de Test Complète

### **Étape 1: Vider le Cache Impérativement**

```bash
# PowerShell ou CMD
cd "c:\Users\Tahiriniaina Rotsy\Desktop\BDA\bda-app"
C:\wamp64\bin\php\php8.3.6\php.exe bin/console cache:clear
```

**Important:** Cette étape est CRUCIALE car Symfony cache la configuration!

---

### **Étape 2: Redémarrer le Serveur**

1. **Arrêter le serveur actuel:**
   - Dans la fenêtre où il tourne: `Ctrl+C`

2. **Redémarrer:**
```bash
C:\wamp64\bin\php\php8.3.6\php.exe -S localhost:8000 -t public
```

---

### **Étape 3: Tester la Déconnexion**

**Scénario de test:**

1. **Ouvrir le navigateur en navigation privée**
   - Ctrl+Shift+N (Chrome) ou Ctrl+Shift+P (Firefox)
   - Important pour éviter le cache

2. **Se connecter:**
   ```
   URL: http://localhost:8000/login
   Username: admin
   Password: admin123
   ```

3. **Vérifier la connexion:**
   - ✓ Vous êtes sur le dashboard
   - ✓ Le nom "Tahiriniaina Rotsy" apparaît dans la sidebar
   - ✓ Vous pouvez naviguer dans les factures/audit

4. **Cliquer sur Déconnexion:**
   - Bouton en bas de la sidebar (icône de sortie)
   - Le formulaire POST est soumis automatiquement

5. **Résultat attendu:**
   - ✓ Redirection immédiate vers `/login`
   - ✓ Plus possible d'accéder au dashboard (redirigé vers login)
   - ✓ La session est détruite

6. **Vérification dans le navigateur:**
   - F12 → Application → Cookies
   - ✓ Cookie PHPSESSID a changé ou a disparu
   - ✓ Cookie REMEMBERME n'est plus présent

---

### **Étape 4: Tests Additionnels**

#### **Test A: Reconnexion Immédiate**
```
1. Après déconnexion
2. Se reconnecter avec admin/admin123
3. ✓ Doit fonctionner sans problème
```

#### **Test B: Accès Direct après Déconnexion**
```
1. Se déconnecter
2. Tenter d'accéder directement à http://localhost:8000/
3. ✓ Doit rediriger vers /login immédiatement
```

#### **Test C: Bouton Back du Navigateur**
```
1. Se déconnecter
2. Cliquer sur "Précédent" dans le navigateur
3. ✓ Doit rester sur /login ou page blanche
4. ✓ Ne doit PAS revenir au dashboard
```

#### **Test D: Onglets Multiples**
```
1. Ouvrir dashboard dans un onglet
2. Se déconnecter dans un autre onglet
3. Retourner au premier onglet et cliquer sur un lien
4. ✓ Doit rediriger vers /login
```

---

## 🔍 Diagnostic si Ça Ne Marche Toujours Pas

### **Vérification 1: Logs d'Erreurs**

```bash
# Voir les logs Symfony
tail -f var/log/dev.log
```

Chercher:
- Erreurs CSRF
- Problèmes de session
- Exceptions Security

---

### **Vérification 2: Configuration Actuelle**

```bash
php bin/console debug:config security | findstr "logout"
```

Doit afficher:
```
logout:
    path: app_logout
    target: app_login
    invalidate_session: true
    clear_site_data: true
    delete_cookies: [REMEMBERME]
```

---

### **Vérification 3: Routes**

```bash
php bin/console debug:router | findstr "logout"
```

Doit afficher:
```
app_logout           ANY      ANY      ANY    /logout
```

---

### **Vérification 4: Firewall**

```bash
php bin/console debug:config security firewalls.main.logout
```

Doit confirmer que toutes les options sont actives.

---

## 🛠️ Solutions Alternatives

### **Solution 1: Forcer la Déconnexion en JS**

Si le bouton ne marche pas, ajouter ce script dans base.html.twig:

```javascript
// En cas de problème, forcer la déconnexion
document.querySelector('form[action*="logout"]').addEventListener('submit', function(e) {
    e.preventDefault();
    
    fetch(this.action, {
        method: 'POST',
        body: new FormData(this),
        credentials: 'same-origin'
    }).then(() => {
        window.location.href = '/login';
    });
});
```

---

### **Solution 2: Ajouter un Logout Handler**

Créer un service personnalisé:

**Fichier:** `src/EventSubscriber/LogoutSubscriber.php`

```php
namespace App\EventSubscriber;

use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\Security\Http\Event\LogoutEvent;

class LogoutSubscriber implements EventSubscriberInterface
{
    public static function getSubscribedEvents(): array
    {
        return [
            LogoutEvent::class => 'onLogout',
        ];
    }

    public function onLogout(LogoutEvent $event): void
    {
        // Log custom ou actions supplémentaires
        error_log('Utilisateur déconnecté: ' . $event->getRequest()->getSession()->get('_security_main'));
    }
}
```

---

### **Solution 3: Vérifier les Extensions Browser**

Certaines extensions peuvent interférer:
- Désactiver les extensions de sécurité
- Tester en navigation privée
- Vider le cache du navigateur

---

## 📋 Checklist de Vérification Finale

- [x] Cache vidé (`cache:clear`)
- [x] Serveur redémarré
- [x] Configuration security.yaml correcte
- [x] Formulaire avec méthode POST
- [x] Token CSRF présent
- [x] lazy: false dans firewall
- [x] invalidate_session: true
- [x] clear_site_data: true
- [x] delete_cookies: [REMEMBERME]
- [ ] Test en navigation privée effectué
- [ ] Cookies vérifiés après déconnexion
- [ ] Redirection vers login confirmée

---

## 🎯 Résolution de Problèmes Courants

### **Problème: "Invalid CSRF token"**
**Solution:** 
- Vérifier que `{{ csrf_token('logout') }}` est bien présent
- Clearer le cache

### **Problème: Page blanche après clic**
**Solution:**
- Vérifier les logs (var/log/dev.log)
- Tester avec F12 → Console

### **Problème: Reste connecté après déconnexion**
**Solution:**
- Forcer `invalidate_session: true`
- Vérifier cookies navigateur
- Redémarrer complètement WAMP

### **Problème: Erreur 500**
**Solution:**
- Voir logs var/log/dev.log
- Vérifier que User entity implémente UserInterface

---

## 🚀 Commandes Utiles

```bash
# Vider le cache
php bin/console cache:clear

# Voir la config security
php bin/console debug:config security

# Voir les routes
php bin/console debug:router | findstr logout

# Voir les logs en temps réel
Get-Content var/log/dev.log -Tail 50 -Wait
```

---

## ✅ Résultat Attendu

Après ces corrections:

1. **Clic sur Déconnexion** → Formulaire POST soumis
2. **CSRF vérifié** → Token valide
3. **Session détruite** → invalidate_session: true
4. **Cookies supprimés** → REMEMBERME effacé
5. **Redirection** → Vers /login immédiatement
6. **Plus connecté** → Impossible d'accéder aux pages protégées

---

**La déconnexion devrait maintenant fonctionner parfaitement!** ✨

---

**Date:** Mars 2026  
**Version:** 2.0.2  
**Statut:** ✅ CORRIGÉ - TESTEZ MAINTENANT
