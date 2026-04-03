'use client';

/**
 * Composant ReservationTimer — Compte à rebours 72h en temps réel.
 * Affiche la progression et alerte quand le temps s'épuise.
 */

import { useEffect, useState } from 'react';
import { Clock, AlertTriangle } from 'lucide-react';

interface ReservationTimerProps {
  expiresAt: string;           // ISO 8601
  onExpired?: () => void;      // callback quand le timer atteint 0
  compact?: boolean;           // mode compact pour les listes
}

export function ReservationTimer({ expiresAt, onExpired, compact = false }: ReservationTimerProps) {
  const [remaining, setRemaining] = useState(() =>
    Math.max(0, Math.floor((new Date(expiresAt).getTime() - Date.now()) / 1000))
  );

  useEffect(() => {
    if (remaining <= 0) { onExpired?.(); return; }

    const interval = setInterval(() => {
      setRemaining((prev) => {
        const next = prev - 1;
        if (next <= 0) { clearInterval(interval); onExpired?.(); }
        return Math.max(0, next);
      });
    }, 1000);

    return () => clearInterval(interval);
  }, [expiresAt]);

  const hours   = Math.floor(remaining / 3600);
  const minutes = Math.floor((remaining % 3600) / 60);
  const secs    = remaining % 60;
  const pct     = Math.max(0, (remaining / (72 * 3600)) * 100);

  const isUrgent   = remaining < 4 * 3600;   // < 4h
  const isCritical = remaining < 1 * 3600;   // < 1h
  const isExpired  = remaining === 0;

  const barColor = isExpired  ? 'bg-gray-400'
    : isCritical ? 'bg-red-500'
    : isUrgent   ? 'bg-amber-500'
    : 'bg-green-500';

  if (compact) {
    return (
      <div className={`flex items-center gap-1.5 text-xs font-mono ${
        isExpired ? 'text-gray-400' : isCritical ? 'text-red-600' : isUrgent ? 'text-amber-600' : 'text-green-600'
      }`}>
        <Clock size={12} />
        {isExpired ? 'Expirée' : `${String(hours).padStart(2,'0')}:${String(minutes).padStart(2,'0')}:${String(secs).padStart(2,'0')}`}
      </div>
    );
  }

  return (
    <div className={`rounded-2xl border p-5 ${
      isCritical ? 'border-red-200 dark:border-red-800 bg-red-50 dark:bg-red-900/20'
      : isUrgent  ? 'border-amber-200 dark:border-amber-800 bg-amber-50 dark:bg-amber-900/20'
      : 'border-green-200 dark:border-green-800 bg-green-50 dark:bg-green-900/20'
    }`}>
      <div className="flex items-center justify-between mb-3">
        <div className="flex items-center gap-2">
          {(isUrgent || isCritical) && <AlertTriangle size={16} className={isCritical ? 'text-red-500' : 'text-amber-500'} />}
          <span className={`text-sm font-medium ${isCritical ? 'text-red-700 dark:text-red-400' : isUrgent ? 'text-amber-700 dark:text-amber-400' : 'text-green-700 dark:text-green-400'}`}>
            {isExpired ? 'Réservation expirée' : 'Temps restant pour payer'}
          </span>
        </div>
        {/* Compte à rebours numérique */}
        <div className={`font-mono text-2xl font-bold tabular-nums ${
          isCritical ? 'text-red-700 dark:text-red-300'
          : isUrgent  ? 'text-amber-700 dark:text-amber-300'
          : 'text-green-700 dark:text-green-300'
        }`}>
          {isExpired ? '00:00:00'
            : `${String(hours).padStart(2, '0')}:${String(minutes).padStart(2, '0')}:${String(secs).padStart(2, '0')}`}
        </div>
      </div>

      {/* Barre de progression */}
      <div className="h-2 bg-gray-200 dark:bg-gray-700 rounded-full overflow-hidden">
        <div
          className={`h-full rounded-full transition-all duration-1000 ${barColor}`}
          style={{ width: `${pct}%` }}
        />
      </div>

      <div className="flex justify-between mt-1.5 text-xs text-gray-400">
        <span>0h</span>
        <span className={isUrgent ? 'font-medium text-amber-500' : ''}>
          {isExpired ? 'Expiré' : `${Math.round(pct)}% restant`}
        </span>
        <span>72h</span>
      </div>

      {isCritical && ! isExpired && (
        <p className="mt-3 text-xs text-red-600 dark:text-red-400 text-center font-medium">
          ⚠️ Moins d'une heure — finalisez votre paiement immédiatement.
        </p>
      )}
    </div>
  );
}


