'use client';

/**
 * Dashboard de la file de validation juridique.
 * Vue d'ensemble pour les conseillers et admins :
 * stats SLA, liste des dossiers triés par urgence, filtres.
 */

import { useState } from 'react';
import { useQuery, useMutation, useQueryClient } from '@tanstack/react-query';
import { legalApi } from '@/lib/api/legal';
import { useAuthStore } from '@/stores/authStore';
import { Clock, AlertTriangle, CheckCircle, XCircle, User, ArrowRight, RefreshCw } from 'lucide-react';

interface ReviewItem {
  id: string;
  status: string;
  sla_deadline: string;
  sla_breached: boolean;
  sla_color: 'green' | 'amber' | 'red';
  remaining_minutes: number;
  sla_progress: number;
  review_round: number;
  property: { id: string; title: string; city: string; listing_type: string; status: string };
  assigned_reviewer?: { id: string; first_name: string; last_name: string };
  opinion?: { verdict: string; issued_at: string };
}

interface QueueStats {
  total_queued: number;
  total_in_review: number;
  total_urgent: number;
  total_breached: number;
  avg_review_hours: number;
}

export default function LegalQueuePage() {
  const { hasRole } = useAuthStore();
  const isAdmin = hasRole('admin');
  const queryClient = useQueryClient();
  const [statusFilter, setStatusFilter] = useState('');

  const { data, isLoading, refetch } = useQuery({
    queryKey: ['legal-queue', statusFilter],
    queryFn: () => legalApi.getQueue({ status: statusFilter || undefined }),
    select: (res) => res.data.data,
    refetchInterval: 60_000, // Rafraîchissement auto toutes les minutes
  });

  const reviews: ReviewItem[] = data?.reviews?.data ?? [];
  const stats: QueueStats    = data?.stats ?? {};

  if (isLoading) {
    return <div className="space-y-3">{[1,2,3].map(i => <div key={i} className="h-20 animate-pulse bg-gray-100 dark:bg-gray-800 rounded-xl"/>)}</div>;
  }

  return (
    <div className="space-y-6">

      {/* ── En-tête avec stats ── */}
      <div className="flex items-center justify-between">
        <h1 className="text-xl font-bold text-gray-900 dark:text-white">File de validation</h1>
        <button onClick={() => refetch()} className="flex items-center gap-1.5 text-sm text-gray-500 hover:text-gray-700 dark:hover:text-gray-300">
          <RefreshCw size={14} /> Actualiser
        </button>
      </div>

      {/* Stats SLA */}
      <div className="grid grid-cols-2 md:grid-cols-5 gap-3">
        <StatCard label="En attente"   value={stats.total_queued}    color="gray"  />
        <StatCard label="En révision"  value={stats.total_in_review} color="purple"/>
        <StatCard label="Urgents (< 4h)" value={stats.total_urgent}  color="amber" />
        <StatCard label="SLA dépassé"  value={stats.total_breached}  color="red"   />
        <StatCard label="Durée moy." value={`${stats.avg_review_hours}h`} color="teal"/>
      </div>

      {/* Filtres */}
      <div className="flex gap-2 flex-wrap">
        {[
          { value: '',          label: 'Tous' },
          { value: 'queued',    label: 'En attente' },
          { value: 'assigned',  label: 'Assignés' },
          { value: 'in_review', label: 'En révision' },
          { value: 'completed', label: 'Terminés' },
        ].map((f) => (
          <button key={f.value} onClick={() => setStatusFilter(f.value)}
            className={`px-3 py-1.5 text-xs rounded-full border transition-colors ${
              statusFilter === f.value
                ? 'bg-green-600 text-white border-green-600'
                : 'bg-white dark:bg-gray-800 text-gray-600 dark:text-gray-300 border-gray-200 dark:border-gray-700'
            }`}>
            {f.label}
          </button>
        ))}
      </div>

      {/* Liste des dossiers */}
      <div className="space-y-3">
        {reviews.length === 0 && (
          <div className="text-center py-12 text-gray-500 dark:text-gray-400">
            <CheckCircle size={40} className="mx-auto mb-3 opacity-30" />
            <p>Aucun dossier dans la file.</p>
          </div>
        )}

        {reviews.map((review) => (
          <ReviewCard key={review.id} review={review} isAdmin={isAdmin} onRefresh={() => queryClient.invalidateQueries({ queryKey: ['legal-queue'] })} />
        ))}
      </div>
    </div>
  );
}

