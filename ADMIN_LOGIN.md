# 🔐 **CONNEXION ADMINISTRATEUR - GUIDE COMPLET**

## ✅ **COMPTE ADMIN CRÉÉ AVEC SUCCÈS**

### **👤 Identifiants Administrateur**
```bash
📧 Email: admin@example.com
🔑 Password: admin123
👤 Role: admin
🏆 Subscription: enterprise
✅ Status: verified & active
```

### **🎯 Token d'Authentification**
```json
{
  "success": true,
  "message": "Login successful",
  "data": {
    "user": {
      "id": "019d052a-75aa-7386-b261-297813edd9c0",
      "first_name": "Admin",
      "last_name": "System",
      "email": "admin@example.com",
      "role": "admin",
      "full_name": "Admin System",
      "initials": "AS",
      "is_premium": true,
      "can_create_properties": true,
      "subscription_status": "enterprise"
    },
    "token": "2|0tHmwYPdY15VYzulSsrVQxAr2czf5sYyB8RmR1MJbf415b33"
  }
}
```

---

## 🚀 **MÉTHODES DE CONNEXION**

### **1. Via cURL (API)**
```bash
curl -s -X POST http://localhost:8000/api/v1/auth/login \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{
    "email": "admin@example.com",
    "password": "admin123"
  }'
```

### **2. Via Postman/Insomnia**
- **URL**: `POST http://localhost:8000/api/v1/auth/login`
- **Headers**: `Content-Type: application/json`, `Accept: application/json`
- **Body**:
```json
{
  "email": "admin@example.com",
  "password": "admin123"
}
```

### **3. Via Frontend (React/Vue)**
```javascript
const loginAdmin = async () => {
  const response = await fetch('http://localhost:8000/api/v1/auth/login', {
    method: 'POST',
    headers: {
      'Content-Type': 'application/json',
      'Accept': 'application/json'
    },
    body: JSON.stringify({
      email: 'admin@example.com',
      password: 'admin123'
    })
  });
  
  const data = await response.json();
  const token = data.data.token;
  
  // Stocker le token pour les futures requêtes
  localStorage.setItem('admin_token', token);
};
```

---

## 🔑 **UTILISATION DU TOKEN ADMIN**

### **Pour les Requêtes API Protégées**
```bash
curl -s -X GET http://localhost:8000/api/v1/properties \
  -H "Accept: application/json" \
  -H "Authorization: Bearer 2|0tHmwYPdY15VYzulSsrVQxAr2czf5sYyB8RmR1MJbf415b33"
```

### **En-tête d'Authentification**
```
Authorization: Bearer 2|0tHmwYPdY15VYzulSsrVQxAr2czf5sYyB8RmR1MJbf415b33
```

---

## 🎯 **PRIVILÈGES ADMINISTRATEUR**

### **✅ Droits Accordés**
```bash
👑 Gestion complète des utilisateurs
🏠 Contrôle total des propriétés
💹 Accès aux statistiques et analytics
📋 Validation des documents légaux
⚙️ Configuration système
🔧 Modération du contenu
📊 Rapports et exports
```

### **🔐 Routes Admin Disponibles**
```bash
✅ GET /api/v1/admin/users - Liste utilisateurs
✅ POST /api/v1/admin/users - Créer utilisateur
✅ PUT /api/v1/admin/users/{id} - Modifier utilisateur
✅ DELETE /api/v1/admin/users/{id} - Supprimer utilisateur
✅ GET /api/v1/admin/properties - Toutes propriétés
✅ GET /api/v1/admin/stats - Statistiques globales
✅ GET /api/v1/admin/settings - Configuration système
```

---

## 🛡️ **SÉCURITÉ ADMIN**

### **🔑 Caractéristiques du Compte**
```bash
✅ KYC Status: verified
✅ Role: admin (accès complet)
✅ Subscription: enterprise (illimité)
✅ Two-factor: désactivé (peut être activé)
✅ Failed attempts: 0
✅ Account locked: non
```

### **🔒 Meilleures Pratiques**
```bash
🔄 Changer régulièrement le mot de passe
🔐 Activer l'authentification 2FA
📱 Surveiller les connexions (IP, date)
🚫 Ne jamais partager le token
⏰ Token expire selon configuration Sanctum
```

---

## 🚨 **DÉPANNAGE**

### **Si la connexion échoue**
```bash
1. Vérifier l'email: admin@example.com
2. Vérifier le password: admin123
3. S'assurer que le serveur Laravel tourne
4. Vérifier les headers: Content-Type & Accept
5. Consulter les logs Laravel si nécessaire
```

### **Si le token est invalide**
```bash
1. Se reconnecter pour obtenir un nouveau token
2. Vérifier le format: "Bearer {token}"
3. S'assurer que le token n'a pas expiré
4. Nettoyer le cache/cookies du navigateur
```

---

## 📊 **STATUT ACTUEL**

### **Utilisateurs Système**
```bash
👤 Admin System (admin@example.com)
   - Token: 2|0tHmwYPdY15VYzulSsrVQxAr2czf5sYyB8RmR1MJbf415b33
   - Role: admin
   - Subscription: enterprise

👤 Test Owner (owner@example.com)
   - Token: 1|BgALDh8gvdaIJAXKnYPF48eVdwAaEPwQDVYUvIO3047f2f2a
   - Role: owner
   - Subscription: free

👤 Sophie Bernard (sophie.bernard@example.com)
   - Token: 3|q93VNKmhBEuNerKPfWPbfTytHZClC2WQJwdFKTgVf47ef85d
   - Role: client
   - Subscription: free
```

---

## 🎉 **PRÊT POUR L'ADMINISTRATION !**

**Le compte administrateur est maintenant créé et fonctionnel :**

✅ **Connexion réussie** - Token valide obtenu
✅ **Droits complets** - Accès admin total
✅ **Sécurisé** - KYC vérifié et actif
✅ **API ready** - Peut utiliser toutes les routes protégées

**Utilisez le token `2|0tHmwYPdY15VYzulSsrVQxAr2czf5sYyB8RmR1MJbf415b33` pour accéder aux fonctionnalités administratives !** 🚀✨

---

*Le compte admin est prêt pour gérer la plateforme immobilière en toute sécurité.*
