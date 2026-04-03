# 🚀 Instructions Déploiement Vercel - Manuel

## ÉTAPE 1 : Préparer GitHub

```bash
# Créer le repository sur GitHub
# Nom : immopro237

# Connecter et pousser
git remote add origin https://github.com/VOTRE_USERNAME/immopro237.git
git push -u origin main
```

## ÉTAPE 2 : Déployer sur Vercel

### Via Interface Web (Recommandé)

1. **Aller sur [vercel.com](https://vercel.com)**
2. **Se connecter avec GitHub**
3. **Click "New Project"**
4. **Sélectionner "immopro237"**
5. **Vercel détecte automatiquement** la configuration
6. **Click "Deploy"**

### Configuration automatique Vercel :
- ✅ **Framework** : Laravel (détecté)
- ✅ **Build Command** : `npm run build`
- ✅ **Output Directory** : `public`
- ✅ **Install Command** : `npm install`

## ÉTAPE 3 : Variables d'environnement

Dans Vercel Dashboard → Settings → Environment Variables :

```bash
# Laravel Core
APP_KEY=base64:VOTRE_CLE_LARAVEL
APP_URL=https://immopro237.vercel.app
APP_ENV=production
APP_DEBUG=false

# Base de données (PlanetScale)
DB_HOST=aws.connect.psdb.cloud
DB_DATABASE=immopro237
DB_USERNAME=VOTRE_USER
DB_PASSWORD=VOTRE_PASSWORD

# Redis (Upstash)
REDIS_HOST=VOTRE_REDIS_HOST.upstash.io
REDIS_PASSWORD=VOTRE_REDIS_PASSWORD

# Claude API
ANTHROPIC_API_KEY=VOTRE_CLE_ANTHROPIC

# AWS S3
AWS_ACCESS_KEY_ID=VOTRE_ACCESS_KEY
AWS_SECRET_ACCESS_KEY=VOTRE_SECRET_KEY
AWS_BUCKET=immopro237-documents
```

## ÉTAPE 4 : Déploiement automatique

Après la configuration :
- ✅ **Chaque push** = déploiement automatique
- ✅ **Preview URLs** pour chaque PR
- ✅ **Analytics** et monitoring inclus

## 🌐 URLs Finales

- **Production** : `https://immopro237.vercel.app`
- **API** : `https://immopro237.vercel.app/api`
- **Admin** : `https://immopro237.vercel.app/admin`

## 🎯 Test après déploiement

1. **Visiter** : `https://immopro237.vercel.app`
2. **Login admin** : admin@immopro237.com / admin123
3. **Tester widget IA** : Bouton bleu en bas à droite
4. **Créer une propriété** : Formulaire multi-étapes

---

## 🚨 Si problèmes

1. **Build failed** : Vérifier les variables d'environnement
2. **Database error** : Vérifier credentials PlanetScale
3. **API 500** : Vérifier routes et middleware

**Support** : Voir `DEPLOYMENT_VERCEL.md` pour le dépannage détaillé.