// ── Carte d'un dossier ────────────────────────────────────────────────────────
function ReviewCard({ review, isAdmin, onRefresh }: { review: ReviewItem; isAdmin: boolean; onRefresh: () => void }) {
  const startMutation = useMutation({
    mutationFn: () => legalApi.startReview(review.id),
    onSuccess: onRefresh,
  });

  const slaColors = {
    green: { bar: 'bg-green-500', text: 'text-green-600', bg: 'bg-green-50 dark:bg-green-900/20' },
    amber: { bar: 'bg-amber-500', text: 'text-amber-600', bg: 'bg-amber-50 dark:bg-amber-900/20' },
    red:   { bar: 'bg-red-500',   text: 'text-red-600',   bg: 'bg-red-50 dark:bg-red-900/20'     },
  };
  const sla = slaColors[review.sla_color];

  const remainingText = review.sla_breached
    ? 'SLA dépassé'
    : `${Math.floor(review.remaining_minutes / 60)}h ${review.remaining_minutes % 60}min restants`;

  return (
    <div className={`bg-white dark:bg-gray-800 rounded-xl border ${review.sla_breached ? 'border-red-300 dark:border-red-800' : 'border-gray-200 dark:border-gray-700'} p-4`}>
      <div className="flex items-start gap-4">

        {/* Info propriété */}
        <div className="flex-1 min-w-0">
          <div className="flex items-center gap-2 mb-1">
            <span className={`text-xs px-2 py-0.5 rounded-full font-medium ${
              review.review_round > 1 ? 'bg-orange-100 text-orange-700 dark:bg-orange-900/30 dark:text-orange-400' : 'bg-green-100 text-green-700 dark:bg-green-900/30 dark:text-green-400'
            }`}>
              {review.review_round > 1 ? `Tour ${review.review_round}` : 'Nouveau'}
            </span>
            <StatusPill status={review.status} />
          </div>

          <p className="text-sm font-semibold text-gray-900 dark:text-white truncate">
            {review.property.title}
          </p>
          <p className="text-xs text-gray-500">{review.property.city} · {review.property.listing_type === 'sale' ? 'Vente' : 'Location'}</p>

          {/* Barre SLA */}
          <div className="mt-2">
            <div className="flex justify-between items-center mb-1">
              <span className={`text-xs font-medium ${sla.text}`}>
                {review.sla_breached ? <span className="flex items-center gap-1"><AlertTriangle size={12}/> {remainingText}</span> : remainingText}
              </span>
              <span className="text-xs text-gray-400">{review.sla_progress}%</span>
            </div>
            <div className="h-1.5 bg-gray-100 dark:bg-gray-700 rounded-full overflow-hidden">
              <div className={`h-full rounded-full transition-all ${sla.bar}`} style={{ width: `${review.sla_progress}%` }}/>
            </div>
          </div>
        </div>

        {/* Assignation et actions */}
        <div className="flex flex-col items-end gap-2">
          {review.assigned_reviewer ? (
            <span className="flex items-center gap-1 text-xs text-gray-500">
              <User size={12} />
              {review.assigned_reviewer.first_name} {review.assigned_reviewer.last_name}
            </span>
          ) : (
            <span className="text-xs text-amber-600 font-medium">Non assigné</span>
          )}

          {review.status === 'assigned' && (
            <button onClick={() => startMutation.mutate()} disabled={startMutation.isPending}
              className="flex items-center gap-1.5 px-3 py-1.5 text-xs rounded-lg bg-purple-600 text-white hover:bg-purple-700 disabled:opacity-50 transition-colors">
              Démarrer
            </button>
          )}

          {review.status === 'in_review' && (
            <a href={`/dashboard/juridique/revision/${review.property.id}`}
              className="flex items-center gap-1.5 px-3 py-1.5 text-xs rounded-lg bg-green-600 text-white hover:bg-green-700 transition-colors">
              Rédiger avis <ArrowRight size={12}/>
            </a>
          )}

          {review.opinion && (
            <VerdictBadge verdict={review.opinion.verdict} />
          )}
        </div>
      </div>
    </div>
  );
}

