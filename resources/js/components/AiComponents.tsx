'use client';

/**
 * Composant PriceEstimateWidget — Estimation de prix IA.
 * Affiché dans le formulaire de création de bien pour guider le propriétaire.
 */

import { useState } from 'react';
import { useMutation } from '@tanstack/react-query';
import { aiApi } from '@/lib/api/ai';
import { Sparkles, TrendingUp, TrendingDown, Minus, Info, RefreshCw } from 'lucide-react';

interface PriceEstimateWidgetProps {
  propertyId: string;
  currentPrice?: number;
  currency?: string;
}

export function PriceEstimateWidget({
  propertyId,
  currentPrice,
  currency = 'XAF',
}: PriceEstimateWidgetProps) {
  const [estimate, setEstimate] = useState<any>(null);
  const [showDetails, setShowDetails] = useState(false);

  const estimateMutation = useMutation({
    mutationFn: () => aiApi.getPriceEstimate(propertyId),
    onSuccess: (res) => setEstimate(res.data.data),
  });

  const isUnderpriced = currentPrice && estimate && currentPrice < estimate.price_low;
  const isOverpriced  = currentPrice && estimate && currentPrice > estimate.price_high;
  const isInRange     = currentPrice && estimate && currentPrice >= estimate.price_low && currentPrice <= estimate.price_high;

  return (
    <div className="bg-gradient-to-br from-purple-50 to-green-50 dark:from-purple-900/20 dark:to-green-900/20 rounded-2xl border border-purple-200 dark:border-purple-800 p-5">

      {/* En-tête */}
      <div className="flex items-center justify-between mb-4">
        <div className="flex items-center gap-2">
          <div className="w-8 h-8 rounded-xl bg-purple-600 flex items-center justify-center">
            <Sparkles size={16} className="text-white" />
          </div>
          <div>
            <p className="text-sm font-semibold text-gray-900 dark:text-white">Estimation IA</p>
            <p className="text-xs text-gray-500">Basée sur les données du marché local</p>
          </div>
        </div>
        {estimate && (
          <button onClick={() => estimateMutation.mutate()}
            disabled={estimateMutation.isPending}
            className="p-1.5 rounded-lg text-gray-400 hover:text-gray-600 dark:hover:text-gray-300 hover:bg-white/50 transition-colors"
            title="Rafraîchir l'estimation">
            <RefreshCw size={14} className={estimateMutation.isPending ? 'animate-spin' : ''}/>
          </button>
        )}
      </div>

      {/* État initial */}
      {! estimate && (
        <div className="text-center py-4">
          <p className="text-sm text-gray-600 dark:text-gray-400 mb-3">
            Obtenez une estimation basée sur {'{}'} transactions récentes dans votre zone.
          </p>
          <button
            onClick={() => estimateMutation.mutate()}
            disabled={estimateMutation.isPending}
            className="flex items-center gap-2 mx-auto px-4 py-2 rounded-xl bg-purple-600 text-white text-sm font-medium hover:bg-purple-700 disabled:opacity-50 transition-colors"
          >
            <Sparkles size={14}/>
            {estimateMutation.isPending ? 'Analyse en cours...' : 'Estimer le prix'}
          </button>
        </div>
      )}

      {/* Résultat de l'estimation */}
      {estimate && (
        <div className="space-y-4">

          {/* Prix estimé */}
          <div className="text-center">
            <p className="text-3xl font-bold text-gray-900 dark:text-white">
              {estimate.estimated_price.toLocaleString()} {currency}
            </p>
            <p className="text-sm text-gray-500 mt-0.5">
              Fourchette : {estimate.formatted_range}
            </p>
          </div>

          {/* Barre de confiance */}
          <div>
            <div className="flex justify-between items-center mb-1.5">
              <span className="text-xs text-gray-500">Niveau de confiance</span>
              <ConfidenceBadge level={estimate.confidence_level} score={estimate.confidence_score} />
            </div>
            <div className="h-2 bg-gray-200 dark:bg-gray-700 rounded-full overflow-hidden">
              <div
                className={`h-full rounded-full transition-all duration-500 ${
                  estimate.confidence_score >= 80 ? 'bg-green-500'
                  : estimate.confidence_score >= 60 ? 'bg-teal-500'
                  : estimate.confidence_score >= 40 ? 'bg-amber-500'
                  : 'bg-red-500'
                }`}
                style={{ width: `${estimate.confidence_score}%` }}
              />
            </div>
            <p className="text-xs text-gray-400 mt-0.5">
              Basé sur {estimate.comparable_count} bien(s) comparables
            </p>
          </div>

          {/* Comparaison avec le prix actuel */}
          {currentPrice && (
            <div className={`flex items-center gap-2 px-3 py-2 rounded-xl border ${
              isInRange     ? 'bg-green-50 dark:bg-green-900/20 border-green-200 dark:border-green-800'
              : isUnderpriced ? 'bg-green-50 dark:bg-green-900/20 border-green-200 dark:border-green-800'
              : 'bg-amber-50 dark:bg-amber-900/20 border-amber-200 dark:border-amber-800'
            }`}>
              {isInRange     ? <Minus size={14} className="text-green-600"/>
               : isUnderpriced ? <TrendingDown size={14} className="text-green-600"/>
               : <TrendingUp size={14} className="text-amber-600"/>}
              <p className={`text-xs font-medium ${
                isInRange ? 'text-green-700 dark:text-green-400'
                : isUnderpriced ? 'text-green-700 dark:text-green-400'
                : 'text-amber-700 dark:text-amber-400'
              }`}>
                {isInRange
                  ? 'Votre prix est dans la fourchette recommandée ✓'
                  : isUnderpriced
                  ? `Votre prix est ${Math.round(((estimate.price_low - currentPrice) / currentPrice) * 100)}% sous l'estimation — envisagez une hausse`
                  : `Votre prix est ${Math.round(((currentPrice - estimate.price_high) / estimate.price_high) * 100)}% au-dessus — peut ralentir les ventes`}
              </p>
            </div>
          )}

          {/* Facteurs de marché */}
          {estimate.market_factors && estimate.market_factors.length > 0 && (
            <div>
              <button onClick={() => setShowDetails((v) => !v)}
                className="flex items-center gap-1.5 text-xs text-purple-600 hover:text-purple-700">
                <Info size={12}/>
                {showDetails ? 'Masquer les détails' : 'Voir les facteurs du marché'}
              </button>

              {showDetails && (
                <div className="mt-3 space-y-2">
                  <p className="text-xs text-gray-600 dark:text-gray-400 bg-white/60 dark:bg-gray-800/60 rounded-xl p-3">
                    {estimate.reasoning}
                  </p>
                  <div className="space-y-1">
                    {estimate.market_factors.slice(0, 4).map((factor: any, i: number) => (
                      <div key={i} className="flex items-center gap-2 text-xs">
                        <span className={`w-2 h-2 rounded-full flex-shrink-0 ${
                          factor.impact === 'positive' ? 'bg-green-500'
                          : factor.impact === 'negative' ? 'bg-red-500'
                          : 'bg-gray-400'
                        }`}/>
                        <span className="text-gray-600 dark:text-gray-400">{factor.factor}</span>
                      </div>
                    ))}
                  </div>
                </div>
              )}
            </div>
          )}

          <p className="text-xs text-gray-400 text-center">
            Valide jusqu'au {new Date(estimate.valid_until).toLocaleDateString('fr-FR')}
          </p>
        </div>
      )}
    </div>
  );
}

