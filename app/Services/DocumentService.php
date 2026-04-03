<?php

namespace App\Services\Document;

use App\Models\DocumentType;
use App\Models\Property;
use App\Models\PropertyComplianceScore;
use App\Models\PropertyDocument;
use App\Models\User;
use App\Notifications\Document\DocumentApprovedNotification;
use App\Notifications\Document\DocumentRejectedNotification;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Service principal de gestion documentaire.
 * Orchestre upload chiffré, versioning, watermark, accès contrôlé et conformité.
 */
class DocumentService
{
    // Matrice d'accès : rôle → actions autorisées
    // Les niveaux sont cumulatifs (download inclut view)
    private const ACCESS_MATRIX = [
        'admin'  => ['view', 'download', 'watermarked_view', 'approve', 'reject'],
        'legal'  => ['view', 'download', 'watermarked_view', 'approve', 'reject'],
        'owner'  => ['view', 'download'],           // ses propres documents seulement
        'agency' => ['view', 'download'],           // biens de son portefeuille
        'buyer'  => ['watermarked_view'],            // vue watermarkée uniquement
    ];

    public function __construct(
        private readonly WatermarkService   $watermarkService,
        private readonly ComplianceService  $complianceService,
    ) {}

    // =========================================================================
    // UPLOAD
    // =========================================================================

    /**
     * Upload sécurisé d'un document pour un bien.
     * Chiffrement AES-256, checksum SHA-256, watermark automatique sur les PDFs.
     *
     * @throws ValidationException
     */
    public function upload(
        Property     $property,
        UploadedFile $file,
        int          $documentTypeId,
        User         $uploader,
        array        $metadata = []
    ): PropertyDocument {
        // Vérification des droits d'upload
        $this->assertCanUpload($property, $uploader);

        $docType = DocumentType::findOrFail($documentTypeId);

        // Validation du type MIME
        if ($docType->allowed_mime_types && ! in_array($file->getMimeType(), $docType->allowed_mime_types)) {
            throw ValidationException::withMessages([
                'file' => "Format non accepté pour '{$docType->label}'. Formats valides : " . implode(', ', $docType->allowed_mime_types),
            ]);
        }

        // Validation de la taille
        if ($file->getSize() > $docType->max_size_bytes) {
            $maxMb = round($docType->max_size_bytes / 1048576, 1);
            throw ValidationException::withMessages([
                'file' => "Fichier trop volumineux. Taille maximale : {$maxMb} Mo.",
            ]);
        }

        return DB::transaction(function () use ($property, $file, $docType, $uploader, $metadata) {
            // Calculer le numéro de version (versioning)
            $previousDoc = PropertyDocument::where('property_id', $property->id)
                ->where('document_type_id', $docType->id)
                ->latestVersion()
                ->first();

            $version       = $previousDoc ? $previousDoc->version + 1 : 1;
            $previousId    = $previousDoc?->id;

            // Chemin S3 organisé : properties/{id}/documents/{type}/{uuid}.ext
            $extension = $file->getClientOriginalExtension();
            $filename  = Str::uuid() . '.' . $extension;
            $path      = "properties/{$property->id}/documents/{$docType->code}/{$filename}";

            // Lecture et calcul du checksum AVANT upload
            $fileContent = file_get_contents($file->getRealPath());
            $checksum    = hash('sha256', $fileContent);

            // Upload S3 avec chiffrement côté serveur AES-256
            Storage::disk('s3')->put($path, $fileContent, [
                'ServerSideEncryption' => 'AES256',
                'visibility'           => 'private', // jamais public
                'ContentType'          => $file->getMimeType(),
                'Metadata'             => [
                    'property-id'       => $property->id,
                    'document-type'     => $docType->code,
                    'uploaded-by'       => $uploader->id,
                    'original-filename' => rawurlencode($file->getClientOriginalName()),
                ],
            ]);

            // Génération du watermark pour les PDFs
            $watermarkedPath = null;
            $hasWatermark    = false;

            if ($file->getMimeType() === 'application/pdf') {
                try {
                    $watermarkedPath = $this->watermarkService->applyToPdf(
                        $fileContent,
                        $path,
                        $property,
                        $uploader
                    );
                    $hasWatermark = true;
                } catch (\Throwable $e) {
                    // Le watermark est non-bloquant : log l'erreur et continue
                    Log::error("Watermark PDF échoué pour document {$path}: " . $e->getMessage());
                }
            }

            // Création de l'enregistrement
            $document = PropertyDocument::create([
                'property_id'         => $property->id,
                'document_type_id'    => $docType->id,
                'uploaded_by'         => $uploader->id,
                'disk'                => 's3',
                'path'                => $path,
                'original_filename'   => $file->getClientOriginalName(),
                'mime_type'           => $file->getMimeType(),
                'size_bytes'          => $file->getSize(),
                'checksum_sha256'     => $checksum,
                'is_encrypted'        => true,
                'watermarked_path'    => $watermarkedPath,
                'has_watermark'       => $hasWatermark,
                'status'              => PropertyDocument::STATUS_PENDING,
                'version'             => $version,
                'previous_version_id' => $previousId,
                'document_date'       => $metadata['document_date'] ?? null,
                'expiry_date'         => $metadata['expiry_date'] ?? null,
                'metadata'            => $metadata,
            ]);

            // Recalcul du score de conformité du dossier
            $this->complianceService->recalculate($property);

            return $document;
        });
    }

