<?php

namespace App\Services\Document;

use App\Models\DocumentType;
use App\Models\Property;
use App\Models\PropertyComplianceScore;
use App\Models\PropertyDocument;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use setasign\Fpdi\Fpdi;

/**
 * Service de watermarking des documents PDF.
 * Applique un filigrane dynamique personnalisé selon le rôle du demandeur.
 * Utilise FPDI pour manipuler les PDFs existants.
 */
class WatermarkService
{
    /**
     * Applique un watermark sur un PDF et le stocke sur S3.
     * Retourne le chemin S3 du fichier watermarké.
     */
    public function applyToPdf(
        string   $pdfContent,
        string   $originalPath,
        Property $property,
        User     $uploader
    ): string {
        // Écriture temporaire sur disque local pour FPDI
        $tempIn  = sys_get_temp_dir() . '/' . Str::uuid() . '.pdf';
        $tempOut = sys_get_temp_dir() . '/' . Str::uuid() . '_wm.pdf';

        file_put_contents($tempIn, $pdfContent);

        try {
            $pdf = new Fpdi();
            $pageCount = $pdf->setSourceFile($tempIn);

            for ($i = 1; $i <= $pageCount; $i++) {
                $templateId = $pdf->importPage($i);
                $size       = $pdf->getTemplateSize($templateId);

                $pdf->AddPage($size['orientation'] ?? 'P', [$size['width'], $size['height']]);
                $pdf->useTemplate($templateId);

                // ── Watermark diagonal en filigrane ───────────────────────
                $pdf->SetFont('Helvetica', 'B', 42);
                $pdf->SetTextColor(180, 180, 180); // gris clair
                $pdf->SetAlpha(0.15);              // transparence 15%

                // Texte diagonal centré
                $wmText  = strtoupper(config('app.name'));
                $wmText2 = 'CONFIDENTIEL';

                // Calcul du centre de la page
                $cx = $size['width']  / 2;
                $cy = $size['height'] / 2;

                $pdf->StartTransform();
                $pdf->Rotate(45, $cx, $cy);
                $pdf->Text($cx - 50, $cy, $wmText);
                $pdf->SetFont('Helvetica', '', 18);
                $pdf->Text($cx - 35, $cy + 15, $wmText2);
                $pdf->StopTransform();

                $pdf->SetAlpha(1); // Remettre l'opacité à 100%

                // ── Bandeau discret en bas de page ────────────────────────
                $pdf->SetFont('Helvetica', '', 7);
                $pdf->SetTextColor(120, 120, 120);
                $pdf->SetXY(5, $size['height'] - 8);
                $pdf->Cell(
                    $size['width'] - 10, 5,
                    sprintf(
                        '%s | Bien #%s | %s | %s',
                        config('app.name'),
                        substr($property->id, 0, 8),
                        $property->city,
                        now()->format('d/m/Y H:i')
                    ),
                    0, 0, 'C'
                );
            }

            $pdf->Output($tempOut, 'F');

            // Upload du PDF watermarké sur S3
            $wmPath = str_replace('.pdf', '_wm.pdf', $originalPath);
            Storage::disk('s3')->put(
                $wmPath,
                file_get_contents($tempOut),
                ['ServerSideEncryption' => 'AES256', 'visibility' => 'private']
            );

            return $wmPath;

        } finally {
            // Nettoyage des fichiers temporaires
            @unlink($tempIn);
            @unlink($tempOut);
        }
    }

    /**
     * Génère un watermark personnalisé pour une consultation spécifique.
     * Inclut le nom et le rôle du demandeur pour traçabilité (forensic watermark).
     */
    public function applyForensicWatermark(
        PropertyDocument $document,
        User             $requester
    ): string {
        $pdfContent = Storage::disk($document->disk)->get($document->path);
        $tempIn     = sys_get_temp_dir() . '/' . Str::uuid() . '.pdf';
        $tempOut    = sys_get_temp_dir() . '/' . Str::uuid() . '_forensic.pdf';

        file_put_contents($tempIn, $pdfContent);

        try {
            $pdf = new Fpdi();
            $pageCount = $pdf->setSourceFile($tempIn);

            $accessInfo = sprintf(
                'Consulté par %s (%s) le %s — %s',
                $requester->full_name,
                $requester->roles->first()?->name ?? 'unknown',
                now()->format('d/m/Y à H:i'),
                request()->ip()
            );

            for ($i = 1; $i <= $pageCount; $i++) {
                $templateId = $pdf->importPage($i);
                $size       = $pdf->getTemplateSize($templateId);
                $pdf->AddPage($size['orientation'] ?? 'P', [$size['width'], $size['height']]);
                $pdf->useTemplate($templateId);

                // Bandeau d'identification en bas
                $pdf->SetFont('Helvetica', 'I', 6);
                $pdf->SetTextColor(100, 100, 100);
                $pdf->SetXY(5, $size['height'] - 5);
                $pdf->Cell($size['width'] - 10, 4, $accessInfo, 0, 0, 'C');
            }

            $pdf->Output($tempOut, 'F');

            // Stocker temporairement (30 min) pour le téléchargement
            $forensicPath = 'tmp/forensic/' . Str::uuid() . '.pdf';
            Storage::disk('s3')->put($forensicPath, file_get_contents($tempOut), [
                'ServerSideEncryption' => 'AES256',
                'visibility'           => 'private',
            ]);

            return Storage::disk('s3')->temporaryUrl($forensicPath, now()->addMinutes(30));

        } finally {
            @unlink($tempIn);
            @unlink($tempOut);
        }
    }
}


