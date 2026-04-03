<?php

namespace App\Services\Payment;

use App\Models\PaymentTransaction;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Service de génération de reçus PDF.
 * Produit des reçus professionnels avec FPDF et les stocke sur S3.
 */
class ReceiptService
{
    /**
     * Génère un reçu PDF pour une transaction complétée.
     * Stocke le fichier sur S3 et met à jour la transaction.
     */
    public function generate(PaymentTransaction $transaction): string
    {
        $reservation = $transaction->reservation->load('property', 'buyer');
        $property    = $reservation->property;
        $payer       = $transaction->payer;

        $pdf = new \FPDF('P', 'mm', 'A4');
        $pdf->AddPage();
        $pdf->SetMargins(20, 20, 20);

        // ── En-tête ────────────────────────────────────────────────────────
        $pdf->SetFont('Helvetica', 'B', 20);
        $pdf->SetTextColor(30, 58, 138); // bleu foncé
        $pdf->Cell(0, 12, strtoupper(config('app.name')), 0, 1, 'C');

        $pdf->SetFont('Helvetica', '', 10);
        $pdf->SetTextColor(100, 100, 100);
        $pdf->Cell(0, 6, 'Plateforme immobilière africaine', 0, 1, 'C');
        $pdf->Cell(0, 6, config('app.url'), 0, 1, 'C');
        $pdf->Ln(8);

        // Ligne de séparation
        $pdf->SetDrawColor(200, 200, 200);
        $pdf->Line(20, $pdf->GetY(), 190, $pdf->GetY());
        $pdf->Ln(8);

        // ── Titre reçu ─────────────────────────────────────────────────────
        $pdf->SetFont('Helvetica', 'B', 14);
        $pdf->SetTextColor(0, 0, 0);
        $pdf->Cell(0, 10, 'REÇU DE PAIEMENT', 0, 1, 'C');
        $pdf->Ln(4);

        // ── Informations de la transaction ─────────────────────────────────
        $pdf->SetFont('Helvetica', 'B', 10);
        $pdf->SetFillColor(240, 245, 255);
        $pdf->Rect(20, $pdf->GetY(), 170, 30, 'F');
        $pdf->Ln(4);

        $this->row($pdf, 'Référence',         $transaction->reference, 3);
        $this->row($pdf, 'Date',               $transaction->completed_at->format('d/m/Y à H:i'), 3);
        $this->row($pdf, 'Mode de paiement',   $this->providerLabel($transaction->provider), 3);
        $this->row($pdf, 'Statut',             'PAYÉ ✓', 3);
        $pdf->Ln(8);

        // ── Bien immobilier ────────────────────────────────────────────────
        $pdf->SetFont('Helvetica', 'B', 11);
        $pdf->Cell(0, 8, 'DÉTAIL DU BIEN', 0, 1);
        $pdf->SetFont('Helvetica', '', 10);
        $this->row($pdf, 'Bien',        $property->title);
        $this->row($pdf, 'Adresse',     $property->address . ', ' . $property->city);
        $this->row($pdf, 'Type',        $property->listing_type === 'sale' ? 'Vente' : 'Location');
        $this->row($pdf, 'Réservation', $reservation->reference);
        $pdf->Ln(6);

        // ── Parties ────────────────────────────────────────────────────────
        $pdf->SetFont('Helvetica', 'B', 11);
        $pdf->Cell(0, 8, 'PARTIES', 0, 1);
        $pdf->SetFont('Helvetica', '', 10);
        $this->row($pdf, 'Acheteur/Locataire', $payer->full_name);
        $this->row($pdf, 'Vendeur/Propriétaire', $transaction->payee->full_name);
        $pdf->Ln(6);

        // ── Montants ───────────────────────────────────────────────────────
        $pdf->SetFont('Helvetica', 'B', 11);
        $pdf->Cell(0, 8, 'RÉCAPITULATIF FINANCIER', 0, 1);
        $pdf->SetFont('Helvetica', '', 10);
        $this->row($pdf, 'Montant payé',       number_format($transaction->amount, 0, ',', ' ') . ' ' . $transaction->currency);
        $this->row($pdf, 'Commission plateforme', number_format($transaction->platform_fee, 0, ',', ' ') . ' ' . $transaction->currency . ' (' . round($transaction->platform_fee / $transaction->amount * 100, 1) . '%)');
        $this->row($pdf, 'Montant net vendeur', number_format($transaction->net_amount, 0, ',', ' ') . ' ' . $transaction->currency);
        $pdf->Ln(10);

        // ── Montant total en gras ──────────────────────────────────────────
        $pdf->SetFont('Helvetica', 'B', 14);
        $pdf->SetFillColor(30, 58, 138);
        $pdf->SetTextColor(255, 255, 255);
        $pdf->Rect(20, $pdf->GetY(), 170, 14, 'F');
        $pdf->Cell(0, 14, 'TOTAL PAYÉ : ' . number_format($transaction->amount, 0, ',', ' ') . ' ' . $transaction->currency, 0, 1, 'C');
        $pdf->SetTextColor(0, 0, 0);
        $pdf->Ln(12);

        // ── Pied de page ───────────────────────────────────────────────────
        $pdf->SetFont('Helvetica', 'I', 8);
        $pdf->SetTextColor(150, 150, 150);
        $pdf->Line(20, $pdf->GetY(), 190, $pdf->GetY());
        $pdf->Ln(4);
        $pdf->Cell(0, 5, 'Ce document constitue un reçu officiel de paiement.', 0, 1, 'C');
        $pdf->Cell(0, 5, 'Référence transaction: ' . $transaction->reference . ' — Généré le ' . now()->format('d/m/Y'), 0, 1, 'C');

        // ── Stockage S3 ────────────────────────────────────────────────────
        $pdfContent = $pdf->Output('S'); // retourne en string
        $path = "transactions/{$transaction->id}/receipt.pdf";

        Storage::disk('s3')->put($path, $pdfContent, [
            'ServerSideEncryption' => 'AES256',
            'visibility'           => 'private',
            'ContentType'          => 'application/pdf',
        ]);

        $transaction->update([
            'receipt_path'          => $path,
            'receipt_generated_at'  => now(),
        ]);

        return $path;
    }

