# Module 4 — Workflow Juridique & SLA

## Vue d'ensemble

Module complet de gestion du workflow de validation juridique.
Orchestration de la file d'attente, assignation intelligente, avis structuré,
surveillance SLA 24h avec alertes automatiques et métriques de performance.

---

## Fichiers générés

```
module4_legal/
├── database/migrations/
│   └── create_legal_workflow_tables.php    # legal_review_queue, legal_opinions,
│                                            # reviewer_performance_metrics,
│                                            # workflow_notifications
│
├── app/
│   ├── Models/
│   │   └── LegalReviewQueue.php            # + LegalOpinion, ReviewerPerformanceMetrics
│   │
│   └── Services/Legal/
│       ├── LegalWorkflowService.php        # Orchestration complète du workflow
│       └── NotificationService.php         # Toutes les notifications + stubs
│
├── app/Console/Commands/
│   └── MonitorLegalSla.php                 # Commande + Jobs + Events
│
├── app/Http/Controllers/Api/V1/
│   └── LegalWorkflowController.php         # 8 endpoints REST
│
├── routes/legal.php                        # Routes avec permissions par rôle
│
├── frontend/
│   └── app/dashboard/juridique/queue/
│       └── page.tsx                        # File d'attente + formulaire d'avis
│
└── tests/Feature/Legal/LegalWorkflowTest.php # 12 tests feature
```

---

## Endpoints API

| Méthode | URL                                          | Rôles         | Description                        |
|---------|----------------------------------------------|---------------|------------------------------------|
| POST    | /api/v1/properties/{id}/submit-review        | owner/agency  | Soumettre à la validation          |
| GET     | /api/v1/legal/queue                          | legal/admin   | File de validation + stats SLA     |
| POST    | /api/v1/legal/reviews/{id}/start             | legal/admin   | Démarrer la révision               |
| POST    | /api/v1/legal/reviews/{id}/opinion           | legal/admin   | Émettre l'avis juridique           |
| GET     | /api/v1/legal/reviews/{id}/opinion           | Tous*         | Lire l'avis (champs filtrés/rôle)  |
| POST    | /api/v1/legal/reviews/{id}/assign            | admin         | Assigner à un conseiller           |
| POST    | /api/v1/legal/reviews/{id}/reassign          | admin         | Réassigner                         |
| GET     | /api/v1/legal/reviewers/{id}/metrics         | admin         | Métriques de performance           |

---

## Système SLA

```
Soumission
    │
    ├─ T+0h  : Entrée en file, assignation automatique au conseiller le moins chargé
    ├─ T+20h : 🟡 Alerte → conseiller + admins (email + SMS)
    ├─ T+24h : 🔴 SLA dépassé → escalade admin + réassignation automatique
    └─ T+??  : Avis rendu → complétion + métriques
```

**Scheduler** (toutes les 30 min) :
```bash
# routes/console.php
Schedule::command('legal:monitor-sla')->everyThirtyMinutes()->withoutOverlapping();
```

---

## Avis juridique structuré

```json
{
  "verdict": "approved | rejected | revision_required",
  "summary": "Résumé de l'analyse (min. 50 chars)",
  "document_reviews": [
    { "doc_type": "titre_foncier", "status": "ok|issue|missing", "comment": "..." }
  ],
  "legal_risks": ["Risque 1", "Risque 2"],
  "required_corrections": [
    { "description": "Fournir CNI valide", "priority": "high|medium|low" }
  ],
  "public_comment": "Visible par le propriétaire",
  "private_notes": "Notes internes uniquement",
  "confidence_score": 95
}
```

**Règles métier** :
- `revision_required` → `required_corrections` obligatoire
- `rejected` → `public_comment` obligatoire
- `summary` minimum 50 caractères dans tous les cas
- Seul le conseiller assigné peut émettre l'avis (ou un admin)

---

## Notifications automatiques

| Événement              | Destinataire       | Canaux               |
|------------------------|--------------------|----------------------|
| Soumission confirmée   | Propriétaire       | Email + in-app       |
| Dossier assigné        | Conseiller         | Email + in-app       |
| Alerte SLA (20h)       | Conseiller + Admin | Email + SMS + in-app |
| SLA dépassé            | Admins             | Email + SMS + in-app |
| Bien approuvé          | Propriétaire       | Email + in-app       |
| Corrections requises   | Propriétaire       | Email + SMS + in-app |
| Rejeté                 | Propriétaire       | Email + SMS + in-app |

---

## Métriques de performance

Par conseiller, par mois :
- Nombre total de révisions
- Répartition approuvé / rejeté / révision
- Taux de conformité SLA (%)
- Durée moyenne de révision (heures)
- Nombre de SLA dépassés

---

## Tests

```bash
php artisan test --filter=LegalWorkflowTest
```

12 tests couvrant :
- Soumission avec vérification du score de conformité
- Refus si score insuffisant (< 60%)
- Incrémentation du tour de révision (re-soumission)
- Assignation valide et invalide
- Émission d'un avis approbatif (→ publication automatique)
- Corrections requises avec liste
- Rejet de l'avis sans corrections
- Vérification du conseiller assigné
- Détection et traitement des SLA dépassés
- Alertes SLA à 20h
- Accès à la file d'attente (admin)

---

## Module suivant : Réservations & Visites (Module 5)

Confirmez pour démarrer la génération du **Module 5 — Réservations & Visites**
(réservation 72h avec timer, blocage bien, annulation automatique,
planification de visites, synchronisation Google Calendar, gestion des conflits).
