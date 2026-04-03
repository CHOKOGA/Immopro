'use client';

/**
 * Composant PropertyCard — Carte d'affichage d'un bien immobilier.
 * Utilisé dans les listes, la carte et les favoris.
 */

import Link from 'react-router-dom';
import Image from 'img';
import { useState } from 'react';
import { useMutation, useQueryClient } from '@tanstack/react-query';
import { propertyApi } from '@/lib/api/properties';
import { useAuthStore } from '@/stores/authStore';
import { MapPin, Bed, Bath, Maximize2, Heart, Eye, Clock } from 'lucide-react';

interface PropertyCardProps {
  property: {
    id: string;
    slug: string;
    title: string;
    listing_type: 'sale' | 'rent';
    status: string;
    formatted_price: string;
    city: string;
    district?: string;
    surface_area?: number;
    bedrooms?: number;
    bathrooms?: number;
    cover_image_url?: string;
    views_count: number;
    favorites_count: number;
    is_featured: boolean;
    is_boosted: boolean;
    reservation_remaining_seconds?: number;
    category: { name: string };
    owner: { first_name: string; last_name: string };
  };
  variant?: 'grid' | 'list' | 'map-popup';
}

export function PropertyCard({ property, variant = 'grid' }: PropertyCardProps) {
  const { isAuthenticated } = useAuthStore();
  const queryClient = useQueryClient();
  const [isFavorited, setIsFavorited] = useState(false);

  // ── Mutation : toggle favori ──────────────────────────────────────────────
  const favoriteMutation = useMutation({
    mutationFn: () => propertyApi.toggleFavorite(property.id),
    onMutate: () => setIsFavorited((prev) => !prev),
    onSuccess: () => queryClient.invalidateQueries({ queryKey: ['properties'] }),
    onError: () => setIsFavorited((prev) => !prev), // rollback
  });

  const isReserved = property.status === 'reserved';
  const isSold     = property.status === 'sold';

  // ── Rendu carte grille ────────────────────────────────────────────────────
  if (variant === 'grid') {
    return (
      <article className="group bg-white dark:bg-gray-800 rounded-2xl overflow-hidden border border-gray-200 dark:border-gray-700 hover:shadow-lg transition-all duration-200">

        {/* Image */}
        <div className="relative h-52 bg-gray-100 dark:bg-gray-700 overflow-hidden">
          {property.cover_image_url ? (
            <Image
              src={property.cover_image_url}
              alt={property.title}
              fill
              className="object-cover group-hover:scale-105 transition-transform duration-300"
              sizes="(max-width: 768px) 100vw, (max-width: 1200px) 50vw, 33vw"
            />
          ) : (
            <div className="w-full h-full flex items-center justify-center text-gray-400">
              <span className="text-4xl">🏠</span>
            </div>
          )}

          {/* Badges superposés */}
          <div className="absolute top-3 left-3 flex flex-wrap gap-1.5">
            {property.is_featured && (
              <span className="px-2 py-0.5 text-xs font-medium bg-yellow-500 text-white rounded-full">
                ⭐ Vedette
              </span>
            )}
            <span className={`px-2 py-0.5 text-xs font-medium rounded-full ${
              property.listing_type === 'sale'
                ? 'bg-green-600 text-white'
                : 'bg-green-600 text-white'
            }`}>
              {property.listing_type === 'sale' ? 'Vente' : 'Location'}
            </span>
            {isReserved && (
              <span className="px-2 py-0.5 text-xs font-medium bg-purple-600 text-white rounded-full">
                Réservé
              </span>
            )}
            {isSold && (
              <span className="px-2 py-0.5 text-xs font-medium bg-gray-800 text-white rounded-full">
                Vendu
              </span>
            )}
          </div>

          {/* Bouton favori */}
          {isAuthenticated && (
            <button
              onClick={(e) => { e.preventDefault(); favoriteMutation.mutate(); }}
              className="absolute top-3 right-3 w-8 h-8 flex items-center justify-center bg-white/90 dark:bg-gray-800/90 rounded-full hover:scale-110 transition-transform"
              aria-label={isFavorited ? 'Retirer des favoris' : 'Ajouter aux favoris'}
            >
              <Heart
                size={16}
                className={isFavorited ? 'text-red-500 fill-red-500' : 'text-gray-500'}
              />
            </button>
          )}

          {/* Timer réservation */}
          {isReserved && property.reservation_remaining_seconds && (
            <ReservationTimer seconds={property.reservation_remaining_seconds} />
          )}
        </div>

        {/* Contenu */}
        <Link href={`/biens/${property.slug}`} className="block p-4">
          {/* Prix */}
          <p className="text-xl font-bold text-gray-900 dark:text-white mb-1">
            {property.formatted_price}
            {property.listing_type === 'rent' && (
              <span className="text-sm font-normal text-gray-500">/mois</span>
            )}
          </p>

          {/* Titre */}
          <h3 className="text-sm font-medium text-gray-800 dark:text-gray-200 line-clamp-2 mb-2">
            {property.title}
          </h3>

          {/* Localisation */}
          <p className="flex items-center gap-1 text-xs text-gray-500 dark:text-gray-400 mb-3">
            <MapPin size={12} />
            {property.district ? `${property.district}, ` : ''}{property.city}
          </p>

          {/* Caractéristiques */}
          <div className="flex items-center gap-3 text-xs text-gray-600 dark:text-gray-300 pb-3 border-b border-gray-100 dark:border-gray-700">
            {property.surface_area && (
              <span className="flex items-center gap-1">
                <Maximize2 size={12} />
                {property.surface_area} m²
              </span>
            )}
            {property.bedrooms != null && (
              <span className="flex items-center gap-1">
                <Bed size={12} />
                {property.bedrooms} ch.
              </span>
            )}
            {property.bathrooms != null && (
              <span className="flex items-center gap-1">
                <Bath size={12} />
                {property.bathrooms} sdb.
              </span>
            )}
          </div>

          {/* Footer carte */}
          <div className="flex items-center justify-between pt-3 text-xs text-gray-400">
            <span className="flex items-center gap-1">
              <Eye size={12} /> {property.views_count} vues
            </span>
            <span className="flex items-center gap-1">
              <Heart size={12} /> {property.favorites_count}
            </span>
            <span className="text-gray-400">{property.category.name}</span>
          </div>
        </Link>
      </article>
    );
  }

  // Version liste (compacte) — utilisée dans le tableau de bord propriétaire
  return (
    <Link href={`/biens/${property.slug}`} className="flex gap-3 p-3 bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 hover:shadow-sm transition-shadow">
      <div className="relative w-20 h-16 rounded-lg overflow-hidden bg-gray-100 flex-shrink-0">
        {property.cover_image_url && (
          <Image src={property.cover_image_url} alt={property.title} fill className="object-cover" sizes="80px"/>
        )}
      </div>
      <div className="flex-1 min-w-0">
        <p className="text-sm font-semibold text-gray-900 dark:text-white truncate">{property.title}</p>
        <p className="text-xs text-gray-500 flex items-center gap-1"><MapPin size={10}/>{property.city}</p>
        <p className="text-sm font-bold text-green-600 mt-0.5">{property.formatted_price}</p>
      </div>
      <StatusBadge status={property.status} />
    </Link>
  );
}

