<?php

namespace App\Services\Analytics;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Color;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/**
 * Service d'export Excel pour les rapports analytics.
 * Génère des fichiers .xlsx professionnels avec PhpSpreadsheet.
 */
class ExcelExportService
{
    // Couleurs de la charte graphique
    private const COLOR_PRIMARY  = '1E3A8A'; // bleu foncé
    private const COLOR_ACCENT   = '3B82F6'; // bleu moyen
    private const COLOR_SUCCESS  = '10B981'; // vert
    private const COLOR_WARNING  = 'F59E0B'; // amber
    private const COLOR_BG_LIGHT = 'EFF6FF'; // bleu très clair
    private const COLOR_WHITE    = 'FFFFFF';
    private const COLOR_GRAY     = 'F1F5F9';

    /**
     * Génère un rapport financier complet en Excel.
     */
    public function generateFinancialReport(Carbon $from, Carbon $to): string
    {
        $spreadsheet = new Spreadsheet();

        // ── Feuille 1 : Résumé financier ──────────────────────────────────
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Résumé financier');
        $this->applyPageHeader($sheet, "Rapport Financier", $from, $to);

        // Métriques clés (ligne 6)
        $metrics = $this->getFinancialMetrics($from, $to);
        $row = 6;
        $this->writeSectionHeader($sheet, $row++, 'MÉTRIQUES CLÉS');

        $this->writeKpiRow($sheet, $row++, 'Volume total des transactions', number_format($metrics['volume'], 0, ',', ' ') . ' XAF');
        $this->writeKpiRow($sheet, $row++, 'Commissions plateforme', number_format($metrics['commissions'], 0, ',', ' ') . ' XAF');
        $this->writeKpiRow($sheet, $row++, 'Nombre de transactions', $metrics['count']);
        $this->writeKpiRow($sheet, $row++, 'Taux d\'échec', $metrics['failure_rate'] . '%');
        $this->writeKpiRow($sheet, $row++, 'Panier moyen', number_format($metrics['avg_transaction'], 0, ',', ' ') . ' XAF');
        $row++;

        // Tableau détaillé par jour
        $this->writeSectionHeader($sheet, $row++, 'ÉVOLUTION QUOTIDIENNE');
        $headers = ['Date', 'Transactions', 'Volume (XAF)', 'Commissions (XAF)', 'Échecs'];
        $this->writeTableHeader($sheet, $row++, $headers);

        $daily = $this->getDailyRevenue($from, $to);
        foreach ($daily as $d) {
            $sheet->setCellValue("A{$row}", $d->date);
            $sheet->setCellValue("B{$row}", $d->count);
            $sheet->setCellValue("C{$row}", $d->volume);
            $sheet->setCellValue("D{$row}", $d->commissions);
            $sheet->setCellValue("E{$row}", $d->failures);
            $sheet->getStyle("C{$row}:D{$row}")->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_NUMBER_COMMA_SEPARATED1);

            if ($row % 2 === 0) {
                $sheet->getStyle("A{$row}:E{$row}")->getFill()
                    ->setFillType(Fill::FILL_SOLID)
                    ->getStartColor()->setARGB('FF' . self::COLOR_GRAY);
            }
            $row++;
        }

        // Totaux
        $this->writeTotalRow($sheet, $row, count($daily) + 1, ['B', 'C', 'D', 'E']);

        // ── Feuille 2 : Transactions détaillées ───────────────────────────
        $txSheet = $spreadsheet->createSheet();
        $txSheet->setTitle('Transactions');
        $this->applyPageHeader($txSheet, "Détail des Transactions", $from, $to);

        $txRow = 6;
        $txHeaders = ['Référence', 'Date', 'Provider', 'Type', 'Acheteur', 'Vendeur', 'Bien', 'Ville', 'Montant', 'Commission', 'Net', 'Statut'];
        $this->writeTableHeader($txSheet, $txRow++, $txHeaders);

        $transactions = \App\Models\PaymentTransaction::completed()
            ->whereBetween('completed_at', [$from, $to])
            ->with(['payer', 'payee', 'reservation.property'])
            ->orderBy('completed_at')
            ->get();

