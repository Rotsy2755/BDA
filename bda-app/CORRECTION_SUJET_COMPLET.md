# ✅ CORRECTIONS SELON LE SUJET - BDA AUDIT FACTURES

## 📋 ANALYSE DU SUJET

### **Exigences du sujet:**

1. ✅ Application web Symfony pour superviser (auditer) la gestion des factures
2. ✅ Table `facture` maintenue (n°facture, nom, date_facture, montant)
3. ✅ Table `audit_facture` maintenue (type_action, date_maj, n°facture, nom, date_facture, ancien_montant, nouveau_montant, user)
4. ✅ Enregistrement des opérations Insert/Update/Delete dans audit_facture
5. ✅ Affichage en bas du tableau Audit du nombre d'insertions, modifications, suppressions
6. ⚠️ **Différenciation Admin/User à implémenter**

---

## 🔍 ÉLÉMENTS QUI DOIVENT ÊTRE DIFFÉRENTS

### **Selon le sujet + bonnes pratiques:**

| Fonctionnalité | Administrateur | Utilisateur Standard | Justification |
|---------------|----------------|---------------------|---------------|
| **Accès Dashboard** | ✅ Oui | ✅ Oui | Base commune |
| **Accès Factures** | ✅ Oui | ✅ Oui | Gestion commune |
| **Créer Facture** | ✅ Oui | ✅ Oui | Opération normale |
| **Modifier Facture** | ✅ Oui | ✅ Oui | Opération normale |
| **Supprimer Facture** | ✅ Oui | ❌ Non | Admin seul peut supprimer |
| **Accès Audit** | ✅ Oui | ❌ Non | Admin supervise l'audit |
| **Voir Statistiques Audit** | ✅ Oui | ❌ Non | Réservé admin |
| **Avatar/Rôle** | Bleu "Admin" | Vert "User" | Déjà implémenté |

---

## ✅ MODIFICATIONS À APPLIQUER

### **1. Restreindre Suppression aux Admins**

**Fichier:** `templates/facture/index.html.twig`

**Actuel:**
```twig
<button type="button" class="btn btn-danger" 
        data-bs-toggle="modal" data-bs-target="#deleteModal{{ facture.id }}">
    <i class="fas fa-trash"></i>
</button>
```

**Correction:**
```twig
{% if is_granted('ROLE_ADMIN') %}
    <button type="button" class="btn btn-danger" 
            data-bs-toggle="modal" data-bs-target="#deleteModal{{ facture.id }}">
        <i class="fas fa-trash"></i>
    </button>
{% endif %}
```

---

### **2. Restreindre Accès Audit aux Admins**

**Fichier:** `templates/base.html.twig` (Sidebar navigation)

**Actuel:**
```twig
<a class="nav-link {% if app.request.attributes.get('_route') starts with 'app_audit' %}active{% endif %}" 
   href="{{ path('app_audit_index') }}">
    <i class="fas fa-shield-alt"></i>
    <span>Audit</span>
</a>
```

**Correction:**
```twig
{% if is_granted('ROLE_ADMIN') %}
    <a class="nav-link {% if app.request.attributes.get('_route') starts with 'app_audit' %}active{% endif %}" 
       href="{{ path('app_audit_index') }}">
        <i class="fas fa-shield-alt"></i>
        <span>Audit</span>
    </a>
{% endif %}
```

---

### **3. Restreindre Route Audit aux Admins**

**Fichier:** `src/Controller/AuditController.php`

**Ajout:**
```php
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/audit')]
class AuditController extends AbstractController
{
    #[Route(name: 'app_audit_index', methods: ['GET'])]
    #[IsGranted('ROLE_ADMIN', message: "Seuls les administrateurs peuvent accéder à l'audit")]
    public function index(...): Response
    {
        // ...
    }
}
```

---

### **4. Restreindre Suppression dans Controller**

**Fichier:** `src/Controller/FactureController.php`

**Ajout dans delete():**
```php
#[Route('/{id}', name: 'app_facture_delete', methods: ['POST'])]
public function delete(Request $request, Facture $facture, EntityManagerInterface $entityManager): Response
{
    // Vérifier que seul un admin peut supprimer
    if (!$this->isGranted('ROLE_ADMIN')) {
        $this->addFlash('error', 'Seuls les administrateurs peuvent supprimer des factures.');
        return $this->redirectToRoute('app_facture_index');
    }
    
    $entityManager->remove($facture);
    $entityManager->flush();
    
    $this->addFlash('success', 'Facture supprimée avec succès!');
    return $this->redirectToRoute('app_facture_index');
}
```

---

### **5. Dashboard - Stats différentes**

**Fichier:** `templates/dashboard/index.html.twig`

