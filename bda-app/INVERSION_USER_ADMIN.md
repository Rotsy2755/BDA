# ✅ INVERSION LOGIQUE - USER AGIT, ADMIN SUPERVISE

## 📋 ANALYSE DU SUJET

### **Énoncé:**
"Développer une application web en Symfony mettant en œuvre des triggers pour superviser (auditer) la gestion des factures des clients."

### **Tables demandées:**

**1. facture:**
- n°facture (id)
- nom
- date_facture
- montant

**2. audit_facture:**
- type_action (ajout, suppression, modification)
- date_mise_à_jour
- n°facture
- nom
- date_facture
- montant_ancien
- montant_nouv
- user

### **Nouvelle logique à implémenter:**

| Rôle | Permissions |
|------|-------------|
| **UTILISATEUR (ROLE_USER)** | ✅ Créer, Modifier, Supprimer des factures |
| **ADMINISTRATEUR (ROLE_ADMIN)** | ❌ UNIQUEMENT consulter l'audit (supervision) |

---

## 🔄 CHANGEMENTS À APPLIQUER

### **1. FactureController - Réservé aux Users**

**Création/Modification/Suppression:**
```php
// Seul ROLE_USER peut créer/modifier/supprimer
if ($this->isGranted('ROLE_ADMIN')) {
    $this->addFlash('error', 'Les administrateurs ne peuvent pas gérer les factures.');
    return $this->redirectToRoute('app_audit_index');
}
```

---

### **2. AuditController - Réservé aux Admins**

**Consultation uniquement:**
```php
#[IsGranted('ROLE_ADMIN')]
public function index(): Response
{
    // Admin consulte seulement
}
```

---

### **3. Templates Conditionnels**

**Sidebar:**
```twig
{% if is_granted('ROLE_USER') %}
    <a href="{{ path('app_facture_index') }}">Factures</a>
{% endif %}

{% if is_granted('ROLE_ADMIN') %}
    <a href="{{ path('app_audit_index') }}">Audit</a>
{% endif %}
```

---

## 📊 TABLEAU COMPARATIF FINAL

| Fonctionnalité | Utilisateur (ROLE_USER) | Administrateur (ROLE_ADMIN) |
|---------------|------------------------|----------------------------|
| **Créer Facture** | ✅ OUI | ❌ NON |
| **Modifier Facture** | ✅ OUI | ❌ NON |
| **Supprimer Facture** | ✅ OUI | ❌ NON |
| **Voir Factures** | ✅ OUI | ❌ NON |
| **Accès Audit** | ❌ NON | ✅ OUI (supervision) |
| **Voir Statistiques** | ❌ NON | ✅ OUI |
| **Superviser** | ❌ NON | ✅ OUI |

---

## 🔧 IMPLÉMENTATION DÉTAILLÉE

### **A. Controllers**

#### **1. FactureController (Réservé aux Users)**

```php
#[Route('/facture')]
class FactureController extends AbstractController
{
    #[Route(name: 'app_facture_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager): Response
    {
        // Seul un user peut créer
        if ($this->isGranted('ROLE_ADMIN')) {
            $this->addFlash('error', 'Action réservée aux utilisateurs.');
            return $this->redirectToRoute('app_audit_index');
        }
        
        $facture = new Facture();
        $form = $this->createForm(FactureType::class, $facture);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($facture);
            $entityManager->flush();
            $this->addFlash('success', 'Facture créée avec succès!');
            return $this->redirectToRoute('app_facture_index');
        }

        return $this->render('facture/new.html.twig', [
            'facture' => $facture,
            'form' => $form,
        ]);
    }
    
    // Même logique pour edit() et delete()
}
```

---

#### **2. AuditController (Réservé aux Admins)**

```php
#[Route('/audit')]
class AuditController extends AbstractController
{
    #[Route(name: 'app_audit_index', methods: ['GET'])]
    #[IsGranted('ROLE_ADMIN', message: "Réservé aux administrateurs")]
    public function index(Request $request, AuditFactureRepository $auditRepository): Response
    {
        // Admin consulte uniquement
        $filters = [...];
        $audits = $auditRepository->findWithFilters($filters);
        $statistics = $auditRepository->getStatistics();

        return $this->render('audit/index.html.twig', [
            'audits' => $audits,
            'statistics' => $statistics,
        ]);
    }
}
```

---

#### **3. DashboardController (Personnalisé selon rôle)**

```php
#[Route('/', name: 'app_dashboard')]
public function index(...): Response
{
    if ($this->isGranted('ROLE_ADMIN')) {
        // Admin voit stats audit
        return $this->render('dashboard/admin.html.twig', [...]);
    } else {
        // User voit ses actions
        return $this->render('dashboard/user.html.twig', [...]);
    }
}
```

---

### **B. Templates**

#### **1. base.html.twig - Navigation**

