'use client';

/**
 * Composant DocumentChecklist — Tableau de bord documentaire d'un bien.
 * Affiche les types requis/optionnels avec leur statut de soumission,
 * le score de conformité et permet l'upload pour les propriétaires.
 */

import { useState } from 'react';
import { useQuery, useMutation, useQueryClient } from '@tanstack/react-query';
import { documentApi } from '@/lib/api/documents';
import { useAuthStore } from '@/stores/authStore';
import { useDropzone } from 'react-dropzone';
import {
  CheckCircle, XCircle, Clock, AlertCircle,
  Upload, Eye, Download, Lock, FileText,
} from 'lucide-react';

interface DocumentType {
  id: number;
  code: string;
  label: string;
  description: string;
  is_required: boolean;
  max_size_mb: number;
  allowed_mime_types: string[];
  submitted: boolean;
  status?: 'pending' | 'approved' | 'rejected' | 'expired';
  document_id?: string;
  version?: number;
}

interface DocumentChecklistProps {
  propertyId: string;
  listingType: 'sale' | 'rent';
  isOwner?: boolean;
}

export function DocumentChecklist({ propertyId, listingType, isOwner = false }: DocumentChecklistProps) {
  const { user } = useAuthStore();
  const queryClient = useQueryClient();
  const [uploadingTypeId, setUploadingTypeId] = useState<number | null>(null);
  const [selectedDocType, setSelectedDocType] = useState<DocumentType | null>(null);

  // ── Récupération des types et du score de conformité ─────────────────────
  const { data: typesData, isLoading } = useQuery({
    queryKey: ['document-types', propertyId],
    queryFn: () => documentApi.getRequiredTypes(propertyId),
    select: (res) => res.data.data,
  });

  const { data: complianceData } = useQuery({
    queryKey: ['compliance', propertyId],
    queryFn: () => documentApi.getCompliance(propertyId),
    select: (res) => res.data.data,
  });

  // ── Mutation : upload d'un document ──────────────────────────────────────
  const uploadMutation = useMutation({
    mutationFn: ({ file, typeId }: { file: File; typeId: number }) => {
      const formData = new FormData();
      formData.append('file', file);
      formData.append('document_type_id', String(typeId));
      return documentApi.upload(propertyId, formData);
    },
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ['document-types', propertyId] });
      queryClient.invalidateQueries({ queryKey: ['compliance', propertyId] });
      setUploadingTypeId(null);
      setSelectedDocType(null);
    },
  });

  if (isLoading) {
    return <div className="animate-pulse h-48 bg-gray-100 dark:bg-gray-800 rounded-xl"/>;
  }

  const required: DocumentType[] = typesData?.required ?? [];
  const optional: DocumentType[] = typesData?.optional ?? [];
  const score: number = complianceData?.score ?? 0;
  const isComplete: boolean = complianceData?.is_complete ?? false;

  return (
    <div className="space-y-6">

      {/* ── Score de conformité ── */}
      <ComplianceScoreBar score={score} isComplete={isComplete} />

      {/* ── Documents obligatoires ── */}
      <section>
        <h3 className="text-sm font-semibold text-gray-900 dark:text-white mb-3 flex items-center gap-2">
          <span className="w-2 h-2 rounded-full bg-red-500 inline-block"/>
          Documents obligatoires ({required.filter((d) => d.status === 'approved').length}/{required.length})
        </h3>
        <div className="space-y-2">
          {required.map((docType) => (
            <DocumentRow
              key={docType.id}
              docType={docType}
              propertyId={propertyId}
              isOwner={isOwner}
              isUploading={uploadingTypeId === docType.id && uploadMutation.isPending}
              onUpload={(file) => {
                setUploadingTypeId(docType.id);
                uploadMutation.mutate({ file, typeId: docType.id });
              }}
              onPreview={() => setSelectedDocType(docType)}
            />
          ))}
        </div>
      </section>

      {/* ── Documents optionnels ── */}
      {optional.length > 0 && (
        <section>
          <h3 className="text-sm font-semibold text-gray-700 dark:text-gray-300 mb-3 flex items-center gap-2">
            <span className="w-2 h-2 rounded-full bg-gray-400 inline-block"/>
            Documents optionnels ({optional.filter((d) => d.status === 'approved').length}/{optional.length})
          </h3>
          <div className="space-y-2">
            {optional.map((docType) => (
              <DocumentRow
                key={docType.id}
                docType={docType}
                propertyId={propertyId}
                isOwner={isOwner}
                isUploading={uploadingTypeId === docType.id && uploadMutation.isPending}
                onUpload={(file) => {
                  setUploadingTypeId(docType.id);
                  uploadMutation.mutate({ file, typeId: docType.id });
                }}
                onPreview={() => setSelectedDocType(docType)}
              />
            ))}
          </div>
        </section>
      )}
    </div>
  );
}