// ── Composant : formulaire d'avis juridique structuré ────────────────────────
export function OpinionForm({ reviewId, propertyId, onSuccess }: {
  reviewId: string;
  propertyId: string;
  onSuccess: () => void;
}) {
  const queryClient = useQueryClient();
  const [verdict, setVerdict]       = useState<'approved' | 'rejected' | 'revision_required' | ''>('');
  const [summary, setSummary]       = useState('');
  const [publicComment, setPublic]  = useState('');
  const [privateNotes, setPrivate]  = useState('');
  const [confidence, setConfidence] = useState(80);
  const [corrections, setCorrections] = useState<Array<{ description: string; priority: string }>>([]);
  const [errors, setErrors] = useState<Record<string, string>>({});

  const submitMutation = useMutation({
    mutationFn: (data: any) => legalApi.issueOpinion(reviewId, data),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ['legal-queue'] });
      onSuccess();
    },
    onError: (err: any) => setErrors(err.response?.data?.errors ?? {}),
  });

  const handleSubmit = (e: React.FormEvent) => {
    e.preventDefault();
    setErrors({});
    submitMutation.mutate({
      verdict,
      summary,
      public_comment: publicComment,
      private_notes: privateNotes,
      confidence_score: confidence,
      required_corrections: verdict === 'revision_required' ? corrections : undefined,
    });
  };

  const addCorrection = () => setCorrections((c) => [...c, { description: '', priority: 'high' }]);
  const updateCorrection = (i: number, field: string, value: string) =>
    setCorrections((c) => c.map((item, idx) => idx === i ? { ...item, [field]: value } : item));
  const removeCorrection = (i: number) => setCorrections((c) => c.filter((_, idx) => idx !== i));

  return (
    <form onSubmit={handleSubmit} className="space-y-5">
      <h2 className="text-lg font-semibold text-gray-900 dark:text-white">Émettre un avis juridique</h2>

      {/* Verdict */}
      <div>
        <p className="text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Verdict *</p>
        <div className="grid grid-cols-3 gap-3">
          {[
            { value: 'approved',          label: '✅ Approuvé',        cls: 'border-green-400 bg-green-50 dark:bg-green-900/20 text-green-800 dark:text-green-300' },
            { value: 'revision_required', label: '⚠️ Correction req.',  cls: 'border-amber-400 bg-amber-50 dark:bg-amber-900/20 text-amber-800 dark:text-amber-300' },
            { value: 'rejected',          label: '❌ Rejeté',           cls: 'border-red-400 bg-red-50 dark:bg-red-900/20 text-red-800 dark:text-red-300' },
          ].map((v) => (
            <button key={v.value} type="button" onClick={() => setVerdict(v.value as any)}
              className={`py-3 px-2 rounded-xl border-2 text-sm font-medium transition-all ${
                verdict === v.value ? v.cls : 'border-gray-200 dark:border-gray-700 text-gray-500 hover:border-gray-300'
              }`}>
              {v.label}
            </button>
          ))}
        </div>
        {errors.verdict && <p className="text-xs text-red-600 mt-1">{errors.verdict}</p>}
      </div>

      {/* Résumé */}
      <div>
        <label className="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Résumé de l'analyse * (min. 50 caractères)</label>
        <textarea value={summary} onChange={(e) => setSummary(e.target.value)} rows={4}
          className="w-full px-4 py-3 rounded-lg border border-gray-300 dark:border-gray-600 text-sm dark:bg-gray-700 dark:text-white focus:outline-none focus:ring-2 focus:ring-green-500"
          placeholder="Résumé de l'analyse juridique du dossier..."/>
        {errors.summary && <p className="text-xs text-red-600 mt-1">{errors.summary}</p>}
      </div>

      {/* Corrections (si révision requise) */}
      {verdict === 'revision_required' && (
        <div>
          <div className="flex items-center justify-between mb-2">
            <p className="text-sm font-medium text-gray-700 dark:text-gray-300">Corrections requises *</p>
            <button type="button" onClick={addCorrection} className="text-xs text-green-600 hover:underline">+ Ajouter</button>
          </div>
          <div className="space-y-2">
            {corrections.map((c, i) => (
              <div key={i} className="flex gap-2">
                <input value={c.description} onChange={(e) => updateCorrection(i, 'description', e.target.value)}
                  placeholder="Description de la correction requise..."
                  className="flex-1 px-3 py-2 rounded-lg border border-gray-300 dark:border-gray-600 text-sm dark:bg-gray-700 dark:text-white focus:outline-none focus:ring-2 focus:ring-green-500"/>
                <select value={c.priority} onChange={(e) => updateCorrection(i, 'priority', e.target.value)}
                  className="px-2 py-2 rounded-lg border border-gray-300 dark:border-gray-600 text-xs dark:bg-gray-700 dark:text-white">
                  <option value="high">Haute</option>
                  <option value="medium">Moyenne</option>
                  <option value="low">Faible</option>
                </select>
                <button type="button" onClick={() => removeCorrection(i)} className="text-red-400 hover:text-red-600 px-1">×</button>
              </div>
            ))}
          </div>
        </div>
      )}

      {/* Commentaire public */}
      <div>
        <label className="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">
          Commentaire public <span className="text-gray-400 font-normal">(visible par le propriétaire)</span>
          {verdict === 'rejected' && <span className="text-red-500"> *</span>}
        </label>
        <textarea value={publicComment} onChange={(e) => setPublic(e.target.value)} rows={3}
          className="w-full px-4 py-3 rounded-lg border border-gray-300 dark:border-gray-600 text-sm dark:bg-gray-700 dark:text-white focus:outline-none focus:ring-2 focus:ring-green-500"
          placeholder="Message à destination du propriétaire..."/>
      </div>

      {/* Score de confiance */}
      <div>
        <div className="flex justify-between mb-1.5">
          <label className="text-sm font-medium text-gray-700 dark:text-gray-300">Score de confiance</label>
          <span className="text-sm font-bold text-green-600">{confidence}%</span>
        </div>
        <input type="range" min={0} max={100} step={5} value={confidence}
          onChange={(e) => setConfidence(Number(e.target.value))} className="w-full"/>
        <div className="flex justify-between text-xs text-gray-400 mt-1">
          <span>Incertain</span><span>Confiant</span>
        </div>
      </div>

      {/* Notes privées */}
      <div>
        <label className="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">
          Notes internes <span className="text-gray-400 font-normal">(non visibles par le propriétaire)</span>
        </label>
        <textarea value={privateNotes} onChange={(e) => setPrivate(e.target.value)} rows={2}
          className="w-full px-4 py-3 rounded-lg border border-gray-300 dark:border-gray-600 text-sm dark:bg-gray-700 dark:text-white focus:outline-none focus:ring-2 focus:ring-green-500"
          placeholder="Notes internes..."/>
      </div>

      <button type="submit" disabled={!verdict || summary.length < 50 || submitMutation.isPending}
        className="w-full py-3 rounded-xl bg-green-600 text-white font-medium hover:bg-green-700 disabled:opacity-50 transition-colors">
        {submitMutation.isPending ? 'Émission en cours...' : 'Émettre l\'avis juridique'}
      </button>
    </form>
  );
}