```twig
<nav>
    <!-- Dashboard pour tous -->
    <a href="{{ path('app_dashboard') }}">Dashboard</a>
    
    {% if is_granted('ROLE_USER') and not is_granted('ROLE_ADMIN') %}
        <!-- Menu pour User seulement -->
        <a href="{{ path('app_facture_index') }}">Factures</a>
        <a href="{{ path('app_facture_new') }}">Nouvelle facture</a>
    {% endif %}
    
    {% if is_granted('ROLE_ADMIN') %}
        <!-- Menu pour Admin seulement -->
        <a href="{{ path('app_audit_index') }}">Audit & Supervision</a>
    {% endif %}
</nav>
```

---

#### **2. dashboard/index.html.twig**

```twig
{% if is_granted('ROLE_ADMIN') %}
    <!-- Dashboard Admin: Supervision -->
    <h1>Tableau de Bord - Supervision</h1>
    
    <div class="stats">
        <div class="stat-card">
            <div class="stat-value">{{ statistics.insertions }}</div>
            <div class="stat-label">Insertions (par users)</div>
        </div>
        <div class="stat-card">
            <div class="stat-value">{{ statistics.modifications }}</div>
            <div class="stat-label">Modifications (par users)</div>
        </div>
        <div class="stat-card">
            <div class="stat-value">{{ statistics.suppressions }}</div>
            <div class="stat-label">Suppressions (par users)</div>
        </div>
    </div>
    
    <h2>Dernières Activités des Utilisateurs</h2>
    <table class="table">
        <!-- Liste des audits -->
    </table>
    
{% else %}
    <!-- Dashboard User: Gestion -->
    <h1>Gestion des Factures</h1>
    
    <div class="actions">
        <a href="{{ path('app_facture_new') }}" class="btn btn-primary">
            <i class="fas fa-plus"></i> Nouvelle facture
        </a>
        <a href="{{ path('app_facture_index') }}" class="btn btn-outline">
            <i class="fas fa-list"></i> Mes factures
        </a>
    </div>
    
    <h2>Mes Dernières Actions</h2>
    <!-- Liste de SES factures -->
{% endif %}
```

---

### **C. Security.yaml**

```yaml
security:
    providers:
        app_user_provider:
            entity:
                class: App\Entity\User
                property: username
    
    role_hierarchy:
        ROLE_ADMIN: ROLE_USER
        ROLE_SUPER_ADMIN: [ROLE_ADMIN, ROLE_ALLOWED_TO_SWITCH]
    
    firewalls:
        main:
            pattern: ^/
            lazy: true
            provider: app_user_provider
            form_login:
                login_path: app_login
                check_path: app_login
                enable_csrf: true
            logout:
                path: app_logout
                target: app_login
    
    access_control:
        # Admin uniquement
        - { path: ^/audit, roles: ROLE_ADMIN }
        
        # User uniquement (pas admin)
        - { path: ^/facture/new, roles: ROLE_USER }
        - { path: ^/facture/.*/edit, roles: ROLE_USER }
        - { path: ^/facture/.*/delete, roles: ROLE_USER }
        
        # Dashboard personnalisé
        - { path: ^/, roles: IS_AUTHENTICATED_FULLY }
```

---

## 🎯 SCÉNARIO D'UTILISATION

### **Utilisateur (user / user123):**

```
1. Login: user / user123
   ↓
2. Dashboard "Gestion des Factures"
   ↓
3. Menu visible:
   - Dashboard
   - Factures
   - Nouvelle facture
   - Déconnexion
   
4. Actions possibles:
   ✅ Créer nouvelle facture
   ✅ Modifier SES factures
   ✅ Supprimer SES factures
   ✅ Voir SES factures
   
5. Trigger audit s'active automatiquement:
   - INSERT → audit_facture
   - UPDATE → audit_facture
   - DELETE → audit_facture
```

---

### **Administrateur (admin / admin123):**

```
1. Login: admin / admin123
   ↓
2. Dashboard "Supervision & Audit"
   ↓
3. Menu visible:
   - Dashboard
   - Audit & Supervision
   - Déconnexion
   
4. Actions possibles:
   ❌ NE PEUT PAS créer factures
   ❌ NE PEUT PAS modifier factures
   ❌ NE PEUT PAS supprimer factures
   ✅ PEUT CONSULTER l'audit
   ✅ VOIT statistiques
   ✅ VOIT toutes les actions des users
   
5. Supervision:
   - Qui a fait quoi?
   - Quand?
   - Quelle facture?
   - Quel montant?
```

---

## 📝 CORRECTIONS À APPLIQUER

### **1. FactureController.php**

```php
#[Route('/facture')]
class FactureController extends AbstractController
{
    #[Route(name: 'app_facture_index', methods: ['GET'])]
    public function index(FactureRepository $factureRepository): Response
    {
        // Réservé aux users (pas admins)
        if ($this->isGranted('ROLE_ADMIN')) {
            $this->addFlash('error', 'Cette section est réservée aux utilisateurs.');
            return $this->redirectToRoute('app_audit_index');
        }
        
        return $this->render('facture/index.html.twig', [
            'factures' => $factureRepository->findAll(),
        ]);
    }

    #[Route('/new', name: 'app_facture_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager): Response
    {
        // Réservé aux users
        if ($this->isGranted('ROLE_ADMIN')) {
            $this->addFlash('error', 'Action réservée aux utilisateurs.');
            return $this->redirectToRoute('app_audit_index');
        }
        
        // ... suite du code
    }
    
    // Appliquer même logique pour edit() et delete()
}
```

