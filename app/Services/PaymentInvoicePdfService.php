<?php

namespace App\Services;

use App\Models\PurchaseTransaction;
use Carbon\Carbon;

class PaymentInvoicePdfService
{
    public function __construct(private BudgetControlService $budget)
    {
    }

    /**
     * Converts integer Rupiah amount into Indonesian "Terbilang" text.
     */
    public function terbilang(int $number): string
    {
        if ($number === 0) {
            return 'Nol Rupiah';
        }

        $prefix = $number < 0 ? 'Minus ' : '';
        $words = trim($this->terbilangWords(abs($number)));
        $words = preg_replace('/\s+/', ' ', $words);

        return ucfirst($prefix . $words . ' Rupiah');
    }

    private function terbilangWords(int $n): string
    {
        $satuan = ['', 'Satu', 'Dua', 'Tiga', 'Empat', 'Lima', 'Enam', 'Tujuh', 'Delapan', 'Sembilan', 'Sepuluh', 'Sebelas'];

        if ($n < 12) {
            return $satuan[$n];
        }
        if ($n < 20) {
            return $this->terbilangWords($n - 10) . ' Belas';
        }
        if ($n < 100) {
            return trim($this->terbilangWords(intdiv($n, 10)) . ' Puluh ' . $this->terbilangWords($n % 10));
        }
        if ($n < 200) {
            return trim('Seratus ' . $this->terbilangWords($n - 100));
        }
        if ($n < 1000) {
            return trim($this->terbilangWords(intdiv($n, 100)) . ' Ratus ' . $this->terbilangWords($n % 100));
        }
        if ($n < 2000) {
            return trim('Seribu ' . $this->terbilangWords($n - 1000));
        }
        if ($n < 1000000) {
            return trim($this->terbilangWords(intdiv($n, 1000)) . ' Ribu ' . $this->terbilangWords($n % 1000));
        }
        if ($n < 1000000000) {
            return trim($this->terbilangWords(intdiv($n, 1000000)) . ' Juta ' . $this->terbilangWords($n % 1000000));
        }
        if ($n < 1000000000000) {
            return trim($this->terbilangWords(intdiv($n, 1000000000)) . ' Miliar ' . $this->terbilangWords($n % 1000000000));
        }

        return trim($this->terbilangWords(intdiv($n, 1000000000000)) . ' Triliun ' . $this->terbilangWords($n % 1000000000000));
    }

    public function formatDateID(?string $iso): string
    {
        if (!$iso) {
            return '-';
        }
        $parts = explode('-', substr($iso, 0, 10));
        if (count($parts) !== 3) {
            return $iso;
        }
        $months = [
            '01' => 'Jan', '02' => 'Feb', '03' => 'Mar', '04' => 'Apr',
            '05' => 'Mei', '06' => 'Jun', '07' => 'Jul', '08' => 'Agu',
            '09' => 'Sep', '10' => 'Okt', '11' => 'Nov', '12' => 'Des',
        ];
        $m = $months[$parts[1]] ?? $parts[1];
        return "{$parts[2]} {$m} {$parts[0]}";
    }