/**
 * Service d'analyse de conformité documentaire.
 * Calcule le score de complétude du dossier d'un bien et identifie les manques.
 */
class ComplianceService
{
    /**
     * Analyse le dossier documentaire d'un bien et met à jour le score.
     * Déclenché après chaque upload ou validation de document.
     */
    public function recalculate(Property $property): PropertyComplianceScore
    {
        // Récupérer tous les types requis pour ce type de listing
        $requiredTypes = DocumentType::forListingType($property->listing_type)
            ->where('is_required', true)
            ->get();

        // Récupérer les documents approuvés en dernière version
        $approvedDocs = PropertyDocument::where('property_id', $property->id)
            ->latestVersion()
            ->where('status', PropertyDocument::STATUS_APPROVED)
            ->whereNull('deleted_at')
            ->pluck('document_type_id')
            ->toArray();

        // Documents en attente (soumis mais pas encore validés)
        $pendingDocs = PropertyDocument::where('property_id', $property->id)
            ->latestVersion()
            ->where('status', PropertyDocument::STATUS_PENDING)
            ->pluck('document_type_id')
            ->toArray();

        // Documents expirés
        $expiredDocs = PropertyDocument::where('property_id', $property->id)
            ->latestVersion()
            ->where('status', PropertyDocument::STATUS_APPROVED)
            ->whereNotNull('expiry_date')
            ->where('expiry_date', '<', now())
            ->with('documentType:id,code,label')
            ->get()
            ->map(fn($d) => ['code' => $d->documentType->code, 'label' => $d->documentType->label])
            ->toArray();

        // Calcul des manquants
        $missingTypes = $requiredTypes->filter(function (DocumentType $type) use ($approvedDocs) {
            return ! in_array($type->id, $approvedDocs);
        });

        $missingDocuments = $missingTypes->map(fn($t) => [
            'code'        => $t->code,
            'label'       => $t->label,
            'is_pending'  => in_array($t->id, $pendingDocs), // soumis mais pas encore validé
        ])->values()->toArray();

        // Score : pourcentage de docs obligatoires approuvés
        $requiredCount  = $requiredTypes->count();
        $approvedCount  = $requiredTypes->filter(fn($t) => in_array($t->id, $approvedDocs))->count();
        $score          = $requiredCount > 0 ? (int) round(($approvedCount / $requiredCount) * 100) : 100;
        $isComplete     = $score === 100 && empty($expiredDocs);

        // Mise à jour ou création du score
        return PropertyComplianceScore::updateOrCreate(
            ['property_id' => $property->id],
            [
                'score'              => $score,
                'required_count'     => $requiredCount,
                'submitted_count'    => count(array_unique(array_merge($approvedDocs, $pendingDocs))),
                'approved_count'     => $approvedCount,
                'missing_documents'  => $missingDocuments,
                'expired_documents'  => $expiredDocs,
                'is_complete'        => $isComplete,
                'last_analyzed_at'   => now(),
            ]
        );
    }

    /**
     * Génère un rapport de conformité lisible pour le conseiller juridique.
     */
    public function getReport(Property $property): array
    {
        $score = PropertyComplianceScore::firstOrCreate(
            ['property_id' => $property->id],
            ['last_analyzed_at' => null]
        );

        // Recalcul si le score est périmé (> 1h)
        if (! $score->last_analyzed_at || $score->last_analyzed_at->diffInHours(now()) > 1) {
            $score = $this->recalculate($property);
        }

        // Récupérer tous les documents avec leur statut
        $documents = PropertyDocument::where('property_id', $property->id)
            ->latestVersion()
            ->with('documentType:id,code,label,is_required')
            ->get()
            ->map(fn($d) => [
                'document_type'    => $d->documentType->label,
                'code'             => $d->documentType->code,
                'is_required'      => $d->documentType->is_required,
                'status'           => $d->status,
                'version'          => $d->version,
                'uploaded_at'      => $d->created_at->format('d/m/Y'),
                'expiry_date'      => $d->expiry_date?->format('d/m/Y'),
                'is_expired'       => $d->is_expired,
                'integrity_ok'     => $d->verifyIntegrity(),
            ]);

        return [
            'property_id'       => $property->id,
            'property_title'    => $property->title,
            'score'             => $score->score,
            'is_complete'       => $score->is_complete,
            'required_count'    => $score->required_count,
            'approved_count'    => $score->approved_count,
            'missing_documents' => $score->missing_documents,
            'expired_documents' => $score->expired_documents,
            'documents'         => $documents,
            'recommendation'    => $this->generateRecommendation($score),
            'analyzed_at'       => $score->last_analyzed_at?->toIso8601String(),
        ];
    }

    /**
     * Génère une recommandation textuelle selon le score.
     */
    private function generateRecommendation(PropertyComplianceScore $score): string
    {
        return match (true) {
            $score->score === 100 && empty($score->expired_documents)
                => 'Dossier complet. Tous les documents requis sont présents et valides.',
            $score->score >= 80
                => 'Dossier presque complet. Quelques documents mineurs manquants.',
            $score->score >= 50
                => 'Dossier incomplet. Plusieurs documents obligatoires sont manquants.',
            default
                => 'Dossier très incomplet. La validation juridique ne peut pas débuter.',
        };
    }
}