        foreach ($transactions as $tx) {
            $txSheet->setCellValue("A{$txRow}", $tx->reference);
            $txSheet->setCellValue("B{$txRow}", $tx->completed_at->format('d/m/Y H:i'));
            $txSheet->setCellValue("C{$txRow}", $this->providerLabel($tx->provider));
            $txSheet->setCellValue("D{$txRow}", $tx->type);
            $txSheet->setCellValue("E{$txRow}", $tx->payer->full_name);
            $txSheet->setCellValue("F{$txRow}", $tx->payee->full_name);
            $txSheet->setCellValue("G{$txRow}", $tx->reservation?->property?->title ?? '-');
            $txSheet->setCellValue("H{$txRow}", $tx->reservation?->property?->city ?? '-');
            $txSheet->setCellValue("I{$txRow}", $tx->amount);
            $txSheet->setCellValue("J{$txRow}", $tx->platform_fee);
            $txSheet->setCellValue("K{$txRow}", $tx->net_amount);
            $txSheet->setCellValue("L{$txRow}", 'Complété');

            $txSheet->getStyle("I{$txRow}:K{$txRow}")
                ->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_NUMBER_COMMA_SEPARATED1);

            if ($txRow % 2 === 0) {
                $txSheet->getStyle("A{$txRow}:L{$txRow}")->getFill()
                    ->setFillType(Fill::FILL_SOLID)
                    ->getStartColor()->setARGB('FF' . self::COLOR_GRAY);
            }
            $txRow++;
        }

        // Ajuster les largeurs de colonnes
        foreach (['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H', 'I', 'J', 'K', 'L'] as $col) {
            $txSheet->getColumnDimension($col)->setAutoSize(true);
        }

        // ── Feuille 3 : Biens immobiliers ─────────────────────────────────
        $propSheet = $spreadsheet->createSheet();
        $propSheet->setTitle('Biens publiés');
        $this->applyPageHeader($propSheet, "Rapport des Biens", $from, $to);

        $propRow = 6;
        $propHeaders = ['Titre', 'Type', 'Catégorie', 'Ville', 'Prix (XAF)', 'Statut', 'Vues', 'Favoris', 'Réservations', 'Publié le'];
        $this->writeTableHeader($propSheet, $propRow++, $propHeaders);

        $properties = \App\Models\Property::withTrashed(false)
            ->whereBetween('created_at', [$from->startOfDay(), $to->endOfDay()])
            ->with(['category', 'analytics'])
            ->orderByDesc('created_at')
            ->get();

        foreach ($properties as $prop) {
            $propSheet->setCellValue("A{$propRow}", $prop->title);
            $propSheet->setCellValue("B{$propRow}", $prop->listing_type === 'sale' ? 'Vente' : 'Location');
            $propSheet->setCellValue("C{$propRow}", $prop->category->name ?? '-');
            $propSheet->setCellValue("D{$propRow}", $prop->city);
            $propSheet->setCellValue("E{$propRow}", $prop->price);
            $propSheet->setCellValue("F{$propRow}", ucfirst($prop->status));
            $propSheet->setCellValue("G{$propRow}", $prop->views_count);
            $propSheet->setCellValue("H{$propRow}", $prop->favorites_count);
            $propSheet->setCellValue("I{$propRow}", $prop->analytics?->reservations_count ?? 0);
            $propSheet->setCellValue("J{$propRow}", $prop->published_at?->format('d/m/Y') ?? '-');

            $propSheet->getStyle("E{$propRow}")
                ->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_NUMBER_COMMA_SEPARATED1);

            if ($propRow % 2 === 0) {
                $propSheet->getStyle("A{$propRow}:J{$propRow}")->getFill()
                    ->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FF' . self::COLOR_GRAY);
            }
            $propRow++;
        }

        foreach (['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H', 'I', 'J'] as $col) {
            $propSheet->getColumnDimension($col)->setAutoSize(true);
        }

        // Revenir sur la première feuille
        $spreadsheet->setActiveSheetIndex(0);

        // Écrire le fichier
        $filename = 'rapport_analytics_' . $from->format('Ymd') . '_' . $to->format('Ymd') . '.xlsx';
        $path     = storage_path("app/exports/{$filename}");

        if (! is_dir(dirname($path))) {
            mkdir(dirname($path), 0755, true);
        }

        $writer = new Xlsx($spreadsheet);
        $writer->save($path);

        return $path;
    }

    // =========================================================================
    // MÉTHODES PRIVÉES — Formatage
    // =========================================================================

    private function applyPageHeader(\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet, string $title, Carbon $from, Carbon $to): void
    {
        $sheet->mergeCells('A1:L1');
        $sheet->setCellValue('A1', strtoupper(config('app.name') . ' — ' . $title));
        $sheet->getStyle('A1')->applyFromArray([
            'font'      => ['bold' => true, 'size' => 16, 'color' => ['argb' => 'FF' . self::COLOR_WHITE]],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FF' . self::COLOR_PRIMARY]],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(40);

        $sheet->mergeCells('A2:L2');
        $sheet->setCellValue('A2', "Période : " . $from->format('d/m/Y') . " → " . $to->format('d/m/Y') . "  |  Généré le " . now()->format('d/m/Y à H:i'));
        $sheet->getStyle('A2')->applyFromArray([
            'font'      => ['italic' => true, 'size' => 10, 'color' => ['argb' => 'FF64748B']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ]);
    }

    private function writeSectionHeader(\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet, int $row, string $title): void
    {
        $sheet->mergeCells("A{$row}:E{$row}");
        $sheet->setCellValue("A{$row}", $title);
        $sheet->getStyle("A{$row}")->applyFromArray([
            'font'      => ['bold' => true, 'size' => 11, 'color' => ['argb' => 'FF' . self::COLOR_WHITE]],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FF' . self::COLOR_ACCENT]],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_LEFT, 'indent' => 1],
        ]);
        $sheet->getRowDimension($row)->setRowHeight(22);
    }

    private function writeKpiRow(\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet, int $row, string $label, mixed $value): void
    {
        $sheet->setCellValue("A{$row}", $label);
        $sheet->setCellValue("B{$row}", $value);
        $sheet->getStyle("A{$row}")->getFont()->setSize(10);
        $sheet->getStyle("B{$row}")->applyFromArray([
            'font'      => ['bold' => true, 'size' => 11],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_RIGHT],
        ]);
    }

    private function writeTableHeader(\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet, int $row, array $headers): void
    {
        $col = 'A';
        foreach ($headers as $header) {
            $sheet->setCellValue("{$col}{$row}", $header);
            $col++;
        }
        $lastCol = chr(ord('A') + count($headers) - 1);
        $sheet->getStyle("A{$row}:{$lastCol}{$row}")->applyFromArray([
            'font'      => ['bold' => true, 'size' => 10, 'color' => ['argb' => 'FF' . self::COLOR_WHITE]],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FF' . self::COLOR_PRIMARY]],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
            'borders'   => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => 'FF' . self::COLOR_PRIMARY]]],
        ]);
        $sheet->getRowDimension($row)->setRowHeight(20);
    }

    private function writeTotalRow(\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet, int $row, int $startRow, array $cols): void
    {
        $sheet->setCellValue("A{$row}", 'TOTAL');
        foreach ($cols as $col) {
            $end = $row - 1;
            $sheet->setCellValue("{$col}{$row}", "=SUM({$col}{$startRow}:{$col}{$end})");
        }
        $lastCol = end($cols);
        $sheet->getStyle("A{$row}:{$lastCol}{$row}")->applyFromArray([
            'font' => ['bold' => true, 'size' => 10],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FF' . self::COLOR_BG_LIGHT]],
        ]);
    }

    private function getFinancialMetrics(Carbon $from, Carbon $to): array
    {
        $base = \App\Models\PaymentTransaction::completed()->whereBetween('completed_at', [$from, $to]);
        $failed = \App\Models\PaymentTransaction::where('status', 'failed')->whereBetween('failed_at', [$from, $to])->count();
        $total  = \App\Models\PaymentTransaction::whereBetween('created_at', [$from, $to])->count();

        return [
            'volume'          => (float) $base->sum('amount'),
            'commissions'     => (float) $base->sum('platform_fee'),
            'count'           => $base->count(),
            'avg_transaction' => (float) ($base->avg('amount') ?? 0),
            'failure_rate'    => $total > 0 ? round(($failed / $total) * 100, 1) : 0,
        ];
    }

    private function getDailyRevenue(Carbon $from, Carbon $to)
    {
        return \App\Models\PaymentTransaction::completed()
            ->whereBetween('completed_at', [$from, $to])
            ->selectRaw("
                DATE(completed_at) as date,
                COUNT(*) as count,
                SUM(amount) as volume,
                SUM(platform_fee) as commissions,
                SUM(CASE WHEN status = 'failed' THEN 1 ELSE 0 END) as failures
            ")
            ->groupByRaw('DATE(completed_at)')
            ->orderBy('date')
            ->get();
    }

    private function providerLabel(string $provider): string
    {
        return match ($provider) {
            'mtn_momo'      => 'MTN Mobile Money',
            'orange_money'  => 'Orange Money',
            'bank_transfer' => 'Virement bancaire',
            'escrow'        => 'Escrow',
            default         => ucfirst($provider),
        };
    }
}