---

### **2. AuditController.php**

```php
#[Route('/audit')]
class AuditController extends AbstractController
{
    #[Route(name: 'app_audit_index', methods: ['GET'])]
    #[IsGranted('ROLE_ADMIN', message: "Accès réservé aux administrateurs")]
    public function index(Request $request, AuditFactureRepository $auditRepository): Response
    {
        // Admin consulte uniquement
        $filters = [...];
        $audits = $auditRepository->findWithFilters($filters);
        $statistics = $auditRepository->getStatistics();

        return $this->render('audit/index.html.twig', [
            'audits' => $audits,
            'statistics' => $statistics,
        ]);
    }
}
```

---

### **3. DashboardController.php**

```php
#[Route('/', name: 'app_dashboard')]
public function index(FactureRepository $factureRepository, AuditFactureRepository $auditRepository): Response
{
    if ($this->isGranted('ROLE_ADMIN')) {
        // Dashboard Admin: Supervision
        $totalFactures = count($factureRepository->findAll());
        $statistics = $auditRepository->getStatistics();
        
        return $this->render('dashboard/admin.html.twig', [
            'total_factures' => $totalFactures,
            'statistics' => $statistics,
        ]);
    } else {
        // Dashboard User: Gestion
        return $this->redirectToRoute('app_facture_index');
    }
}
```

---

### **4. templates/base.html.twig**

```twig
<nav>
    <div class="nav-section">
        <div class="nav-section-title">Menu Principal</div>
        <a class="nav-link" href="{{ path('app_dashboard') }}">
            <i class="fas fa-chart-pie"></i>
            <span>Dashboard</span>
        </a>
        
        {% if is_granted('ROLE_USER') and not is_granted('ROLE_ADMIN') %}
            <a class="nav-link" href="{{ path('app_facture_index') }}">
                <i class="fas fa-file-invoice"></i>
                <span>Factures</span>
            </a>
            <a class="nav-link" href="{{ path('app_facture_new') }}">
                <i class="fas fa-plus"></i>
                <span>Nouvelle facture</span>
            </a>
        {% endif %}
        
        {% if is_granted('ROLE_ADMIN') %}
            <a class="nav-link" href="{{ path('app_audit_index') }}">
                <i class="fas fa-shield-alt"></i>
                <span>Audit & Supervision</span>
            </a>
        {% endif %}
    </div>
</nav>
```

---

## 🧪 TESTS À EFFECTUER

### **Test 1: Connexion User**

1. Login: `user` / `user123`
2. **Doit voir:**
   - ✅ Menu "Factures"
   - ✅ Menu "Nouvelle facture"
   - ❌ Menu "Audit" NON affiché
3. **Peut faire:**
   - ✅ Créer facture
   - ✅ Modifier facture
   - ✅ Supprimer facture
4. **Trigger audit:**
   - ✅ Enregistre toutes les actions

---

### **Test 2: Connexion Admin**

1. Login: `admin` / `admin123`
2. **Doit voir:**
   - ❌ Menu "Factures" NON affiché
   - ❌ Menu "Nouvelle facture" NON affiché
   - ✅ Menu "Audit & Supervision"
3. **Peut faire:**
   - ❌ NE PEUT PAS accéder à /facture
   - ✅ PEUT ACCÉDER à /audit
   - ✅ Consulter statistiques
   - ✅ Voir toutes les actions des users
4. **Si tente d'accéder à /facture:**
   - ❌ Message erreur
   - ✅ Redirigé vers /audit

---

## ✅ CHECKLIST DES CORRECTIONS

### **Controllers:**
- [ ] FactureController: Vérifier ROLE_USER (pas ADMIN)
- [ ] AuditController: Vérifier ROLE_ADMIN
- [ ] DashboardController: Redirection selon rôle

### **Templates:**
- [ ] base.html.twig: Menus conditionnels
- [ ] dashboard/index.html.twig: Version différente selon rôle
- [ ] facture/*: Vérifier permissions

### **Routes:**
- [ ] /facture/* → ROLE_USER only
- [ ] /audit → ROLE_ADMIN only

### **Base de données:**
- [x] Tables déjà conformes
- [x] Triggers déjà implémentés
- [ ] Rôles mis à jour (déjà fait)

---

**PRÊT POUR IMPLÉMENTER!** 🚀

---

**Date:** Mars 2026  
**Version:** 22.0.0 (User Acts, Admin Supervises)  
**Statut:** ⚠️ PLANIFICATION + ✅ PRÊT À CODER
