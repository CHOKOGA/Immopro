# 🚀 Déploiement ImmoPro237 sur Vercel

## 📋 Prérequis

1. **Compte Vercel** : [vercel.com](https://vercel.com)
2. **GitHub/GitLab** : Repository avec le code
3. **Base de données** : MySQL externe (PlanetScale, Supabase, etc.)
4. **Redis** : Pour le cache (Upstash Redis)

## ⚙️ Configuration

### 1. Variables d'environnement Vercel

Dans le dashboard Vercel → Settings → Environment Variables :

```bash
# Laravel
APP_KEY=base64:votre_cle_app_laravel
DB_HOST=votre_host_mysql
DB_DATABASE=immopro237
DB_USERNAME=votre_user_mysql
DB_PASSWORD=votre_password_mysql

# Redis (Upstash)
REDIS_HOST=votre_host_redis
REDIS_PASSWORD=votre_password_redis

# Email
MAIL_HOST=smtp.gmail.com
MAIL_USERNAME=votre_email@gmail.com
MAIL_PASSWORD=votre_app_password

# AWS S3
AWS_ACCESS_KEY_ID=votre_access_key
AWS_SECRET_ACCESS_KEY=votre_secret_key
AWS_BUCKET=immopro237-documents

# Claude API
ANTHROPIC_API_KEY=votre_cle_anthropic
```

### 2. Base de données

**Recommandé : PlanetScale**
```sql
-- Créer la base de données
CREATE DATABASE immopro237;

-- Importer la structure
-- Utiliser le fichier database/immopro237_structure.sql
```

### 3. Redis Cache

**Recommandé : Upstash Redis**
- Créer un compte sur [Upstash](https://upstash.com)
- Créer une base Redis
- Copier l'URL et le mot de passe

## 🚀 Déploiement

### Méthode 1 : GitHub Integration

1. **Push sur GitHub**
```bash
git add .
git commit -m "Add Vercel deployment configuration"
git push origin main
```

2. **Importer sur Vercel**
- Aller sur [vercel.com](https://vercel.com)
- Click "Import Project"
- Connecter GitHub
- Sélectionner le repository `immopro237`
- Vercel détectera automatiquement la configuration

3. **Configurer les variables**
- Ajouter toutes les variables d'environnement
- Click "Deploy"

### Méthode 2 : Vercel CLI

1. **Installer Vercel CLI**
```bash
npm i -g vercel
```

2. **Déployer**
```bash
vercel --prod
```

## 🔧 Configuration Spécifique

### Base de données MySQL

**PlanetScale Configuration :**
```bash
# .env.local pour le développement
DB_HOST=aws.connect.psdb.cloud
DB_DATABASE=immopro237
DB_USERNAME=votre_user
DB_PASSWORD=votre_password
SSL_MODE=REQUIRE
```

### Redis Cache

**Upstash Configuration :**
```bash
REDIS_HOST=your-redis-url.upstash.io
REDIS_PASSWORD=your-redis-password
REDIS_PORT=6379
```

### Stockage S3

**AWS Configuration :**
```bash
AWS_ACCESS_KEY_ID=AKIA...
AWS_SECRET_ACCESS_KEY=secret...
AWS_DEFAULT_REGION=us-east-1
AWS_BUCKET=immopro237-documents
```

## 📝 Fichiers de Configuration

- `vercel.json` : Configuration Vercel
- `api/index.php` : Point d'entrée API
- `app/Http/Middleware/TrustProxies.php` : Support HTTPS

## 🧪 Tests

### 1. Test local
```bash
npm run build
npm run dev
```

### 2. Test Vercel Preview
Chaque push sur GitHub crée un preview automatiquement.

## 🌐 URL de Production

Une fois déployé :
- **Frontend** : `https://immopro237.vercel.app`
- **API** : `https://immopro237.vercel.app/api`
- **Admin** : `https://immopro237.vercel.app/admin`

## 🔄 Déploiement Continu

Chaque push sur `main` :
1. Build automatique
2. Déploiement sur production
3. Tests automatiques
4. Mise à jour du DNS

## 📊 Monitoring

- **Vercel Analytics** : Performance et trafic
- **Vercel Logs** : Logs en temps réel
- **PlanetScale** : Monitoring base de données
- **Upstash** : Monitoring Redis

## 🚨 Dépannage

### Erreurs communes

1. **APP_KEY missing**
```bash
php artisan key:generate --show
# Copier la clé dans Vercel env
```

2. **Database connection failed**
- Vérifier les credentials
- Vérifier SSL/TLS
- Tester avec PlanetScale CLI

3. **Redis connection failed**
- Vérifier URL Upstash
- Vérifier le mot de passe

### Logs

```bash
# Voir les logs Vercel
vercel logs

# Logs en temps réel
vercel logs --follow
```

## 🎉 Succès !

Une fois déployé, ImmoPro237 sera accessible :
- 🌐 **URL** : `https://immopro237.vercel.app`
- 📱 **Responsive** : Mobile & Desktop
- ⚡ **Performance** : CDN Vercel global
- 🔒 **HTTPS** : Certificat SSL automatique
- 📊 **Analytics** : Monitoring intégré

## 🆘 Support

- **Vercel Docs** : [vercel.com/docs](https://vercel.com/docs)
- **PlanetScale** : [planetscale.com/docs](https://planetscale.com/docs)
- **Upstash** : [upstash.com/docs](https://upstash.com/docs)