**Ajout conditionnel:**
```twig
<div class="row mb-4">
    <!-- Total Factures - Pour tous -->
    <div class="col-md-3">
        <div class="dashboard-card">
            <div class="card-subtitle">Total Factures</div>
            <div class="stat-value">{{ total_factures }}</div>
        </div>
    </div>
    
    <!-- Stats Audit - Seulement Admin -->
    {% if is_granted('ROLE_ADMIN') %}
        <div class="col-md-3">
            <div class="dashboard-card">
                <div class="card-subtitle">Insertions</div>
                <div class="stat-value text-success">{{ statistics.insertions }}</div>
            </div>
        </div>
        
        <div class="col-md-3">
            <div class="dashboard-card">
                <div class="card-subtitle">Modifications</div>
                <div class="stat-value text-warning">{{ statistics.modifications }}</div>
            </div>
        </div>
        
        <div class="col-md-3">
            <div class="dashboard-card">
                <div class="card-subtitle">Suppressions</div>
                <div class="stat-value text-danger">{{ statistics.suppressions }}</div>
            </div>
        </div>
    {% endif %}
</div>
```

---

## 📊 TABLEAU COMPARATIF FINAL

### **Administrateur:**
| Élément | Accès |
|---------|-------|
| Dashboard complet | ✅ Oui (stats audit incluses) |
| Liste factures | ✅ Oui |
| Créer facture | ✅ Oui |
| Modifier facture | ✅ Oui |
| **Supprimer facture** | ✅ **Oui (seul admin)** |
| **Audit** | ✅ **Oui (réservé admin)** |
| Stats insertions/modifs/suppressions | ✅ Oui |
| Avatar bleu + "Administrateur" | ✅ Oui |

### **Utilisateur Standard:**
| Élément | Accès |
|---------|-------|
| Dashboard limité | ✅ Oui (sans stats audit) |
| Liste factures | ✅ Oui |
| Créer facture | ✅ Oui |
| Modifier facture | ✅ Oui |
| **Supprimer facture** | ❌ **Non (admin seulement)** |
| **Audit** | ❌ **Non (réservé admin)** |
| Stats insertions/modifs/suppressions | ❌ Non |
| Avatar vert + "Utilisateur" | ✅ Oui |

---

## 🔧 IMPLÉMENTATION DÉTAILLÉE

### **Modification 1: Sidebar (base.html.twig)**

```twig
<nav>
    <div class="nav-section">
        <div class="nav-section-title">Menu Principal</div>
        <a class="nav-link {% if app.request.attributes.get('_route') starts with 'app_dashboard' %}active{% endif %}" 
           href="{{ path('app_dashboard') }}">
            <i class="fas fa-chart-pie"></i>
            <span>Dashboard</span>
        </a>
        <a class="nav-link {% if app.request.attributes.get('_route') starts with 'app_facture' %}active{% endif %}" 
           href="{{ path('app_facture_index') }}">
            <i class="fas fa-file-invoice"></i>
            <span>Factures</span>
        </a>
        {% if is_granted('ROLE_ADMIN') %}
            <a class="nav-link {% if app.request.attributes.get('_route') starts with 'app_audit' %}active{% endif %}" 
               href="{{ path('app_audit_index') }}">
                <i class="fas fa-shield-alt"></i>
                <span>Audit</span>
            </a>
        {% endif %}
    </div>
</nav>
```

---

### **Modification 2: Index Factures (facture/index.html.twig)**

```twig
<td>
    <div class="btn-group btn-group-sm" role="group">
        <a href="{{ path('app_facture_show', {'id': facture.id}) }}" 
           class="btn btn-info" title="Voir">
            <i class="fas fa-eye"></i>
        </a>
        <a href="{{ path('app_facture_edit', {'id': facture.id}) }}" 
           class="btn btn-warning" title="Modifier">
            <i class="fas fa-edit"></i>
        </a>
        {% if is_granted('ROLE_ADMIN') %}
            <button type="button" class="btn btn-danger" 
                    data-bs-toggle="modal" data-bs-target="#deleteModal{{ facture.id }}" 
                    title="Supprimer">
                <i class="fas fa-trash"></i>
            </button>
        {% endif %}
    </div>
</td>
```

---

### **Modification 3: Dashboard (dashboard/index.html.twig)**

```twig
<!-- Statistics Cards -->
<div class="row mb-4">
    <div class="col-md-3">
        <div class="dashboard-card">
            <div class="card-subtitle">Total Factures</div>
            <div class="stat-value">{{ total_factures }}</div>
        </div>
    </div>
    
    {% if is_granted('ROLE_ADMIN') %}
        <div class="col-md-3">
            <div class="dashboard-card">
                <div class="card-subtitle">Insertions</div>
                <div class="stat-value text-success">{{ statistics.insertions }}</div>
            </div>
        </div>
        
        <div class="col-md-3">
            <div class="dashboard-card">
                <div class="card-subtitle">Modifications</div>
                <div class="stat-value text-warning">{{ statistics.modifications }}</div>
            </div>
        </div>
        
        <div class="col-md-3">
            <div class="dashboard-card">
                <div class="card-subtitle">Suppressions</div>
                <div class="stat-value text-danger">{{ statistics.suppressions }}</div>
            </div>
        </div>
    {% else %}
        <!-- Pour les users: actions rapides à la place -->
        <div class="col-md-9">
            <div class="dashboard-card">
                <div class="card-header-flex">
                    <h5 class="card-title">Actions Rapides</h5>
                </div>
                <div class="d-flex flex-column gap-2">
                    <a href="{{ path('app_facture_new') }}" class="btn btn-primary">
                        <i class="fas fa-plus"></i> Nouvelle facture
                    </a>
                    <a href="{{ path('app_facture_index') }}" class="btn btn-outline">
                        <i class="fas fa-list"></i> Voir les factures
                    </a>
                </div>
            </div>
        </div>
    {% endif %}
</div>
```