function ConfidenceBadge({ level, score }: { level: string; score: number }) {
  const config: Record<string, string> = {
    very_high: 'bg-green-100 text-green-700 dark:bg-green-900/30 dark:text-green-400',
    high:      'bg-teal-100 text-teal-700 dark:bg-teal-900/30 dark:text-teal-400',
    medium:    'bg-amber-100 text-amber-700 dark:bg-amber-900/30 dark:text-amber-400',
    low:       'bg-red-100 text-red-700 dark:bg-red-900/30 dark:text-red-400',
  };
  const labels: Record<string, string> = {
    very_high: 'Très haute', high: 'Haute', medium: 'Moyenne', low: 'Faible',
  };

  return (
    <span className={`px-2 py-0.5 rounded-full text-xs font-medium ${config[level] ?? config.low}`}>
      {labels[level] ?? level} ({score}%)
    </span>
  );
}


/**
 * Composant RecommendationCarousel — Carousel de biens recommandés par l'IA.
 * Affiché sur la page d'accueil et la page de recherche pour les utilisateurs connectés.
 */

import { useQuery } from '@tanstack/react-query';
import Link from 'react-router-dom';
import Image from 'img';
import { MapPin } from 'lucide-react';

export function RecommendationCarousel() {
  const { data, isLoading } = useQuery({
    queryKey: ['recommendations'],
    queryFn: () => aiApi.getRecommendations().then((r) => r.data.data),
    staleTime: 6 * 60 * 60 * 1000, // 6 heures
  });

  const recos = data ?? [];

  if (isLoading) {
    return (
      <div className="space-y-3">
        <div className="h-5 w-48 bg-gray-200 dark:bg-gray-700 rounded animate-pulse"/>
        <div className="grid grid-cols-2 md:grid-cols-4 gap-3">
          {[1,2,3,4].map((i) => <div key={i} className="h-52 bg-gray-100 dark:bg-gray-800 rounded-xl animate-pulse"/>)}
        </div>
      </div>
    );
  }

  if (recos.length === 0) return null;

  return (
    <section className="space-y-4">
      <div className="flex items-center gap-2">
        <div className="w-6 h-6 rounded-lg bg-purple-600 flex items-center justify-center">
          <Sparkles size={13} className="text-white"/>
        </div>
        <h2 className="text-base font-semibold text-gray-900 dark:text-white">
          Sélectionnés pour vous
        </h2>
        <span className="text-xs text-purple-600 bg-purple-50 dark:bg-purple-900/20 px-2 py-0.5 rounded-full">
          IA
        </span>
      </div>

      <div className="grid grid-cols-2 md:grid-cols-4 gap-3">
        {recos.slice(0, 4).map((reco: any) => (
          <RecoCard key={reco.id} reco={reco} />
        ))}
      </div>
    </section>
  );
}

