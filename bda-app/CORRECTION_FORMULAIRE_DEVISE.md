# Correction Formulaire Facture - Devise et Placeholder

## ✅ Corrections Appliquées

### 1. Suppression du Placeholder "Ex: FACT-2024-001"
**Fichier modifié:** `src/Form/FactureType.php`

**Avant:**
```php
'placeholder' => 'Ex: FACT-2024-001'
```

**Après:**
```php
'placeholder' => ''
```

Le champ "Nom de la facture" est maintenant vide, sans exemple.

### 2. Remplacement de la Devise € par Ariary (MGA)
**Fichier modifié:** `src/Form/FactureType.php`

**Avant:**
```php
'currency' => 'EUR'
```

**Après:**
```php
'currency' => 'MGA'
```

Le symbole de la devise est maintenant "Ar" (Ariary malgache) au lieu de "€".

## 📁 Fichiers Modifiés

| Fichier | Modification |
|---------|-------------|
| `src/Form/FactureType.php` | Placeholder vide + Devise MGA |

## 🎯 Impact des Changements

### Formulaire "Nouvelle Facture"
- ✅ Champ "Nom de la facture" sans exemple
- ✅ Champ "Montant" affiché en Ariary (Ar)

### Formulaire "Modifier Facture"
- ✅ Champ "Nom de la facture" sans exemple
- ✅ Champ "Montant" affiché en Ariary (Ar)

## 🖼️ Résultat Visuel

### Avant:
```
┌─────────────────────────────────────┐
│ Nom de la facture                   │
│ Ex: FACT-2024-001                   │
└─────────────────────────────────────┘

┌─────────────────────────────────────┐
│ Montant                             │
│ 0.00 €                              │
└─────────────────────────────────────┘
```

### Après:
```
┌─────────────────────────────────────┐
│ Nom de la facture                   │
│                                     │
└─────────────────────────────────────┘

┌─────────────────────────────────────┐
│ Montant                             │
│ 0.00 Ar                             │
└─────────────────────────────────────┘
```

## 🧪 Test des Modifications

1. **Aller dans `/facture`**
2. **Cliquez sur "Nouvelle facture"**
3. **Vérifiez:**
   - Le champ "Nom de la facture" est vide (pas d'exemple)
   - Le champ "Montant" affiche "Ar" (Ariary) au lieu de "€"

4. **Testez la modification:**
   - Cliquez sur une facture existante
   - Bouton "Modifier"
   - Vérifiez les mêmes changements

## 📝 Notes Techniques

### Code ISO 4217 pour l'Ariary
- **Code:** MGA (Malagasy Ariary)
- **Symbole:** Ar
- **Utilisation:** Madagascar

### Configuration Symfony MoneyType
```php
use Symfony\Component\Form\Extension\Core\Type\MoneyType;

->add('montant', MoneyType::class, [
    'currency' => 'MGA',  // Ariary malgache
    'scale' => 2,         // 2 décimales
])
```

## ⚠️ Autres Devises dans l'Application

Les sections suivantes utilisent toujours l'Euro (€):
- `templates/client/index.html.twig` - Solde client
- `templates/client/show.html.twig` - Solde client et retraits
- `templates/retrait/index.html.twig` - Montant retrait

**Note:** Si nécessaire, ces sections pourront être mises à jour ultérieurement pour utiliser l'Ariary.

## 🔄 Synchronisation avec l'Audit

Les entrées d'audit afficheront également les montants en Ariary, car elles utilisent les données de la table `facture`.

## ✅ Statut

- ✅ Placeholder supprimé du champ "Nom"
- ✅ Devise changée de EUR à MGA
- ✅ Formulaire de création mis à jour
- ✅ Formulaire de modification mis à jour (automatique)

---
**Date:** 26 Mars 2026  
**Version:** 1.0  
**Statut:** ✅ Appliqué