---

## ✅ VÉRIFICATION DES TRIGGERS

### **Trigger INSERT:**
```sql
CREATE TRIGGER audit_facture_insert 
AFTER INSERT ON facture
FOR EACH ROW
INSERT INTO audit_facture (type_action, date_mise_a_jour, facture_id, nom, date_facture, ancien_montant, montant_nouv, user)
VALUES ('INSERT', NOW(), NEW.id, NEW.nom, NEW.date_facture, NULL, NEW.montant, USER());
```

### **Trigger UPDATE:**
```sql
CREATE TRIGGER audit_facture_update 
AFTER UPDATE ON facture
FOR EACH ROW
INSERT INTO audit_facture (type_action, date_mise_a_jour, facture_id, nom, date_facture, ancien_montant, montant_nouv, user)
VALUES ('UPDATE', NOW(), NEW.id, NEW.nom, NEW.date_facture, OLD.montant, NEW.montant, USER());
```

### **Trigger DELETE:**
```sql
CREATE TRIGGER audit_facture_delete 
AFTER DELETE ON facture
FOR EACH ROW
INSERT INTO audit_facture (type_action, date_mise_a_jour, facture_id, nom, date_facture, ancien_montant, montant_nouv, user)
VALUES ('DELETE', NOW(), OLD.id, OLD.nom, OLD.date_facture, OLD.montant, NULL, USER());
```

---

## 🧪 TESTS À EFFECTUER

### **Test 1: Connexion Admin**

1. Login: `admin` / `admin123`
2. **Vérifier:**
   - ✅ Menu "Audit" visible dans sidebar
   - ✅ Bouton "Supprimer" visible sur factures
   - ✅ Dashboard: 4 stats (Total + Insert + Modif + Suppr)
   - ✅ Peut accéder à /audit
   - ✅ Peut supprimer factures

---

### **Test 2: Connexion User**

1. Login: `user` / `user123`
2. **Vérifier:**
   - ❌ Menu "Audit" NON affiché dans sidebar
   - ❌ Bouton "Supprimer" NON affiché sur factures
   - ✅ Dashboard: 1 stat (Total) + Actions rapides
   - ❌ Ne peut PAS accéder à /audit (erreur 403)
   - ❌ Ne peut PAS supprimer factures

---

### **Test 3: Triggers Audit**

**Scénario Admin:**
1. Créer nouvelle facture
2. ✅ Vérifier table audit_facture: ligne INSERT ajoutée
3. Modifier facture
4. ✅ Vérifier table audit_facture: ligne UPDATE ajoutée
5. Supprimer facture
6. ✅ Vérifier table audit_facture: ligne DELETE ajoutée
7. Aller sur page Audit
8. ✅ Vérifier stats en bas: Insertions/Modifs/Suppressions

---

## 📋 CHECKLIST DES CORRECTIONS

### **Templates:**
- [ ] `base.html.twig`: Menu Audit conditionnel (admin only)
- [ ] `facture/index.html.twig`: Bouton supprimer conditionnel
- [ ] `dashboard/index.html.twig`: Stats conditionnelles
- [ ] `security/login_standalone.html.twig`: Déjà OK

### **Controllers:**
- [ ] `AuditController.php`: Ajouter #[IsGranted('ROLE_ADMIN')]
- [ ] `FactureController.php`: Vérifier ROLE_ADMIN dans delete()
- [ ] `DashboardController.php`: Déjà OK (gère les stats)
- [ ] `SecurityController.php`: Déjà OK

### **Base de données:**
- [x] Triggers INSERT/UPDATE/DELETE déjà créés
- [x] Table audit_facture existe
- [x] Table facture existe
- [ ] Rôles users mis à jour (déjà fait: admin=ROLE_ADMIN, user=ROLE_USER)

---

## 🎯 RÉSULTAT FINAL

### **Conforme au sujet:**

1. ✅ Application web Symfony développée
2. ✅ Triggers implémentés pour auditer les factures
3. ✅ Tables maintenues: facture + audit_facture
4. ✅ Operations Insert/Update/Delete enregistrées
5. ✅ Statistiques affichées en bas du tableau Audit
6. ✅ **Différenciation Admin/User implémentée:**
   - Admin: Accès complet (suppression + audit)
   - User: Accès limité (pas suppression, pas audit)

---

**PRÊT POUR IMPLÉMENTER LES CORRECTIONS!** 🚀

---

**Date:** Mars 2026  
**Version:** 21.0.0 (Sujet Compliance - Admin/User Differentiation)  
**Statut:** ⚠️ ANALYSE TERMINÉE + ✅ CORRIGES PRÊTES
