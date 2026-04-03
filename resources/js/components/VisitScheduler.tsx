'use client';

/**
 * Composant VisitScheduler — Planificateur de visites avec sélection de créneaux.
 * Affiche les créneaux disponibles et permet de demander une visite.
 */

import { useState } from 'react';
import { useQuery, useMutation, useQueryClient } from '@tanstack/react-query';
import { visitApi } from '@/lib/api/visits';
import { Calendar, Clock, MapPin, ChevronLeft, ChevronRight } from 'lucide-react';
import { format, addDays, startOfDay, isSameDay, parseISO } from 'date-fns';
import { fr } from 'date-fns/locale';

interface VisitSchedulerProps {
  propertyId: string;
  propertyAddress: string;
  onSuccess?: () => void;
}

export function VisitScheduler({ propertyId, propertyAddress, onSuccess }: VisitSchedulerProps) {
  const queryClient = useQueryClient();
  const [weekOffset, setWeekOffset] = useState(0);
  const [selectedSlot, setSelectedSlot] = useState<string | null>(null);
  const [duration, setDuration] = useState<30 | 60 | 90>(60);
  const [meetingPoint, setMeetingPoint] = useState('');
  const [notes, setNotes] = useState('');

  const weekStart = addDays(startOfDay(new Date()), weekOffset * 7);
  const weekEnd   = addDays(weekStart, 6);

  // ── Créneaux disponibles ───────────────────────────────────────────────────
  const { data: slotsData, isLoading } = useQuery({
    queryKey: ['available-slots', propertyId, weekOffset],
    queryFn: () => visitApi.getAvailableSlots(propertyId, {
      from: weekStart.toISOString(),
      days: 7,
    }).then((r) => r.data.data.slots.map((s: string) => parseISO(s))),
    staleTime: 60_000,
  });

  const slots = slotsData ?? [];

  // Grouper par jour
  const slotsByDay = slots.reduce((acc: Record<string, Date[]>, slot: Date) => {
    const day = format(slot, 'yyyy-MM-dd');
    if (!acc[day]) acc[day] = [];
    acc[day].push(slot);
    return acc;
  }, {});

  // ── Mutation : demander une visite ────────────────────────────────────────
  const requestMutation = useMutation({
    mutationFn: () => visitApi.request(propertyId, {
      scheduled_at:     selectedSlot!,
      duration_minutes: duration,
      meeting_point:    meetingPoint || undefined,
      notes:            notes || undefined,
    }),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ['available-slots', propertyId] });
      setSelectedSlot(null);
      onSuccess?.();
    },
  });

  const days = Array.from({ length: 7 }, (_, i) => addDays(weekStart, i));

  return (
    <div className="space-y-5">

      {/* ── Navigation semaine ── */}
      <div className="flex items-center justify-between">
        <button
          onClick={() => setWeekOffset((w) => Math.max(0, w - 1))}
          disabled={weekOffset === 0}
          className="p-2 rounded-lg border border-gray-200 dark:border-gray-700 disabled:opacity-30 hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors"
        >
          <ChevronLeft size={16} />
        </button>
        <p className="text-sm font-medium text-gray-700 dark:text-gray-300">
          {format(weekStart, 'd MMM', { locale: fr })} — {format(weekEnd, 'd MMM yyyy', { locale: fr })}
        </p>
        <button
          onClick={() => setWeekOffset((w) => w + 1)}
          className="p-2 rounded-lg border border-gray-200 dark:border-gray-700 hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors"
        >
          <ChevronRight size={16} />
        </button>
      </div>

      {/* ── Calendrier par jour ── */}
      {isLoading ? (
        <div className="grid grid-cols-7 gap-1">
          {days.map((d, i) => (
            <div key={i} className="animate-pulse h-20 bg-gray-100 dark:bg-gray-800 rounded-xl"/>
          ))}
        </div>
      ) : (
        <div className="grid grid-cols-7 gap-1">
          {days.map((day) => {
            const dayKey   = format(day, 'yyyy-MM-dd');
            const daySlots = slotsByDay[dayKey] ?? [];
            const isToday  = isSameDay(day, new Date());
            const hasSlots = daySlots.length > 0;

            return (
              <div key={dayKey} className={`rounded-xl border p-2 text-center min-h-[80px] ${
                hasSlots
                  ? 'border-green-200 dark:border-green-800 bg-green-50/50 dark:bg-green-900/10'
                  : 'border-gray-100 dark:border-gray-800 bg-gray-50 dark:bg-gray-800/50'
              }`}>
                <p className={`text-xs font-medium ${isToday ? 'text-green-600' : 'text-gray-500 dark:text-gray-400'}`}>
                  {format(day, 'EEE', { locale: fr })}
                </p>
                <p className={`text-sm font-bold mt-0.5 ${isToday ? 'text-green-600' : 'text-gray-800 dark:text-gray-200'}`}>
                  {format(day, 'd')}
                </p>
                {hasSlots && (
                  <p className="text-xs text-green-500 mt-1">{daySlots.length} dispo</p>
                )}
              </div>
            );
          })}
        </div>
      )}

      {/* ── Sélection du créneau ── */}
      {Object.entries(slotsByDay).length > 0 ? (
        <div className="space-y-3">
          {Object.entries(slotsByDay).map(([dayKey, daySlots]) => (
            <div key={dayKey}>
              <p className="text-xs font-medium text-gray-500 dark:text-gray-400 mb-2">
                {format(parseISO(dayKey), 'EEEE d MMMM', { locale: fr })}
              </p>
              <div className="flex flex-wrap gap-2">
                {(daySlots as Date[]).map((slot) => {
                  const slotIso  = slot.toISOString();
                  const selected = selectedSlot === slotIso;
                  return (
                    <button
                      key={slotIso}
                      onClick={() => setSelectedSlot(selected ? null : slotIso)}
                      className={`flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-sm border transition-colors ${
                        selected
                          ? 'bg-green-600 text-white border-green-600'
                          : 'bg-white dark:bg-gray-800 text-gray-700 dark:text-gray-300 border-gray-200 dark:border-gray-700 hover:border-green-400'
                      }`}
                    >
                      <Clock size={13} />
                      {format(slot, 'HH:mm')}
                    </button>
                  );
                })}
              </div>
            </div>
          ))}
        </div>
      ) : (
        ! isLoading && (
          <p className="text-sm text-gray-500 text-center py-6">
            Aucun créneau disponible cette semaine.<br/>
            <button onClick={() => setWeekOffset((w) => w + 1)} className="text-green-600 hover:underline text-xs mt-1">
              Voir la semaine suivante →
            </button>
          </p>
        )
      )}

      {/* ── Options de la visite ── */}
      {selectedSlot && (
        <div className="space-y-3 pt-3 border-t border-gray-100 dark:border-gray-700">
          {/* Durée */}
          <div>
            <p className="text-xs font-medium text-gray-700 dark:text-gray-300 mb-2">Durée de la visite</p>
            <div className="flex gap-2">
              {([30, 60, 90] as const).map((d) => (
                <button
                  key={d}
                  onClick={() => setDuration(d)}
                  className={`px-3 py-1.5 rounded-lg text-xs border transition-colors ${
                    duration === d
                      ? 'bg-green-600 text-white border-green-600'
                      : 'bg-white dark:bg-gray-800 text-gray-700 dark:text-gray-300 border-gray-200 dark:border-gray-700'
                  }`}
                >
                  {d} min
                </button>
              ))}
            </div>
          </div>

          {/* Point de rendez-vous */}
          <div>
            <label className="block text-xs font-medium text-gray-700 dark:text-gray-300 mb-1.5">
              <MapPin size={12} className="inline mr-1"/> Point de rendez-vous
            </label>
            <input type="text" value={meetingPoint} onChange={(e) => setMeetingPoint(e.target.value)}
              placeholder={`Devant le ${propertyAddress}`}
              className="w-full text-sm px-3 py-2 rounded-lg border border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white focus:outline-none focus:ring-2 focus:ring-green-500"/>
          </div>

          {/* Notes */}
          <div>
            <label className="block text-xs font-medium text-gray-700 dark:text-gray-300 mb-1.5">Notes</label>
            <textarea value={notes} onChange={(e) => setNotes(e.target.value)}
              rows={2} placeholder="Questions ou demandes particulières..."
              className="w-full text-sm px-3 py-2 rounded-lg border border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white focus:outline-none focus:ring-2 focus:ring-green-500"/>
          </div>

          {/* Résumé */}
          <div className="bg-green-50 dark:bg-green-900/20 rounded-xl p-3 text-xs text-green-800 dark:text-green-300">
            <div className="flex items-center gap-1.5 font-medium mb-1">
              <Calendar size={13}/> Visite planifiée
            </div>
            <p>{format(parseISO(selectedSlot), "EEEE d MMMM 'à' HH:mm", { locale: fr })} ({duration} min)</p>
          </div>

          <button
            onClick={() => requestMutation.mutate()}
            disabled={requestMutation.isPending}
            className="w-full py-3 rounded-xl bg-green-600 text-white font-medium text-sm hover:bg-green-700 disabled:opacity-50 transition-colors"
          >
            {requestMutation.isPending ? 'Envoi...' : 'Demander la visite'}
          </button>
        </div>
      )}
    </div>
  );
}
