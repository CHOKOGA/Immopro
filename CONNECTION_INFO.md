# 🔐 **INFORMATIONS DE CONNEXION - TOUS LES COMPTES**

## 👤 **COMPTE ADMINISTRATEUR**

### **Identifiants**
```bash
📧 Email: admin@example.com
🔑 Password: admin123
👤 Role: admin
🏆 Subscription: enterprise
✅ Status: verified & active
```

### **Token Actif**
```bash
🔑 Token: 2|0tHmwYPdY15VYzulSsrVQxAr2czf5sYyB8RmR1MJbf415b33
👤 User: Admin System
⏰ Créé: 2026-03-19T08:16:14Z
```

---

## 🏠 **COMPTE PROPRIÉTAIRE (OWNER)**

### **Identifiants**
```bash
📧 Email: owner@example.com
🔑 Password: password
👤 Role: owner
🏆 Subscription: free
✅ Status: active & verified
```

### **Token Actif**
```bash
🔑 Token: 1|BgALDh8gvdaIJAXKnYPF48eVdwAaEPwQDVYUvIO3047f2f2a
👤 User: Test Owner
⏰ Créé: 2026-03-19T07:51:04Z
```

---

## 👤 **COMPTE CLIENT**

### **Identifiants**
```bash
📧 Email: sophie.bernard@example.com
🔑 Password: password123
👤 Role: client
🏆 Subscription: free
✅ Status: active
```

### **Token Actif**
```bash
🔑 Token: 3|q93VNKmhBEuNerKPfWPbfTytHZClC2WQJwdFKTgVf47ef85d
👤 User: Sophie Bernard
⏰ Créé: 2026-03-19T06:04:40Z
```

---

## 🚀 **MÉTHODES DE CONNEXION**

### **1. Via cURL**
```bash
# Administrateur
curl -s -X POST http://localhost:8000/api/v1/auth/login \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{"email": "admin@example.com", "password": "admin123"}'

# Propriétaire
curl -s -X POST http://localhost:8000/api/v1/auth/login \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{"email": "owner@example.com", "password": "password"}'

# Client
curl -s -X POST http://localhost:8000/api/v1/auth/login \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{"email": "sophie.bernard@example.com", "password": "password123"}'
```

### **2. Via Postman/Insomnia**
- **URL**: `POST http://localhost:8000/api/v1/auth/login`
- **Headers**: 
  - `Content-Type: application/json`
  - `Accept: application/json`
- **Body**: JSON avec email et password

### **3. Via Frontend JavaScript**
```javascript
const loginUser = async (email, password) => {
  const response = await fetch('http://localhost:8000/api/v1/auth/login', {
    method: 'POST',
    headers: {
      'Content-Type': 'application/json',
      'Accept': 'application/json'
    },
    body: JSON.stringify({ email, password })
  });
  
  return await response.json();
};

// Utilisation
const adminLogin = await loginUser('admin@example.com', 'admin123');
const ownerLogin = await loginUser('owner@example.com', 'password');
const clientLogin = await loginUser('sophie.bernard@example.com', 'password123');
```

---

## 🔑 **UTILISATION DES TOKENS**

### **Format d'en-tête**
```bash
Authorization: Bearer {token}
```

### **Exemples d'utilisation**
```bash
# Avec token admin
curl -s -X GET http://localhost:8000/api/v1/properties \
  -H "Accept: application/json" \
  -H "Authorization: Bearer 2|0tHmwYPdY15VYzulSsrVQxAr2czf5sYyB8RmR1MJbf415b33"

# Avec token owner
curl -s -X POST http://localhost:8000/api/v1/properties \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -H "Authorization: Bearer 1|BgALDh8gvdaIJAXKnYPF48eVdwAaEPwQDVYUvIO3047f2f2a" \
  -d '{"title": "Nouvelle propriété", "property_type": "apartment"}'
```

---

## 🎯 **DROITS ACCORDÉS PAR RÔLE**

### **👑 Administrateur**
```bash
✅ Gestion complète des utilisateurs
✅ Contrôle total des propriétés
✅ Accès aux statistiques globales
✅ Configuration système
✅ Validation documents légaux
✅ Modération du contenu
✅ Rapports et exports
```

### **🏠 Propriétaire (Owner)**
```bash
✅ Créer/modifier ses propriétés
✅ Gérer les réservations
✅ Voir ses statistiques
✅ Upload d'images
✅ Répondre aux messages
❌ Pas accès aux autres propriétés
❌ Pas accès admin système
```

### **👤 Client**
```bash
✅ Voir les propriétés publiques
✅ Rechercher et filtrer
✅ Contacter les propriétaires
✅ Ajouter aux favoris (future)
✅ Faire des réservations
❌ Pas de création de propriétés
❌ Pas d'accès admin
```

---

## 🛡️ **SÉCURITÉ**

### **⚠️ Informations Sensibles**
```bash
🔐 Les passwords sont hashés avec bcrypt
🔑 Les tokens sont générés par Laravel Sanctum
⏰ Les tokens expirent selon configuration
📱 Les connexions sont tracées (IP, date)
🚫 Tentatives de connexion limitées (5 max)
```

### **🔄 Pour Rafraîchir les Tokens**
```bash
# Se connecter à nouveau pour obtenir un nouveau token
curl -s -X POST http://localhost:8000/api/v1/auth/login \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{"email": "votre_email", "password": "votre_password"}'
```

---

## 📊 **RÉCAPITULATIF DES UTILISATEURS**

| Email | Rôle | Password | Token | Status |
|-------|------|----------|-------|--------|
| admin@example.com | admin | admin123 | 2\|0tHmwYPdY... | ✅ Actif |
| owner@example.com | owner | password | 1\|BgALDh8... | ✅ Actif |
| sophie.bernard@example.com | client | password123 | 3\|q93VNK... | ✅ Actif |

---

## 🚨 **DÉPANNAGE**

### **Si connexion échoue**
```bash
1. Vérifier email et password
2. S'assurer que le serveur Laravel tourne
3. Vérifier les headers (Content-Type, Accept)
4. Consulter les logs: php artisan log:clear
```

### **Si token invalide**
```bash
1. Se reconnecter pour nouveau token
2. Vérifier format "Bearer {token}"
3. Nettoyer cache/cookies navigateur
```

---

## 🎉 **PRÊT À UTILISER !**

**Tous les comptes sont configurés et fonctionnels :**

✅ **Admin** - Gestion complète de la plateforme
✅ **Owner** - Gestion des propriétés  
✅ **Client** - Navigation et réservations

**Utilisez ces identifiants pour tester toutes les fonctionnalités de l'API immobilière !** 🚀✨

---

*Les informations de connexion sont prêtes pour le développement et les tests.*