    /**
     * Normalized data structure shared between HTML preview & PDF download.
     */
    public function buildDocumentData(PurchaseTransaction $tx): array
    {
        $tx->loadMissing(['branch', 'supplier', 'payments']);

        $isLunas = $tx->status === PurchaseTransaction::STATUS_LUNAS;
        $amount = (int) $tx->amount;
        $paidAmount = $isLunas ? $amount : (int) $tx->paid_amount;
        $outstanding = $isLunas ? 0 : max(0, $amount - $paidAmount);

        $payments = $tx->payments->map(fn ($p) => [
            'date' => $this->formatDateID($p->payment_date),
            'method' => $p->method ?: '-',
            'note' => $p->note ?: '-',
            'amount' => (int) $p->amount,
            'amountFormatted' => $this->budget->formatRupiah((int) $p->amount, true),
        ])->values()->all();

        if ($isLunas && empty($payments)) {
            $payments[] = [
                'date' => $this->formatDateID($tx->paid_date ?: $tx->po_date),
                'method' => $tx->payment_method ?: 'Transfer Bank',
                'note' => 'Pelunasan penuh faktur',
                'amount' => $amount,
                'amountFormatted' => $this->budget->formatRupiah($amount, true),
            ];
        }

        $docCode = $tx->invoice_number ?: $tx->po_number;
        $safeCode = preg_replace('/[^A-Za-z0-9_-]/', '_', $docCode);
        $fileSuffix = $isLunas ? '_LUNAS' : '';

        return [
            'tx' => $tx,
            'isLunas' => $isLunas,
            'isPartial' => !$isLunas && $paidAmount > 0,
            'docTitle' => $isLunas ? 'FAKTUR PEMBAYARAN & TANDA LUNAS' : 'FAKTUR PEMBAYARAN',
            'docNumber' => $tx->invoice_number ?: '-',
            'poNumber' => $tx->po_number,
            'poDate' => $this->formatDateID($tx->po_date),
            'sjNumber' => $tx->sj_number ?: '-',
            'sjDate' => $this->formatDateID($tx->sj_date),
            'invoiceDate' => $this->formatDateID($tx->invoice_date),
            'dueDate' => $this->formatDateID($tx->due_date),
            'paidDate' => $this->formatDateID($tx->paid_date),
            'paymentMethod' => $tx->payment_method ?: ($payments[count($payments) - 1]['method'] ?? '-'),
            'statusLabel' => BudgetControlService::STATUS_LABELS[$tx->status] ?? $tx->status,
            'branch' => [
                'name' => $tx->branch?->name ?? 'SNAPRINT',
                'code' => $tx->branch?->code ?? 'PUSAT',
                'address' => $tx->branch?->address ?? 'Snaprint Digital Printing',
                'phone' => $tx->branch?->phone ?? '-',
            ],
            'supplier' => [
                'name' => $tx->supplier?->name ?? '-',
                'pic' => $tx->supplier?->pic ?? '-',
                'phone' => $tx->supplier?->phone ?? '-',
                'topDays' => (int) ($tx->supplier?->top_days ?? 0),
            ],
            'item' => [
                'desc' => $tx->item_desc,
                'category' => $tx->category_name,
                'qty' => rtrim(rtrim(number_format((float) $tx->qty, 2, ',', '.'), '0'), ','),
                'unit' => $tx->unit,
            ],
            'amount' => $amount,
            'amountFormatted' => $this->budget->formatRupiah($amount, true),
            'paidAmount' => $paidAmount,
            'paidAmountFormatted' => $this->budget->formatRupiah($paidAmount, true),
            'outstanding' => $outstanding,
            'outstandingFormatted' => $this->budget->formatRupiah($outstanding, true),
            'terbilang' => $this->terbilang($isLunas ? $paidAmount : $amount),
            'payments' => $payments,
            'notes' => $tx->notes ?: '',
            'printedAt' => Carbon::now('Asia/Jakarta')->format('d/m/Y H:i') . ' WIB',
            'filename' => "Faktur_Pembayaran_{$safeCode}{$fileSuffix}.pdf",
        ];
    }