    /**
     * Génère une URL signée (15 min) pour télécharger le reçu.
     */
    public function getReceiptUrl(PaymentTransaction $transaction): string
    {
        if (! $transaction->receipt_path) {
            $this->generate($transaction);
            $transaction->refresh();
        }

        return Storage::disk('s3')->temporaryUrl($transaction->receipt_path, now()->addMinutes(15));
    }

    private function row(\FPDF $pdf, string $label, string $value, int $marginTop = 0): void
    {
        if ($marginTop) $pdf->Ln($marginTop);
        $pdf->SetFont('Helvetica', 'B', 9);
        $pdf->Cell(60, 6, $label . ' :', 0, 0);
        $pdf->SetFont('Helvetica', '', 9);
        $pdf->Cell(0, 6, $value, 0, 1);
    }

    private function providerLabel(string $provider): string
    {
        return match ($provider) {
            'mtn_momo'      => 'MTN Mobile Money',
            'orange_money'  => 'Orange Money',
            'bank_transfer' => 'Virement bancaire',
            'escrow'        => 'Compte séquestre (Escrow)',
            'manual'        => 'Paiement manuel',
            default         => ucfirst($provider),
        };
    }
}


/**
 * Service d'export comptable.
 * Génère des exports CSV et Excel pour la comptabilité.
 */
class ExportService
{
    /**
     * Exporte les transactions dans une plage de dates en CSV.
     */
    public function exportCsv(\Carbon\Carbon $from, \Carbon\Carbon $to, array $filters = []): string
    {
        $transactions = PaymentTransaction::completed()
            ->whereBetween('completed_at', [$from, $to])
            ->when($filters['provider'] ?? null, fn($q, $p) => $q->where('provider', $p))
            ->when($filters['type'] ?? null,     fn($q, $t) => $q->where('type', $t))
            ->with(['reservation.property', 'payer', 'payee'])
            ->orderBy('completed_at')
            ->get();

        $rows = [];
        $rows[] = implode(';', [
            'Référence', 'Date', 'Provider', 'Type', 'Acheteur', 'Vendeur',
            'Bien', 'Ville', 'Montant', 'Commission', 'Net', 'Devise',
        ]);

        foreach ($transactions as $tx) {
            $rows[] = implode(';', [
                $tx->reference,
                $tx->completed_at->format('d/m/Y H:i'),
                $tx->provider,
                $tx->type,
                $tx->payer->full_name,
                $tx->payee->full_name,
                $tx->reservation?->property?->title ?? '-',
                $tx->reservation?->property?->city ?? '-',
                number_format($tx->amount, 2, ',', ''),
                number_format($tx->platform_fee, 2, ',', ''),
                number_format($tx->net_amount, 2, ',', ''),
                $tx->currency,
            ]);
        }

        $filename = 'export_paiements_' . $from->format('Ymd') . '_' . $to->format('Ymd') . '.csv';
        $path     = "exports/{$filename}";
        $content  = "\xEF\xBB\xBF" . implode("\n", $rows); // BOM UTF-8 pour Excel

        Storage::disk('local')->put($path, $content);

        return storage_path('app/' . $path);
    }

    /**
     * Calcule les statistiques de revenus pour le dashboard admin.
     */
    public function getRevenueStats(\Carbon\Carbon $from, \Carbon\Carbon $to): array
    {
        $base = PaymentTransaction::completed()->whereBetween('completed_at', [$from, $to]);

        return [
            'total_volume'       => (float) $base->sum('amount'),
            'total_commissions'  => (float) $base->sum('platform_fee'),
            'total_transactions' => $base->count(),
            'by_provider'        => $base->groupBy('provider')
                                         ->selectRaw('provider, count(*) as count, sum(amount) as volume, sum(platform_fee) as commissions')
                                         ->get()
                                         ->keyBy('provider'),
            'by_type'            => $base->groupBy('type')
                                         ->selectRaw('type, count(*) as count, sum(amount) as volume')
                                         ->get()
                                         ->keyBy('type'),
            'daily_volume'       => $base->selectRaw("DATE(completed_at) as date, sum(amount) as volume, sum(platform_fee) as commissions")
                                         ->groupByRaw("DATE(completed_at)")
                                         ->orderBy('date')
                                         ->get(),
        ];
    }
}