// ── Ligne d'un document ───────────────────────────────────────────────────────
function DocumentRow({
  docType, propertyId, isOwner, isUploading, onUpload, onPreview,
}: {
  docType: DocumentType;
  propertyId: string;
  isOwner: boolean;
  isUploading: boolean;
  onUpload: (file: File) => void;
  onPreview: () => void;
}) {
  const { getInputProps, getRootProps } = useDropzone({
    onDrop: ([file]) => file && onUpload(file),
    accept: docType.allowed_mime_types.reduce((acc, mime) => ({ ...acc, [mime]: [] }), {}),
    maxSize: docType.max_size_mb * 1024 * 1024,
    maxFiles: 1,
    noClick: false,
  });

  const statusConfig = {
    approved: { icon: CheckCircle, color: 'text-green-600', bg: 'bg-green-50 dark:bg-green-900/20', label: 'Approuvé' },
    pending:  { icon: Clock,       color: 'text-amber-600', bg: 'bg-amber-50 dark:bg-amber-900/20', label: 'En attente' },
    rejected: { icon: XCircle,     color: 'text-red-600',   bg: 'bg-red-50 dark:bg-red-900/20',     label: 'Rejeté' },
    expired:  { icon: AlertCircle, color: 'text-orange-600',bg: 'bg-orange-50 dark:bg-orange-900/20',label: 'Expiré' },
  };

  const cfg = docType.status ? statusConfig[docType.status] : null;
  const StatusIcon = cfg?.icon;

  return (
    <div className={`flex items-center gap-3 p-3 rounded-xl border transition-colors ${
      docType.status === 'approved'
        ? 'border-green-200 dark:border-green-800 bg-green-50/50 dark:bg-green-900/10'
        : 'border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800'
    }`}>
      {/* Icône statut */}
      <div className="flex-shrink-0">
        {cfg && StatusIcon ? (
          <StatusIcon size={20} className={cfg.color} />
        ) : (
          <FileText size={20} className="text-gray-400" />
        )}
      </div>

      {/* Infos */}
      <div className="flex-1 min-w-0">
        <p className="text-sm font-medium text-gray-900 dark:text-white truncate">
          {docType.label}
          {docType.version && docType.version > 1 && (
            <span className="ml-1.5 text-xs text-gray-400">v{docType.version}</span>
          )}
        </p>
        {cfg && (
          <span className={`text-xs px-1.5 py-0.5 rounded-full font-medium ${cfg.bg} ${cfg.color}`}>
            {cfg.label}
          </span>
        )}
        {!docType.submitted && (
          <p className="text-xs text-gray-400 mt-0.5">{docType.description}</p>
        )}
      </div>

      {/* Actions */}
      <div className="flex items-center gap-2">
        {/* Voir le document */}
        {docType.document_id && (
          <SecureDocumentButton documentId={docType.document_id} action="view">
            <Eye size={16} />
          </SecureDocumentButton>
        )}

        {/* Upload / Re-upload (propriétaire uniquement) */}
        {isOwner && docType.status !== 'approved' && (
          <div {...getRootProps()}>
            <input {...getInputProps()} />
            <button
              type="button"
              disabled={isUploading}
              className="flex items-center gap-1.5 px-3 py-1.5 text-xs rounded-lg bg-green-600 text-white hover:bg-green-700 disabled:opacity-50 transition-colors"
            >
              <Upload size={13} />
              {isUploading ? 'Upload...' : docType.submitted ? 'Remplacer' : 'Uploader'}
            </button>
          </div>
        )}
      </div>
    </div>
  );
}

// ── Bouton d'accès sécurisé (génère l'URL signée à la demande) ────────────────
function SecureDocumentButton({
  documentId, action, children,
}: {
  documentId: string;
  action: 'view' | 'download';
  children: React.ReactNode;
}) {
  const [isLoading, setIsLoading] = useState(false);

  const handleClick = async () => {
    setIsLoading(true);
    try {
      const res = await documentApi.getUrl(documentId, action);
      const url = res.data.data.url;

      if (action === 'download') {
        // Téléchargement forcé
        const a = document.createElement('a');
        a.href = url;
        a.download = '';
        a.click();
      } else {
        // Ouverture dans un nouvel onglet
        window.open(url, '_blank', 'noopener,noreferrer');
      }
    } finally {
      setIsLoading(false);
    }
  };

  return (
    <button
      onClick={handleClick}
      disabled={isLoading}
      className="p-1.5 rounded-lg text-gray-500 hover:text-gray-700 dark:hover:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700 disabled:opacity-50 transition-colors"
      title={action === 'view' ? 'Consulter' : 'Télécharger'}
    >
      {isLoading ? <div className="w-4 h-4 border-2 border-gray-400 border-t-transparent rounded-full animate-spin"/> : children}
    </button>
  );
}

// ── Barre de score de conformité ─────────────────────────────────────────────
function ComplianceScoreBar({ score, isComplete }: { score: number; isComplete: boolean }) {
  const color = score === 100 ? 'bg-green-500' : score >= 80 ? 'bg-green-500' : score >= 50 ? 'bg-amber-500' : 'bg-red-500';
  const label = score === 100 ? 'Dossier complet' : score >= 80 ? 'Presque complet' : score >= 50 ? 'Incomplet' : 'Très incomplet';

  return (
    <div className="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-4">
      <div className="flex items-center justify-between mb-2">
        <span className="text-sm font-medium text-gray-700 dark:text-gray-300">Complétude du dossier</span>
        <div className="flex items-center gap-2">
          <span className="text-lg font-bold text-gray-900 dark:text-white">{score}%</span>
          {isComplete && <CheckCircle size={18} className="text-green-500" />}
        </div>
      </div>
      <div className="h-2 bg-gray-100 dark:bg-gray-700 rounded-full overflow-hidden">
        <div
          className={`h-full rounded-full transition-all duration-500 ${color}`}
          style={{ width: `${score}%` }}
        />
      </div>
      <p className="text-xs text-gray-500 mt-1.5">{label}</p>
    </div>
  );
}