// ── Helpers UI ────────────────────────────────────────────────────────────────
function StatCard({ label, value, color }: { label: string; value: number | string; color: string }) {
  const colors: Record<string, string> = {
    gray:   'bg-gray-50 dark:bg-gray-800/50',
    purple: 'bg-purple-50 dark:bg-purple-900/20',
    amber:  'bg-amber-50 dark:bg-amber-900/20',
    red:    'bg-red-50 dark:bg-red-900/20',
    teal:   'bg-teal-50 dark:bg-teal-900/20',
  };
  return (
    <div className={`rounded-xl p-3 ${colors[color] ?? colors.gray}`}>
      <p className="text-xs text-gray-500 dark:text-gray-400 mb-1">{label}</p>
      <p className="text-xl font-bold text-gray-900 dark:text-white">{value}</p>
    </div>
  );
}

function StatusPill({ status }: { status: string }) {
  const cfg: Record<string, string> = {
    queued:     'bg-gray-100 text-gray-600 dark:bg-gray-700 dark:text-gray-300',
    assigned:   'bg-green-100 text-green-700',
    in_review:  'bg-purple-100 text-purple-700',
    completed:  'bg-green-100 text-green-700',
    reassigned: 'bg-orange-100 text-orange-700',
  };
  const labels: Record<string, string> = {
    queued: 'En attente', assigned: 'Assigné', in_review: 'En révision',
    completed: 'Terminé', reassigned: 'Réassigné',
  };
  return <span className={`text-xs px-2 py-0.5 rounded-full font-medium ${cfg[status] ?? ''}`}>{labels[status] ?? status}</span>;
}

function VerdictBadge({ verdict }: { verdict: string }) {
  const cfg: Record<string, { cls: string; label: string }> = {
    approved:          { cls: 'bg-green-100 text-green-700', label: '✅ Approuvé' },
    rejected:          { cls: 'bg-red-100 text-red-700',     label: '❌ Rejeté' },
    revision_required: { cls: 'bg-amber-100 text-amber-700', label: '⚠️ Révision' },
  };
  const { cls, label } = cfg[verdict] ?? { cls: '', label: verdict };
  return <span className={`text-xs px-2 py-0.5 rounded-full font-medium ${cls}`}>{label}</span>;
}