    // =========================================================================
    // ACCÈS CONTRÔLÉ
    // =========================================================================

    /**
     * Retourne l'URL signée d'un document après vérification des droits.
     * Enregistre systématiquement l'accès dans le journal d'audit.
     *
     * @throws \Illuminate\Auth\Access\AuthorizationException
     */
    public function getSecureUrl(
        PropertyDocument $document,
        User             $requester,
        string           $action = 'view'
    ): string {
        // Vérification des droits
        $this->assertCanAccess($document, $requester, $action);

        // Les acheteurs voient toujours la version watermarkée
        $useWatermarked = $requester->hasRole('buyer') && $document->has_watermark;
        $url = $useWatermarked
            ? $document->watermarked_signed_url
            : $document->signed_url;

        // Journal d'audit systématique
        $actualAction = $useWatermarked ? 'watermarked_view' : $action;
        $document->logAccess($requester, $actualAction, $this->inferPurpose($requester));

        return $url;
    }

    // =========================================================================
    // VALIDATION JURIDIQUE
    // =========================================================================

    /**
     * Approuve un document — réservé aux conseillers juridiques et admins.
     *
     * @throws ValidationException
     */
    public function approve(PropertyDocument $document, User $reviewer, ?string $notes = null): void
    {
        if (! $reviewer->hasAnyRole(['legal', 'admin'])) {
            throw ValidationException::withMessages(['permission' => 'Accès non autorisé.']);
        }

        $document->approve($reviewer, $notes);

        // Notifier le propriétaire
        $document->property->owner->notify(
            new DocumentApprovedNotification($document)
        );

        // Recalcul du score de conformité
        $this->complianceService->recalculate($document->property);
    }

    /**
     * Rejette un document avec motif obligatoire.
     *
     * @throws ValidationException
     */
    public function reject(PropertyDocument $document, User $reviewer, string $reason): void
    {
        if (! $reviewer->hasAnyRole(['legal', 'admin'])) {
            throw ValidationException::withMessages(['permission' => 'Accès non autorisé.']);
        }

        $document->reject($reviewer, $reason);

        // Notifier le propriétaire avec le motif
        $document->property->owner->notify(
            new DocumentRejectedNotification($document, $reason)
        );

        $this->complianceService->recalculate($document->property);
    }

    // =========================================================================
    // LISTE DES DOCUMENTS D'UN BIEN
    // =========================================================================

