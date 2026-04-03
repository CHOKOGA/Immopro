#!/bin/bash

# ImmoPro237 AI Access Script
# Ce script permet aux IA d'accéder facilement au système

echo "🤖 ImmoPro237 - AI Access System"
echo "=================================="
echo ""

# Vérifier si le serveur est en marche
if curl -s http://localhost:8000 > /dev/null; then
    echo "✅ Serveur Laravel en ligne"
else
    echo "❌ Serveur Laravel hors ligne. Démarrage en cours..."
    cd /home/pascal/ImobilierProjet237
    php artisan serve --host=127.0.0.1 --port=8000 &
    sleep 3
    echo "✅ Serveur démarré"
fi

echo ""
echo "🔗 Points d'accès pour IA :"
echo "=========================="
echo ""

# Afficher les informations d'accès
echo "📡 API Endpoints (sans authentification) :"
curl -s http://localhost:8000/ai-direct/system-info | python3 -m json.tool | grep -A 20 "project\|access"
echo ""

echo "🚀 Accès Admin complet :"
echo "URL: http://localhost:8000/admin/login"
echo "Email: admin@immopro237.com"
echo "Password: admin123"
echo ""

echo "📚 Documentation complète :"
echo "Fichier: /home/pascal/ImobilierProjet237/AI_ACCESS_DOCUMENTATION.md"
echo ""

echo "🔍 Autres endpoints IA :"
echo "- Structure: http://localhost:8000/ai-direct/structure"
echo "- Routes: http://localhost:8000/ai-direct/routes"
echo "- Database: http://localhost:8000/ai-direct/database"
echo "- Components: http://localhost:8000/ai-direct/components"
echo "- Status: http://localhost:8000/ai-direct/status"
echo "- Quick Access: http://localhost:8000/ai-direct/quick-access"
echo ""

echo "🛠 Commandes de développement :"
echo "Build: npm run build"
echo "Serve: php artisan serve"
echo "Migrate: php artisan migrate"
echo "Test: npm run test"
echo ""

echo "📁 Emplacement du projet :"
echo "/home/pascal/ImobilierProjet237"
echo ""

echo "🎯 Recommandations pour l'IA :"
echo "1. Utiliser l'accès admin pour une vue complète"
echo "2. Explorer la documentation pour comprendre l'architecture"
echo "3. Utiliser les endpoints API pour l'analyse de données"
echo "4. Consulter les composants React pour l'interface"
echo "5. Vérifier la base de données SQLite pour les données"
echo ""

echo "✨ Accès IA configuré avec succès !"
echo "================================="