    /**
     * Generates a genuine A4 PDF document (PDF 1.4, pure PHP, zero external dependencies).
     */
    public function generatePdf(PurchaseTransaction $tx): string
    {
        $d = $this->buildDocumentData($tx);
        $pageW = 595.28;
        $pageH = 841.89;
        $left = 40.0;
        $right = $pageW - 40.0;
        $contentW = $right - $left;

        $ops = [];
        $py = fn (float $yFromTop): float => $pageH - $yFromTop;

        // Helper closures for PDF drawing primitives
        $setFillRgb = function (float $r, float $g, float $b) use (&$ops): void {
            $ops[] = sprintf('%.3f %.3f %.3f rg', $r / 255, $g / 255, $b / 255);
        };
        $setStrokeRgb = function (float $r, float $g, float $b) use (&$ops): void {
            $ops[] = sprintf('%.3f %.3f %.3f RG', $r / 255, $g / 255, $b / 255);
        };
        $fillRect = function (float $x, float $yTop, float $w, float $h) use (&$ops, $py): void {
            $ops[] = sprintf('%.2f %.2f %.2f %.2f re f', $x, $py($yTop + $h), $w, $h);
        };
        $strokeRect = function (float $x, float $yTop, float $w, float $h, float $lw = 0.7) use (&$ops, $py): void {
            $ops[] = sprintf('%.2f w %.2f %.2f %.2f %.2f re S', $lw, $x, $py($yTop + $h), $w, $h);
        };
        $drawLine = function (float $x1, float $y1, float $x2, float $y2, float $lw = 0.7) use (&$ops, $py): void {
            $ops[] = sprintf('%.2f w %.2f %.2f m %.2f %.2f l S', $lw, $x1, $py($y1), $x2, $py($y2));
        };
        $drawText = function (string $text, float $x, float $yTop, string $font = 'F1', float $size = 9.5, string $align = 'L') use (&$ops, $py): void {
            $clean = $this->sanitizePdfText($text);
            $textW = $this->estimateTextWidth($clean, $font, $size);
            $drawX = $x;
            if ($align === 'R') {
                $drawX = $x - $textW;
            } elseif ($align === 'C') {
                $drawX = $x - ($textW / 2);
            }
            $escaped = $this->escapePdfString($clean);
            $ops[] = sprintf('BT /%s %.2f Tf %.2f %.2f Td (%s) Tj ET', $font, $size, $drawX, $py($yTop), $escaped);
        };

        // Top Accent Strip (Snaprint Royal Blue)
        $setFillRgb(0, 68, 168);
        $fillRect(0, 0, $pageW, 8);

        // Vector Snaprint Circular Emblem (Top Left)
        $cx = $left + 21;
        $cy = $py(54);
        $r = 21;
        $k = 0.55228475 * $r;
        $setFillRgb(0, 68, 168);
        $ops[] = sprintf(
            '%.2f %.2f m %.2f %.2f %.2f %.2f %.2f %.2f c %.2f %.2f %.2f %.2f %.2f %.2f c %.2f %.2f %.2f %.2f %.2f %.2f c %.2f %.2f %.2f %.2f %.2f %.2f c f',
            $cx + $r, $cy,
            $cx + $r, $cy + $k, $cx + $k, $cy + $r, $cx, $cy + $r,
            $cx - $k, $cy + $r, $cx - $r, $cy + $k, $cx - $r, $cy,
            $cx - $r, $cy - $k, $cx - $k, $cy - $r, $cx, $cy - $r,
            $cx + $k, $cy - $r, $cx + $r, $cy - $k, $cx + $r, $cy
        );
        // White inner ring & bold S inside circle
        $setStrokeRgb(255, 255, 255);
        $rIn = 15.5;
        $kIn = 0.55228475 * $rIn;
        $ops[] = sprintf(
            '1.8 w %.2f %.2f m %.2f %.2f %.2f %.2f %.2f %.2f c %.2f %.2f %.2f %.2f %.2f %.2f c %.2f %.2f %.2f %.2f %.2f %.2f c %.2f %.2f %.2f %.2f %.2f %.2f c S',
            $cx + $rIn, $cy,
            $cx + $rIn, $cy + $kIn, $cx + $kIn, $cy + $rIn, $cx, $cy + $rIn,
            $cx - $kIn, $cy + $rIn, $cx - $rIn, $cy + $kIn, $cx - $rIn, $cy,
            $cx - $rIn, $cy - $kIn, $cx - $kIn, $cy - $rIn, $cx, $cy - $rIn,
            $cx + $kIn, $cy - $rIn, $cx + $rIn, $cy - $kIn, $cx + $rIn, $cy
        );
        $setFillRgb(255, 255, 255);
        $drawText('S', $cx, 62.5, 'F2', 23, 'C');

        // Company & Branch Header (Left)
        $setFillRgb(15, 23, 42);
        $drawText('SNAPRINT DIGITAL PRINTING', $left + 52, 44, 'F2', 14.5, 'L');
        $setFillRgb(71, 85, 105);
        $drawText("Cabang: {$d['branch']['name']} ({$d['branch']['code']})", $left + 52, 58, 'F2', 9.2, 'L');
        $addrLine = $d['branch']['address'];
        if ($d['branch']['phone'] !== '-') {
            $addrLine .= '  |  Telp: ' . $d['branch']['phone'];
        }
        $drawText($addrLine, $left + 52, 70, 'F1', 8.5, 'L');

        // Document Title (Right)
        $setFillRgb(0, 68, 168);
        $drawText('FAKTUR PEMBAYARAN', $right, 44, 'F2', 14, 'R');
        if ($d['isLunas']) {
            $setFillRgb(21, 128, 61);
            $drawText('& TANDA BUKTI LUNAS', $right, 58, 'F2', 10, 'R');
        } else {
            $setFillRgb(180, 83, 9);
            $drawText('STATUS: ' . strtoupper($d['statusLabel']), $right, 58, 'F2', 9, 'R');
        }
        $setFillRgb(100, 116, 139);
        $drawText('Dicetak: ' . $d['printedAt'], $right, 70, 'F1', 8, 'R');

        // Header Divider Line
        $setStrokeRgb(203, 213, 225);
        $drawLine($left, 86, $right, 86, 1.0);

        // Info Cards Row (Left: Supplier, Right: Document Info)
        $y = 98;
        $boxH = 88;
        $colGap = 14;
        $colW = ($contentW - $colGap) / 2;

        // Left Card: Supplier
        $setFillRgb(248, 250, 252);
        $fillRect($left, $y, $colW, $boxH);
        $setStrokeRgb(226, 232, 240);
        $strokeRect($left, $y, $colW, $boxH, 0.7);

        $setFillRgb(100, 116, 139);
        $drawText('DIBAYARKAN KEPADA (SUPPLIER)', $left + 10, $y + 16, 'F2', 7.8, 'L');
        $setFillRgb(15, 23, 42);
        $drawText($this->truncateText($d['supplier']['name'], 34), $left + 10, $y + 32, 'F2', 11, 'L');
        $setFillRgb(71, 85, 105);
        $drawText('PIC / Sales : ' . $this->truncateText($d['supplier']['pic'], 32), $left + 10, $y + 48, 'F1', 8.8, 'L');
        $drawText('Telepon     : ' . $this->truncateText($d['supplier']['phone'], 32), $left + 10, $y + 62, 'F1', 8.8, 'L');
        $drawText('Term (TOP)  : ' . $d['supplier']['topDays'] . ' Hari', $left + 10, $y + 76, 'F1', 8.8, 'L');

        // Right Card: Document Reference
        $rx = $left + $colW + $colGap;
        $setFillRgb(248, 250, 252);
        $fillRect($rx, $y, $colW, $boxH);
        $setStrokeRgb(226, 232, 240);
        $strokeRect($rx, $y, $colW, $boxH, 0.7);

        $setFillRgb(100, 116, 139);
        $drawText('INFORMASI DOKUMEN', $rx + 10, $y + 16, 'F2', 7.8, 'L');

        $metaRows = [
            ['No. PO / Tgl', "{$d['poNumber']} ({$d['poDate']})"],
            ['No. Surat Jalan', "{$d['sjNumber']} ({$d['sjDate']})"],
            ['No. Faktur', "{$d['docNumber']} ({$d['invoiceDate']})"],
            ['Jatuh Tempo', $d['dueDate']],
        ];
        $my = $y + 32;
        foreach ($metaRows as [$label, $val]) {
            $setFillRgb(100, 116, 139);
            $drawText($label, $rx + 10, $my, 'F1', 8.5, 'L');
            $setFillRgb(15, 23, 42);
            $drawText($this->truncateText($val, 30), $rx + $colW - 10, $my, 'F2', 8.5, 'R');
            $my += 14.5;
        }

        // Section 1: Rincian Pembelian Bahan
        $y = $y + $boxH + 18;
        $setFillRgb(15, 23, 42);
        $drawText('RINCIAN PEMBELIAN BAHAN', $left, $y, 'F2', 9.5, 'L');
        $y += 8;

        // Table Header
        $headerH = 22;
        $setFillRgb(15, 23, 42);
        $fillRect($left, $y, $contentW, $headerH);
        $setFillRgb(255, 255, 255);
        $drawText('NO', $left + 12, $y + 14.5, 'F2', 8.2, 'C');
        $drawText('DESKRIPSI BAHAN & KATEGORI', $left + 32, $y + 14.5, 'F2', 8.2, 'L');
        $drawText('QTY', $right - 140, $y + 14.5, 'F2', 8.2, 'C');
        $drawText('NOMINAL (RP)', $right - 10, $y + 14.5, 'F2', 8.2, 'R');
        $y += $headerH;

        // Item Row
        $descLines = $this->wrapText($d['item']['desc'], 48);
        $rowH = max(34, 18 + (count($descLines) * 12));
        $setFillRgb(255, 255, 255);
        $fillRect($left, $y, $contentW, $rowH);
        $setStrokeRgb(226, 232, 240);
        $strokeRect($left, $y, $contentW, $rowH, 0.7);

        $setFillRgb(15, 23, 42);
        $drawText('1', $left + 12, $y + 16, 'F1', 9, 'C');
        $dy = $y + 15;
        foreach ($descLines as $line) {
            $drawText($line, $left + 32, $dy, 'F2', 9.2, 'L');
            $dy += 12;
        }
        $setFillRgb(100, 116, 139);
        $drawText('Kategori: ' . $d['item']['category'], $left + 32, $dy, 'F1', 8, 'L');

        $setFillRgb(15, 23, 42);
        $drawText("{$d['item']['qty']} {$d['item']['unit']}", $right - 140, $y + 16, 'F1', 9, 'C');
        $drawText($d['amountFormatted'], $right - 10, $y + 16, 'F2', 9.5, 'R');
        $y += $rowH + 16;

        // Section 2: Riwayat Pembayaran / Pelunasan
        $setFillRgb(15, 23, 42);
        $drawText('RIWAYAT PEMBAYARAN / PELUNASAN', $left, $y, 'F2', 9.5, 'L');
        $y += 8;

        $setFillRgb(241, 245, 249);
        $fillRect($left, $y, $contentW, 20);
        $setStrokeRgb(203, 213, 225);
        $strokeRect($left, $y, $contentW, 20, 0.7);

        $setFillRgb(51, 65, 85);
        $drawText('NO', $left + 12, $y + 13.5, 'F2', 8, 'C');
        $drawText('TANGGAL', $left + 32, $y + 13.5, 'F2', 8, 'L');
        $drawText('METODE BAYAR', $left + 115, $y + 13.5, 'F2', 8, 'L');
        $drawText('REFERENSI / CATATAN', $left + 225, $y + 13.5, 'F2', 8, 'L');
        $drawText('JUMLAH DIBAYAR', $right - 10, $y + 13.5, 'F2', 8, 'R');
        $y += 20;

        if (empty($d['payments'])) {
            $setFillRgb(255, 255, 255);
            $fillRect($left, $y, $contentW, 24);
            $setStrokeRgb(226, 232, 240);
            $strokeRect($left, $y, $contentW, 24, 0.7);
            $setFillRgb(100, 116, 139);
            $drawText('Belum ada pembayaran tercatat untuk faktur ini.', $left + ($contentW / 2), $y + 15.5, 'F3', 8.5, 'C');
            $y += 24;
        } else {
            foreach ($d['payments'] as $idx => $p) {
                $pRowH = 22;
                $setFillRgb(255, 255, 255);
                $fillRect($left, $y, $contentW, $pRowH);
                $setStrokeRgb(226, 232, 240);
                $strokeRect($left, $y, $contentW, $pRowH, 0.7);

                $setFillRgb(15, 23, 42);
                $drawText((string) ($idx + 1), $left + 12, $y + 14.5, 'F1', 8.5, 'C');
                $drawText($p['date'], $left + 32, $y + 14.5, 'F1', 8.5, 'L');
                $drawText($this->truncateText($p['method'], 20), $left + 115, $y + 14.5, 'F2', 8.5, 'L');
                $setFillRgb(71, 85, 105);
                $drawText($this->truncateText($p['note'], 32), $left + 225, $y + 14.5, 'F1', 8.2, 'L');
                $setFillRgb(21, 128, 61);
                $drawText($p['amountFormatted'], $right - 10, $y + 14.5, 'F2', 8.8, 'R');
                $y += $pRowH;
            }
        }

        // Section 3: Terbilang (Left) + Summary Totals (Right)
        $y += 16;
        $sumW = 220;
        $terbilangW = $contentW - $sumW - 14;
        $terbilangLines = $this->wrapText($d['terbilang'], 44);
        $summaryH = max(72, 34 + (count($terbilangLines) * 12));

        // Left: Terbilang Box
        $setFillRgb(248, 250, 252);
        $fillRect($left, $y, $terbilangW, $summaryH);
        $setStrokeRgb(203, 213, 225);
        $strokeRect($left, $y, $terbilangW, $summaryH, 0.7);

        $setFillRgb(100, 116, 139);
        $drawText('TERBILANG:', $left + 10, $y + 15, 'F2', 7.8, 'L');
        $setFillRgb(15, 23, 42);
        $ty = $y + 29;
        foreach ($terbilangLines as $line) {
            $drawText($line, $left + 10, $ty, 'F3', 8.8, 'L');
            $ty += 12;
        }
        if ($d['notes'] !== '') {
            $setFillRgb(100, 116, 139);
            $drawText('Catatan: ' . $this->truncateText($d['notes'], 46), $left + 10, $y + $summaryH - 8, 'F1', 7.8, 'L');
        }

        // Right: Totals Box
        $sx = $right - $sumW;
        if ($d['isLunas']) {
            $setFillRgb(240, 253, 244);
            $fillRect($sx, $y, $sumW, $summaryH);
            $setStrokeRgb(34, 197, 94);
            $strokeRect($sx, $y, $sumW, $summaryH, 1.0);
        } else {
            $setFillRgb(248, 250, 252);
            $fillRect($sx, $y, $sumW, $summaryH);
            $setStrokeRgb(203, 213, 225);
            $strokeRect($sx, $y, $sumW, $summaryH, 0.7);
        }

        $setFillRgb(71, 85, 105);
        $drawText('Total Nilai Faktur', $sx + 10, $y + 18, 'F1', 8.8, 'L');
        $setFillRgb(15, 23, 42);
        $drawText($d['amountFormatted'], $right - 10, $y + 18, 'F2', 9, 'R');

        $setFillRgb(71, 85, 105);
        $drawText('Total Sudah Dibayar', $sx + 10, $y + 34, 'F1', 8.8, 'L');
        $setFillRgb(21, 128, 61);
        $drawText($d['paidAmountFormatted'], $right - 10, $y + 34, 'F2', 9, 'R');

        $setStrokeRgb(203, 213, 225);
        $drawLine($sx + 10, $y + 43, $right - 10, $y + 43, 0.7);

        $setFillRgb(15, 23, 42);
        $drawText('Sisa Tagihan', $sx + 10, $y + 59, 'F2', 9.5, 'L');
        if ($d['isLunas']) {
            $setFillRgb(21, 128, 61);
            $drawText('Rp 0 (LUNAS)', $right - 10, $y + 59, 'F2', 10.5, 'R');
        } else {
            $setFillRgb(185, 28, 28);
            $drawText($d['outstandingFormatted'], $right - 10, $y + 59, 'F2', 10.2, 'R');
        }

        // Section 4: Official Stamp Banner (TANDA LUNAS / BELUM LUNAS)
        $y = $y + $summaryH + 22;
        if ($d['isLunas']) {
            $stampH = 66;
            $setFillRgb(220, 252, 231);
            $fillRect($left, $y, $contentW, $stampH);
            $setStrokeRgb(22, 163, 74);
            $strokeRect($left, $y, $contentW, $stampH, 1.4);

            $setFillRgb(22, 101, 52);
            $drawText('TANDA BUKTI PELUNASAN FAKTUR', $left + 14, $y + 20, 'F2', 10, 'L');
            $setFillRgb(21, 128, 61);
            $drawText("Faktur ini telah dibayar LUNAS sebesar {$d['paidAmountFormatted']}", $left + 14, $y + 36, 'F1', 9, 'L');
            $drawText("Tanggal Pelunasan: {$d['paidDate']}  |  Metode: {$d['paymentMethod']}", $left + 14, $y + 50, 'F2', 8.6, 'L');

            // Rotated Official Green "LUNAS" Stamp Seal on the right side
            $sealCx = $right - 74;
            $sealCy = $py($y + 33);
            $rad = deg2rad(7);
            $cos = cos($rad);
            $sin = sin($rad);
            $ops[] = 'q';
            $ops[] = sprintf('%.5f %.5f %.5f %.5f %.2f %.2f cm', $cos, $sin, -$sin, $cos, $sealCx, $sealCy);
            $setFillRgb(255, 255, 255);
            $ops[] = '-54 -20 108 40 re f';
            $setStrokeRgb(21, 128, 61);
            $ops[] = '2.4 w -54 -20 108 40 re S';
            $ops[] = '0.9 w -50 -16 100 32 re S';
            $setFillRgb(21, 128, 61);
            $ops[] = 'BT /F2 20 Tf -34 -6 Td (LUNAS) Tj ET';
            $ops[] = 'Q';

            $y += $stampH + 26;
        } else {
            $stampH = 42;
            $setFillRgb(255, 251, 235);
            $fillRect($left, $y, $contentW, $stampH);
            $setStrokeRgb(217, 119, 6);
            $strokeRect($left, $y, $contentW, $stampH, 1.0);

            $setFillRgb(146, 64, 14);
            $statusHeading = $d['isPartial'] ? 'STATUS: PEMBAYARAN PARSIAL (BELUM LUNAS)' : 'STATUS: BELUM LUNAS';
            $drawText($statusHeading, $left + 14, $y + 18, 'F2', 9.5, 'L');
            $drawText("Sisa tagihan yang harus dibayarkan: {$d['outstandingFormatted']}  |  Jatuh Tempo: {$d['dueDate']}", $left + 14, $y + 32, 'F1', 8.5, 'L');
            $y += $stampH + 26;
        }

        // Section 5: Signature Block (3 columns)
        $sigY = max($y, 645.0);
        if ($sigY > 700.0) {
            $sigY = $y;
        }
        $sigColW = $contentW / 3;
        $sigTitles = [
            ['Disiapkan Oleh,', 'Admin ' . $this->truncateText($d['branch']['name'], 20)],
            ['Disetujui Oleh,', 'Finance / Keuangan'],
            ['Diterima Oleh,', $this->truncateText($d['supplier']['name'], 22)],
        ];

        foreach ($sigTitles as $i => [$topLabel, $botLabel]) {
            $cxCol = $left + ($sigColW * $i) + ($sigColW / 2);
            $setFillRgb(71, 85, 105);
            $drawText($topLabel, $cxCol, $sigY, 'F1', 8.8, 'C');
            $setStrokeRgb(148, 163, 184);
            $drawLine($cxCol - 58, $sigY + 56, $cxCol + 58, $sigY + 56, 0.7);
            $setFillRgb(15, 23, 42);
            $drawText($botLabel, $cxCol, $sigY + 69, 'F2', 8.5, 'C');
        }

        // Footer Note
        $setStrokeRgb(226, 232, 240);
        $drawLine($left, $pageH - 42, $right, $pageH - 42, 0.6);
        $setFillRgb(100, 116, 139);
        $drawText('Dokumen resmi dibuat otomatis oleh Sistem Kontrol Budget Pembelian Bahan SNAPRINT Digital Printing.', $left, $pageH - 28, 'F1', 7.8, 'L');
        $drawText($d['poNumber'], $right, $pageH - 28, 'F2', 7.8, 'R');

        $stream = implode("\n", $ops);
        return $this->assemblePdf($stream, $pageW, $pageH);
    }

