'use client';

/**
 * Composant AiDescriptionGenerator — Génération de description marketing par IA.
 * Permet au propriétaire de générer, prévisualiser et approuver une description.
 */

import { useState } from 'react';
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { aiApi } from '@/lib/api/ai';
import { Sparkles, Check, Copy, RefreshCw, ThumbsUp } from 'lucide-react';

interface AiDescriptionGeneratorProps {
  propertyId: string;
  onApply?: (description: string) => void;
}

type Tone = 'auto' | 'professional' | 'friendly' | 'luxury';

export function AiDescriptionGenerator({ propertyId, onApply }: AiDescriptionGeneratorProps) {
  const queryClient = useQueryClient();
  const [selectedTone, setSelectedTone] = useState<Tone>('auto');
  const [copied, setCopied] = useState(false);

  // ── Génération ────────────────────────────────────────────────────────────
  const generateMutation = useMutation({
    mutationFn: () => aiApi.generateDescription(propertyId, { tone: selectedTone }),
    onSuccess: () => queryClient.invalidateQueries({ queryKey: ['ai-description', propertyId] }),
  });

  // ── Description existante ─────────────────────────────────────────────────
  const { data: existing } = useQuery({
    queryKey: ['ai-description', propertyId],
    queryFn: () => aiApi.getDescription(propertyId).then((r) => r.data.data),
    retry: false,
  });

  // ── Approbation ───────────────────────────────────────────────────────────
  const approveMutation = useMutation({
    mutationFn: (applyToProperty: boolean) => aiApi.approveDescription(propertyId, { apply_to_property: applyToProperty }),
    onSuccess: (_, applyToProperty) => {
      queryClient.invalidateQueries({ queryKey: ['ai-description', propertyId] });
      if (applyToProperty && existing?.description_fr) {
        onApply?.(existing.description_fr);
      }
    },
  });

  const description = generateMutation.data?.data?.data ?? existing;

  const tones: Array<{ value: Tone; label: string; desc: string }> = [
    { value: 'auto',         label: 'Automatique', desc: 'Adapté au prix du bien' },
    { value: 'professional', label: 'Professionnel', desc: 'Sobre et factuel' },
    { value: 'friendly',     label: 'Chaleureux', desc: 'Accessible et enthousiaste' },
    { value: 'luxury',       label: 'Prestige', desc: 'Haut de gamme' },
  ];

  const handleCopy = async () => {
    if (description?.description_fr) {
      await navigator.clipboard.writeText(description.description_fr);
      setCopied(true);
      setTimeout(() => setCopied(false), 2000);
    }
  };

  return (
    <div className="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 p-5 space-y-4">

      {/* En-tête */}
      <div className="flex items-center gap-2">
        <div className="w-8 h-8 rounded-lg bg-purple-100 dark:bg-purple-900/30 flex items-center justify-center">
          <Sparkles size={16} className="text-purple-600" aria-hidden="true" />
        </div>
        <div>
          <p className="text-sm font-semibold text-gray-900 dark:text-white">Description IA</p>
          <p className="text-xs text-gray-500">Générée par Claude · Marketing optimisé</p>
        </div>
      </div>

      {/* Sélection du ton */}
      <div>
        <p className="text-xs font-medium text-gray-600 dark:text-gray-400 mb-2">Ton de la description</p>
        <div className="grid grid-cols-2 gap-2">
          {tones.map(({ value, label, desc }) => (
            <button
              key={value}
              onClick={() => setSelectedTone(value)}
              className={`text-left p-2.5 rounded-xl border text-xs transition-colors ${
                selectedTone === value
                  ? 'border-purple-500 bg-purple-50 dark:bg-purple-900/20'
                  : 'border-gray-200 dark:border-gray-700 hover:border-gray-300 dark:hover:border-gray-600'
              }`}
            >
              <p className={`font-medium ${selectedTone === value ? 'text-purple-700 dark:text-purple-400' : 'text-gray-700 dark:text-gray-300'}`}>
                {label}
              </p>
              <p className="text-gray-400 mt-0.5">{desc}</p>
            </button>
          ))}
        </div>
      </div>

      {/* Description générée */}
      {description ? (
        <div className="space-y-3">
          <div className="bg-gray-50 dark:bg-gray-700/50 rounded-xl p-4 relative">
            <p className="text-sm text-gray-700 dark:text-gray-300 leading-relaxed whitespace-pre-line">
              {description.description_fr}
            </p>
            {description.is_approved && (
              <div className="absolute top-2 right-2 flex items-center gap-1 text-green-600 text-xs font-medium">
                <Check size={12} /> Approuvée
              </div>
            )}
          </div>

          <div className="flex gap-2">
            <button
              onClick={handleCopy}
              className="flex items-center gap-1.5 px-3 py-1.5 text-xs rounded-lg border border-gray-300 dark:border-gray-600 text-gray-600 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors"
            >
              {copied ? <><Check size={12}/> Copié</> : <><Copy size={12}/> Copier</>}
            </button>

            <button
              onClick={() => generateMutation.mutate()}
              disabled={generateMutation.isPending}
              className="flex items-center gap-1.5 px-3 py-1.5 text-xs rounded-lg border border-gray-300 dark:border-gray-600 text-gray-600 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700 disabled:opacity-50 transition-colors"
            >
              <RefreshCw size={12} className={generateMutation.isPending ? 'animate-spin' : ''} />
              Regénérer
            </button>

            {! description.is_approved && (
              <button
                onClick={() => approveMutation.mutate(true)}
                disabled={approveMutation.isPending}
                className="flex items-center gap-1.5 px-3 py-1.5 text-xs rounded-lg bg-purple-600 text-white hover:bg-purple-700 disabled:opacity-50 transition-colors ml-auto"
              >
                <ThumbsUp size={12} />
                Appliquer à mon annonce
              </button>
            )}
          </div>
        </div>
      ) : (
        <button
          onClick={() => generateMutation.mutate()}
          disabled={generateMutation.isPending}
          className="w-full flex items-center justify-center gap-2 py-3 rounded-xl bg-gradient-to-r from-purple-600 to-emerald-600 text-white text-sm font-medium hover:opacity-90 disabled:opacity-50 transition-opacity"
        >
          {generateMutation.isPending ? (
            <><RefreshCw size={15} className="animate-spin" /> Génération en cours…</>
          ) : (
            <><Sparkles size={15} /> Générer avec l'IA</>
          )}
        </button>
      )}

      <p className="text-xs text-gray-400 text-center">
        La description est générée par Claude (Anthropic). Elle ne remplace pas votre texte tant que vous ne l'approuvez pas.
      </p>
    </div>
  );
}


