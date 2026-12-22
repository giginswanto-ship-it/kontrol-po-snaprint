<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <meta name="csrf-token" content="{{ csrf_token() }}" />
  <title>SNAPRINT — Kontrol Budget Pembelian Bahan</title>
  <link rel="icon" type="image/png" href="{{ asset('images/logo-snaprint.png') }}" />
  <link rel="stylesheet" href="{{ asset('css/style.css') }}" />
</head>
<body>
  <div class="app-shell">
    <!-- ================================================================
         MAIN DASHBOARD CARD (Trade Debt & Budget Control Info)
         ================================================================ -->
    <section class="main-card">
      <!-- Top Header -->
      <header class="app-header">
        <div class="brand-group">
          <div class="brand-logo-wrap">
            <img src="{{ asset('images/logo-snaprint.png') }}" alt="Logo Snaprint" class="brand-logo" />
          </div>
          <div class="brand-title">
            <h1>Kontrol Budget Pembelian Bahan</h1>
            <p>Trade Debt &amp; Purchase Commitment Monitoring System</p>
          </div>
        </div>

        <div class="header-actions">
          <button type="button" class="btn btn-primary" id="btnNewPO">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
            Buat PO Baru
          </button>
          <button type="button" class="btn btn-outline" id="btnOpenSettings">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 1 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 1 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 1 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9c.26.604.852.997 1.51 1H21a2 2 0 1 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>
            Limit &amp; Supplier
          </button>
          <button type="button" class="btn btn-outline" id="btnOpenBranches" style="display:none;">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 21h18"/><path d="M5 21V7l8-4v18"/><path d="M19 21V11l-6-4"/><path d="M9 9v.01"/><path d="M9 12v.01"/><path d="M9 15v.01"/><path d="M9 18v.01"/></svg>
            Cabang &amp; Akun
          </button>
          <button type="button" class="btn btn-outline" id="btnOpenBackup">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
            Export / Backup
          </button>
          <button type="button" class="btn btn-ghost" id="btnPrint" title="Cetak Laporan">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
            Cetak
          </button>
          <div class="user-menu-pill">
            <div class="user-menu-info">
              <span class="user-role-tag" id="headerUserRoleTag">USER</span>
              <strong id="headerUserName">-</strong>
            </div>
            <button type="button" class="btn btn-ghost btn-xs" id="btnOpenChangePass" title="Ganti Password">Password</button>
            <form method="POST" action="{{ route('logout') }}" style="margin:0;">
              @csrf
              <button type="submit" class="btn btn-ghost btn-xs" style="color:#dc2626;" title="Keluar dari aplikasi">Keluar</button>
            </form>
          </div>
        </div>
      </header>

      <!-- Scope Filter Bar -->
      <div class="scope-bar">
        <div class="scope-controls">
          <div class="filter-group" id="scopeBranchGroup" style="display:none;">
            <label for="scopeBranch">Cabang:</label>
            <select id="scopeBranch" class="select-control"></select>
          </div>
          <div class="branch-locked-badge" id="branchLockedBadge" style="display:none;"></div>
          <div class="filter-group">
            <label for="scopeSupplier">Supplier:</label>
            <select id="scopeSupplier" class="select-control"></select>
          </div>
          <div class="filter-group">
            <label for="scopeCategory">Kategori Bahan:</label>
            <select id="scopeCategory" class="select-control"></select>
          </div>
          <button type="button" class="btn btn-ghost btn-sm" id="btnResetScope" style="display:none;">
            Reset Filter
          </button>
        </div>
        <div id="policyBadge" class="policy-badge" title="Klik 'Limit & Supplier' untuk mengubah kebijakan validasi">
          <!-- Populated dynamically -->
        </div>
      </div>

      <!-- Dynamic Alert Banner (Over-Limit / Warning / Overdue Invoices) -->
      <div id="alertBanner" class="alert-banner hidden">
        <span id="alertBannerText"></span>
        <button type="button" class="btn btn-sm btn-outline" id="btnAlertAction">Lihat Detail</button>
      </div>

      <!-- Dashboard Body -->
      <div class="dashboard-body">
        <!-- Top Row: Scope Info + 3 Iconic Shop & Drive KPI Cards -->
        <div class="kpi-row">
          <div class="scope-summary-box">
            <div class="scope-summary-header">
              <span class="scope-label">Cakupan Kontrol Aktif</span>
              <span id="scopeOverdueBadge" class="badge badge-overdue" style="display:none;"></span>
            </div>
            <h2 class="scope-name" id="scopeName">Global — Semua Supplier</h2>
            <div class="usage-bar-wrap">
              <div class="usage-bar-track">
                <div class="usage-bar-fill" id="usageBarFill" style="width: 0%;"></div>
              </div>
              <div class="usage-meta">
                <span id="scopeSubtitle">Plafon budget pembelian global</span>
                <strong id="usagePctLabel">0% terpakai</strong>
              </div>
            </div>
          </div>

          <div class="kpi-cards">
            <div class="kpi-card kpi-limit">
              <div class="kpi-top">
                <span class="kpi-title">Limit</span>
                <button type="button" class="kpi-edit-btn" id="btnQuickEditLimit" title="Ubah Limit">Ubah</button>
              </div>
              <div class="kpi-value" id="kpiLimit">0</div>
              <div class="kpi-sub" id="kpiLimitSub">Plafon maksimal</div>
            </div>

            <div class="kpi-card kpi-used">
              <div class="kpi-top">
                <span class="kpi-title">Used</span>
                <span class="kpi-sub" id="kpiUsedCount" style="margin:0;font-weight:700;">0 PO</span>
              </div>
              <div class="kpi-value" id="kpiUsed">0</div>
              <div class="kpi-sub" id="kpiUsedSub">Total komitmen berjalan</div>
            </div>

            <div class="kpi-card kpi-available" id="kpiAvailableCard">
              <div class="kpi-top">
                <span class="kpi-title">Available</span>
                <span class="kpi-sub" id="kpiAvailStatus" style="margin:0;font-weight:700;">Tersedia</span>
              </div>
              <div class="kpi-value" id="kpiAvailable">0</div>
              <div class="kpi-sub">Sisa plafon order baru</div>
            </div>
          </div>
        </div>

        <!-- Batasan Limit Total vs Jumlah Plafon Seluruh Supplier -->
        <div class="limit-cap-bar" id="limitCapBar">
          <div class="limit-cap-items">
            <div class="limit-cap-item">
              <span class="limit-cap-label">Batasan Limit Total</span>
              <strong class="limit-cap-value" id="dashGlobalLimitCap">Rp 0</strong>
              <span class="limit-cap-meta">Plafon maksimal seluruh pembelian</span>
            </div>
            <div class="limit-cap-divider" aria-hidden="true"></div>
            <div class="limit-cap-item">
              <span class="limit-cap-label">Total Plafon Seluruh Supplier (Disetting)</span>
              <div class="limit-cap-val-row">
                <strong class="limit-cap-value text-green" id="dashTotalSupplierLimit">Rp 0</strong>
                <span class="limit-cap-pill" id="dashSupplierCountBadge">0 Supplier</span>
              </div>
              <span class="limit-cap-meta" id="dashSupplierLimitMeta">Penjumlahan limit masing-masing supplier</span>
            </div>
            <div class="limit-cap-divider" aria-hidden="true"></div>
            <div class="limit-cap-item">
              <span class="limit-cap-label" id="dashAllocationLabel">Sisa Kuota Alokasi Supplier</span>
              <div class="limit-cap-val-row">
                <strong class="limit-cap-value" id="dashAllocationRemaining">Rp 0</strong>
                <span class="limit-cap-pill" id="dashAllocationStatusBadge">0% teralokasi</span>
              </div>
              <div class="limit-cap-progress-track">
                <div class="limit-cap-progress-fill" id="dashAllocationBarFill" style="width: 0%;"></div>
              </div>
            </div>
          </div>
          <div class="limit-cap-actions">
            <button type="button" class="btn btn-outline btn-xs" id="btnQuickManageCap">Atur Batasan</button>
          </div>
        </div>

        <!-- Main 2-Column Grid -->
        <div class="dashboard-grid">
          <!-- Left Column: Breakdown Table + 3 Drill-Down Cards -->
          <div class="left-column">
            <div class="panel-box">
              <table class="breakdown-table">
                <thead>
                  <tr>
                    <th style="width:46px;">NO</th>
                    <th>DESCRIPTION</th>
                    <th class="text-center" style="width:76px;">DOK</th>
                    <th class="text-right">AMOUNT</th>
                  </tr>
                </thead>
                <tbody id="breakdownTableBody">
                  <tr data-status="SUDAH_FAKTUR">
                    <td>1</td>
                    <td class="desc-cell"><span class="status-dot dot-faktur"></span>SUDAH ADA FAKTUR</td>
                    <td class="text-center"><span class="count-pill" id="bdCountSudahFaktur">0</span></td>
                    <td class="text-right amount-cell"><span class="rp-prefix">RP</span><span id="bdAmtSudahFaktur">0</span></td>
                  </tr>
                  <tr data-status="BELUM_FAKTUR">
                    <td>2</td>
                    <td class="desc-cell"><span class="status-dot dot-belum-faktur"></span>BELUM ADA FAKTUR</td>
                    <td class="text-center"><span class="count-pill" id="bdCountBelumFaktur">0</span></td>
                    <td class="text-right amount-cell"><span class="rp-prefix">RP</span><span id="bdAmtBelumFaktur">0</span></td>
                  </tr>
                  <tr data-status="BELUM_SJ">
                    <td>3</td>
                    <td class="desc-cell"><span class="status-dot dot-belum-sj"></span>BELUM ADA SURAT JALAN</td>
                    <td class="text-center"><span class="count-pill" id="bdCountBelumSJ">0</span></td>
                    <td class="text-right amount-cell"><span class="rp-prefix">RP</span><span id="bdAmtBelumSJ">0</span></td>
                  </tr>
                </tbody>
                <tfoot>
                  <tr>
                    <td colspan="2">TOTAL USED (OUTSTANDING)</td>
                    <td class="text-center"><span class="count-pill" id="bdTotalCount">0</span></td>
                    <td class="text-right amount-cell"><span class="rp-prefix">RP</span><span id="bdTotalAmt">0</span></td>
                  </tr>
                </tfoot>
              </table>
            </div>

            <!-- 3 Iconic Drill-Down Cards (Shop & Drive Bottom-Left Order) -->
            <div class="drilldown-grid">
              <div class="drilldown-card" id="cardBelumFaktur" data-status="BELUM_FAKTUR">
                <span class="drilldown-badge" id="cardBadgeBelumFaktur">0</span>
                <div class="drilldown-icon">
                  <svg width="58" height="58" viewBox="0 0 64 64" fill="none">
                    <path d="M14 8C14 5.79 15.79 4 18 4H40L52 16V56C52 58.21 50.21 60 48 60H18C15.79 60 14 58.21 14 56V8Z" fill="#e2effa"/>
                    <path d="M40 4L52 16H42C40.9 16 40 15.1 40 14V4Z" fill="#b7d4f2"/>
                    <path d="M32 23L45 46H19L32 23Z" fill="#facc15" stroke="#eab308" stroke-width="1.5" stroke-linejoin="round"/>
                    <rect x="30.6" y="31" width="2.8" height="8" rx="1.4" fill="#1e293b"/>
                    <circle cx="32" cy="42.5" r="1.6" fill="#1e293b"/>
                  </svg>
                </div>
                <div class="drilldown-title">Belum Ada Faktur</div>
                <div class="drilldown-amount" id="cardAmtBelumFaktur">Rp 0</div>
              </div>

              <div class="drilldown-card" id="cardSudahFaktur" data-status="SUDAH_FAKTUR">
                <span class="drilldown-badge" id="cardBadgeSudahFaktur">0</span>
                <div class="drilldown-icon">
                  <svg width="58" height="58" viewBox="0 0 64 64" fill="none">
                    <rect x="20" y="6" width="32" height="48" rx="4" fill="#fde047"/>
                    <rect x="25" y="14" width="18" height="3" rx="1.5" fill="#ca8a04"/>
                    <rect x="25" y="21" width="22" height="3" rx="1.5" fill="#ca8a04"/>
                    <rect x="25" y="28" width="14" height="3" rx="1.5" fill="#ca8a04"/>
                    <circle cx="24" cy="40" r="13" fill="#10b981"/>
                    <path d="M18 40.5L22 44.5L30.5 36" stroke="#ffffff" stroke-width="3.2" stroke-linecap="round" stroke-linejoin="round"/>
                  </svg>
                </div>
                <div class="drilldown-title">Sudah Ada Faktur</div>
                <div class="drilldown-amount" id="cardAmtSudahFaktur">Rp 0</div>
              </div>

              <div class="drilldown-card" id="cardBelumSJ" data-status="BELUM_SJ">
                <span class="drilldown-badge" id="cardBadgeBelumSJ">0</span>
                <div class="drilldown-icon">
                  <svg width="62" height="58" viewBox="0 0 72 64" fill="none">
                    <rect x="6" y="16" width="38" height="28" rx="3" fill="#f59e0b"/>
                    <rect x="21" y="16" width="8" height="12" fill="#fde68a"/>
                    <path d="M44 24H56L64 34V44H44V24Z" fill="#3b82f6"/>
                    <path d="M47 27H54.5L60 34H47V27Z" fill="#dbeafe"/>
                    <rect x="6" y="42" width="58" height="5" rx="2" fill="#475569"/>
                    <circle cx="20" cy="49" r="7" fill="#1e293b"/>
                    <circle cx="20" cy="49" r="3" fill="#cbd5e1"/>
                    <circle cx="53" cy="49" r="7" fill="#1e293b"/>
                    <circle cx="53" cy="49" r="3" fill="#cbd5e1"/>
                  </svg>
                </div>
                <div class="drilldown-title">Belum Ada Surat Jalan</div>
                <div class="drilldown-amount" id="cardAmtBelumSJ">Rp 0</div>
              </div>
            </div>
          </div>

          <!-- Right Column: Invoice Status Donut Chart -->
          <div class="panel-box chart-panel">
            <div class="chart-header">
              <h3 class="chart-title">Invoice Status</h3>
              <div class="chart-toggle" role="group" aria-label="Basis Grafik">
                <button type="button" class="active" data-chart-mode="count">Jumlah Dokumen</button>
                <button type="button" data-chart-mode="amount">Nominal (Rp)</button>
              </div>
            </div>

            <div class="chart-stage" id="donutChartContainer"></div>

            <div class="chart-legend">
              <span class="legend-item" data-status="SUDAH_FAKTUR">
                <span class="legend-swatch" style="background:#88abd9;"></span>Sudah Ada Faktur
              </span>
              <span class="legend-item" data-status="BELUM_FAKTUR">
                <span class="legend-swatch" style="background:#4a7ec7;"></span>Belum Ada Faktur
              </span>
              <span class="legend-item" data-status="BELUM_SJ">
                <span class="legend-swatch" style="background:#f59e0b;"></span>Belum Ada Surat Jalan
              </span>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- ================================================================
         LOWER WORKSPACE SECTION (Transactions, Suppliers, Paid History)
         ================================================================ -->
    <section class="workspace-section" id="workspaceSection">
      <div class="tabs-header">
        <div class="tab-buttons">
          <button type="button" class="tab-btn active" data-tab="active">
            Transaksi Aktif (Outstanding)
            <span class="tab-count" id="tabCountActive">0</span>
          </button>
          <button type="button" class="tab-btn" data-tab="suppliers">
            Kontrol per Supplier
            <span class="tab-count" id="tabCountSuppliers">0</span>
          </button>
          <button type="button" class="tab-btn" data-tab="history">
            Riwayat Pelunasan (Lunas)
            <span class="tab-count" id="tabCountHistory">0</span>
          </button>
        </div>
      </div>

      <!-- TAB 1: Active Outstanding Transactions -->
      <div class="tab-panel active" id="tabPanelActive">
        <div class="table-toolbar">
          <div class="toolbar-left">
            <div class="status-pills" id="statusFilterPills">
              <button type="button" class="pill-filter active" data-status="ALL">Semua Aktif</button>
              <button type="button" class="pill-filter" data-status="BELUM_SJ">Belum Ada Surat Jalan</button>
              <button type="button" class="pill-filter" data-status="BELUM_FAKTUR">Belum Ada Faktur</button>
              <button type="button" class="pill-filter" data-status="SUDAH_FAKTUR">Sudah Ada Faktur</button>
              <button type="button" class="pill-filter" data-status="LUNAS">LUNAS</button>
            </div>
          </div>
          <div class="search-box">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
            <input type="text" id="searchActive" class="input-control" placeholder="Cari No PO, SJ, Faktur, Bahan..." />
          </div>
        </div>

        <div class="table-responsive">
          <table class="data-table">
            <thead>
              <tr>
                <th>No. PO &amp; Tanggal</th>
                <th>Supplier &amp; Kategori</th>
                <th>Item Bahan</th>
                <th>Dokumen (SJ / Faktur)</th>
                <th>Status</th>
                <th class="text-right">Outstanding (Rp)</th>
                <th class="text-right">Aksi Cepat</th>
              </tr>
            </thead>
            <tbody id="activeTxBody"></tbody>
          </table>
        </div>
      </div>

      <!-- TAB 2: Supplier Limit Control -->
      <div class="tab-panel" id="tabPanelSuppliers">
        <div class="table-toolbar">
          <div class="toolbar-left">
            <span style="font-size:13px;color:var(--text-secondary);">
              Pantau plafon, pemakaian, dan sisa limit masing-masing supplier bahan cetak. Total plafon seluruh supplier dibatasi oleh Batasan Limit Total.
            </span>
          </div>
          <button type="button" class="btn btn-primary btn-sm" id="btnAddSupplierFromTab">+ Tambah Supplier</button>
        </div>
        <div class="supplier-tab-summary" id="supplierTabCapSummary"></div>
        <div class="supplier-grid" id="supplierCardsGrid"></div>
      </div>

      <!-- TAB 3: Paid History -->
      <div class="tab-panel" id="tabPanelHistory">
        <div class="table-toolbar">
          <div class="toolbar-left">
            <span style="font-size:13px;color:var(--text-secondary);">
              Transaksi yang sudah lunas tidak lagi memotong limit <strong>Used</strong> (plafon <strong>Available</strong> telah dipulihkan).
            </span>
          </div>
          <div class="search-box">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
            <input type="text" id="searchHistory" class="input-control" placeholder="Cari riwayat lunas..." />
          </div>
        </div>
        <div class="table-responsive">
          <table class="data-table">
            <thead>
              <tr>
                <th>No. PO &amp; Faktur</th>
                <th>Supplier &amp; Kategori</th>
                <th>Item Bahan</th>
                <th>Tanggal Lunas &amp; Metode</th>
                <th class="text-right">Total Dibayar (Rp)</th>
                <th class="text-right">Aksi</th>
              </tr>
            </thead>
            <tbody id="historyTxBody"></tbody>
          </table>
        </div>
      </div>
    </section>
  </div>

  <!-- ================================================================
       MODAL 1: BUAT / EDIT PO (WITH LIVE OVER-LIMIT VALIDATION)
       ================================================================ -->
  <div class="modal-backdrop" id="modalPO">
    <div class="modal-dialog modal-lg">
      <div class="modal-header">
        <h3 id="modalPOTitle">Buat Purchase Order (PO) Baru</h3>
        <button type="button" class="modal-close" data-close-modal>&times;</button>
      </div>
      <form id="formPO">
        <div class="modal-body">
          <input type="hidden" id="poId" />
          <div class="form-grid">
            <div class="form-group full" id="poBranchGroup" style="display:none;">
              <label for="poBranch">Cabang *</label>
              <select id="poBranch" class="select-control"></select>
            </div>
            <div class="form-group">
              <label for="poNumber">Nomor PO *</label>
              <input type="text" id="poNumber" class="input-control" required />
            </div>
            <div class="form-group">
              <label for="poDate">Tanggal PO *</label>
              <input type="date" id="poDate" class="input-control" required />
            </div>
            <div class="form-group">
              <label for="poSupplier">Supplier *</label>
              <select id="poSupplier" class="select-control" required></select>
            </div>
            <div class="form-group">
              <label for="poCategory">Kategori Bahan *</label>
              <select id="poCategory" class="select-control" required></select>
            </div>
            <div class="form-group full">
              <label for="poItemDesc">Deskripsi Bahan Cetak *</label>
              <input type="text" id="poItemDesc" class="input-control" placeholder="Contoh: Flexi China 280gr 3.2m x 70m, Sticker Vinyl Ritrama..." required />
            </div>
            <div class="form-group">
              <label for="poQty">Qty &amp; Satuan</label>
              <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;">
                <input type="number" id="poQty" class="input-control" min="1" step="any" value="1" required />
                <input type="text" id="poUnit" class="input-control" value="Roll" placeholder="Roll/Rim/Pcs" required />
              </div>
            </div>
            <div class="form-group">
              <label for="poAmount">Total Nominal Pembelian (Rp) *</label>
              <input type="number" id="poAmount" class="input-control" min="1" step="1" placeholder="Contoh: 15000000" required />
              <span class="form-hint" id="poAmountPreview">Rp 0</span>
            </div>
            <div class="form-group">
              <label for="poStatus">Status Awal Dokumen</label>
              <select id="poStatus" class="select-control">
                <option value="BELUM_SJ">Belum Ada Surat Jalan (PO Baru)</option>
                <option value="BELUM_FAKTUR">Belum Ada Faktur (Barang Sudah Datang)</option>
                <option value="SUDAH_FAKTUR">Sudah Ada Faktur (Tagihan Sudah Masuk)</option>
              </select>
            </div>
            <div class="form-group" id="poDocExtraGroup" style="display:none;">
              <label for="poDocNumber" id="poDocNumberLabel">Nomor Dokumen</label>
              <input type="text" id="poDocNumber" class="input-control" placeholder="Opsional" />
            </div>
            <div class="form-group full">
              <label for="poNotes">Catatan</label>
              <textarea id="poNotes" placeholder="Keterangan tambahan (opsional)..."></textarea>
            </div>
          </div>

          <!-- Real-Time Over-Limit Validator Box -->
          <div class="limit-check-box" id="poLimitCheckBox">
            <div class="limit-check-title" id="poLimitCheckTitle">
              Simulasi Dampak Budget Real-Time
            </div>
            <div class="limit-sim-grid" id="poLimitSimGrid"></div>
            <div class="override-box" id="poOverrideBox" style="display:none;">
              <div class="form-group">
                <label for="poOverrideReason" style="color:#991b1b;">Alasan Otorisasi Over-Limit (Wajib diisi pada mode Peringatan) *</label>
                <input type="text" id="poOverrideReason" class="input-control" placeholder="Contoh: Disetujui Owner / Order Urgent Klien Besar" />
              </div>
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-outline" data-close-modal>Batal</button>
          <button type="submit" class="btn btn-primary" id="btnSubmitPO">Simpan PO</button>
        </div>
      </form>
    </div>
  </div>

  <!-- ================================================================
       MODAL 2: 1-KLIK UPDATE STATUS (SJ / FAKTUR / PELUNASAN)
       ================================================================ -->
  <div class="modal-backdrop" id="modalWorkflow">
    <div class="modal-dialog">
      <div class="modal-header">
        <h3 id="wfTitle">Update Status Transaksi</h3>
        <button type="button" class="modal-close" data-close-modal>&times;</button>
      </div>
      <form id="formWorkflow">
        <div class="modal-body">
          <input type="hidden" id="wfTxId" />
          <input type="hidden" id="wfMode" />
          <div id="wfSummaryBanner" style="padding:10px 14px;background:#f8fafc;border:1px solid var(--border-color);border-radius:8px;margin-bottom:14px;font-size:13px;"></div>
          <div id="wfFields" class="form-grid"></div>
          <div id="wfLimitWarning" class="limit-check-box is-over" style="display:none;"></div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-outline" data-close-modal>Batal</button>
          <button type="submit" class="btn btn-primary" id="btnSubmitWorkflow">Konfirmasi</button>
        </div>
      </form>
    </div>
  </div>

  <!-- ================================================================
       MODAL 3: DETAIL & TIMELINE TRANSAKSI
       ================================================================ -->
  <div class="modal-backdrop" id="modalDetail">
    <div class="modal-dialog">
      <div class="modal-header">
        <h3 id="detailTitle">Detail Transaksi</h3>
        <button type="button" class="modal-close" data-close-modal>&times;</button>
      </div>
      <div class="modal-body" id="detailBody"></div>
      <div class="modal-footer" style="justify-content:space-between;flex-wrap:wrap;">
        <div style="display:flex;gap:8px;flex-wrap:wrap;">
          <a href="#" target="_blank" rel="noopener" class="btn btn-outline btn-sm" id="btnDetailPreviewFaktur">Lihat Faktur / Tanda Lunas</a>
          <a href="#" class="btn btn-success btn-sm" id="btnDetailDownloadPdf">Download PDF</a>
        </div>
        <button type="button" class="btn btn-outline" data-close-modal>Tutup</button>
      </div>
    </div>
  </div>

  <!-- ================================================================
       MODAL 4: PENGATURAN DINAMIS (LIMIT, OVER-LIMIT POLICY, SUPPLIER, KATEGORI)
       ================================================================ -->
  <div class="modal-backdrop" id="modalSettings">
    <div class="modal-dialog modal-lg">
      <div class="modal-header">
        <h3>Pengaturan Plafon Limit, Kebijakan &amp; Master Data</h3>
        <button type="button" class="modal-close" data-close-modal>&times;</button>
      </div>
      <div class="modal-body">
        <div id="settingsBranchNotice" class="sup-allocation-banner" style="display:none;"></div>
        <!-- Section 1: Batasan Limit Total & Over-Limit Policy -->
        <div class="settings-section">
          <h4>1. Batasan Limit Total &amp; Kebijakan Over-Limit</h4>
          <p style="margin:0 0 12px;font-size:12.5px;color:var(--text-secondary);">
            Limit aktif pada dashboard merupakan <strong>jumlah plafon limit seluruh supplier</strong> yang dibatasi maksimal sebesar <strong>Batasan Limit Total</strong> di bawah ini.
          </p>
          <div class="form-grid">
            <div class="form-group" id="setGlobalLimitWrap">
              <label for="setGlobalLimit">Batasan Limit Total (Rp) *</label>
              <input type="number" id="setGlobalLimit" class="input-control" min="0" step="100000" />
              <span class="form-hint" id="setGlobalLimitPreview">Rp 0</span>
            </div>
            <div class="form-group">
              <label>Total Plafon Seluruh Supplier (Disetting)</label>
              <div class="settings-readonly-box" id="setSupplierSumBox">
                <strong id="setSupplierSumDisplay">Rp 0</strong>
                <span class="form-hint" id="setSupplierSumNote">0 supplier terdaftar</span>
              </div>
            </div>
            <div class="form-group">
              <label for="setOverlimitPolicy">Validasi Over-Limit saat Input PO</label>
              <select id="setOverlimitPolicy" class="select-control">
                <option value="block">Blokir Otomatis (Strict — Tidak bisa simpan jika over-limit)</option>
                <option value="warn">Peringatan + Otorisasi (Boleh lanjut dengan alasan tertulis)</option>
              </select>
            </div>
            <div class="form-group">
              <label for="setWarnThreshold">Ambang Peringatan Pemakaian (%)</label>
              <input type="number" id="setWarnThreshold" class="input-control" min="50" max="100" value="85" />
            </div>
          </div>
          <div style="margin-top:12px;text-align:right;">
            <button type="button" class="btn btn-primary btn-sm" id="btnSaveGeneralSettings">Simpan Batasan &amp; Kebijakan</button>
          </div>
        </div>

        <!-- Section 2: Master Supplier & Plafon per Supplier -->
        <div class="settings-section">
          <h4>2. Master Supplier &amp; Limit Kredit per Supplier</h4>
          <div class="sup-allocation-banner" id="supAllocationBanner"></div>
          <form id="formSupplier" class="form-grid" style="background:#f8fafc;padding:12px;border-radius:8px;border:1px solid var(--border-color);">
            <input type="hidden" id="supEditId" />
            <div class="form-group">
              <label for="supName">Nama Supplier *</label>
              <input type="text" id="supName" class="input-control" placeholder="PT / CV / UD..." required />
            </div>
            <div class="form-group">
              <label for="supLimit">Limit Plafon Supplier (Rp) *</label>
              <input type="number" id="supLimit" class="input-control" min="0" step="100000" placeholder="50000000" required />
              <span class="form-hint" id="supLimitHint">Rp 0</span>
            </div>
            <div class="form-group">
              <label for="supPic">Nama PIC</label>
              <input type="text" id="supPic" class="input-control" placeholder="Nama kontak sales" />
            </div>
            <div class="form-group">
              <label for="supTop">Telepon &amp; TOP (Hari)</label>
              <div style="display:grid;grid-template-columns:1.4fr 0.8fr;gap:8px;">
                <input type="text" id="supPhone" class="input-control" placeholder="08xx..." />
                <input type="number" id="supTop" class="input-control" min="0" value="30" title="Term of Payment (Hari)" />
              </div>
            </div>
            <div class="form-group full" style="flex-direction:row;justify-content:flex-end;gap:8px;">
              <button type="button" class="btn btn-ghost btn-sm" id="btnCancelSupEdit" style="display:none;">Batal Edit</button>
              <button type="submit" class="btn btn-primary btn-sm" id="btnSaveSupplier">+ Tambah Supplier</button>
            </div>
          </form>
          <div class="inline-list" id="settingsSupplierList"></div>
        </div>

        <!-- Section 3: Master Kategori Bahan -->
        <div class="settings-section" id="settingsCategorySection">
          <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;margin-bottom:12px;">
            <h4 style="margin:0;">3. Kategori Bahan Cetak Snaprint Digital Printing</h4>
            <button type="button" class="btn btn-outline btn-xs" id="btnSyncDefaultCategories">Muat Semua Kategori Standar</button>
          </div>
          <div style="display:flex;gap:8px;">
            <input type="text" id="newCategoryInput" class="input-control" style="flex:1;" placeholder="Tambah kategori baru (misal: Kertas Foto, Neon Flex)..." />
            <button type="button" class="btn btn-outline btn-sm" id="btnAddCategory">Tambah</button>
          </div>
          <div style="display:flex;flex-wrap:wrap;gap:8px;margin-top:12px;" id="settingsCategoryList"></div>
        </div>

        <!-- Section 4: Data Management -->
        <div class="settings-section" style="border-color:#fecaca;background:#fffafa;margin-bottom:0;">
          <h4 style="color:#991b1b;">4. Manajemen Data Database SQL</h4>
          <p style="margin:0 0 12px;font-size:12.5px;color:var(--text-secondary);">
            Gunakan tombol di bawah untuk mengosongkan data contoh di database SQL saat siap memakai data asli Snaprint, atau mengembalikan data demo untuk simulasi.
          </p>
          <div style="display:flex;flex-wrap:wrap;gap:10px;">
            <button type="button" class="btn btn-danger btn-sm" id="btnClearProduction">Kosongkan Data (Mulai Data Asli)</button>
            <button type="button" class="btn btn-outline btn-sm" id="btnResetDemo">Muat Ulang Data Demo Snaprint</button>
          </div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline" data-close-modal>Tutup</button>
      </div>
    </div>
  </div>

  <!-- ================================================================
       MODAL 5: EXPORT EXCEL/CSV & BACKUP JSON
       ================================================================ -->
  <div class="modal-backdrop" id="modalBackup">
    <div class="modal-dialog">
      <div class="modal-header">
        <h3>Export Laporan &amp; Backup Database SQL</h3>
        <button type="button" class="modal-close" data-close-modal>&times;</button>
      </div>
      <div class="modal-body">
        <div class="settings-section">
          <h4>Export Laporan ke Excel (.CSV)</h4>
          <p style="margin:0 0 12px;font-size:12.5px;color:var(--text-secondary);">
            Unduh seluruh data transaksi PO, Surat Jalan, Faktur, dan Pelunasan langsung dari database SQL dalam format CSV yang rapi dibuka di Microsoft Excel.
          </p>
          <button type="button" class="btn btn-success" id="btnExportCSV">Unduh Laporan Excel (.CSV)</button>
        </div>

        <div class="settings-section" style="margin-bottom:0;">
          <h4>Backup &amp; Restore Database (.JSON)</h4>
          <p style="margin:0 0 12px;font-size:12.5px;color:var(--text-secondary);">
            Seluruh data tersimpan permanen di database SQL Laravel. Simpan file backup secara berkala atau gunakan untuk memindahkan data antar server.
          </p>
          <div style="display:flex;flex-wrap:wrap;gap:10px;align-items:center;">
            <button type="button" class="btn btn-primary" id="btnExportJSON">Download Backup (.JSON)</button>
            <label class="btn btn-outline" style="margin:0;cursor:pointer;">
              Restore dari File (.JSON)
              <input type="file" id="inputImportJSON" accept=".json" style="display:none;" />
            </label>
          </div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline" data-close-modal>Tutup</button>
      </div>
    </div>
  </div>

  <!-- ================================================================
       MODAL 6: KELOLA MULTI-CABANG & AKUN USERNAME (SUPERADMIN ONLY)
       ================================================================ -->
  <div class="modal-backdrop" id="modalBranches">
    <div class="modal-dialog modal-lg">
      <div class="modal-header">
        <h3>Kelola Multi-Cabang &amp; Akun Username</h3>
        <button type="button" class="modal-close" data-close-modal>&times;</button>
      </div>
      <div class="modal-body">
        <!-- Section 1: Master Cabang -->
        <div class="settings-section">
          <h4>1. Daftar Cabang &amp; Tambah Cabang Baru</h4>
          <p style="margin:0 0 12px;font-size:12.5px;color:var(--text-secondary);">
            Setiap cabang memiliki Batasan Limit Total, daftar supplier, dan transaksi PO masing-masing. Saat membuat cabang baru, username login cabang langsung dibuat otomatis.
          </p>
          <form id="formBranch" class="form-grid" style="background:#f8fafc;padding:12px;border-radius:8px;border:1px solid var(--border-color);">
            <input type="hidden" id="branchEditId" />
            <div class="form-group">
              <label for="branchName">Nama Cabang *</label>
              <input type="text" id="branchName" class="input-control" placeholder="Contoh: Snaprint Tambun Selatan" required />
            </div>
            <div class="form-group">
              <label for="branchCode">Kode Cabang *</label>
              <input type="text" id="branchCode" class="input-control" placeholder="Contoh: TAMBUN" maxlength="30" required />
            </div>
            <div class="form-group">
              <label for="branchGlobalLimit">Batasan Limit Total Cabang (Rp) *</label>
              <input type="number" id="branchGlobalLimit" class="input-control" min="0" step="100000" value="50000000" required />
              <span class="form-hint" id="branchLimitPreview">Rp 50.000.000</span>
            </div>
            <div class="form-group">
              <label for="branchPhone">Telepon / Status Cabang</label>
              <div style="display:grid;grid-template-columns:1.3fr 0.9fr;gap:8px;">
                <input type="text" id="branchPhone" class="input-control" placeholder="08xx..." />
                <select id="branchIsActive" class="select-control">
                  <option value="1">Aktif</option>
                  <option value="0">Nonaktif</option>
                </select>
              </div>
            </div>
            <div class="form-group full">
              <label for="branchAddress">Alamat Cabang</label>
              <input type="text" id="branchAddress" class="input-control" placeholder="Alamat cabang (opsional)" />
            </div>

            <!-- Initial Branch Account fields (shown when creating new branch) -->
            <div class="form-group full" id="branchInitAccountBlock" style="padding-top:8px;border-top:1px dashed var(--border-strong);">
              <strong style="font-size:12.5px;color:#0b6bcb;margin-bottom:4px;">Akun Login Username untuk Cabang Baru</strong>
              <div class="form-grid" style="margin-top:4px;">
                <div class="form-group">
                  <label for="branchInitUsername">Username Cabang *</label>
                  <input type="text" id="branchInitUsername" class="input-control" placeholder="Contoh: cabang_tambun" />
                </div>
                <div class="form-group">
                  <label for="branchInitPassword">Password Cabang *</label>
                  <input type="text" id="branchInitPassword" class="input-control" placeholder="Minimal 6 karakter" />
                </div>
                <div class="form-group full">
                  <label for="branchInitPicName">Nama Admin / PIC Cabang</label>
                  <input type="text" id="branchInitPicName" class="input-control" placeholder="Opsional (default: Admin Nama Cabang)" />
                </div>
              </div>
            </div>

            <div class="form-group full" style="flex-direction:row;justify-content:flex-end;gap:8px;">
              <button type="button" class="btn btn-ghost btn-sm" id="btnCancelBranchEdit" style="display:none;">Batal Edit</button>
              <button type="submit" class="btn btn-primary btn-sm" id="btnSaveBranch">+ Tambah Cabang &amp; Akun</button>
            </div>
          </form>
          <div class="inline-list" id="branchesList"></div>
        </div>

        <!-- Section 2: Master Akun Username -->
        <div class="settings-section" style="margin-bottom:0;">
          <h4>2. Manajemen Akun Username (Superadmin &amp; Admin Cabang)</h4>
          <form id="formUser" class="form-grid" style="background:#f8fafc;padding:12px;border-radius:8px;border:1px solid var(--border-color);">
            <input type="hidden" id="userEditId" />
            <div class="form-group">
              <label for="userUsername">Username *</label>
              <input type="text" id="userUsername" class="input-control" placeholder="Tanpa spasi, misal: cabang_cibitung" required />
            </div>
            <div class="form-group">
              <label for="userName">Nama Lengkap *</label>
              <input type="text" id="userName" class="input-control" placeholder="Nama PIC / Admin" required />
            </div>
            <div class="form-group">
              <label for="userRole">Role Akses *</label>
              <select id="userRole" class="select-control">
                <option value="branch_admin">Admin Cabang (Khusus 1 Cabang)</option>
                <option value="superadmin">Superadmin (Semua Cabang)</option>
              </select>
            </div>
            <div class="form-group" id="userBranchGroup">
              <label for="userBranchId">Cabang *</label>
              <select id="userBranchId" class="select-control"></select>
            </div>
            <div class="form-group">
              <label for="userPassword" id="userPasswordLabel">Password *</label>
              <input type="text" id="userPassword" class="input-control" placeholder="Minimal 6 karakter" />
            </div>
            <div class="form-group">
              <label for="userIsActive">Status Akun</label>
              <select id="userIsActive" class="select-control">
                <option value="1">Aktif</option>
                <option value="0">Nonaktif</option>
              </select>
            </div>
            <div class="form-group full" style="flex-direction:row;justify-content:flex-end;gap:8px;">
              <button type="button" class="btn btn-ghost btn-sm" id="btnCancelUserEdit" style="display:none;">Batal Edit</button>
              <button type="submit" class="btn btn-primary btn-sm" id="btnSaveUser">+ Tambah Akun Username</button>
            </div>
          </form>
          <div class="inline-list" id="usersList"></div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline" data-close-modal>Tutup</button>
      </div>
    </div>
  </div>

  <!-- ================================================================
       MODAL 7: GANTI PASSWORD AKUN SENDIRI
       ================================================================ -->
  <div class="modal-backdrop" id="modalPassword">
    <div class="modal-dialog">
      <div class="modal-header">
        <h3>Ganti Password Akun</h3>
        <button type="button" class="modal-close" data-close-modal>&times;</button>
      </div>
      <form id="formChangePassword">
        <div class="modal-body">
          <div class="form-grid">
            <div class="form-group full">
              <label for="cpCurrent">Password Lama *</label>
              <input type="password" id="cpCurrent" class="input-control" required />
            </div>
            <div class="form-group">
              <label for="cpNew">Password Baru *</label>
              <input type="password" id="cpNew" class="input-control" minlength="6" required />
            </div>
            <div class="form-group">
              <label for="cpConfirm">Konfirmasi Password Baru *</label>
              <input type="password" id="cpConfirm" class="input-control" minlength="6" required />
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-outline" data-close-modal>Batal</button>
          <button type="submit" class="btn btn-primary">Simpan Password Baru</button>
        </div>
      </form>
    </div>
  </div>

  <!-- Toast Container -->
  <div class="toast-container" id="toastContainer"></div>

  <script>
    window.__SNAPRINT_INITIAL_STATE__ = @json($initialState);
  </script>
  <script src="{{ asset('js/store.js') }}"></script>
  <script src="{{ asset('js/chart.js') }}"></script>
  <script src="{{ asset('js/app.js') }}"></script>
</body>
</html>
