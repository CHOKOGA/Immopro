<?php

namespace App\Services\Analytics;

use App\Models\AnalyticsDailySnapshot;
use App\Models\PaymentTransaction;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Fill;

/**
 * Service de génération de rapports PDF et Excel.
 * Rapport mensuel admin, export propriétaire, données brutes.
 */
class ReportService
{
    // =========================================================================
    // RAPPORT PDF MENSUEL (ADMIN)
    // =========================================================================

    /**
     * Génère le rapport PDF mensuel pour l'admin.
     * Inclut KPIs, graphiques textuels et tableau des transactions.
     */
    public function generateMonthlyPdfReport(Carbon $month): string
    {
        $snapshots = AnalyticsDailySnapshot::whereYear('snapshot_date', $month->year)
            ->whereMonth('snapshot_date', $month->month)
            ->orderBy('snapshot_date')
            ->get();

        $pdf = new \FPDF('P', 'mm', 'A4');
        $pdf->SetMargins(15, 15, 15);
        $pdf->AddPage();

        // ── Page de titre ──────────────────────────────────────────────────
        $pdf->SetFont('Helvetica', 'B', 22);
        $pdf->SetTextColor(30, 58, 138);
        $pdf->Cell(0, 15, strtoupper(config('app.name')), 0, 1, 'C');
        $pdf->SetFont('Helvetica', '', 14);
        $pdf->SetTextColor(80, 80, 80);
        $pdf->Cell(0, 10, 'Rapport mensuel — ' . $month->translatedFormat('F Y'), 0, 1, 'C');
        $pdf->Cell(0, 6, 'Généré le ' . now()->format('d/m/Y à H:i'), 0, 1, 'C');
        $pdf->Ln(10);

        $this->pdfSectionTitle($pdf, '1. Résumé financier');

        $totalRevenue    = $snapshots->sum('revenue_total');
        $totalCommission = $snapshots->sum('revenue_commissions');
        $mtnRevenue      = $snapshots->sum('revenue_mtn_momo');
        $orangeRevenue   = $snapshots->sum('revenue_orange_money');
        $bankRevenue     = $snapshots->sum('revenue_bank_transfer');

        $this->pdfKpiRow($pdf, 'Chiffre d\'affaires total',   number_format($totalRevenue, 0, ',', ' ') . ' XAF');
        $this->pdfKpiRow($pdf, 'Commissions plateforme',       number_format($totalCommission, 0, ',', ' ') . ' XAF');
        $this->pdfKpiRow($pdf, 'Marge commission',             round($totalRevenue > 0 ? $totalCommission / $totalRevenue * 100 : 0, 1) . '%');
        $this->pdfKpiRow($pdf, '↳ MTN Mobile Money',          number_format($mtnRevenue, 0, ',', ' ') . ' XAF');
        $this->pdfKpiRow($pdf, '↳ Orange Money',              number_format($orangeRevenue, 0, ',', ' ') . ' XAF');
        $this->pdfKpiRow($pdf, '↳ Virement bancaire',         number_format($bankRevenue, 0, ',', ' ') . ' XAF');
        $pdf->Ln(6);

        $this->pdfSectionTitle($pdf, '2. Biens immobiliers');
        $this->pdfKpiRow($pdf, 'Soumis à validation',         $snapshots->sum('properties_submitted'));
        $this->pdfKpiRow($pdf, 'Publiés',                     $snapshots->sum('properties_published'));
        $this->pdfKpiRow($pdf, 'Vendus',                      $snapshots->sum('properties_sold'));
        $this->pdfKpiRow($pdf, 'Réservations créées',         $snapshots->sum('total_reservations'));
        $pdf->Ln(6);

        $this->pdfSectionTitle($pdf, '3. Workflow juridique');
        $total    = $snapshots->sum('reviews_submitted');
        $approved = $snapshots->sum('reviews_approved');
        $rejected = $snapshots->sum('reviews_rejected');
        $breached = $snapshots->sum('reviews_sla_breached');
        $avgHours = $snapshots->average('avg_review_hours');

        $this->pdfKpiRow($pdf, 'Dossiers soumis',             $total);
        $this->pdfKpiRow($pdf, 'Approuvés',                   $approved . ($total ? ' (' . round($approved/$total*100).'%)' : ''));
        $this->pdfKpiRow($pdf, 'Rejetés',                     $rejected);
        $this->pdfKpiRow($pdf, 'SLA dépassés',                $breached);
        $this->pdfKpiRow($pdf, 'Durée moyenne de révision',   round($avgHours, 1) . 'h');
        $pdf->Ln(6);

        $this->pdfSectionTitle($pdf, '4. Engagement utilisateurs');
        $this->pdfKpiRow($pdf, 'Vues de biens',               number_format($snapshots->sum('total_views'), 0, ',', ' '));
        $this->pdfKpiRow($pdf, 'Visites planifiées',          $snapshots->sum('total_visits_planned'));
        $this->pdfKpiRow($pdf, 'Nouveaux utilisateurs',       $snapshots->sum('new_users'));
        $avgConv = $snapshots->average('conversion_rate');
        $this->pdfKpiRow($pdf, 'Taux de conversion (vues→rés.)', round($avgConv * 100, 2) . '%');

        // ── Tableau des top transactions ───────────────────────────────────
        $pdf->AddPage();
        $this->pdfSectionTitle($pdf, '5. Top 10 transactions du mois');

        $transactions = PaymentTransaction::completed()
            ->whereMonth('completed_at', $month->month)
            ->whereYear('completed_at', $month->year)
            ->orderByDesc('amount')
            ->limit(10)
            ->with('reservation.property:id,title,city', 'payer:id,first_name,last_name')
            ->get();

        // En-têtes tableau
        $pdf->SetFont('Helvetica', 'B', 8);
        $pdf->SetFillColor(30, 58, 138);
        $pdf->SetTextColor(255, 255, 255);
        $pdf->Cell(35, 7, 'Référence', 1, 0, 'C', true);
        $pdf->Cell(50, 7, 'Bien',      1, 0, 'C', true);
        $pdf->Cell(30, 7, 'Acheteur',  1, 0, 'C', true);
        $pdf->Cell(25, 7, 'Provider',  1, 0, 'C', true);
        $pdf->Cell(35, 7, 'Montant',   1, 1, 'C', true);

        $pdf->SetFont('Helvetica', '', 8);
        $pdf->SetTextColor(0, 0, 0);
        foreach ($transactions as $i => $tx) {
            $fill = $i % 2 === 0;
            $pdf->SetFillColor(245, 247, 255);
            $pdf->Cell(35, 6, $tx->reference, 1, 0, 'L', $fill);
            $pdf->Cell(50, 6, substr($tx->reservation?->property?->title ?? '-', 0, 25), 1, 0, 'L', $fill);
            $pdf->Cell(30, 6, $tx->payer->first_name . ' ' . substr($tx->payer->last_name, 0, 1) . '.', 1, 0, 'L', $fill);
            $pdf->Cell(25, 6, str_replace('_', ' ', $tx->provider), 1, 0, 'C', $fill);
            $pdf->Cell(35, 6, number_format($tx->amount, 0, ',', ' ') . ' XAF', 1, 1, 'R', $fill);
        }

        // ── Stocker sur S3 ─────────────────────────────────────────────────
        $filename = 'rapport-mensuel-' . $month->format('Y-m') . '.pdf';
        $path     = "reports/{$filename}";
        Storage::disk('s3')->put($path, $pdf->Output('S'), [
            'ServerSideEncryption' => 'AES256',
            'visibility'           => 'private',
        ]);

        return Storage::disk('s3')->temporaryUrl($path, now()->addHour());
    }