/**
 * Composant AiPriceInsights — Affichage de l'estimation de prix avec explications.
 */

interface PriceEstimate {
  estimated_price: number;
  price_low:       number;
  price_high:      number;
  confidence_score:number;
  currency:        string;
  explanation:     string;
  comparables_count: number;
  market_trend?:   'haussier' | 'stable' | 'baissier';
  factors?:        Array<{ factor: string; impact: string; detail: string }>;
  expires_at:      string;
}

interface AiPriceInsightsProps {
  propertyId:   string;
  currentPrice: number;
  currency:     string;
}

export function AiPriceInsights({ propertyId, currentPrice, currency }: AiPriceInsightsProps) {
  const [showDetails, setShowDetails] = useState(false);

  const { data: estimate, isLoading, refetch } = useQuery<PriceEstimate>({
    queryKey: ['price-estimate', propertyId],
    queryFn: () => aiApi.getPriceEstimate(propertyId).then((r) => r.data.data),
    retry: false,
    staleTime: 24 * 60 * 60 * 1000, // 24h
  });

  const priceDiffPct = estimate
    ? Math.round(((currentPrice - estimate.estimated_price) / estimate.estimated_price) * 100)
    : null;

  const trendConfig = {
    haussier: { label: '↗ Marché haussier', color: 'text-green-600' },
    stable:   { label: '→ Marché stable',   color: 'text-green-600'  },
    baissier: { label: '↘ Marché baissier', color: 'text-red-500'   },
  };

  if (isLoading) {
    return (
      <div className="animate-pulse bg-gray-100 dark:bg-gray-800 rounded-2xl h-32" aria-label="Chargement de l'estimation IA…" />
    );
  }

  if (! estimate) {
    return (
      <div className="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 p-5 text-center">
        <Sparkles size={24} className="mx-auto text-purple-400 mb-2" />
        <p className="text-sm text-gray-600 dark:text-gray-400 mb-3">
          Obtenez une estimation de prix basée sur les données du marché local.
        </p>
        <button
          onClick={() => refetch()}
          className="px-4 py-2 rounded-xl bg-purple-600 text-white text-sm hover:bg-purple-700 transition-colors"
        >
          Estimer le prix
        </button>
      </div>
    );
  }

  const confidencePct = Math.round(estimate.confidence_score * 100);

  return (
    <div className="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 p-5 space-y-4">
      <div className="flex items-center justify-between">
        <div className="flex items-center gap-2">
          <Sparkles size={16} className="text-purple-600" aria-hidden="true" />
          <p className="text-sm font-semibold text-gray-900 dark:text-white">Estimation IA</p>
        </div>
        <span className="text-xs text-gray-400">
          Confiance {confidencePct}% · {estimate.comparables_count} comparables
        </span>
      </div>

      {/* Prix estimé */}
      <div className="bg-purple-50 dark:bg-purple-900/20 rounded-xl p-4">
        <p className="text-2xl font-bold text-purple-700 dark:text-purple-300">
          {estimate.estimated_price.toLocaleString()} {estimate.currency}
        </p>
        <p className="text-xs text-purple-600 dark:text-purple-400 mt-0.5">
          Fourchette : {estimate.price_low.toLocaleString()} — {estimate.price_high.toLocaleString()} {estimate.currency}
        </p>
      </div>

      {/* Comparaison prix actuel */}
      {priceDiffPct !== null && Math.abs(priceDiffPct) >= 5 && (
        <div className={`flex items-center gap-2 text-sm rounded-lg px-3 py-2 ${
          Math.abs(priceDiffPct) <= 10
            ? 'bg-green-50 dark:bg-green-900/20 text-green-700 dark:text-green-400'
            : 'bg-amber-50 dark:bg-amber-900/20 text-amber-700 dark:text-amber-400'
        }`}>
          <span>
            Votre prix est {priceDiffPct > 0 ? `${priceDiffPct}% au-dessus` : `${Math.abs(priceDiffPct)}% en-dessous`} de l'estimation
          </span>
        </div>
      )}

      {/* Tendance marché */}
      {estimate.market_trend && (
        <p className={`text-xs font-medium ${trendConfig[estimate.market_trend].color}`}>
          {trendConfig[estimate.market_trend].label}
        </p>
      )}

      {/* Explication */}
      <p className="text-xs text-gray-600 dark:text-gray-400 leading-relaxed">
        {estimate.explanation}
      </p>

      {/* Facteurs (accordéon) */}
      {estimate.factors && estimate.factors.length > 0 && (
        <div>
          <button
            onClick={() => setShowDetails((v) => !v)}
            className="text-xs text-purple-600 hover:text-purple-700 dark:text-purple-400"
          >
            {showDetails ? '▲ Masquer les facteurs' : '▼ Voir les facteurs de prix'}
          </button>
          {showDetails && (
            <ul className="mt-2 space-y-1.5">
              {estimate.factors.map((f, i) => (
                <li key={i} className="flex items-start gap-2 text-xs">
                  <span className={`mt-0.5 font-bold ${
                    f.impact === 'positif' ? 'text-green-600' :
                    f.impact === 'négatif' ? 'text-red-500' : 'text-gray-400'
                  }`}>
                    {f.impact === 'positif' ? '+' : f.impact === 'négatif' ? '−' : '·'}
                  </span>
                  <span className="text-gray-600 dark:text-gray-400">
                    <span className="font-medium text-gray-700 dark:text-gray-300">{f.factor} :</span> {f.detail}
                  </span>
                </li>
              ))}
            </ul>
          )}
        </div>
      )}

      <p className="text-xs text-gray-400">
        Estimation valable jusqu'au {new Date(estimate.expires_at).toLocaleDateString('fr-FR')} · Basée sur les données du marché local
      </p>
    </div>
  );
}


/**
 * Hook useAiTracking — Enregistre les interactions en arrière-plan.
 * Usage : const track = useAiTracking(propertyId);
 *         track('long_view', { duration_seconds: 150 });
 */
export function useAiTracking(propertyId: string) {
  return async (type: string, metadata?: Record<string, any>) => {
    try {
      await aiApi.trackInteraction({ property_id: propertyId, type, ...metadata });
    } catch { /* non-bloquant */ }
  };
}
