<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>{{ $doc['docTitle'] }} — {{ $doc['poNumber'] }}</title>
  <link rel="icon" type="image/png" href="{{ asset('images/logo-snaprint.png') }}" />
  <style>
    :root {
      --blue: #0044a8;
      --text: #0f172a;
      --text-sec: #475569;
      --muted: #64748b;
      --border: #e2e8f0;
      --border-strong: #cbd5e1;
      --green: #15803d;
      --green-bg: #dcfce7;
      --green-soft: #f0fdf4;
      --amber: #b45309;
      --amber-bg: #fffbeb;
    }

    *, *::before, *::after { box-sizing: border-box; }

    body {
      margin: 0;
      padding: 24px 16px 48px;
      background: #e2e8f0;
      color: var(--text);
      font-family: 'Segoe UI', -apple-system, BlinkMacSystemFont, Roboto, Arial, sans-serif;
      font-size: 13.5px;
      line-height: 1.5;
      -webkit-font-smoothing: antialiased;
    }

    .toolbar {
      max-width: 820px;
      margin: 0 auto 16px;
      display: flex;
      flex-wrap: wrap;
      align-items: center;
      justify-content: space-between;
      gap: 10px;
      background: #ffffff;
      border: 1px solid var(--border);
      border-radius: 10px;
      padding: 12px 16px;
      box-shadow: 0 4px 12px rgba(15, 23, 42, 0.08);
    }

    .toolbar-left {
      display: flex;
      align-items: center;
      gap: 10px;
      font-weight: 700;
      color: var(--text);
    }

    .toolbar-actions {
      display: flex;
      flex-wrap: wrap;
      gap: 8px;
    }

    .btn {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      padding: 8px 14px;
      border-radius: 7px;
      border: 1px solid transparent;
      font-size: 13px;
      font-weight: 600;
      text-decoration: none;
      cursor: pointer;
      transition: all 0.15s;
    }

    .btn-primary {
      background: #0b6bcb;
      color: #ffffff;
    }
    .btn-primary:hover { background: #0957a6; }

    .btn-success {
      background: #16a34a;
      color: #ffffff;
    }
    .btn-success:hover { background: #15803d; }

    .btn-outline {
      background: #ffffff;
      color: var(--text);
      border-color: var(--border-strong);
    }
    .btn-outline:hover { background: #f8fafc; }

    .sheet {
      max-width: 820px;
      margin: 0 auto;
      background: #ffffff;
      border-radius: 8px;
      box-shadow: 0 12px 32px rgba(15, 23, 42, 0.14);
      overflow: hidden;
      border: 1px solid var(--border);
    }

    .sheet-accent {
      height: 8px;
      background: linear-gradient(90deg, #0044a8 0%, #0b6bcb 100%);
    }

    .sheet-body {
      padding: 28px 34px 32px;
    }

    .doc-header {
      display: flex;
      justify-content: space-between;
      align-items: flex-start;
      gap: 18px;
      padding-bottom: 18px;
      border-bottom: 1.5px solid var(--border-strong);
    }

    .brand-block {
      display: flex;
      align-items: center;
      gap: 14px;
    }

    .brand-logo {
      width: 54px;
      height: 54px;
      object-fit: contain;
      flex-shrink: 0;
    }

    .brand-info h1 {
      margin: 0;
      font-size: 18px;
      font-weight: 800;
      letter-spacing: -0.2px;
      color: var(--text);
    }

    .brand-info .branch-line {
      font-size: 12.5px;
      font-weight: 700;
      color: var(--blue);
      margin-top: 2px;
    }

    .brand-info .addr-line {
      font-size: 11.5px;
      color: var(--muted);
      margin-top: 2px;
    }

    .doc-title-block {
      text-align: right;
    }

    .doc-title-block h2 {
      margin: 0;
      font-size: 18px;
      font-weight: 800;
      color: var(--blue);
      letter-spacing: 0.3px;
    }

    .doc-title-sub {
      margin-top: 3px;
      font-size: 12.5px;
      font-weight: 800;
      color: var(--green);
      letter-spacing: 0.4px;
    }

    .doc-title-sub.unpaid {
      color: var(--amber);
    }

    .doc-print-meta {
      margin-top: 4px;
      font-size: 11px;
      color: var(--muted);
    }

    .meta-grid {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 14px;
      margin-top: 18px;
    }

    .meta-card {
      background: #f8fafc;
      border: 1px solid var(--border);
      border-radius: 8px;
      padding: 13px 15px;
    }

    .meta-card-title {
      font-size: 10.5px;
      font-weight: 800;
      text-transform: uppercase;
      letter-spacing: 0.5px;
      color: var(--muted);
      margin-bottom: 8px;
    }

    .supplier-name {
      font-size: 15px;
      font-weight: 800;
      color: var(--text);
      margin-bottom: 5px;
    }

    .meta-row {
      display: flex;
      justify-content: space-between;
      gap: 10px;
      font-size: 12.5px;
      padding: 2px 0;
    }

    .meta-row span { color: var(--muted); }
    .meta-row strong { color: var(--text); text-align: right; }

    .section-heading {
      margin: 22px 0 8px;
      font-size: 12px;
      font-weight: 800;
      text-transform: uppercase;
      letter-spacing: 0.5px;
      color: var(--text);
    }

    table {
      width: 100%;
      border-collapse: collapse;
    }

    .items-table th {
      background: #0f172a;
      color: #ffffff;
      font-size: 11px;
      font-weight: 700;
      text-transform: uppercase;
      letter-spacing: 0.4px;
      padding: 9px 12px;
      text-align: left;
    }

    .items-table td {
      padding: 12px;
      border: 1px solid var(--border);
      font-size: 13px;
      vertical-align: top;
    }

    .pay-table th {
      background: #f1f5f9;
      color: #334155;
      font-size: 11px;
      font-weight: 700;
      text-transform: uppercase;
      letter-spacing: 0.4px;
      padding: 8px 10px;
      border: 1px solid var(--border-strong);
      text-align: left;
    }

    .pay-table td {
      padding: 8px 10px;
      border: 1px solid var(--border);
      font-size: 12.5px;
    }

    .text-right { text-align: right !important; }
    .text-center { text-align: center !important; }
    .mono { font-variant-numeric: tabular-nums; }

    .summary-row {
      display: grid;
      grid-template-columns: 1.25fr 0.95fr;
      gap: 14px;
      margin-top: 18px;
    }

    .terbilang-box {
      background: #f8fafc;
      border: 1px solid var(--border-strong);
      border-radius: 8px;
      padding: 12px 14px;
      display: flex;
      flex-direction: column;
      justify-content: space-between;
    }

    .terbilang-label {
      font-size: 10.5px;
      font-weight: 800;
      text-transform: uppercase;
      color: var(--muted);
      letter-spacing: 0.5px;
      margin-bottom: 5px;
    }

    .terbilang-text {
      font-size: 13px;
      font-style: italic;
      font-weight: 600;
      color: var(--text);
    }

    .totals-box {
      border-radius: 8px;
      padding: 12px 14px;
      border: 1px solid var(--border-strong);
      background: #f8fafc;
    }

    .totals-box.is-lunas {
      background: var(--green-soft);
      border-color: #22c55e;
    }

    .total-line {
      display: flex;
      justify-content: space-between;
      padding: 3px 0;
      font-size: 13px;
    }

    .total-line.grand {
      margin-top: 6px;
      padding-top: 8px;
      border-top: 1px solid var(--border-strong);
      font-size: 14.5px;
      font-weight: 800;
    }

    .stamp-banner {
      margin-top: 20px;
      border-radius: 10px;
      padding: 16px 20px;
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 16px;
    }

    .stamp-banner.lunas {
      background: linear-gradient(90deg, #dcfce7 0%, #f0fdf4 100%);
      border: 2px solid #16a34a;
      color: #166534;
    }

    .stamp-banner.unpaid {
      background: var(--amber-bg);
      border: 1.5px solid #f59e0b;
      color: #92400e;
    }

    .lunas-seal {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      padding: 8px 22px;
      border: 3px double #15803d;
      outline: 2px solid #15803d;
      outline-offset: -6px;
      border-radius: 6px;
      background: rgba(255, 255, 255, 0.85);
      color: #15803d;
      font-size: 24px;
      font-weight: 900;
      letter-spacing: 4px;
      text-transform: uppercase;
      transform: rotate(-6deg);
      flex-shrink: 0;
    }

    .signatures {
      display: grid;
      grid-template-columns: repeat(3, 1fr);
      gap: 20px;
      margin-top: 34px;
      text-align: center;
    }

    .sig-col .sig-top {
      font-size: 12px;
      color: var(--text-sec);
    }

    .sig-col .sig-space {
      height: 62px;
      border-bottom: 1px solid #94a3b8;
      margin: 0 18px 6px;
    }

    .sig-col .sig-name {
      font-size: 12.5px;
      font-weight: 700;
      color: var(--text);
    }

    .doc-footer {
      margin-top: 28px;
      padding-top: 10px;
      border-top: 1px solid var(--border);
      display: flex;
      justify-content: space-between;
      font-size: 11px;
      color: var(--muted);
    }

    @page {
      size: A4;
      margin: 10mm;
    }

    @media print {
      body {
        background: #ffffff;
        padding: 0;
      }
      .toolbar { display: none !important; }
      .sheet {
        max-width: 100%;
        box-shadow: none;
        border: none;
        border-radius: 0;
      }
      .sheet-accent, .items-table th, .pay-table th, .stamp-banner, .totals-box, .meta-card, .terbilang-box, .lunas-seal {
        -webkit-print-color-adjust: exact;
        print-color-adjust: exact;
      }
    }

    @media (max-width: 680px) {
      .sheet-body { padding: 18px; }
      .doc-header, .stamp-banner { flex-direction: column; align-items: flex-start; }
      .doc-title-block { text-align: left; }
      .meta-grid, .summary-row, .signatures { grid-template-columns: 1fr; }
    }
  </style>
</head>
<body>
  <div class="toolbar">
    <div class="toolbar-left">
      <span>{{ $doc['docTitle'] }} • {{ $doc['poNumber'] }}</span>
    </div>
    <div class="toolbar-actions">
      <a href="{{ route('transactions.payment-invoice.pdf', $doc['tx']) }}" class="btn btn-success">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
        Download PDF
      </a>
      <button type="button" class="btn btn-primary" onclick="window.print()">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
        Cetak / Print
      </button>
      <a href="{{ route('dashboard') }}" class="btn btn-outline">Kembali</a>
    </div>
  </div>

  <article class="sheet">
    <div class="sheet-accent"></div>
    <div class="sheet-body">
      <!-- Header -->
      <header class="doc-header">
        <div class="brand-block">
          <img src="{{ asset('images/logo-snaprint.png') }}" alt="Logo Snaprint" class="brand-logo" />
          <div class="brand-info">
            <h1>SNAPRINT DIGITAL PRINTING</h1>
            <div class="branch-line">Cabang: {{ $doc['branch']['name'] }} ({{ $doc['branch']['code'] }})</div>
            <div class="addr-line">
              {{ $doc['branch']['address'] }}
              @if ($doc['branch']['phone'] !== '-')
                &bull; Telp: {{ $doc['branch']['phone'] }}
              @endif
            </div>
          </div>
        </div>
        <div class="doc-title-block">
          <h2>FAKTUR PEMBAYARAN</h2>
          @if ($doc['isLunas'])
            <div class="doc-title-sub">&amp; TANDA BUKTI LUNAS</div>
          @else
            <div class="doc-title-sub unpaid">STATUS: {{ strtoupper($doc['statusLabel']) }}</div>
          @endif
          <div class="doc-print-meta">Dicetak: {{ $doc['printedAt'] }}</div>
        </div>
      </header>

      <!-- Info Cards -->
      <section class="meta-grid">
        <div class="meta-card">
          <div class="meta-card-title">Dibayarkan Kepada (Supplier)</div>
          <div class="supplier-name">{{ $doc['supplier']['name'] }}</div>
          <div class="meta-row"><span>PIC / Sales</span><strong>{{ $doc['supplier']['pic'] }}</strong></div>
          <div class="meta-row"><span>Telepon</span><strong>{{ $doc['supplier']['phone'] }}</strong></div>
          <div class="meta-row"><span>Term of Payment (TOP)</span><strong>{{ $doc['supplier']['topDays'] }} Hari</strong></div>
        </div>

        <div class="meta-card">
          <div class="meta-card-title">Informasi Dokumen</div>
          <div class="meta-row"><span>No. PO / Tanggal</span><strong>{{ $doc['poNumber'] }} ({{ $doc['poDate'] }})</strong></div>
          <div class="meta-row"><span>No. Surat Jalan</span><strong>{{ $doc['sjNumber'] }} ({{ $doc['sjDate'] }})</strong></div>
          <div class="meta-row"><span>No. Faktur</span><strong>{{ $doc['docNumber'] }} ({{ $doc['invoiceDate'] }})</strong></div>
          <div class="meta-row"><span>Jatuh Tempo</span><strong>{{ $doc['dueDate'] }}</strong></div>
        </div>
      </section>

      <!-- Item Pembelian -->
      <h3 class="section-heading">Rincian Pembelian Bahan</h3>
      <table class="items-table">
        <thead>
          <tr>
            <th class="text-center" style="width:48px;">No</th>
            <th>Deskripsi Bahan &amp; Kategori</th>
            <th class="text-center" style="width:120px;">Qty</th>
            <th class="text-right" style="width:165px;">Nominal (Rp)</th>
          </tr>
        </thead>
        <tbody>
          <tr>
            <td class="text-center">1</td>
            <td>
              <strong>{{ $doc['item']['desc'] }}</strong>
              <div style="font-size:12px;color:var(--muted);margin-top:3px;">Kategori: {{ $doc['item']['category'] }}</div>
            </td>
            <td class="text-center mono">{{ $doc['item']['qty'] }} {{ $doc['item']['unit'] }}</td>
            <td class="text-right mono"><strong>{{ $doc['amountFormatted'] }}</strong></td>
          </tr>
        </tbody>
      </table>

      <!-- Riwayat Pembayaran -->
      <h3 class="section-heading">Riwayat Pembayaran / Pelunasan</h3>
      <table class="pay-table">
        <thead>
          <tr>
            <th class="text-center" style="width:44px;">No</th>
            <th style="width:115px;">Tanggal</th>
            <th style="width:155px;">Metode Bayar</th>
            <th>Referensi / Catatan</th>
            <th class="text-right" style="width:155px;">Jumlah Dibayar</th>
          </tr>
        </thead>
        <tbody>
          @forelse ($doc['payments'] as $idx => $p)
            <tr>
              <td class="text-center">{{ $idx + 1 }}</td>
              <td>{{ $p['date'] }}</td>
              <td><strong>{{ $p['method'] }}</strong></td>
              <td>{{ $p['note'] }}</td>
              <td class="text-right mono" style="color:#15803d;font-weight:700;">{{ $p['amountFormatted'] }}</td>
            </tr>
          @empty
            <tr>
              <td colspan="5" class="text-center" style="color:var(--muted);font-style:italic;padding:12px;">
                Belum ada pembayaran tercatat untuk faktur ini.
              </td>
            </tr>
          @endforelse
        </tbody>
      </table>

      <!-- Terbilang + Totals -->
      <section class="summary-row">
        <div class="terbilang-box">
          <div>
            <div class="terbilang-label">Terbilang</div>
            <div class="terbilang-text">{{ $doc['terbilang'] }}</div>
          </div>
          @if ($doc['notes'] !== '')
            <div style="margin-top:10px;font-size:11.5px;color:var(--muted);">
              <strong>Catatan:</strong> {{ $doc['notes'] }}
            </div>
          @endif
        </div>

        <div class="totals-box {{ $doc['isLunas'] ? 'is-lunas' : '' }}">
          <div class="total-line">
            <span>Total Nilai Faktur</span>
            <strong class="mono">{{ $doc['amountFormatted'] }}</strong>
          </div>
          <div class="total-line">
            <span>Total Sudah Dibayar</span>
            <strong class="mono" style="color:#15803d;">{{ $doc['paidAmountFormatted'] }}</strong>
          </div>
          <div class="total-line grand">
            <span>Sisa Tagihan</span>
            @if ($doc['isLunas'])
              <span class="mono" style="color:#15803d;">Rp 0 (LUNAS)</span>
            @else
              <span class="mono" style="color:#b91c1c;">{{ $doc['outstandingFormatted'] }}</span>
            @endif
          </div>
        </div>
      </section>

      <!-- Official Tanda Lunas / Status Banner -->
      @if ($doc['isLunas'])
        <section class="stamp-banner lunas">
          <div>
            <div style="font-size:14.5px;font-weight:800;">TANDA BUKTI PELUNASAN FAKTUR</div>
            <div style="font-size:13px;margin-top:4px;">
              Faktur ini telah dibayar <strong>LUNAS</strong> sebesar <strong>{{ $doc['paidAmountFormatted'] }}</strong>.
            </div>
            <div style="font-size:12px;margin-top:4px;font-weight:600;">
              Tanggal Pelunasan: {{ $doc['paidDate'] }} &nbsp;|&nbsp; Metode Pembayaran: {{ $doc['paymentMethod'] }}
            </div>
          </div>
          <div class="lunas-seal">&#10003; LUNAS</div>
        </section>
      @else
        <section class="stamp-banner unpaid">
          <div>
            <div style="font-size:13.5px;font-weight:800;">
              {{ $doc['isPartial'] ? 'STATUS: PEMBAYARAN PARSIAL (BELUM LUNAS)' : 'STATUS: BELUM LUNAS' }}
            </div>
            <div style="font-size:12.5px;margin-top:3px;">
              Sisa tagihan: <strong>{{ $doc['outstandingFormatted'] }}</strong> &nbsp;|&nbsp; Jatuh Tempo: <strong>{{ $doc['dueDate'] }}</strong>
            </div>
          </div>
        </section>
      @endif

      <!-- Signature Block -->
      <section class="signatures">
        <div class="sig-col">
          <div class="sig-top">Disiapkan Oleh,</div>
          <div class="sig-space"></div>
          <div class="sig-name">Admin {{ $doc['branch']['name'] }}</div>
        </div>
        <div class="sig-col">
          <div class="sig-top">Disetujui Oleh,</div>
          <div class="sig-space"></div>
          <div class="sig-name">Finance / Keuangan</div>
        </div>
        <div class="sig-col">
          <div class="sig-top">Diterima Oleh,</div>
          <div class="sig-space"></div>
          <div class="sig-name">{{ $doc['supplier']['name'] }}</div>
        </div>
      </section>

      <!-- Footer -->
      <footer class="doc-footer">
        <span>Dokumen resmi dibuat otomatis oleh Sistem Kontrol Budget Pembelian Bahan SNAPRINT Digital Printing.</span>
        <strong>{{ $doc['poNumber'] }}</strong>
      </footer>
    </div>
  </article>
</body>
</html>