/**
 * Composant BookingPanel — Panneau de réservation d'un bien.
 * Affiché sur la page de détail, permet d'initier la réservation 72h.
 */

import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { reservationApi } from '@/lib/api/reservations';
import { useAuthStore } from '@/stores/authStore';
import { useRouter } from 'next/navigation';
import { Calendar, Phone, MessageSquare } from 'lucide-react';

interface BookingPanelProps {
  property: {
    id: string;
    status: string;
    listing_type: 'sale' | 'rent';
    formatted_price: string;
    price: number;
    currency: string;
    owner: { first_name: string; phone_number?: string };
  };
}

export function BookingPanel({ property }: BookingPanelProps) {
  const { isAuthenticated, user, hasRole } = useAuthStore();
  const router = useRouter();
  const queryClient = useQueryClient();
  const [showConfirm, setShowConfirm] = useState(false);

  // Vérifier si l'utilisateur a une réservation active sur ce bien
  const { data: activeReservation } = useQuery({
    queryKey: ['my-reservation', property.id],
    queryFn: () => reservationApi.getMyReservation(property.id).then((r) => r.data.data),
    enabled: isAuthenticated,
    retry: false,
  });

  // Mutation : créer une réservation
  const reserveMutation = useMutation({
    mutationFn: () => reservationApi.create(property.id),
    onSuccess: (res) => {
      setShowConfirm(false);
      queryClient.invalidateQueries({ queryKey: ['my-reservation', property.id] });
      queryClient.invalidateQueries({ queryKey: ['property', property.id] });
      router.push(`/reservations/${res.data.data.id}`);
    },
  });

  // Mutation : annuler la réservation
  const cancelMutation = useMutation({
    mutationFn: (id: string) => reservationApi.cancel(id),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ['my-reservation', property.id] });
      queryClient.invalidateQueries({ queryKey: ['property', property.id] });
    },
  });

  const isOwner       = user?.id === property.owner?.id;
  const isReservedByMe= activeReservation?.status === 'active';
  const isReserved    = property.status === 'reserved';
  const isPublished   = property.status === 'published';

  // ── Propriétaire : afficher les stats ─────────────────────────────────────
  if (isOwner) {
    return (
      <div className="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 p-5">
        <p className="text-sm font-semibold text-gray-900 dark:text-white mb-1">Votre bien</p>
        <p className="text-xs text-gray-500">Gérez votre annonce depuis votre tableau de bord.</p>
        <button onClick={() => router.push(`/dashboard/proprietaire/biens/${property.id}`)}
          className="mt-3 w-full py-2.5 rounded-xl border border-gray-300 dark:border-gray-600 text-sm text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
          Gérer l'annonce
        </button>
      </div>
    );
  }

  return (
    <div className="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 p-5 space-y-4 sticky top-24">

      {/* Prix */}
      <div>
        <p className="text-2xl font-bold text-gray-900 dark:text-white">
          {property.formatted_price}
          {property.listing_type === 'rent' && <span className="text-base font-normal text-gray-500">/mois</span>}
        </p>
        <p className="text-xs text-gray-400 mt-0.5">
          {property.listing_type === 'sale' ? 'Prix de vente' : 'Loyer mensuel'}
        </p>
      </div>

      {/* Timer si réservé par l'utilisateur */}
      {isReservedByMe && activeReservation && (
        <ReservationTimer
          expiresAt={activeReservation.expires_at}
          onExpired={() => queryClient.invalidateQueries({ queryKey: ['my-reservation', property.id] })}
        />
      )}

      {/* Actions */}
      {isPublished && ! isReservedByMe && (
        <>
          {! isAuthenticated ? (
            <button onClick={() => router.push('/auth/login?redirect=' + encodeURIComponent(window.location.pathname))}
              className="w-full py-3 rounded-xl bg-green-600 text-white font-medium text-sm hover:bg-green-700 transition-colors">
              Connexion pour réserver
            </button>
          ) : showConfirm ? (
            <div className="space-y-3">
              <div className="bg-amber-50 dark:bg-amber-900/20 border border-amber-200 dark:border-amber-800 rounded-xl p-3">
                <p className="text-xs text-amber-800 dark:text-amber-300 text-center">
                  Vous allez bloquer ce bien pour <strong>72 heures</strong>.<br/>
                  Aucun autre acheteur ne pourra le réserver pendant cette période.
                </p>
              </div>
              <button
                onClick={() => reserveMutation.mutate()}
                disabled={reserveMutation.isPending}
                className="w-full py-3 rounded-xl bg-green-600 text-white font-medium text-sm hover:bg-green-700 disabled:opacity-50 transition-colors"
              >
                {reserveMutation.isPending ? 'Réservation...' : '✓ Confirmer la réservation'}
              </button>
              <button onClick={() => setShowConfirm(false)}
                className="w-full py-2 text-sm text-gray-500 hover:text-gray-700 dark:hover:text-gray-300">
                Annuler
              </button>
            </div>
          ) : (
            <button
              onClick={() => setShowConfirm(true)}
              className="w-full py-3 rounded-xl bg-green-600 text-white font-medium text-sm hover:bg-green-700 transition-colors"
            >
              Réserver — 72h gratuitement
            </button>
          )}
        </>
      )}

      {/* Bien déjà réservé par quelqu'un d'autre */}
      {isReserved && ! isReservedByMe && (
        <div className="text-center py-3 bg-purple-50 dark:bg-purple-900/20 rounded-xl border border-purple-200 dark:border-purple-800">
          <p className="text-sm font-medium text-purple-800 dark:text-purple-300">Ce bien est réservé</p>
          <p className="text-xs text-purple-600 dark:text-purple-400 mt-0.5">Il pourrait se libérer prochainement</p>
        </div>
      )}

      {/* Annuler ma réservation */}
      {isReservedByMe && activeReservation && (
        <button
          onClick={() => cancelMutation.mutate(activeReservation.id)}
          disabled={cancelMutation.isPending}
          className="w-full py-2.5 rounded-xl border border-red-300 dark:border-red-700 text-sm text-red-600 hover:bg-red-50 dark:hover:bg-red-900/20 disabled:opacity-50 transition-colors"
        >
          {cancelMutation.isPending ? 'Annulation...' : 'Annuler ma réservation'}
        </button>
      )}

      {/* Planifier une visite */}
      {(isPublished || isReservedByMe) && isAuthenticated && (
        <button
          onClick={() => router.push(`/biens/${property.id}/visites/planifier`)}
          className="w-full flex items-center justify-center gap-2 py-2.5 rounded-xl border border-gray-300 dark:border-gray-600 text-sm text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors"
        >
          <Calendar size={16} />
          Planifier une visite
        </button>
      )}

      {/* Contacter le propriétaire */}
      <div className="pt-2 border-t border-gray-100 dark:border-gray-700">
        <p className="text-xs text-gray-400 mb-2 text-center">
          Propriétaire : {property.owner.first_name}
        </p>
        {property.owner.phone_number && (
          <a
            href={`tel:${property.owner.phone_number}`}
            className="w-full flex items-center justify-center gap-2 py-2 rounded-xl border border-gray-200 dark:border-gray-700 text-xs text-gray-600 dark:text-gray-400 hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors"
          >
            <Phone size={14} />
            Appeler
          </a>
        )}
      </div>
    </div>
  );
}