    private function assemblePdf(string $streamContent, float $pageW, float $pageH): string
    {
        $compressed = gzcompress($streamContent);
        $objects = [
            1 => "<< /Type /Catalog /Pages 2 0 R >>",
            2 => "<< /Type /Pages /Kids [3 0 R] /Count 1 >>",
            3 => sprintf(
                "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 %.2f %.2f] /Resources << /Font << /F1 4 0 R /F2 5 0 R /F3 6 0 R >> >> /Contents 7 0 R >>",
                $pageW,
                $pageH
            ),
            4 => "<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>",
            5 => "<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>",
            6 => "<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Oblique /Encoding /WinAnsiEncoding >>",
            7 => "<< /Filter /FlateDecode /Length " . strlen($compressed) . " >>\nstream\n" . $compressed . "\nendstream",
        ];

        $pdf = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
        $offsets = [0 => 0];

        foreach ($objects as $num => $body) {
            $offsets[$num] = strlen($pdf);
            $pdf .= "{$num} 0 obj\n{$body}\nendobj\n";
        }

        $xrefOffset = strlen($pdf);
        $count = count($objects) + 1;
        $pdf .= "xref\n0 {$count}\n";
        $pdf .= "0000000000 65535 f \n";
        for ($i = 1; $i < $count; $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
        }

        $pdf .= "trailer\n<< /Size {$count} /Root 1 0 R >>\nstartxref\n{$xrefOffset}\n%%EOF";
        return $pdf;
    }

