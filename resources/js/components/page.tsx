'use client';

/**
 * Dashboard Propriétaire — Tableau de bord analytics complet.
 * Métriques de portefeuille, performance des annonces et recommandations.
 */

import { useQuery } from '@tanstack/react-query';
import {
  LineChart, Line, BarChart, Bar, XAxis, YAxis,
  CartesianGrid, Tooltip, ResponsiveContainer, Legend, PieChart, Pie, Cell,
} from 'recharts';
import { TrendingUp, TrendingDown, Eye, Heart, Calendar, Home, DollarSign, ArrowUpRight, ArrowDownRight } from 'lucide-react';
import { analyticsApi } from '@/lib/api/analytics';
import Link from 'react-router-dom';

export default function OwnerDashboardPage() {
  const { data: stats, isLoading } = useQuery({
    queryKey: ['owner-dashboard'],
    queryFn: () => analyticsApi.ownerPortfolio().then((r) => r.data.data),
    refetchInterval: 60_000, // rafraîchir chaque minute
  });

  if (isLoading) return <DashboardSkeleton />;

  const {
    portfolio,
    traffic,
    conversions,
    revenue,
    top_properties,
  } = stats;

  return (
    <div className="space-y-6 p-6 max-w-7xl mx-auto">

      {/* ── En-tête ── */}
      <div className="flex items-center justify-between">
        <div>
          <h1 className="text-2xl font-bold text-gray-900 dark:text-white">Mon tableau de bord</h1>
          <p className="text-sm text-gray-500 mt-0.5">Données en temps réel · Mis à jour il y a quelques secondes</p>
        </div>
        <Link href="/dashboard/proprietaire/biens/creer"
          className="flex items-center gap-2 px-4 py-2 rounded-xl bg-green-600 text-white text-sm font-medium hover:bg-green-700 transition-colors">
          + Publier un bien
        </Link>
      </div>

      {/* ── KPI cards ── */}
      <div className="grid grid-cols-2 md:grid-cols-4 gap-4">
        <KpiCard
          icon={Home}
          label="Biens publiés"
          value={portfolio.published}
          sub={`${portfolio.total} au total`}
          color="blue"
        />
        <KpiCard
          icon={Eye}
          label="Vues (7 jours)"
          value={traffic.views_7d.toLocaleString()}
          sub={`${traffic.views_trend_pct > 0 ? '+' : ''}${traffic.views_trend_pct}% vs semaine préc.`}
          trend={traffic.views_trend_pct}
          color="teal"
        />
        <KpiCard
          icon={Calendar}
          label="Réservations actives"
          value={conversions.active_reservations}
          sub={`${conversions.completed_transactions} finalisées`}
          color="purple"
        />
        <KpiCard
          icon={DollarSign}
          label="Revenus nets"
          value={revenue.total_net.toLocaleString() + ' XAF'}
          sub="Après commissions"
          color="green"
        />
      </div>

      {/* ── Graphique vues sur 30 jours ── */}
      <div className="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 p-5">
        <h2 className="text-base font-semibold text-gray-900 dark:text-white mb-4">
          Évolution des vues — 30 derniers jours
        </h2>
        <ResponsiveContainer width="100%" height={220}>
          <LineChart data={Object.entries(traffic.views_by_day).map(([date, views]) => ({ date: date.slice(5), views }))}>
            <CartesianGrid strokeDasharray="3 3" stroke="rgba(0,0,0,0.05)" />
            <XAxis dataKey="date" tick={{ fontSize: 11 }} />
            <YAxis tick={{ fontSize: 11 }} />
            <Tooltip
              contentStyle={{ borderRadius: 8, border: 'none', boxShadow: '0 4px 24px rgba(0,0,0,0.1)' }}
            />
            <Line type="monotone" dataKey="views" stroke="#3B82F6" strokeWidth={2} dot={false} />
          </LineChart>
        </ResponsiveContainer>
      </div>

      {/* ── Répartition du portefeuille ── */}
      <div className="grid grid-cols-1 md:grid-cols-2 gap-4">

        <div className="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 p-5">
          <h2 className="text-base font-semibold text-gray-900 dark:text-white mb-4">Statut du portefeuille</h2>
          <ResponsiveContainer width="100%" height={180}>
            <PieChart>
              <Pie
                data={[
                  { name: 'Publiés',    value: portfolio.published, fill: '#3B82F6' },
                  { name: 'Réservés',   value: portfolio.reserved,  fill: '#8B5CF6' },
                  { name: 'Vendus',     value: portfolio.sold,      fill: '#10B981' },
                  { name: 'Brouillons', value: portfolio.draft,     fill: '#9CA3AF' },
                ].filter((d) => d.value > 0)}
                cx="50%"
                cy="50%"
                innerRadius={50}
                outerRadius={80}
                paddingAngle={3}
                dataKey="value"
              >
                {[].map((_, i) => <Cell key={i} />)}
              </Pie>
              <Tooltip />
              <Legend iconType="circle" iconSize={10} />
            </PieChart>
          </ResponsiveContainer>
        </div>

        {/* Top annonces */}
        <div className="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 p-5">
          <h2 className="text-base font-semibold text-gray-900 dark:text-white mb-4">Meilleures annonces</h2>
          <div className="space-y-3">
            {top_properties?.map((item: any, i: number) => (
              <div key={item.property_id} className="flex items-center gap-3">
                <span className="text-xs font-bold text-gray-400 w-4">{i + 1}</span>
                <div className="flex-1 min-w-0">
                  <p className="text-sm font-medium text-gray-800 dark:text-gray-200 truncate">
                    {item.property?.title}
                  </p>
                  <p className="text-xs text-gray-400">
                    {item.views_last_30d} vues · {item.conversion_rate}% conv.
                  </p>
                </div>
                <StatusBadge status={item.property?.status} />
              </div>
            ))}
          </div>
        </div>
      </div>

      {/* ── Recommandations ── */}
      <Recommendations portfolio={portfolio} traffic={traffic} />
    </div>
  );
}

