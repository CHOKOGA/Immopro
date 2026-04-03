'use client';

/**
 * Composant OpinionForm — Formulaire d'avis structuré pour le conseiller juridique.
 * Inclut la checklist point par point, le verdict et les corrections requises.
 */

import { useState } from 'react';
import { useMutation, useQuery } from '@tanstack/react-query';
import { legalApi } from '@/lib/api/legal';
import { CheckCircle, XCircle, AlertCircle, ChevronDown, ChevronUp, Plus, Trash2 } from 'lucide-react';

type Verdict = 'approved' | 'revision_required' | 'rejected';

interface ChecklistResult {
  item_code: string;
  result: 'pass' | 'fail' | 'na';
  note?: string;
}

interface Correction {
  description: string;
  document_code?: string;
  priority: 'low' | 'medium' | 'high';
}

interface OpinionFormProps {
  reviewId: string;
  propertyId: string;
  onSuccess: () => void;
}

export function OpinionForm({ reviewId, propertyId, onSuccess }: OpinionFormProps) {
  const [verdict, setVerdict] = useState<Verdict | null>(null);
  const [checklistResults, setChecklistResults] = useState<Record<string, ChecklistResult>>({});
  const [summary, setSummary] = useState('');
  const [publicComment, setPublicComment] = useState('');
  const [internalNotes, setInternalNotes] = useState('');
  const [corrections, setCorrections] = useState<Correction[]>([{ description: '', priority: 'high' }]);
  const [rejectionGrounds, setRejectionGrounds] = useState('');
  const [eligibleForAppeal, setEligibleForAppeal] = useState(true);
  const [expandedCategories, setExpandedCategories] = useState<Record<string, boolean>>({ documents: true });
  const [errors, setErrors] = useState<Record<string, string>>({});

  // ── Checklist items ───────────────────────────────────────────────────────
  const { data: checklistItems } = useQuery({
    queryKey: ['checklist-items'],
    queryFn: () => legalApi.getChecklistItems().then((r) => r.data.data),
  });

  // ── Calcul du score de checklist ──────────────────────────────────────────
  const totalItems  = Object.values(checklistResults).length;
  const passCount   = Object.values(checklistResults).filter((r) => r.result === 'pass').length;
  const failCount   = Object.values(checklistResults).filter((r) => r.result === 'fail').length;
  const blockingFails = (checklistItems ?? []).filter((item: any) =>
    item.is_blocking && checklistResults[item.code]?.result === 'fail'
  ).length;

  // ── Mutation : soumettre l'avis ────────────────────────────────────────────
  const submitMutation = useMutation({
    mutationFn: (data: object) => legalApi.submitOpinion(reviewId, data),
    onSuccess: () => onSuccess(),
    onError: (err: any) => setErrors(err.response?.data?.errors ?? {}),
  });

  // Grouper les items par catégorie
  const itemsByCategory = (checklistItems ?? []).reduce((acc: Record<string, any[]>, item: any) => {
    if (!acc[item.category]) acc[item.category] = [];
    acc[item.category].push(item);
    return acc;
  }, {});

  const categoryLabels: Record<string, string> = {
    documents: '📄 Documents',
    titre:     '🏠 Titre de propriété',
    urbanisme: '🏙️ Urbanisme',
    fiscal:    '💰 Fiscal',
    bien:      '📸 Bien physique',
  };

  const handleChecklistChange = (code: string, result: 'pass' | 'fail' | 'na', note?: string) => {
    setChecklistResults((prev) => ({ ...prev, [code]: { item_code: code, result, note } }));
  };

  const addCorrection = () => setCorrections((prev) => [...prev, { description: '', priority: 'high' }]);
  const removeCorrection = (i: number) => setCorrections((prev) => prev.filter((_, idx) => idx !== i));
  const updateCorrection = (i: number, key: keyof Correction, value: string) => {
    setCorrections((prev) => prev.map((c, idx) => idx === i ? { ...c, [key]: value } : c));
  };

  const handleSubmit = () => {
    setErrors({});
    submitMutation.mutate({
      verdict,
      checklist_results:    Object.values(checklistResults),
      summary,
      public_comment:       publicComment || undefined,
      internal_notes:       internalNotes || undefined,
      required_corrections: verdict === 'revision_required' ? corrections.filter((c) => c.description) : undefined,
      rejection_grounds:    verdict === 'rejected' ? rejectionGrounds : undefined,
      eligible_for_appeal:  eligibleForAppeal,
    });
  };

  return (
    <div className="space-y-6">

      {/* ── Résumé checklist ── */}
      {totalItems > 0 && (
        <div className="grid grid-cols-3 gap-3">
          {[
            { label: 'Conformes', count: passCount, color: 'text-green-700 bg-green-50 dark:bg-green-900/20 dark:text-green-400' },
            { label: 'Non conformes', count: failCount, color: 'text-red-700 bg-red-50 dark:bg-red-900/20 dark:text-red-400' },
            { label: 'Bloquants', count: blockingFails, color: blockingFails > 0 ? 'text-red-700 bg-red-100 dark:bg-red-900/30 dark:text-red-400' : 'text-gray-500 bg-gray-50 dark:bg-gray-800' },
          ].map(({ label, count, color }) => (
            <div key={label} className={`rounded-xl p-3 text-center ${color}`}>
              <p className="text-2xl font-bold">{count}</p>
              <p className="text-xs mt-0.5">{label}</p>
            </div>
          ))}
        </div>
      )}

      {/* ── Checklist par catégorie ── */}
      <section>
        <h3 className="text-sm font-semibold text-gray-900 dark:text-white mb-3">Checklist de vérification</h3>
        <div className="space-y-2">
          {Object.entries(itemsByCategory).map(([category, items]) => (
            <div key={category} className="border border-gray-200 dark:border-gray-700 rounded-xl overflow-hidden">
              {/* En-tête catégorie */}
              <button
                onClick={() => setExpandedCategories((p) => ({ ...p, [category]: !p[category] }))}
                className="w-full flex items-center justify-between px-4 py-3 bg-gray-50 dark:bg-gray-800 text-left"
              >
                <span className="text-sm font-medium text-gray-800 dark:text-gray-200">
                  {categoryLabels[category] ?? category}
                </span>
                <div className="flex items-center gap-2">
                  <span className="text-xs text-gray-400">
                    {(items as any[]).filter((i) => checklistResults[i.code]?.result === 'pass').length}/{(items as any[]).length}
                  </span>
                  {expandedCategories[category] ? <ChevronUp size={16}/> : <ChevronDown size={16}/>}
                </div>
              </button>

              {/* Points de la catégorie */}
              {expandedCategories[category] && (
                <div className="divide-y divide-gray-100 dark:divide-gray-700">
                  {(items as any[]).map((item) => {
                    const result = checklistResults[item.code]?.result;
                    return (
                      <div key={item.code} className="px-4 py-3">
                        <div className="flex items-start justify-between gap-3">
                          <div className="flex-1">
                            <p className="text-sm text-gray-800 dark:text-gray-200">
                              {item.label}
                              {item.is_blocking && (
                                <span className="ml-1.5 text-xs text-red-500 font-medium">*bloquant</span>
                              )}
                            </p>
                          </div>
                          {/* Boutons verdict point */}
                          <div className="flex items-center gap-1.5 flex-shrink-0">
                            {(['pass', 'fail', 'na'] as const).map((r) => (
                              <button
                                key={r}
                                onClick={() => handleChecklistChange(item.code, r)}
                                className={`px-2.5 py-1 text-xs rounded-lg border transition-colors ${
                                  result === r
                                    ? r === 'pass' ? 'bg-green-600 text-white border-green-600'
                                    : r === 'fail' ? 'bg-red-600 text-white border-red-600'
                                    : 'bg-gray-500 text-white border-gray-500'
                                    : 'bg-white dark:bg-gray-700 text-gray-600 dark:text-gray-300 border-gray-300 dark:border-gray-600 hover:border-gray-400'
                                }`}
                              >
                                {r === 'pass' ? '✓' : r === 'fail' ? '✗' : 'N/A'}
                              </button>
                            ))}
                          </div>
                        </div>
                        {/* Note optionnelle */}
                        {result && (
                          <input
                            type="text"
                            placeholder="Note optionnelle..."
                            value={checklistResults[item.code]?.note ?? ''}
                            onChange={(e) => handleChecklistChange(item.code, result, e.target.value)}
                            className="mt-2 w-full text-xs px-3 py-1.5 rounded-lg border border-gray-200 dark:border-gray-600 dark:bg-gray-700 dark:text-white focus:outline-none focus:ring-1 focus:ring-green-500"
                          />
                        )}
                      </div>
                    );
                  })}
                </div>
              )}
            </div>
          ))}
        </div>
      </section>

      {/* ── Résumé de l'avis ── */}
      <section className="space-y-4">
        <Field label="Résumé de l'avis *" error={errors.summary}>
          <textarea
            value={summary}
            onChange={(e) => setSummary(e.target.value)}
            rows={3}
            placeholder="Résumez votre analyse (minimum 50 caractères)..."
            className={inputCls(errors.summary)}
          />
          <p className="text-xs text-gray-400 mt-0.5">{summary.length} / min. 50 caractères</p>
        </Field>

        <Field label="Commentaire public (visible par le propriétaire)">
          <textarea value={publicComment} onChange={(e) => setPublicComment(e.target.value)}
            rows={2} placeholder="Message direct au propriétaire..."
            className={inputCls()} />
        </Field>

        <Field label="Notes internes (admin uniquement)">
          <textarea value={internalNotes} onChange={(e) => setInternalNotes(e.target.value)}
            rows={2} placeholder="Notes confidentielles..."
            className={inputCls()} />
        </Field>
      </section>

      {/* ── Verdict final ── */}
      <section>
        <p className="text-sm font-semibold text-gray-900 dark:text-white mb-3">Décision finale *</p>
        {errors.verdict && <p className="text-xs text-red-600 mb-2">{errors.verdict}</p>}
        <div className="grid grid-cols-3 gap-3">
          {([
            { value: 'approved',          label: 'Approuver',   icon: CheckCircle, cls: 'border-green-500 bg-green-50 dark:bg-green-900/20 text-green-800 dark:text-green-300' },
            { value: 'revision_required', label: 'Corrections', icon: AlertCircle, cls: 'border-amber-500 bg-amber-50 dark:bg-amber-900/20 text-amber-800 dark:text-amber-300' },
            { value: 'rejected',          label: 'Rejeter',     icon: XCircle,     cls: 'border-red-500 bg-red-50 dark:bg-red-900/20 text-red-800 dark:text-red-300' },
          ] as const).map(({ value, label, icon: Icon, cls }) => (
            <button
              key={value}
              onClick={() => setVerdict(value)}
              className={`flex flex-col items-center gap-2 p-4 rounded-xl border-2 transition-all ${
                verdict === value ? `${cls} border-2` : 'border-gray-200 dark:border-gray-700 hover:border-gray-300'
              }`}
            >
              <Icon size={20} />
              <span className="text-sm font-medium">{label}</span>
            </button>
          ))}
        </div>
      </section>

      {/* ── Corrections requises (si revision_required) ── */}
      {verdict === 'revision_required' && (
        <section className="space-y-3">
          <div className="flex items-center justify-between">
            <p className="text-sm font-semibold text-gray-900 dark:text-white">Corrections requises *</p>
            <button onClick={addCorrection} className="flex items-center gap-1 text-xs text-green-600 hover:text-green-700">
              <Plus size={14}/> Ajouter
            </button>
          </div>
          {errors.required_corrections && <p className="text-xs text-red-600">{errors.required_corrections}</p>}
          {corrections.map((correction, i) => (
            <div key={i} className="flex gap-2">
              <input
                type="text"
                value={correction.description}
                onChange={(e) => updateCorrection(i, 'description', e.target.value)}
                placeholder={`Correction ${i + 1}...`}
                className={inputCls() + ' flex-1'}
              />
              <select
                value={correction.priority}
                onChange={(e) => updateCorrection(i, 'priority', e.target.value)}
                className="text-xs px-2 rounded-lg border border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white"
              >
                <option value="high">🔴 Haute</option>
                <option value="medium">🟡 Moyenne</option>
                <option value="low">🟢 Basse</option>
              </select>
              {corrections.length > 1 && (
                <button onClick={() => removeCorrection(i)} className="p-2 text-red-500 hover:text-red-700">
                  <Trash2 size={14}/>
                </button>
              )}
            </div>
          ))}
        </section>
      )}

      {/* ── Fondement du rejet (si rejected) ── */}
      {verdict === 'rejected' && (
        <section className="space-y-3">
          <Field label="Fondement juridique du rejet *" error={errors.rejection_grounds}>
            <textarea value={rejectionGrounds} onChange={(e) => setRejectionGrounds(e.target.value)}
              rows={3} placeholder="Exposez les raisons juridiques précises du rejet..."
              className={inputCls(errors.rejection_grounds)}/>
          </Field>
          <label className="flex items-center gap-2 cursor-pointer">
            <input type="checkbox" checked={eligibleForAppeal}
              onChange={(e) => setEligibleForAppeal(e.target.checked)}
              className="w-4 h-4 rounded text-green-600"/>
            <span className="text-sm text-gray-700 dark:text-gray-300">
              Le propriétaire peut déposer un recours
            </span>
          </label>
        </section>
      )}

      {/* ── Bouton de soumission ── */}
      <button
        onClick={handleSubmit}
        disabled={!verdict || summary.length < 50 || submitMutation.isPending || blockingFails > 0 && verdict === 'approved'}
        className="w-full py-3 rounded-xl font-medium text-sm text-white bg-green-600 hover:bg-green-700 disabled:opacity-50 disabled:cursor-not-allowed transition-colors"
      >
        {submitMutation.isPending ? 'Soumission...' : 'Soumettre l\'avis définitif'}
      </button>

      {blockingFails > 0 && verdict === 'approved' && (
        <p className="text-xs text-red-600 text-center">
          ⚠️ {blockingFails} point(s) bloquant(s) non conformes — impossible d'approuver.
        </p>
      )}
    </div>
  );
}

const inputCls = (error?: string) =>
  `w-full px-3 py-2.5 rounded-lg border text-sm focus:outline-none focus:ring-2 focus:ring-green-500 dark:bg-gray-700 dark:text-white ${
    error ? 'border-red-400' : 'border-gray-300 dark:border-gray-600'
  }`;

function Field({ label, error, children }: { label: string; error?: string; children: React.ReactNode }) {
  return (
    <div>
      <label className="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">{label}</label>
      {children}
      {error && <p className="mt-1 text-xs text-red-600">{error}</p>}
    </div>
  );
}
