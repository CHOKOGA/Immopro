# Module 8 — Intelligence Artificielle (Phase 2)

## Vue d'ensemble

Module IA intégrant l'API Claude (Anthropic) comme cerveau central pour trois
fonctionnalités : estimation de prix marché, recommandations personnalisées
et détection d'anomalies + analyse documentaire par vision.

Architecture **non-bloquante** : chaque service a un fallback automatique
si l'API Claude est indisponible (fallback statistique, recommandations populaires, analyse différée).

---

## Fichiers générés

```
module8_ai/
├── database/migrations/
│   └── create_ai_tables.php           # ai_price_estimates, ai_recommendations,
│                                        # ai_anomalies, ai_document_analyses
│
├── app/
│   ├── Models/
│   │   └── AiModels.php               # AiPriceEstimate, AiRecommendation,
│   │                                     AiAnomaly, AiDocumentAnalysis
│   │
│   └── Services/Ai/
│       ├── PricingAiService.php       # Estimation prix (Claude + fallback statistique)
│       ├── RecommendationAiService.php# Recommandations personnalisées (profil + Claude)
│       ├── AnomalyDetectionService.php# Anomalies prix/comportement/doublons
│       └── DocumentAnalysisAiService.php # Vision PDF/image avec Claude
│
├── app/Http/Controllers/Api/V1/
│   └── AiController.php              # 7 endpoints REST
│
├── routes/ai.php                     # Routes avec throttle par endpoint
│
├── frontend/components/
│   └── AiComponents.tsx              # PriceEstimateWidget + RecommendationCarousel
│
└── tests/Feature/Ai/
    └── AiModuleTest.php              # 12 tests (Claude API mockée)
```

---

## Les 3 moteurs IA

### 1. Estimation de prix (`PricingAiService`)

**Fonctionnement :**
1. Collecte les biens comparables (même ville, catégorie, ±40% surface)
2. Récupère les transactions réelles des 6 derniers mois
3. Construit un prompt structuré avec toutes les données de marché
4. Claude analyse et retourne une fourchette avec niveau de confiance
5. Fallback statistique (prix/m² moyen) si Claude indisponible

**Cache :** 30 jours par bien — une seule estimation facturable par mois

### 2. Recommandations (`RecommendationAiService`)

**Fonctionnement :**
1. Construit le profil utilisateur (vues, favoris, réservations, budget implicite)
2. Filtre les candidats (non vus, dans le budget, zone préférée)
3. Claude score et explique chaque recommandation
4. Fallback : biens populaires pour les nouveaux utilisateurs

**Cache :** 7 jours, invalidation si nouvelles vues
**Tracking :** clics et conversions en réservation pour amélioration continue

### 3. Détection d'anomalies (`AnomalyDetectionService`)

**Types détectés :**
- `price_manipulation` : prix > 50% d'écart du marché
- `data_inconsistency` : surface/chambres incohérentes
- `duplicate_listing` : annonces similaires du même propriétaire
- `suspicious_activity` : comportements anormaux (réservations multiples, nouveau compte hyperactif)

**Flux :** Signaux calculés localement → appel Claude uniquement si risk_indicators > 0 (économie de tokens)

### 4. Analyse documentaire (`DocumentAnalysisAiService`)

**Utilise Claude Vision** pour analyser PDFs et images :
- Vérification d'authenticité apparente (score 0-100)
- Extraction des données clés (numéros, dates, parties, surface)
- Détection de signaux d'alerte (corrections, incohérences de police)
- Comparaison avec le type de document déclaré

---

## Endpoints API

| Méthode | URL                                              | Rôles        | Throttle    |
|---------|--------------------------------------------------|--------------|-------------|
| POST    | /api/v1/properties/{id}/ai/price-estimate        | owner/admin  | 5/h         |
| GET     | /api/v1/me/recommendations                       | Tous         | 10/h        |
| POST    | /api/v1/recommendations/{id}/click               | Tous         | —           |
| POST    | /api/v1/documents/{id}/ai/analyze                | legal/admin  | 20/h        |
| GET     | /api/v1/admin/ai/anomalies                       | admin        | —           |
| POST    | /api/v1/admin/ai/anomalies/{id}/resolve          | admin        | —           |
| POST    | /api/v1/properties/{id}/ai/detect-anomalies      | admin        | 10/h        |

---

## Configuration

```env
# Anthropic API
ANTHROPIC_API_KEY=sk-ant-...

# Optionnel : contrôle des coûts
AI_PRICING_CACHE_DAYS=30
AI_RECOMMENDATION_TTL_HOURS=6
AI_MAX_TOKENS_PRICING=2000
AI_MAX_TOKENS_RECOS=1500
```

---

## Garanties de robustesse

| Scénario                   | Comportement                                          |
|----------------------------|-------------------------------------------------------|
| API Claude indisponible    | Fallback statistique (prix) / populaires (recos)      |
| Réponse JSON malformée     | Log + fallback automatique                            |
| Timeout (> 30s)            | Exception catchée, fallback déclenché                 |
| Pas assez de comparables   | Confidence score bas + mention explicite              |
| Document trop volumineux   | Analyse textuelle uniquement (sans vision)            |

---

## Tests

```bash
php artisan test --filter=AiModuleTest
```

12 tests avec **Claude API mockée** via `Http::fake()` :
- Estimation prix, mise en cache 30j, fallback API
- Recommandations utilisateur actif / nouveau
- Tracking des clics
- Analyse documentaire avec extraction + alertes
- Restrictions d'accès (acheteur → 403)
- Détection anomalie de prix
- Liste et filtrage des anomalies
- Résolution d'anomalie par admin

---

## Dépendances

Aucune dépendance externe supplémentaire — utilise `Illuminate\Support\Facades\Http`
(déjà inclus dans Laravel) pour les appels à l'API Anthropic.

---

## Récapitulatif complet

| Module | Statut | Fichiers |
|--------|--------|---------|
| 1. Auth & Sécurité         | ✅ | 16 |
| 2. Gestion des biens       | ✅ | 13 |
| 3. Documents & Conformité  | ✅ | 11 |
| 4. Workflow juridique      | ✅ | 15 |
| 5. Réservations & Visites  | ✅ | 12 |
| 6. Paiements Fintech       | ✅ | 10 |
| 7. Dashboards & Analytics  | ✅ | 14 |
| 8. Intelligence Artificielle| ✅ | 10 |

## Modules restants

- **Module 9** : UX & Accessibilité (PWA, WCAG 2.1, i18n FR/EN, mode sombre)
- **Module 10** : Monétisation SaaS (plans propriétaire, boost visibilité, marketplace)