// ── Composants internes ───────────────────────────────────────────────────────

function KpiCard({ icon: Icon, label, value, sub, trend, color }: {
  icon: any; label: string; value: any; sub: string; trend?: number; color: string;
}) {
  const colorMap: Record<string, string> = {
    blue:   'bg-green-50 dark:bg-green-900/20 text-green-600',
    teal:   'bg-teal-50 dark:bg-teal-900/20 text-teal-600',
    purple: 'bg-purple-50 dark:bg-purple-900/20 text-purple-600',
    green:  'bg-green-50 dark:bg-green-900/20 text-green-600',
  };

  return (
    <div className="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 p-4">
      <div className="flex items-center justify-between mb-3">
        <div className={`w-9 h-9 rounded-xl flex items-center justify-center ${colorMap[color]}`}>
          <Icon size={18} />
        </div>
        {trend !== undefined && (
          <span className={`flex items-center gap-0.5 text-xs font-medium ${trend >= 0 ? 'text-green-600' : 'text-red-500'}`}>
            {trend >= 0 ? <ArrowUpRight size={13}/> : <ArrowDownRight size={13}/>}
            {Math.abs(trend)}%
          </span>
        )}
      </div>
      <p className="text-xl font-bold text-gray-900 dark:text-white">{value}</p>
      <p className="text-xs text-gray-500 mt-0.5">{label}</p>
      <p className="text-xs text-gray-400 mt-0.5">{sub}</p>
    </div>
  );
}

function StatusBadge({ status }: { status: string }) {
  const map: Record<string, string> = {
    published: 'bg-green-100 text-green-700 dark:bg-green-900/30 dark:text-green-400',
    reserved:  'bg-purple-100 text-purple-700 dark:bg-purple-900/30 dark:text-purple-400',
    sold:      'bg-green-100 text-green-700 dark:bg-green-900/30 dark:text-green-400',
    draft:     'bg-gray-100 text-gray-600',
  };
  const labels: Record<string, string> = { published: 'Publié', reserved: 'Réservé', sold: 'Vendu', draft: 'Brouillon' };

  return (
    <span className={`px-2 py-0.5 rounded-full text-xs font-medium ${map[status] ?? map.draft}`}>
      {labels[status] ?? status}
    </span>
  );
}

function Recommendations({ portfolio, traffic }: any) {
  const recs: Array<{ type: string; message: string; link?: string }> = [];

  if (portfolio.draft > 0) {
    recs.push({ type: 'action', message: `Vous avez ${portfolio.draft} bien(s) en brouillon. Soumettez-les pour validation.`, link: '/dashboard/proprietaire/biens?filter=draft' });
  }
  if (traffic.views_trend_pct < -20) {
    recs.push({ type: 'warning', message: 'Vos vues ont baissé de plus de 20% cette semaine. Envisagez un boost de visibilité.' });
  }

  if (recs.length === 0) return null;

  return (
    <div className="space-y-2">
      <h2 className="text-base font-semibold text-gray-900 dark:text-white">Recommandations</h2>
      {recs.map((rec, i) => (
        <div key={i} className={`flex items-start gap-3 p-3 rounded-xl border ${
          rec.type === 'action' ? 'border-green-200 dark:border-green-800 bg-green-50 dark:bg-green-900/20'
          : 'border-amber-200 dark:border-amber-800 bg-amber-50 dark:bg-amber-900/20'
        }`}>
          <p className="text-sm text-gray-700 dark:text-gray-300 flex-1">{rec.message}</p>
          {rec.link && (
            <Link href={rec.link} className="text-xs text-green-600 hover:underline whitespace-nowrap">Voir →</Link>
          )}
        </div>
      ))}
    </div>
  );
}

function DashboardSkeleton() {
  return (
    <div className="p-6 space-y-6 animate-pulse max-w-7xl mx-auto">
      <div className="h-8 w-64 bg-gray-200 dark:bg-gray-700 rounded-lg"/>
      <div className="grid grid-cols-4 gap-4">
        {[1,2,3,4].map((i) => <div key={i} className="h-28 bg-gray-100 dark:bg-gray-800 rounded-2xl"/>)}
      </div>
      <div className="h-64 bg-gray-100 dark:bg-gray-800 rounded-2xl"/>
    </div>
  );
}
