#!/bin/bash

# 🚀 Script de déploiement ImmoPro237 sur Vercel

echo "🚀 Déploiement ImmoPro237 sur Vercel..."

# Vérification des prérequis
if ! command -v vercel &> /dev/null; then
    echo "❌ Vercel CLI n'est pas installé"
    echo "Installation: npm i -g vercel"
    exit 1
fi

if ! command -v git &> /dev/null; then
    echo "❌ Git n'est pas installé"
    exit 1
fi

# Build du frontend
echo "📦 Build du frontend..."
npm run build

if [ $? -ne 0 ]; then
    echo "❌ Erreur lors du build"
    exit 1
fi

# Vérification des variables d'environnement
echo "🔍 Vérification des variables d'environnement..."

required_vars=(
    "APP_KEY"
    "DB_HOST"
    "DB_DATABASE"
    "DB_USERNAME"
    "DB_PASSWORD"
    "REDIS_HOST"
    "REDIS_PASSWORD"
    "ANTHROPIC_API_KEY"
)

missing_vars=()
for var in "${required_vars[@]}"; do
    if [ -z "${!var}" ]; then
        missing_vars+=("$var")
    fi
done

if [ ${#missing_vars[@]} -ne 0 ]; then
    echo "❌ Variables d'environnement manquantes:"
    printf '  %s\n' "${missing_vars[@]}"
    echo ""
    echo "Configurez-les dans Vercel Dashboard → Settings → Environment Variables"
    exit 1
fi

# Git commit si nécessaire
if [ -n "$(git status --porcelain)" ]; then
    echo "📝 Commit des changements..."
    git add .
    git commit -m "Add Vercel deployment configuration"
    git push
fi

# Déploiement
echo "🚀 Déploiement sur Vercel..."
vercel --prod

if [ $? -eq 0 ]; then
    echo ""
    echo "🎉 Déploiement réussi !"
    echo ""
    echo "🌐 URL de production: https://immopro237.vercel.app"
    echo "📊 Analytics: https://vercel.com/dashboard"
    echo "📝 Logs: vercel logs"
    echo ""
    echo "✅ ImmoPro237 est maintenant en ligne !"
else
    echo "❌ Erreur lors du déploiement"
    exit 1
fi