    /**
     * Retourne les documents d'un bien visibles selon le rôle du demandeur.
     * Les acheteurs ne voient pas les documents confidentiels non approuvés.
     */
    public function listForProperty(Property $property, User $requester): array
    {
        $query = PropertyDocument::where('property_id', $property->id)
            ->latestVersion()
            ->with(['documentType', 'uploadedBy:id,first_name,last_name', 'reviewedBy:id,first_name,last_name']);

        // Les acheteurs ne voient que les documents approuvés
        if ($requester->hasRole('buyer')) {
            $query->where('status', PropertyDocument::STATUS_APPROVED);
        }

        $documents = $query->get();

        // Construire la réponse enrichie (sans exposer les chemins S3 bruts)
        return $documents->map(function (PropertyDocument $doc) use ($requester) {
            $canDownload = $this->canAccess($doc, $requester, 'download');
            $canView     = $this->canAccess($doc, $requester, 'view');

            return [
                'id'                 => $doc->id,
                'document_type'      => $doc->documentType,
                'original_filename'  => $doc->original_filename,
                'mime_type'          => $doc->mime_type,
                'readable_size'      => $doc->readable_size,
                'status'             => $doc->status,
                'version'            => $doc->version,
                'has_watermark'      => $doc->has_watermark,
                'document_date'      => $doc->document_date?->format('Y-m-d'),
                'expiry_date'        => $doc->expiry_date?->format('Y-m-d'),
                'is_expired'         => $doc->is_expired,
                'rejection_reason'   => $requester->hasAnyRole(['owner', 'admin', 'legal']) ? $doc->rejection_reason : null,
                'reviewed_at'        => $doc->reviewed_at?->toIso8601String(),
                'reviewed_by'        => $doc->reviewedBy?->only(['id', 'first_name', 'last_name']),
                'uploaded_at'        => $doc->created_at->toIso8601String(),
                // URLs disponibles uniquement selon les droits
                'can_view'           => $canView,
                'can_download'       => $canDownload,
                // URL générée à la demande via endpoint dédié (pas exposée ici)
            ];
        })->toArray();
    }

    // =========================================================================
    // MÉTHODES PRIVÉES
    // =========================================================================

    /**
     * Vérifie les droits d'upload d'un document.
     *
     * @throws ValidationException
     */
    private function assertCanUpload(Property $property, User $uploader): void
    {
        $isOwner = $property->owner_id === $uploader->id;
        $isAdmin = $uploader->hasRole('admin');

        if (! $isOwner && ! $isAdmin) {
            throw ValidationException::withMessages([
                'permission' => 'Seul le propriétaire ou un administrateur peut uploader des documents.',
            ]);
        }

        $editableStatuses = ['draft', 'pending_review', 'revision'];
        if (! in_array($property->status, $editableStatuses)) {
            throw ValidationException::withMessages([
                'status' => "Impossible d'ajouter des documents à un bien '{$property->status}'.",
            ]);
        }
    }

    /**
     * Vérifie les droits d'accès à un document.
     *
     * @throws \Illuminate\Auth\Access\AuthorizationException
     */
    private function assertCanAccess(PropertyDocument $document, User $requester, string $action): void
    {
        if (! $this->canAccess($document, $requester, $action)) {
            abort(403, 'Accès non autorisé à ce document.');
        }
    }

    /**
     * Vérifie (sans lever d'exception) si un utilisateur peut effectuer une action.
     */
    private function canAccess(PropertyDocument $document, User $requester, string $action): bool
    {
        // Admin et conseiller : accès total
        if ($requester->hasAnyRole(['admin', 'legal'])) {
            return in_array($action, self::ACCESS_MATRIX['admin']);
        }

        // Propriétaire : ses propres documents uniquement
        if ($requester->hasRole('owner')) {
            return $document->property->owner_id === $requester->id
                && in_array($action, self::ACCESS_MATRIX['owner']);
        }

        // Acheteur : uniquement les documents approuvés en vue watermarkée
        if ($requester->hasRole('buyer')) {
            return $document->status === PropertyDocument::STATUS_APPROVED
                && in_array($action, self::ACCESS_MATRIX['buyer']);
        }

        return false;
    }

    /**
     * Déduit le contexte d'accès à partir du rôle.
     */
    private function inferPurpose(User $user): string
    {
        return match (true) {
            $user->hasRole('legal') => 'legal_review',
            $user->hasRole('buyer') => 'buyer_due_diligence',
            $user->hasRole('owner') => 'owner_review',
            $user->hasRole('admin') => 'admin_management',
            default                 => 'unknown',
        };
    }
}