    private function sanitizePdfText(string $text): string
    {
        $text = str_replace(['•', '—', '–', '“', '”', '‘', '’'], ['|', '-', '-', '"', '"', "'", "'"], $text);
        $converted = @iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', $text);
        return $converted !== false ? $converted : preg_replace('/[^\x20-\x7E]/', '', $text);
    }

    private function escapePdfString(string $text): string
    {
        return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $text);
    }

    private function estimateTextWidth(string $text, string $font, float $size): float
    {
        $factor = $font === 'F2' ? 0.56 : 0.51;
        $narrow = substr_count($text, 'i') + substr_count($text, 'l') + substr_count($text, '.') + substr_count($text, ',') + substr_count($text, ' ') + substr_count($text, '1') + substr_count($text, ':') + substr_count($text, '|');
        $wide = substr_count($text, 'W') + substr_count($text, 'M') + substr_count($text, 'G') + substr_count($text, 'O');
        $len = strlen($text);
        $effectiveChars = $len - ($narrow * 0.42) + ($wide * 0.25);
        return max(0, $effectiveChars) * $size * $factor;
    }

    private function truncateText(string $text, int $maxChars): string
    {
        $clean = trim(preg_replace('/\s+/', ' ', $text));
        if (mb_strlen($clean) <= $maxChars) {
            return $clean;
        }
        return rtrim(mb_substr($clean, 0, $maxChars - 3)) . '...';
    }

    private function wrapText(string $text, int $maxChars): array
    {
        $clean = trim(preg_replace('/\s+/', ' ', $text));
        if ($clean === '') {
            return ['-'];
        }
        return explode("\n", wordwrap($clean, $maxChars, "\n", true));
    }
}