// ── Sous-composant : badge de statut ─────────────────────────────────────────
function StatusBadge({ status }: { status: string }) {
  const config: Record<string, { label: string; className: string }> = {
    draft:          { label: 'Brouillon',    className: 'bg-gray-100 text-gray-700 dark:bg-gray-700 dark:text-gray-300' },
    pending_review: { label: 'En validation',className: 'bg-amber-100 text-amber-800 dark:bg-amber-900/30 dark:text-amber-400' },
    revision:       { label: 'À corriger',   className: 'bg-orange-100 text-orange-800 dark:bg-orange-900/30 dark:text-orange-400' },
    approved:       { label: 'Approuvé',     className: 'bg-teal-100 text-teal-800 dark:bg-teal-900/30 dark:text-teal-400' },
    published:      { label: 'Publié',       className: 'bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-400' },
    reserved:       { label: 'Réservé',      className: 'bg-purple-100 text-purple-800 dark:bg-purple-900/30 dark:text-purple-400' },
    sold:           { label: 'Vendu',        className: 'bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-400' },
    rented:         { label: 'Loué',         className: 'bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-400' },
    archived:       { label: 'Archivé',      className: 'bg-gray-100 text-gray-500' },
  };

  const { label, className } = config[status] ?? config.draft;

  return (
    <span className={`self-start px-2 py-0.5 text-xs font-medium rounded-full whitespace-nowrap ${className}`}>
      {label}
    </span>
  );
}

// ── Sous-composant : compte à rebours réservation ────────────────────────────
function ReservationTimer({ seconds }: { seconds: number }) {
  const [remaining, setRemaining] = useState(seconds);

  // Décrémenter chaque seconde
  useState(() => {
    const interval = setInterval(() => setRemaining((s) => Math.max(0, s - 1)), 1000);
    return () => clearInterval(interval);
  });

  const hours   = Math.floor(remaining / 3600);
  const minutes = Math.floor((remaining % 3600) / 60);
  const secs    = remaining % 60;

  return (
    <div className="absolute bottom-3 left-3 flex items-center gap-1.5 bg-black/70 text-white text-xs px-2 py-1 rounded-lg">
      <Clock size={12} />
      <span className="font-mono">
        {String(hours).padStart(2, '0')}:{String(minutes).padStart(2, '0')}:{String(secs).padStart(2, '0')}
      </span>
    </div>
  );
}