function RecoCard({ reco }: { reco: any }) {
  const trackClick = useMutation({
    mutationFn: () => aiApi.trackClick(reco.id),
  });

  const prop = reco.property;
  if (! prop) return null;

  return (
    <Link href={`/biens/${prop.slug}`}
      onClick={() => trackClick.mutate()}
      className="group block bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 overflow-hidden hover:shadow-md transition-all">

      {/* Image */}
      <div className="relative h-36 bg-gray-100 dark:bg-gray-700 overflow-hidden">
        {prop.cover_image_url ? (
          <Image src={prop.cover_image_url} alt={prop.title} fill
            className="object-cover group-hover:scale-105 transition-transform duration-300"
            sizes="(max-width: 768px) 50vw, 25vw"/>
        ) : (
          <div className="w-full h-full flex items-center justify-center text-gray-400">🏠</div>
        )}

        {/* Score de pertinence */}
        <div className="absolute top-2 right-2 px-1.5 py-0.5 bg-purple-600/90 rounded-md text-xs text-white font-medium">
          {Math.round(reco.relevance_score)}% pertinent
        </div>
      </div>

      {/* Contenu */}
      <div className="p-3">
        <p className="text-sm font-semibold text-gray-900 dark:text-white line-clamp-1">{prop.title}</p>
        <p className="text-xs font-bold text-green-600 mt-0.5">{prop.price?.toLocaleString()} {prop.currency ?? 'XAF'}</p>
        <p className="text-xs text-gray-400 flex items-center gap-1 mt-1">
          <MapPin size={10}/>{prop.city}
        </p>
        {reco.match_reasons?.[0] && (
          <p className="text-xs text-purple-600 dark:text-purple-400 mt-1 line-clamp-1">
            ✓ {reco.match_reasons[0]}
          </p>
        )}
      </div>
    </Link>
  );
}