    // =========================================================================
    // EXPORT EXCEL PROPRIÉTAIRE
    // =========================================================================

    /**
     * Exporte les données de performance d'un propriétaire en Excel.
     */
    public function generateOwnerExcelExport(User $owner, Carbon $from, Carbon $to): string
    {
        $spreadsheet = new Spreadsheet();
        $sheet       = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Performance');

        // ── En-tête ────────────────────────────────────────────────────────
        $headers = ['Date', 'Bien', 'Ville', 'Vues', 'Visiteurs uniques', 'Favoris', 'Visites', 'Réservations'];
        foreach ($headers as $col => $header) {
            $cell = chr(65 + $col) . '1';
            $sheet->setCellValue($cell, $header);
            $sheet->getStyle($cell)->getFont()->setBold(true);
            $sheet->getStyle($cell)->getFill()
                ->setFillType(Fill::FILL_SOLID)
                ->getStartColor()->setRGB('1E3A8A');
            $sheet->getStyle($cell)->getFont()->getColor()->setRGB('FFFFFF');
        }

        // ── Données ────────────────────────────────────────────────────────
        $snapshots = AnalyticsPropertySnapshot::forOwner($owner->id)
            ->whereBetween('snapshot_date', [$from->toDateString(), $to->toDateString()])
            ->with('property:id,title,city')
            ->orderBy('snapshot_date')
            ->get();

        $row = 2;
        foreach ($snapshots as $snap) {
            $sheet->setCellValue("A{$row}", $snap->snapshot_date->format('d/m/Y'));
            $sheet->setCellValue("B{$row}", $snap->property?->title ?? '-');
            $sheet->setCellValue("C{$row}", $snap->property?->city ?? '-');
            $sheet->setCellValue("D{$row}", $snap->views_count);
            $sheet->setCellValue("E{$row}", $snap->unique_visitors);
            $sheet->setCellValue("F{$row}", $snap->favorites_added);
            $sheet->setCellValue("G{$row}", $snap->visits_requested);
            $sheet->setCellValue("H{$row}", $snap->reservations_count);

            // Ligne alternée
            if ($row % 2 === 0) {
                $sheet->getStyle("A{$row}:H{$row}")->getFill()
                    ->setFillType(Fill::FILL_SOLID)
                    ->getStartColor()->setRGB('F0F4FF');
            }
            $row++;
        }

        // Largeur automatique des colonnes
        foreach (range('A', 'H') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        // ── Sauvegarder et retourner le chemin ─────────────────────────────
        $filename = "performance-{$owner->id}-{$from->format('Ymd')}-{$to->format('Ymd')}.xlsx";
        $path     = sys_get_temp_dir() . '/' . $filename;

        $writer = new Xlsx($spreadsheet);
        $writer->save($path);

        return $path;
    }

    // =========================================================================
    // HELPERS PRIVÉS PDF
    // =========================================================================

    private function pdfSectionTitle(\FPDF $pdf, string $title): void
    {
        $pdf->SetFont('Helvetica', 'B', 11);
        $pdf->SetTextColor(30, 58, 138);
        $pdf->Cell(0, 8, $title, 0, 1);
        $pdf->SetDrawColor(200, 210, 240);
        $pdf->Line(15, $pdf->GetY(), 195, $pdf->GetY());
        $pdf->Ln(2);
        $pdf->SetTextColor(0, 0, 0);
    }

    private function pdfKpiRow(\FPDF $pdf, string $label, $value): void
    {
        $pdf->SetFont('Helvetica', '', 9);
        $pdf->Cell(90, 6, $label, 0, 0);
        $pdf->SetFont('Helvetica', 'B', 9);
        $pdf->Cell(0, 6, (string) $value, 0, 1);
    }
}
