/**
 * SNAPRINT — Kontrol Budget Pembelian Bahan (Laravel + SQL Edition)
 * Main UI Controller — Identical Visual Design & Workflows, Powered by SQL API
 */
(function (window, document) {
  'use strict';

  const Store = window.SnaprintStore;
  const Chart = window.SnaprintChart;
  const { STATUS, STATUS_META, formatRupiah, formatDateID, todayISO, addDaysISO } = Store;

  const ui = {
    scopeSupplier: 'ALL',
    scopeCategory: 'ALL',
    chartMode: 'count',
    activeTab: 'active',
    statusFilter: 'ALL',
    searchActive: '',
    searchHistory: ''
  };

  function escapeHtml(str) {
    return String(str === null || str === undefined ? '' : str)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
  }

  function showToast(message, type = 'success') {
    const container = document.getElementById('toastContainer');
    const el = document.createElement('div');
    el.className = `toast ${type}`;
    el.textContent = message;
    container.appendChild(el);
    setTimeout(() => {
      el.style.opacity = '0';
      el.style.transition = 'opacity 0.25s ease';
      setTimeout(() => el.remove(), 260);
    }, 3400);
  }

  function openModal(id) {
    const el = document.getElementById(id);
    if (el) el.classList.add('open');
  }

  function closeModal(id) {
    const el = document.getElementById(id);
    if (el) el.classList.remove('open');
  }

  function closeAllModals() {
    document.querySelectorAll('.modal-backdrop.open').forEach((m) => m.classList.remove('open'));
  }

  // =========================================================================
  // Main Render Pipeline
  // =========================================================================
  function renderAll() {
    renderAuthAndBranchControls();
    renderScopeSelectors();
    renderDashboard();
    renderActiveTransactions();
    renderSupplierCards();
    renderHistoryTransactions();
  }

  function renderAuthAndBranchControls() {
    const state = Store.getState();
    const auth = state.auth || null;
    if (!auth) return;

    const roleTag = document.getElementById('headerUserRoleTag');
    const userNameEl = document.getElementById('headerUserName');
    const btnBranches = document.getElementById('btnOpenBranches');
    const branchGroup = document.getElementById('scopeBranchGroup');
    const branchSelect = document.getElementById('scopeBranch');
    const branchLocked = document.getElementById('branchLockedBadge');

    if (auth.isSuperadmin) {
      roleTag.textContent = 'SUPERADMIN';
      roleTag.className = 'user-role-tag is-superadmin';
      userNameEl.textContent = auth.username || auth.name;
      btnBranches.style.display = 'inline-flex';
      branchGroup.style.display = 'flex';
      branchLocked.style.display = 'none';

      const branches = state.branches || [];
      branchSelect.innerHTML =
        `<option value="ALL">Semua Cabang (Konsolidasi — ${branches.length})</option>` +
        branches
          .map(
            (b) =>
              `<option value="${escapeHtml(b.id)}">${escapeHtml(b.name)} (${escapeHtml(b.code)})${b.isActive ? '' : ' [Nonaktif]'}</option>`
          )
          .join('');
      branchSelect.value = state.activeBranchId || 'ALL';
    } else {
      roleTag.textContent = auth.branchCode || 'CABANG';
      roleTag.className = 'user-role-tag';
      userNameEl.textContent = auth.username || auth.name;
      btnBranches.style.display = 'none';
      branchGroup.style.display = 'none';
      branchLocked.style.display = 'inline-flex';
      branchLocked.textContent = `Cabang: ${auth.branchName || '-'}`;
    }
  }

  function renderScopeSelectors() {
    const state = Store.getState();

    if (ui.scopeSupplier !== 'ALL' && !Store.getSupplierById(ui.scopeSupplier)) {
      ui.scopeSupplier = 'ALL';
    }
    if (ui.scopeCategory !== 'ALL' && !state.categories.includes(ui.scopeCategory)) {
      ui.scopeCategory = 'ALL';
    }

    const supSelect = document.getElementById('scopeSupplier');
    const showBranchTag = state.activeBranchId === 'ALL';
    supSelect.innerHTML =
      `<option value="ALL">Semua Supplier</option>` +
      state.suppliers
        .map((s) => {
          const label = showBranchTag && s.branchCode ? `${s.name} [${s.branchCode}]` : s.name;
          return `<option value="${escapeHtml(s.id)}">${escapeHtml(label)}</option>`;
        })
        .join('');
    supSelect.value = ui.scopeSupplier;

    const catSelect = document.getElementById('scopeCategory');
    catSelect.innerHTML =
      `<option value="ALL">Semua Kategori Bahan</option>` +
      state.categories
        .map((c) => `<option value="${escapeHtml(c)}">${escapeHtml(c)}</option>`)
        .join('');
    catSelect.value = ui.scopeCategory;

    const resetBtn = document.getElementById('btnResetScope');
    resetBtn.style.display =
      ui.scopeSupplier !== 'ALL' || ui.scopeCategory !== 'ALL' ? 'inline-flex' : 'none';

    const policyBadge = document.getElementById('policyBadge');
    if (state.settings.overlimitPolicy === 'block') {
      policyBadge.className = 'policy-badge';
      policyBadge.innerHTML = `&#128274; Proteksi Over-Limit: <strong>Blokir Otomatis</strong>`;
    } else {
      policyBadge.className = 'policy-badge soft';
      policyBadge.innerHTML = `&#9888; Proteksi Over-Limit: <strong>Peringatan + Otorisasi</strong>`;
    }
  }

  function renderDashboard() {
    const state = Store.getState();
    const m = Store.getMetrics({
      supplierId: ui.scopeSupplier,
      category: ui.scopeCategory
    });
    const alloc = m.allocation;

    document.getElementById('scopeName').textContent = m.scopeName;
    document.getElementById('scopeSubtitle').textContent = m.scopeSubtitle;

    const clampedPct = Math.min(100, Math.max(0, m.usedPct));
    const fillEl = document.getElementById('usageBarFill');
    fillEl.style.width = `${clampedPct.toFixed(1)}%`;
    fillEl.className = 'usage-bar-fill';
    if (m.available < 0) {
      fillEl.classList.add('danger');
    } else if (m.usedPct >= (state.settings.warningThresholdPct || 85)) {
      fillEl.classList.add('warn');
    }
    document.getElementById('usagePctLabel').textContent = `${m.usedPct.toFixed(1)}% terpakai`;

    const overdueBadge = document.getElementById('scopeOverdueBadge');
    if (m.overdueCount > 0) {
      overdueBadge.style.display = 'inline-flex';
      overdueBadge.textContent = `${m.overdueCount} Faktur Jatuh Tempo (${formatRupiah(m.overdueAmount, true)})`;
    } else {
      overdueBadge.style.display = 'none';
    }

    const alertBanner = document.getElementById('alertBanner');
    const alertText = document.getElementById('alertBannerText');
    const btnAlertAction = document.getElementById('btnAlertAction');

    if (m.available < 0) {
      alertBanner.className = 'alert-banner danger';
      alertText.innerHTML = `<strong>PERINGATAN OVER-LIMIT:</strong> Pemakaian budget pada <em>${escapeHtml(m.scopeName)}</em> melebihi plafon sebesar <strong>${formatRupiah(Math.abs(m.available), true)}</strong>. Segera lakukan pelunasan faktur atau evaluasi limit.`;
      btnAlertAction.textContent = 'Lihat Faktur Aktif';
      btnAlertAction.onclick = () => drillDownToStatus(STATUS.SUDAH_FAKTUR);
    } else if (alloc.isOverCap) {
      alertBanner.className = 'alert-banner warning';
      alertText.innerHTML = `<strong>PLAFON SUPPLIER MELEBIHI BATASAN TOTAL:</strong> Jumlah plafon seluruh supplier (<strong>${formatRupiah(alloc.totalSupplierLimit, true)}</strong>) melebihi Batasan Limit Total (<strong>${formatRupiah(alloc.cap, true)}</strong>). Limit aktif di dashboard dibatasi pada <strong>${formatRupiah(alloc.cap, true)}</strong>.`;
      btnAlertAction.textContent = 'Atur Limit & Supplier';
      btnAlertAction.onclick = () => openSettingsModal(null);
    } else if (m.usedPct >= (state.settings.warningThresholdPct || 85)) {
      alertBanner.className = 'alert-banner warning';
      alertText.innerHTML = `<strong>MENDEKATI BATAS PLAFON (${m.usedPct.toFixed(1)}%):</strong> Sisa budget tersedia tinggal <strong>${formatRupiah(m.available, true)}</strong>. Harap perhatikan kontrol pembelian bahan.`;
      btnAlertAction.textContent = 'Kelola Limit';
      btnAlertAction.onclick = () => openSettingsModal(null);
    } else if (m.overdueCount > 0) {
      alertBanner.className = 'alert-banner warning';
      alertText.innerHTML = `<strong>PENGINGAT JATUH TEMPO:</strong> Terdapat <strong>${m.overdueCount} faktur</strong> yang melewati jatuh tempo senilai <strong>${formatRupiah(m.overdueAmount, true)}</strong>.`;
      btnAlertAction.textContent = 'Proses Pelunasan';
      btnAlertAction.onclick = () => drillDownToStatus(STATUS.SUDAH_FAKTUR);
    } else {
      alertBanner.className = 'alert-banner hidden';
    }

    document.getElementById('kpiLimit').textContent = formatRupiah(m.limit);
    if (ui.scopeSupplier === 'ALL') {
      document.getElementById('kpiLimitSub').textContent = alloc.isOverCap
        ? `Dibatasi maks. ${formatRupiah(alloc.cap)} (Total supplier: ${formatRupiah(alloc.totalSupplierLimit)})`
        : `Total ${alloc.supplierCount} supplier • Maks. ${formatRupiah(alloc.cap)}`;
    } else {
      const sharePct = alloc.cap > 0 ? ((m.limit / alloc.cap) * 100).toFixed(1) : '0.0';
      document.getElementById('kpiLimitSub').textContent = `Plafon supplier (${sharePct}% dari batas total)`;
    }

    // Batasan Limit Total vs Jumlah Plafon Seluruh Supplier Bar
    const capBar = document.getElementById('limitCapBar');
    capBar.classList.toggle('is-overcap', alloc.isOverCap);

    document.getElementById('dashGlobalLimitCap').textContent = formatRupiah(alloc.cap, true);

    const totalSupEl = document.getElementById('dashTotalSupplierLimit');
    totalSupEl.textContent = formatRupiah(alloc.totalSupplierLimit, true);
    totalSupEl.className = `limit-cap-value ${alloc.isOverCap ? 'text-red' : 'text-green'}`;

    document.getElementById('dashSupplierCountBadge').textContent = `${alloc.supplierCount} Supplier`;
    document.getElementById('dashSupplierLimitMeta').textContent = alloc.isOverCap
      ? `Melebihi batasan total — Limit aktif dibatasi ke ${formatRupiah(alloc.cap, true)}`
      : 'Penjumlahan plafon limit seluruh supplier yang disetting';

    const allocLabelEl = document.getElementById('dashAllocationLabel');
    const allocRemEl = document.getElementById('dashAllocationRemaining');
    const allocBadgeEl = document.getElementById('dashAllocationStatusBadge');
    const allocBarFill = document.getElementById('dashAllocationBarFill');

    if (alloc.isOverCap) {
      allocLabelEl.textContent = 'Kelebihan Setting Plafon';
      allocRemEl.textContent = `+${formatRupiah(alloc.overCapBy, true)}`;
      allocRemEl.className = 'limit-cap-value text-red';
      allocBadgeEl.textContent = `${alloc.allocatedPct.toFixed(0)}% (Melebihi Batas)`;
      allocBadgeEl.className = 'limit-cap-pill is-danger';
      allocBarFill.style.width = '100%';
      allocBarFill.className = 'limit-cap-progress-fill danger';
    } else {
      allocLabelEl.textContent = 'Sisa Kuota Alokasi Supplier';
      allocRemEl.textContent = formatRupiah(alloc.remainingAllocation, true);
      allocRemEl.className = `limit-cap-value ${alloc.remainingAllocation > 0 ? 'text-blue' : ''}`;
      allocBadgeEl.textContent = `${alloc.allocatedPct.toFixed(1)}% teralokasi`;
      allocBadgeEl.className = `limit-cap-pill ${alloc.allocatedPct >= 100 ? 'is-warn' : 'is-safe'}`;
      allocBarFill.style.width = `${Math.min(100, Math.max(0, alloc.allocatedPct)).toFixed(1)}%`;
      allocBarFill.className = `limit-cap-progress-fill ${alloc.allocatedPct >= 100 ? 'warn' : ''}`;
    }

    document.getElementById('kpiUsed').textContent = formatRupiah(m.used);
    document.getElementById('kpiUsedCount').textContent = `${m.totalActiveCount} PO Aktif`;

    document.getElementById('kpiAvailable').textContent = formatRupiah(m.available);
    const availCard = document.getElementById('kpiAvailableCard');
    const availStatus = document.getElementById('kpiAvailStatus');
    if (m.available < 0) {
      availCard.classList.add('is-overlimit');
      availStatus.textContent = 'OVER-LIMIT!';
    } else if (m.available === 0) {
      availCard.classList.add('is-overlimit');
      availStatus.textContent = 'HABIS';
    } else {
      availCard.classList.remove('is-overlimit');
      availStatus.textContent = `${Math.max(0, 100 - m.usedPct).toFixed(0)}% Sisa`;
    }

    document.getElementById('bdCountSudahFaktur').textContent = m.breakdown.SUDAH_FAKTUR.count;
    document.getElementById('bdAmtSudahFaktur').textContent = formatRupiah(m.breakdown.SUDAH_FAKTUR.amount);

    document.getElementById('bdCountBelumFaktur').textContent = m.breakdown.BELUM_FAKTUR.count;
    document.getElementById('bdAmtBelumFaktur').textContent = formatRupiah(m.breakdown.BELUM_FAKTUR.amount);

    document.getElementById('bdCountBelumSJ').textContent = m.breakdown.BELUM_SJ.count;
    document.getElementById('bdAmtBelumSJ').textContent = formatRupiah(m.breakdown.BELUM_SJ.amount);

    document.getElementById('bdTotalCount').textContent = m.totalActiveCount;
    document.getElementById('bdTotalAmt').textContent = formatRupiah(m.used);

    document.querySelectorAll('#breakdownTableBody tr').forEach((row) => {
      row.classList.toggle('active-row', ui.statusFilter === row.dataset.status);
    });

    updateDrilldownCard('BelumFaktur', m.breakdown.BELUM_FAKTUR, STATUS.BELUM_FAKTUR);
    updateDrilldownCard('SudahFaktur', m.breakdown.SUDAH_FAKTUR, STATUS.SUDAH_FAKTUR);
    updateDrilldownCard('BelumSJ', m.breakdown.BELUM_SJ, STATUS.BELUM_SJ);

    Chart.renderInvoiceDonut(document.getElementById('donutChartContainer'), {
      breakdown: m.breakdown,
      mode: ui.chartMode,
      onSelectStatus: (status) => drillDownToStatus(status)
    });
  }

  function updateDrilldownCard(suffix, data, statusCode) {
    const badge = document.getElementById(`cardBadge${suffix}`);
    const amt = document.getElementById(`cardAmt${suffix}`);
    const card = document.getElementById(`card${suffix}`);

    badge.textContent = data.count;
    badge.classList.toggle('zero', data.count === 0);
    amt.textContent = formatRupiah(data.amount, true);
    card.classList.toggle('active', ui.statusFilter === statusCode);
  }

  function drillDownToStatus(statusCode) {
    ui.statusFilter = ui.statusFilter === statusCode ? 'ALL' : statusCode;
    switchTab('active');
    renderDashboard();
    renderActiveTransactions();
    document.getElementById('workspaceSection').scrollIntoView({ behavior: 'smooth', block: 'nearest' });
  }

  // =========================================================================
  // Tab 1: Active Transactions Table
  // =========================================================================
  function renderActiveTransactions() {
    const state = Store.getState();

    document.querySelectorAll('#statusFilterPills .pill-filter').forEach((btn) => {
      btn.classList.toggle('active', btn.dataset.status === ui.statusFilter);
    });

    const scopedActive = state.transactions.filter((tx) => {
      if (tx.status === STATUS.LUNAS) return false;
      if (ui.scopeSupplier !== 'ALL' && String(tx.supplierId) !== String(ui.scopeSupplier)) return false;
      if (ui.scopeCategory !== 'ALL' && tx.category !== ui.scopeCategory) return false;
      return true;
    });

    document.getElementById('tabCountActive').textContent = scopedActive.length;

    const sourceList =
      ui.statusFilter === STATUS.LUNAS
        ? state.transactions.filter((tx) => {
            if (tx.status !== STATUS.LUNAS) return false;
            if (ui.scopeSupplier !== 'ALL' && String(tx.supplierId) !== String(ui.scopeSupplier)) return false;
            if (ui.scopeCategory !== 'ALL' && tx.category !== ui.scopeCategory) return false;
            return true;
          })
        : scopedActive;

    const q = ui.searchActive.trim().toLowerCase();
    const filtered = sourceList.filter((tx) => {
      if (ui.statusFilter !== 'ALL' && tx.status !== ui.statusFilter) return false;
      if (!q) return true;
      const sup = Store.getSupplierById(tx.supplierId);
      const hay = [tx.poNumber, tx.itemDesc, tx.category, tx.sjNumber, tx.invoiceNumber, sup ? sup.name : '']
        .join(' ')
        .toLowerCase();
      return hay.includes(q);
    });

    const tbody = document.getElementById('activeTxBody');
    if (filtered.length === 0) {
      tbody.innerHTML = `
        <tr>
          <td colspan="7">
            <div class="empty-state">
              <strong>Tidak ada transaksi yang sesuai filter.</strong>
              <p>Klik <strong>+ Buat PO Baru</strong> untuk mencatat pembelian bahan baru atau ubah filter pencarian.</p>
            </div>
          </td>
        </tr>
      `;
      return;
    }

    tbody.innerHTML = filtered
      .map((tx) => {
        const sup = Store.getSupplierById(tx.supplierId);
        const meta = STATUS_META[tx.status] || STATUS_META.BELUM_SJ;
        const out = Store.getOutstandingAmount(tx);
        const overdue = Store.isOverdue(tx);
        const isLunas = tx.status === STATUS.LUNAS;

        let docInfo = '<span class="sub-meta">Belum dikirim</span>';
        if (tx.status === STATUS.BELUM_FAKTUR) {
          docInfo = `<span class="po-code">SJ: ${escapeHtml(tx.sjNumber || '-')}</span><span class="sub-meta">Tgl SJ: ${formatDateID(tx.sjDate)}</span>`;
        } else if (tx.status === STATUS.SUDAH_FAKTUR) {
          docInfo = `
            <span class="po-code">INV: ${escapeHtml(tx.invoiceNumber || '-')}</span>
            <span class="sub-meta">SJ: ${escapeHtml(tx.sjNumber || '-')} • JT: ${formatDateID(tx.dueDate)}</span>
            ${overdue ? '<span class="badge badge-overdue">Lewat Jatuh Tempo</span>' : ''}
          `;
        } else if (isLunas) {
          docInfo = `
            <span class="po-code">INV: ${escapeHtml(tx.invoiceNumber || '-')} <span class="lunas-stamp" style="margin-left:4px;">LUNAS</span></span>
            <span class="sub-meta">Dibayar: ${formatDateID(tx.paidDate)} • ${escapeHtml(tx.paymentMethod || '-')}</span>
          `;
        }

        let primaryActionBtn = '';
        if (tx.status === STATUS.BELUM_SJ) {
          primaryActionBtn = `<button type="button" class="btn btn-warning btn-xs" data-action="sj" data-id="${escapeHtml(tx.id)}">Terima SJ</button>`;
        } else if (tx.status === STATUS.BELUM_FAKTUR) {
          primaryActionBtn = `<button type="button" class="btn btn-primary btn-xs" data-action="faktur" data-id="${escapeHtml(tx.id)}">Input Faktur</button>`;
        } else if (tx.status === STATUS.SUDAH_FAKTUR) {
          primaryActionBtn = `<button type="button" class="btn btn-success btn-xs" data-action="pay" data-id="${escapeHtml(tx.id)}">Bayar / Lunas</button>`;
        }

        const partialNote =
          !isLunas && tx.paidAmount > 0
            ? `<span class="sub-meta" style="color:#15803d;">Terbayar: ${formatRupiah(tx.paidAmount, true)}</span>`
            : '';

        const statusCell = isLunas
          ? `<span class="lunas-stamp">&#10003; LUNAS</span>`
          : `<span class="badge ${meta.badgeClass}">${meta.label}</span>`;

        const amountCell = isLunas
          ? `<strong style="color:#15803d;">${formatRupiah(tx.amount, true)}</strong><span class="sub-meta" style="color:#15803d;font-weight:700;">LUNAS</span>`
          : `<strong>${formatRupiah(out, true)}</strong>${partialNote}`;

        const actionCell = isLunas
          ? `
            <a href="/transactions/${encodeURIComponent(tx.id)}/faktur-pembayaran/pdf" class="btn btn-success btn-xs" title="Download PDF Faktur &amp; Tanda Lunas">PDF Lunas</a>
            <a href="/transactions/${encodeURIComponent(tx.id)}/faktur-pembayaran" target="_blank" rel="noopener" class="btn btn-outline btn-xs" title="Lihat &amp; Cetak Tanda Lunas">Cetak</a>
            <button type="button" class="btn btn-outline btn-xs" data-action="detail" data-id="${escapeHtml(tx.id)}">Detail</button>
            <button type="button" class="btn btn-ghost btn-xs" style="color:#b45309;" data-action="revert" data-id="${escapeHtml(tx.id)}">Batalkan Lunas</button>
          `
          : `
            ${primaryActionBtn}
            ${tx.status === STATUS.SUDAH_FAKTUR ? `<a href="/transactions/${encodeURIComponent(tx.id)}/faktur-pembayaran/pdf" class="btn btn-outline btn-xs" title="Download PDF Faktur Pembayaran">PDF</a>` : ''}
            <button type="button" class="btn btn-outline btn-xs" data-action="detail" data-id="${escapeHtml(tx.id)}" title="Lihat Detail & Timeline">Detail</button>
            <button type="button" class="btn btn-ghost btn-xs" data-action="edit" data-id="${escapeHtml(tx.id)}" title="Edit PO">Edit</button>
            <button type="button" class="btn btn-ghost btn-xs" style="color:#dc2626;" data-action="delete" data-id="${escapeHtml(tx.id)}" title="Hapus">Hapus</button>
          `;

        return `
          <tr class="${isLunas ? 'lunas-row' : ''}">
            <td>
              <span class="po-code">${escapeHtml(tx.poNumber)}${state.activeBranchId === 'ALL' && tx.branchCode ? `<span class="branch-tag">${escapeHtml(tx.branchCode)}</span>` : ''}</span>
              <span class="sub-meta">${formatDateID(tx.poDate)}</span>
            </td>
            <td>
              <span class="po-code">${escapeHtml(sup ? sup.name : '-')}</span>
              <span class="sub-meta">${escapeHtml(tx.category)}</span>
            </td>
            <td>
              <div>${escapeHtml(tx.itemDesc)}</div>
              <span class="sub-meta">${tx.qty} ${escapeHtml(tx.unit)}</span>
            </td>
            <td>${docInfo}</td>
            <td>${statusCell}</td>
            <td class="text-right font-mono">${amountCell}</td>
            <td>
              <div class="action-cell">
                ${actionCell}
              </div>
            </td>
          </tr>
        `;
      })
      .join('');
  }

  // =========================================================================
  // Tab 2: Supplier Control Cards
  // =========================================================================
  function renderSupplierCards() {
    const items = Store.getAllSupplierMetrics();
    const state = Store.getState();
    const alloc = Store.getLimitAllocationSummary();
    document.getElementById('tabCountSuppliers').textContent = items.length;

    const summaryEl = document.getElementById('supplierTabCapSummary');
    if (summaryEl) {
      summaryEl.className = `supplier-tab-summary ${alloc.isOverCap ? 'is-overcap' : ''}`;
      summaryEl.innerHTML = `
        <div class="summary-stat">
          <span>Batasan Limit Total</span>
          <strong>${formatRupiah(alloc.cap, true)}</strong>
        </div>
        <div class="summary-stat">
          <span>Total Plafon Seluruh Supplier (${alloc.supplierCount} Supplier)</span>
          <strong style="color:${alloc.isOverCap ? '#dc2626' : '#15803d'};">${formatRupiah(alloc.totalSupplierLimit, true)}</strong>
        </div>
        <div class="summary-stat">
          <span>${alloc.isOverCap ? 'Kelebihan Setting Plafon' : 'Sisa Kuota Alokasi Supplier'}</span>
          <strong style="color:${alloc.isOverCap ? '#dc2626' : '#0b6bcb'};">
            ${alloc.isOverCap ? `+${formatRupiah(alloc.overCapBy, true)}` : formatRupiah(alloc.remainingAllocation, true)}
            <small style="font-weight:600;font-size:11.5px;color:var(--text-muted);">(${alloc.allocatedPct.toFixed(1)}%)</small>
          </strong>
        </div>
      `;
    }

    const grid = document.getElementById('supplierCardsGrid');
    if (items.length === 0) {
      grid.innerHTML = `<div class="empty-state">Belum ada data supplier.</div>`;
      return;
    }

    grid.innerHTML = items
      .map((item) => {
        const { supplier, limit, used, available, usedPct, breakdown } = item;
        const pctClamped = Math.min(100, Math.max(0, usedPct));
        let barCls = '';
        if (available < 0) barCls = 'danger';
        else if (usedPct >= (state.settings.warningThresholdPct || 85)) barCls = 'warn';

        return `
          <div class="supplier-card">
            <div class="supplier-card-head">
              <div>
                <h4>${escapeHtml(supplier.name)}${state.activeBranchId === 'ALL' && supplier.branchCode ? `<span class="branch-tag">${escapeHtml(supplier.branchCode)}</span>` : ''}</h4>
                <p>PIC: ${escapeHtml(supplier.pic || '-')} • Telp: ${escapeHtml(supplier.phone || '-')} • TOP ${supplier.topDays || 0} hari</p>
              </div>
              <span class="badge ${available < 0 ? 'badge-overdue' : 'badge-sudah-faktur'}">${usedPct.toFixed(0)}%</span>
            </div>

            <div class="usage-bar-track">
              <div class="usage-bar-fill ${barCls}" style="width:${pctClamped}%;"></div>
            </div>

            <div class="supplier-metrics">
              <div class="metric-item">
                <span>Limit</span>
                <strong class="text-green">${formatRupiah(limit)}</strong>
              </div>
              <div class="metric-item">
                <span>Used</span>
                <strong class="text-blue">${formatRupiah(used)}</strong>
              </div>
              <div class="metric-item">
                <span>Available</span>
                <strong class="text-red">${formatRupiah(available)}</strong>
              </div>
            </div>

            <div class="supplier-mini-breakdown">
              <span>Faktur: <strong>${breakdown.SUDAH_FAKTUR.count}</strong></span>
              <span>Belum Faktur: <strong>${breakdown.BELUM_FAKTUR.count}</strong></span>
              <span>Belum SJ: <strong>${breakdown.BELUM_SJ.count}</strong></span>
            </div>

            <div class="supplier-card-actions">
              <button type="button" class="btn btn-outline btn-xs" data-sup-filter="${escapeHtml(supplier.id)}">Fokus di Dashboard</button>
              <button type="button" class="btn btn-ghost btn-xs" data-sup-edit="${escapeHtml(supplier.id)}">Atur Limit</button>
            </div>
          </div>
        `;
      })
      .join('');
  }

  // =========================================================================
  // Tab 3: Paid History Table
  // =========================================================================
  function renderHistoryTransactions() {
    const state = Store.getState();
    const paidTxs = state.transactions.filter((tx) => {
      if (tx.status !== STATUS.LUNAS) return false;
      if (ui.scopeSupplier !== 'ALL' && String(tx.supplierId) !== String(ui.scopeSupplier)) return false;
      if (ui.scopeCategory !== 'ALL' && tx.category !== ui.scopeCategory) return false;
      return true;
    });

    document.getElementById('tabCountHistory').textContent = paidTxs.length;

    const q = ui.searchHistory.trim().toLowerCase();
    const filtered = paidTxs.filter((tx) => {
      if (!q) return true;
      const sup = Store.getSupplierById(tx.supplierId);
      return [tx.poNumber, tx.invoiceNumber, tx.itemDesc, sup ? sup.name : '']
        .join(' ')
        .toLowerCase()
        .includes(q);
    });

    const tbody = document.getElementById('historyTxBody');
    if (filtered.length === 0) {
      tbody.innerHTML = `
        <tr>
          <td colspan="6">
            <div class="empty-state">
              <strong>Belum ada riwayat pelunasan pada filter ini.</strong>
            </div>
          </td>
        </tr>
      `;
      return;
    }

    tbody.innerHTML = filtered
      .map((tx) => {
        const sup = Store.getSupplierById(tx.supplierId);
        return `
          <tr class="lunas-row">
            <td>
              <span class="po-code">${escapeHtml(tx.poNumber)}${state.activeBranchId === 'ALL' && tx.branchCode ? `<span class="branch-tag">${escapeHtml(tx.branchCode)}</span>` : ''}</span>
              <span class="sub-meta">INV: ${escapeHtml(tx.invoiceNumber || '-')} <span class="lunas-stamp" style="margin-left:4px;">LUNAS</span></span>
            </td>
            <td>
              <span class="po-code">${escapeHtml(sup ? sup.name : '-')}</span>
              <span class="sub-meta">${escapeHtml(tx.category)}</span>
            </td>
            <td>
              <div>${escapeHtml(tx.itemDesc)}</div>
              <span class="sub-meta">${tx.qty} ${escapeHtml(tx.unit)}</span>
            </td>
            <td>
              <span class="lunas-stamp">&#10003; LUNAS</span>
              <span class="sub-meta">${formatDateID(tx.paidDate)} • ${escapeHtml(tx.paymentMethod || '-')}</span>
            </td>
            <td class="text-right font-mono">
              <strong style="color:#15803d;">${formatRupiah(tx.amount, true)}</strong>
              <span class="sub-meta" style="color:#15803d;font-weight:700;">LUNAS</span>
            </td>
            <td>
              <div class="action-cell">
                <a href="/transactions/${encodeURIComponent(tx.id)}/faktur-pembayaran/pdf" class="btn btn-success btn-xs" title="Download PDF Faktur Pembayaran &amp; Tanda Lunas">Download PDF</a>
                <a href="/transactions/${encodeURIComponent(tx.id)}/faktur-pembayaran" target="_blank" rel="noopener" class="btn btn-outline btn-xs" title="Lihat &amp; Cetak Tanda Lunas">Tanda Lunas</a>
                <button type="button" class="btn btn-outline btn-xs" data-action="detail" data-id="${escapeHtml(tx.id)}">Detail</button>
                <button type="button" class="btn btn-ghost btn-xs" style="color:#b45309;" data-action="revert" data-id="${escapeHtml(tx.id)}">Batalkan Lunas</button>
              </div>
            </td>
          </tr>
        `;
      })
      .join('');
  }

  function switchTab(tabName) {
    ui.activeTab = tabName;
    document.querySelectorAll('.tab-btn').forEach((btn) => {
      btn.classList.toggle('active', btn.dataset.tab === tabName);
    });
    document.getElementById('tabPanelActive').classList.toggle('active', tabName === 'active');
    document.getElementById('tabPanelSuppliers').classList.toggle('active', tabName === 'suppliers');
    document.getElementById('tabPanelHistory').classList.toggle('active', tabName === 'history');
  }

  // =========================================================================
  // MODAL 1: PO Form + Real-Time Over-Limit Validator
  // =========================================================================
  function populatePOSuppliersForBranch(branchId = null, selectedSupplierId = null) {
    const state = Store.getState();
    const supSelect = document.getElementById('poSupplier');
    const filtered = branchId
      ? state.suppliers.filter((s) => String(s.branchId) === String(branchId))
      : state.suppliers;

    if (filtered.length === 0) {
      supSelect.innerHTML = `<option value="">-- Belum ada supplier pada cabang ini --</option>`;
      return;
    }

    supSelect.innerHTML = filtered
      .map((s) => `<option value="${escapeHtml(s.id)}">${escapeHtml(s.name)}</option>`)
      .join('');
    if (selectedSupplierId && filtered.some((s) => String(s.id) === String(selectedSupplierId))) {
      supSelect.value = selectedSupplierId;
    }
  }

  function openPOModal(editTxId = null) {
    const state = Store.getState();
    if (state.suppliers.length === 0) {
      showToast('Tambahkan minimal 1 supplier terlebih dahulu di menu Limit & Supplier.', 'warning');
      openSettingsModal();
      return;
    }

    const poBranchGroup = document.getElementById('poBranchGroup');
    const poBranchSelect = document.getElementById('poBranch');
    const isConsolidated = state.activeBranchId === 'ALL' && (state.branches || []).length > 0;

    if (isConsolidated) {
      poBranchGroup.style.display = 'flex';
      poBranchSelect.innerHTML = (state.branches || [])
        .map((b) => `<option value="${escapeHtml(b.id)}">${escapeHtml(b.name)} (${escapeHtml(b.code)})</option>`)
        .join('');
    } else {
      poBranchGroup.style.display = 'none';
    }

    const catSelect = document.getElementById('poCategory');
    catSelect.innerHTML = state.categories
      .map((c) => `<option value="${escapeHtml(c)}">${escapeHtml(c)}</option>`)
      .join('');

    const form = document.getElementById('formPO');
    form.reset();
    document.getElementById('poId').value = '';
    document.getElementById('poOverrideReason').value = '';

    if (editTxId) {
      const tx = state.transactions.find((t) => String(t.id) === String(editTxId));
      if (!tx) return;
      if (isConsolidated && tx.branchId) {
        poBranchSelect.value = tx.branchId;
        populatePOSuppliersForBranch(tx.branchId, tx.supplierId);
      } else {
        populatePOSuppliersForBranch(null, tx.supplierId);
      }
      document.getElementById('modalPOTitle').textContent = `Edit Transaksi — ${tx.poNumber}`;
      document.getElementById('poId').value = tx.id;
      document.getElementById('poNumber').value = tx.poNumber;
      document.getElementById('poDate').value = String(tx.poDate).slice(0, 10);
      document.getElementById('poSupplier').value = tx.supplierId;
      document.getElementById('poCategory').value = tx.category;
      document.getElementById('poItemDesc').value = tx.itemDesc;
      document.getElementById('poQty').value = tx.qty;
      document.getElementById('poUnit').value = tx.unit;
      document.getElementById('poAmount').value = tx.amount;
      document.getElementById('poStatus').value = tx.status;
      document.getElementById('poDocNumber').value =
        tx.status === STATUS.SUDAH_FAKTUR ? tx.invoiceNumber : tx.sjNumber;
      document.getElementById('poNotes').value = tx.notes || '';
      document.getElementById('poOverrideReason').value = tx.overrideReason || '';
      document.getElementById('btnSubmitPO').textContent = 'Simpan Perubahan';
    } else {
      let targetBranchId = state.activeBranch ? state.activeBranch.id : null;
      if (isConsolidated) {
        if (ui.scopeSupplier !== 'ALL') {
          const s = Store.getSupplierById(ui.scopeSupplier);
          if (s && s.branchId) poBranchSelect.value = s.branchId;
        }
        targetBranchId = poBranchSelect.value;
        populatePOSuppliersForBranch(targetBranchId, ui.scopeSupplier !== 'ALL' ? ui.scopeSupplier : null);
      } else {
        populatePOSuppliersForBranch(null, ui.scopeSupplier !== 'ALL' ? ui.scopeSupplier : null);
      }

      document.getElementById('modalPOTitle').textContent = 'Buat Purchase Order (PO) Baru';
      document.getElementById('poNumber').value = Store.generateNextPONumber(targetBranchId);
      document.getElementById('poDate').value = todayISO();
      if (ui.scopeCategory !== 'ALL') catSelect.value = ui.scopeCategory;
      document.getElementById('poStatus').value = STATUS.BELUM_SJ;
      document.getElementById('btnSubmitPO').textContent = 'Simpan PO';
    }

    syncPODocExtraField();
    updateLiveOverlimitPreview();
    openModal('modalPO');
  }

  function syncPODocExtraField() {
    const status = document.getElementById('poStatus').value;
    const wrap = document.getElementById('poDocExtraGroup');
    const label = document.getElementById('poDocNumberLabel');
    if (status === STATUS.BELUM_FAKTUR) {
      wrap.style.display = 'flex';
      label.textContent = 'Nomor Surat Jalan (Opsional)';
    } else if (status === STATUS.SUDAH_FAKTUR) {
      wrap.style.display = 'flex';
      label.textContent = 'Nomor Faktur / Invoice (Opsional)';
    } else {
      wrap.style.display = 'none';
    }
  }

  function updateLiveOverlimitPreview() {
    const editId = document.getElementById('poId').value || null;
    const supplierId = document.getElementById('poSupplier').value;
    const rawAmt = Number(document.getElementById('poAmount').value) || 0;

    document.getElementById('poAmountPreview').textContent = formatRupiah(rawAmt, true);

    let paidSoFar = 0;
    if (editId) {
      const existing = Store.getState().transactions.find((t) => String(t.id) === String(editId));
      if (existing) paidSoFar = Number(existing.paidAmount) || 0;
    }
    const effectiveNewOutstanding = Math.max(0, rawAmt - paidSoFar);

    const check = Store.validateBudgetImpact({
      supplierId,
      newOutstandingAmount: effectiveNewOutstanding,
      excludeTxId: editId
    });

    const box = document.getElementById('poLimitCheckBox');
    const titleEl = document.getElementById('poLimitCheckTitle');
    const gridEl = document.getElementById('poLimitSimGrid');
    const overrideBox = document.getElementById('poOverrideBox');
    const submitBtn = document.getElementById('btnSubmitPO');

    if (check.isOver) {
      box.className = 'limit-check-box is-over';
      if (check.blocked) {
        titleEl.innerHTML = `&#128683; DIBLOKIR — Melebihi Batas Plafon Budget!`;
        overrideBox.style.display = 'none';
        submitBtn.disabled = true;
      } else {
        titleEl.innerHTML = `&#9888; PERINGATAN OVER-LIMIT — Memerlukan Catatan Otorisasi`;
        overrideBox.style.display = 'block';
        submitBtn.disabled = false;
      }
    } else {
      box.className = 'limit-check-box is-safe';
      titleEl.innerHTML = `&#9989; Aman — Masih Dalam Batas Plafon Global &amp; Supplier`;
      overrideBox.style.display = 'none';
      submitBtn.disabled = false;
    }

    gridEl.innerHTML = `
      <div class="limit-sim-card">
        <div class="sim-label">
          <span>Plafon Global (${formatRupiah(check.global.limit, true)})</span>
          <span>${check.global.isOver ? '<strong class="sim-negative">OVER!</strong>' : '<strong class="sim-positive">OK</strong>'}</span>
        </div>
        <div class="sim-row"><span>Batasan / Plafon Supplier:</span><span>${formatRupiah(check.global.cap, true)} / ${formatRupiah(check.global.totalSupplierLimit, true)}</span></div>
        <div class="sim-row"><span>Available Saat Ini:</span><span>${formatRupiah(check.global.currentAvailable, true)}</span></div>
        <div class="sim-row"><span>Sisa Setelah PO Ini:</span><span class="${check.global.newAvailable < 0 ? 'sim-negative' : 'sim-positive'}">${formatRupiah(check.global.newAvailable, true)}</span></div>
        ${check.global.isOver ? `<div class="sim-row sim-negative"><span>Kelebihan:</span><span>+${formatRupiah(check.global.overBy, true)}</span></div>` : ''}
      </div>

      <div class="limit-sim-card">
        <div class="sim-label">
          <span>Supplier: ${escapeHtml(check.supplier.name)}</span>
          <span>${check.supplier.isOver ? '<strong class="sim-negative">OVER!</strong>' : '<strong class="sim-positive">OK</strong>'}</span>
        </div>
        <div class="sim-row"><span>Plafon Supplier:</span><span>${formatRupiah(check.supplier.limit, true)}</span></div>
        <div class="sim-row"><span>Available Saat Ini:</span><span>${formatRupiah(check.supplier.currentAvailable, true)}</span></div>
        <div class="sim-row"><span>Sisa Setelah PO Ini:</span><span class="${check.supplier.newAvailable < 0 ? 'sim-negative' : 'sim-positive'}">${formatRupiah(check.supplier.newAvailable, true)}</span></div>
        ${check.supplier.isOver ? `<div class="sim-row sim-negative"><span>Kelebihan:</span><span>+${formatRupiah(check.supplier.overBy, true)}</span></div>` : ''}
      </div>
    `;
  }

  async function handlePOSubmit(e) {
    e.preventDefault();
    const editId = document.getElementById('poId').value || null;
    const supplierId = document.getElementById('poSupplier').value;
    const amount = Math.round(Number(document.getElementById('poAmount').value) || 0);

    if (amount <= 0) {
      showToast('Nominal pembelian harus lebih besar dari Rp 0.', 'error');
      return;
    }

    let paidSoFar = 0;
    if (editId) {
      const existing = Store.getState().transactions.find((t) => String(t.id) === String(editId));
      if (existing) paidSoFar = Number(existing.paidAmount) || 0;
    }

    const check = Store.validateBudgetImpact({
      supplierId,
      newOutstandingAmount: Math.max(0, amount - paidSoFar),
      excludeTxId: editId
    });

    if (check.blocked) {
      showToast('PO diblokir otomatis karena melebihi limit yang tersedia!', 'error');
      return;
    }

    const overrideReason = document.getElementById('poOverrideReason').value.trim();
    if (check.isOver && !overrideReason) {
      showToast('Isi alasan otorisasi over-limit terlebih dahulu.', 'warning');
      document.getElementById('poOverrideReason').focus();
      return;
    }

    const status = document.getElementById('poStatus').value;
    const docNum = document.getElementById('poDocNumber').value.trim();
    const poDate = document.getElementById('poDate').value || todayISO();
    const sup = Store.getSupplierById(supplierId);

    const payload = {
      poNumber: document.getElementById('poNumber').value,
      poDate,
      supplierId: Number(supplierId),
      category: document.getElementById('poCategory').value,
      itemDesc: document.getElementById('poItemDesc').value,
      qty: Number(document.getElementById('poQty').value) || 1,
      unit: document.getElementById('poUnit').value || 'Pcs',
      amount,
      status,
      notes: document.getElementById('poNotes').value,
      overrideReason
    };

    if (status === STATUS.BELUM_FAKTUR && docNum) {
      payload.sjNumber = docNum;
      payload.sjDate = poDate;
    } else if (status === STATUS.SUDAH_FAKTUR && docNum) {
      payload.invoiceNumber = docNum;
      payload.invoiceDate = poDate;
      payload.dueDate = addDaysISO(poDate, sup ? sup.topDays : 30);
    }

    const submitBtn = document.getElementById('btnSubmitPO');
    const origText = submitBtn.textContent;
    submitBtn.disabled = true;
    submitBtn.textContent = 'Menyimpan...';

    try {
      const res = editId
        ? await Store.updateTransaction(editId, payload)
        : await Store.createTransaction(payload);
      closeModal('modalPO');
      renderAll();
      showToast(res.message || 'Transaksi berhasil disimpan ke database SQL.', 'success');
    } catch (err) {
      showToast(err.message || 'Gagal menyimpan transaksi.', 'error');
    } finally {
      submitBtn.disabled = false;
      submitBtn.textContent = origText;
      updateLiveOverlimitPreview();
    }
  }

  // =========================================================================
  // MODAL 2: 1-Click Workflow (Terima SJ -> Input Faktur -> Pelunasan)
  // =========================================================================
  function openWorkflowModal(txId, mode) {
    const tx = Store.getState().transactions.find((t) => String(t.id) === String(txId));
    if (!tx) return;
    const sup = Store.getSupplierById(tx.supplierId);
    const out = Store.getOutstandingAmount(tx);

    document.getElementById('wfTxId').value = tx.id;
    document.getElementById('wfMode').value = mode;
    document.getElementById('wfLimitWarning').style.display = 'none';
    document.getElementById('btnSubmitWorkflow').disabled = false;

    document.getElementById('wfSummaryBanner').innerHTML = `
      <strong>${escapeHtml(tx.poNumber)}</strong> • ${escapeHtml(sup ? sup.name : '-')}<br/>
      <span style="color:var(--text-secondary);">${escapeHtml(tx.itemDesc)} (${tx.qty} ${escapeHtml(tx.unit)}) • Outstanding: <strong>${formatRupiah(out, true)}</strong></span>
    `;

    const fieldsEl = document.getElementById('wfFields');
    const titleEl = document.getElementById('wfTitle');
    const submitBtn = document.getElementById('btnSubmitWorkflow');

    if (mode === 'sj') {
      titleEl.textContent = 'Terima Surat Jalan (Pindah ke Belum Ada Faktur)';
      submitBtn.textContent = 'Simpan Surat Jalan';
      submitBtn.className = 'btn btn-warning';
      fieldsEl.innerHTML = `
        <div class="form-group">
          <label for="wfSjNumber">Nomor Surat Jalan *</label>
          <input type="text" id="wfSjNumber" class="input-control" placeholder="Contoh: SJ-2026-0091" required />
        </div>
        <div class="form-group">
          <label for="wfSjDate">Tanggal Terima Barang *</label>
          <input type="date" id="wfSjDate" class="input-control" value="${todayISO()}" required />
        </div>
        <div class="form-group full">
          <label for="wfAdjustAmt">Penyesuaian Nilai Aktual (Rp) — biarkan tetap jika sesuai PO</label>
          <input type="number" id="wfAdjustAmt" class="input-control" min="0" value="${tx.amount}" required />
        </div>
        <div class="form-group full">
          <label for="wfNote">Catatan Penerimaan Gudang</label>
          <input type="text" id="wfNote" class="input-control" placeholder="Opsional (misal: diterima lengkap oleh gudang)" />
        </div>
      `;
      document.getElementById('wfAdjustAmt').addEventListener('input', () => validateWorkflowAdjustment(tx));
    } else if (mode === 'faktur') {
      const defaultDue = addDaysISO(todayISO(), sup ? sup.topDays : 30);
      titleEl.textContent = 'Input Faktur / Invoice (Pindah ke Sudah Ada Faktur)';
      submitBtn.textContent = 'Simpan Faktur';
      submitBtn.className = 'btn btn-primary';
      fieldsEl.innerHTML = `
        <div class="form-group">
          <label for="wfInvNumber">Nomor Faktur / Invoice *</label>
          <input type="text" id="wfInvNumber" class="input-control" placeholder="Contoh: INV-2026-8841" required />
        </div>
        <div class="form-group">
          <label for="wfInvDate">Tanggal Faktur *</label>
          <input type="date" id="wfInvDate" class="input-control" value="${todayISO()}" required />
        </div>
        <div class="form-group">
          <label for="wfDueDate">Tanggal Jatuh Tempo *</label>
          <input type="date" id="wfDueDate" class="input-control" value="${defaultDue}" required />
        </div>
        <div class="form-group">
          <label for="wfAdjustAmt">Nilai Final Faktur (Rp)</label>
          <input type="number" id="wfAdjustAmt" class="input-control" min="0" value="${tx.amount}" required />
        </div>
        <div class="form-group full">
          <label for="wfNote">Catatan Penagihan</label>
          <input type="text" id="wfNote" class="input-control" placeholder="Opsional (misal: termasuk PPN 11%)" />
        </div>
      `;
      document.getElementById('wfAdjustAmt').addEventListener('input', () => validateWorkflowAdjustment(tx));
    } else if (mode === 'pay') {
      titleEl.textContent = 'Catat Pembayaran / Pelunasan Faktur';
      submitBtn.textContent = 'Konfirmasi Pembayaran';
      submitBtn.className = 'btn btn-success';
      fieldsEl.innerHTML = `
        <div class="form-group">
          <label for="wfPayAmt">Nominal Dibayar (Rp) *</label>
          <input type="number" id="wfPayAmt" class="input-control" min="1" max="${out}" value="${out}" required />
          <span class="form-hint">Maksimal sisa tagihan: ${formatRupiah(out, true)} (bisa cicil/parsial)</span>
        </div>
        <div class="form-group">
          <label for="wfPayDate">Tanggal Pembayaran *</label>
          <input type="date" id="wfPayDate" class="input-control" value="${todayISO()}" required />
        </div>
        <div class="form-group">
          <label for="wfPayMethod">Metode Pembayaran</label>
          <select id="wfPayMethod" class="select-control">
            <option value="Transfer BCA">Transfer BCA</option>
            <option value="Transfer Mandiri">Transfer Mandiri</option>
            <option value="Giro / Cek">Giro / Cek</option>
            <option value="Kas Tunai">Kas Tunai</option>
            <option value="Lainnya">Lainnya</option>
          </select>
        </div>
        <div class="form-group">
          <label for="wfNote">No. Referensi / Catatan</label>
          <input type="text" id="wfNote" class="input-control" placeholder="No. bukti transfer / giro" />
        </div>
      `;
    }

    openModal('modalWorkflow');
  }

  function validateWorkflowAdjustment(tx) {
    const newAmt = Number(document.getElementById('wfAdjustAmt').value) || 0;
    const paidSoFar = Number(tx.paidAmount) || 0;
    const check = Store.validateBudgetImpact({
      supplierId: tx.supplierId,
      newOutstandingAmount: Math.max(0, newAmt - paidSoFar),
      excludeTxId: tx.id
    });

    const warnEl = document.getElementById('wfLimitWarning');
    const submitBtn = document.getElementById('btnSubmitWorkflow');

    if (check.isOver) {
      warnEl.style.display = 'block';
      const msg = check.global.isOver
        ? `Plafon Global terlampaui sebesar ${formatRupiah(check.global.overBy, true)}.`
        : `Plafon Supplier (${escapeHtml(check.supplier.name)}) terlampaui sebesar ${formatRupiah(check.supplier.overBy, true)}.`;
      warnEl.innerHTML = `<strong>${check.blocked ? 'DIBLOKIR (OVER-LIMIT):' : 'PERINGATAN OVER-LIMIT:'}</strong> ${msg}`;
      submitBtn.disabled = check.blocked;
    } else {
      warnEl.style.display = 'none';
      submitBtn.disabled = false;
    }
  }

  async function handleWorkflowSubmit(e) {
    e.preventDefault();
    const id = document.getElementById('wfTxId').value;
    const mode = document.getElementById('wfMode').value;
    const tx = Store.getState().transactions.find((t) => String(t.id) === String(id));
    if (!tx) return;

    const submitBtn = document.getElementById('btnSubmitWorkflow');
    const origText = submitBtn.textContent;
    submitBtn.disabled = true;
    submitBtn.textContent = 'Memproses...';

    try {
      let res;
      if (mode === 'sj') {
        res = await Store.advanceToSuratJalan(id, {
          sjNumber: document.getElementById('wfSjNumber').value,
          sjDate: document.getElementById('wfSjDate').value,
          adjustedAmount: Number(document.getElementById('wfAdjustAmt').value) || 0,
          note: document.getElementById('wfNote').value
        });
      } else if (mode === 'faktur') {
        res = await Store.advanceToFaktur(id, {
          invoiceNumber: document.getElementById('wfInvNumber').value,
          invoiceDate: document.getElementById('wfInvDate').value,
          dueDate: document.getElementById('wfDueDate').value,
          adjustedAmount: Number(document.getElementById('wfAdjustAmt').value) || 0,
          note: document.getElementById('wfNote').value
        });
      } else if (mode === 'pay') {
        res = await Store.recordPayment(id, {
          payAmount: Number(document.getElementById('wfPayAmt').value) || 0,
          payDate: document.getElementById('wfPayDate').value,
          method: document.getElementById('wfPayMethod').value,
          note: document.getElementById('wfNote').value
        });
      }
      closeModal('modalWorkflow');
      renderAll();
      showToast((res && res.message) || 'Status berhasil diperbarui.', 'success');
    } catch (err) {
      showToast(err.message || 'Gagal memperbarui status transaksi.', 'error');
    } finally {
      submitBtn.disabled = false;
      submitBtn.textContent = origText;
    }
  }

  // =========================================================================
  // MODAL 3: Detail & Audit Timeline
  // =========================================================================
  function openDetailModal(txId) {
    const tx = Store.getState().transactions.find((t) => String(t.id) === String(txId));
    if (!tx) return;
    const sup = Store.getSupplierById(tx.supplierId);
    const meta = STATUS_META[tx.status] || STATUS_META.BELUM_SJ;
    const out = Store.getOutstandingAmount(tx);

    document.getElementById('detailTitle').textContent = `Detail Transaksi — ${tx.poNumber}`;
    const timelineHtml = (tx.timeline || [])
      .slice()
      .reverse()
      .map(
        (ev) => `
        <li>
          <div class="tl-time">${escapeHtml(ev.timestamp)}</div>
          <div class="tl-title">${escapeHtml(ev.action)}</div>
          <div>${escapeHtml(ev.detail)}</div>
        </li>`
      )
      .join('');

    const isLunas = tx.status === STATUS.LUNAS;
    const lunasBannerHtml = isLunas
      ? `
        <div class="lunas-detail-banner">
          <div>
            <strong style="font-size:14px;">Faktur Sudah Dibayar LUNAS</strong>
            <div style="font-size:12px;margin-top:2px;">Tanggal Pelunasan: <strong>${formatDateID(tx.paidDate)}</strong> • Metode: <strong>${escapeHtml(tx.paymentMethod || '-')}</strong></div>
          </div>
          <span class="lunas-detail-seal">&#10003; LUNAS</span>
        </div>
      `
      : '';

    document.getElementById('detailBody').innerHTML = `
      ${lunasBannerHtml}
      <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:14px;">
        <div>
          <strong style="font-size:16px;">${escapeHtml(tx.itemDesc)}</strong>
          <div style="font-size:12.5px;color:var(--text-muted);">${escapeHtml(sup ? sup.name : '-')} • ${escapeHtml(tx.category)}</div>
        </div>
        ${isLunas ? '<span class="lunas-stamp">&#10003; LUNAS</span>' : `<span class="badge ${meta.badgeClass}">${meta.label}</span>`}
      </div>

      <div class="form-grid" style="background:#f8fafc;padding:12px 14px;border-radius:8px;border:1px solid var(--border-color);font-size:13px;">
        <div><span class="sub-meta">No. PO / Tanggal</span><strong>${escapeHtml(tx.poNumber)}</strong> (${formatDateID(tx.poDate)})</div>
        <div><span class="sub-meta">Kuantitas</span><strong>${tx.qty} ${escapeHtml(tx.unit)}</strong></div>
        <div><span class="sub-meta">Nilai Total PO</span><strong>${formatRupiah(tx.amount, true)}</strong></div>
        <div><span class="sub-meta">Sisa Outstanding</span>${isLunas ? '<strong style="color:#15803d;">Rp 0 (LUNAS)</strong>' : `<strong style="color:#0b6bcb;">${formatRupiah(out, true)}</strong>`}</div>
        <div><span class="sub-meta">Surat Jalan</span><strong>${escapeHtml(tx.sjNumber || '-')}</strong> (${formatDateID(tx.sjDate)})</div>
        <div><span class="sub-meta">Faktur &amp; Jatuh Tempo</span><strong>${escapeHtml(tx.invoiceNumber || '-')}</strong> ${isLunas ? '<span class="lunas-stamp" style="margin-left:4px;">LUNAS</span>' : `(JT: ${formatDateID(tx.dueDate)})`}</div>
      </div>

      ${tx.notes ? `<div style="margin-top:12px;font-size:13px;"><strong>Catatan:</strong> ${escapeHtml(tx.notes)}</div>` : ''}
      ${tx.overrideReason ? `<div style="margin-top:8px;font-size:12.5px;color:#991b1b;background:#fef2f2;padding:8px 10px;border-radius:6px;"><strong>Otorisasi Over-Limit:</strong> ${escapeHtml(tx.overrideReason)}</div>` : ''}

      <h4 style="margin:18px 0 6px;font-size:13.5px;">Jejak Audit &amp; Riwayat Status</h4>
      <ul class="timeline">${timelineHtml || '<li>Belum ada catatan riwayat.</li>'}</ul>
    `;

    const previewBtn = document.getElementById('btnDetailPreviewFaktur');
    const pdfBtn = document.getElementById('btnDetailDownloadPdf');
    if (previewBtn) {
      previewBtn.href = `/transactions/${encodeURIComponent(tx.id)}/faktur-pembayaran`;
      previewBtn.textContent = isLunas ? 'Lihat Faktur & Tanda Lunas' : 'Lihat Faktur Pembayaran';
    }
    if (pdfBtn) {
      pdfBtn.href = `/transactions/${encodeURIComponent(tx.id)}/faktur-pembayaran/pdf`;
      pdfBtn.textContent = isLunas ? 'Download PDF (LUNAS)' : 'Download PDF Faktur';
    }

    openModal('modalDetail');
  }

  // =========================================================================
  // MODAL 4: Settings, Supplier CRUD & Categories
  // =========================================================================
  function openSettingsModal(editSupId = null) {
    const state = Store.getState();
    const noticeEl = document.getElementById('settingsBranchNotice');
    const isAllMode = state.activeBranchId === 'ALL';

    if (isAllMode && state.auth && state.auth.isSuperadmin) {
      noticeEl.style.display = 'flex';
      noticeEl.className = 'sup-allocation-banner is-overcap';
      const options = (state.branches || [])
        .map((b) => `<option value="${escapeHtml(b.id)}">${escapeHtml(b.name)} (${escapeHtml(b.code)})</option>`)
        .join('');
      noticeEl.innerHTML = `
        <div style="flex:1;">
          <strong>Mode Konsolidasi (Semua Cabang):</strong> Pilih cabang tertentu untuk mengubah Batasan Limit Total atau menambah supplier cabang tersebut.
        </div>
        <div style="display:flex;gap:8px;align-items:center;">
          <select id="settingsSwitchBranchSelect" class="select-control" style="padding:5px 8px;font-size:12.5px;">${options}</select>
          <button type="button" class="btn btn-primary btn-xs" id="btnSettingsSwitchBranch">Buka Cabang</button>
        </div>
      `;
      document.getElementById('btnSettingsSwitchBranch').addEventListener('click', async () => {
        const bid = document.getElementById('settingsSwitchBranchSelect').value;
        if (!bid) return;
        await handleSwitchBranch(bid);
        openSettingsModal(null);
      });
    } else if (state.activeBranch) {
      noticeEl.style.display = 'flex';
      noticeEl.className = 'sup-allocation-banner';
      noticeEl.innerHTML = `<div>Mengatur plafon &amp; master supplier untuk cabang: <strong>${escapeHtml(state.activeBranch.name)} (${escapeHtml(state.activeBranch.code)})</strong></div>`;
    } else {
      noticeEl.style.display = 'none';
    }

    document.getElementById('setGlobalLimit').value = state.settings.globalLimit;
    document.getElementById('setOverlimitPolicy').value = state.settings.overlimitPolicy;
    document.getElementById('setWarnThreshold').value = state.settings.warningThresholdPct || 85;
    document.getElementById('btnSaveGeneralSettings').disabled = isAllMode;
    syncSettingsCapPreview();

    resetSupplierForm();
    if (editSupId) {
      populateSupplierForm(editSupId);
    }

    renderSettingsLists();
    updateSupplierAllocationPreview();
    if (isAllMode) {
      document.getElementById('btnSaveSupplier').disabled = true;
    }
    openModal('modalSettings');
  }

  function syncSettingsCapPreview() {
    const limitInput = document.getElementById('setGlobalLimit');
    const preview = document.getElementById('setGlobalLimitPreview');
    const sumBox = document.getElementById('setSupplierSumBox');
    const sumDisplay = document.getElementById('setSupplierSumDisplay');
    const sumNote = document.getElementById('setSupplierSumNote');

    const inputCap = Math.max(0, Math.round(Number(limitInput.value) || 0));
    const totalSup = Store.getTotalSupplierLimit();
    const supCount = Store.getState().suppliers.length;
    const isOverCap = totalSup > inputCap;

    preview.textContent = formatRupiah(inputCap, true);
    sumDisplay.textContent = formatRupiah(totalSup, true);
    sumBox.classList.toggle('is-overcap', isOverCap);

    if (isOverCap) {
      sumNote.textContent = `${supCount} supplier • Melebihi batasan ${formatRupiah(totalSup - inputCap, true)} (limit dashboard dibatasi ke ${formatRupiah(inputCap, true)})`;
    } else {
      sumNote.textContent = `${supCount} supplier • Sisa kuota alokasi: ${formatRupiah(inputCap - totalSup, true)}`;
    }
  }

  function updateSupplierAllocationPreview() {
    const editId = document.getElementById('supEditId').value || null;
    const rawLimit = document.getElementById('supLimit').value;
    const hasInput = rawLimit !== '';
    const inputLimit = Math.max(0, Math.round(Number(rawLimit) || 0));

    const check = Store.validateSupplierLimitAllocation(inputLimit, editId);
    const currentAlloc = Store.getLimitAllocationSummary();
    const banner = document.getElementById('supAllocationBanner');
    const hint = document.getElementById('supLimitHint');
    const saveBtn = document.getElementById('btnSaveSupplier');

    const showProjected = hasInput || editId;
    const displayTotal = showProjected ? check.projectedTotal : currentAlloc.totalSupplierLimit;
    const displayRemaining = showProjected ? check.remainingAfter : currentAlloc.remainingAllocation;
    const displayOver = showProjected ? check.isOverCap : currentAlloc.isOverCap;

    banner.className = `sup-allocation-banner ${displayOver ? 'is-overcap' : ''}`;
    banner.innerHTML = `
      <div class="alloc-pair">
        <span>Batasan Limit Total</span>
        <strong>${formatRupiah(currentAlloc.cap, true)}</strong>
      </div>
      <div class="alloc-pair">
        <span>Total Plafon Seluruh Supplier ${showProjected ? '(Proyeksi)' : '(Disetting)'}</span>
        <strong style="color:${displayOver ? '#dc2626' : '#15803d'};">${formatRupiah(displayTotal, true)}</strong>
      </div>
      <div class="alloc-pair">
        <span>${displayOver ? 'Melebihi Batasan' : 'Sisa Kuota Alokasi'}</span>
        <strong style="color:${displayOver ? '#dc2626' : '#0b6bcb'};">${displayOver ? `+${formatRupiah(Math.abs(displayRemaining), true)}` : formatRupiah(displayRemaining, true)}</strong>
      </div>
    `;

    if (check.blocked) {
      hint.style.color = '#dc2626';
      hint.style.fontWeight = '600';
      hint.textContent = `${formatRupiah(inputLimit, true)} — Melebihi Batasan Limit Total! Maksimal untuk supplier ini: ${formatRupiah(check.maxAllowedForSupplier, true)}`;
      saveBtn.disabled = true;
    } else if (check.isOverCap) {
      hint.style.color = '#b45309';
      hint.style.fontWeight = '600';
      hint.textContent = `${formatRupiah(inputLimit, true)} — Total plafon turun menjadi ${formatRupiah(check.projectedTotal, true)} (Batasan: ${formatRupiah(check.cap, true)})`;
      saveBtn.disabled = false;
    } else {
      hint.style.color = '';
      hint.style.fontWeight = '';
      hint.textContent = hasInput
        ? `${formatRupiah(inputLimit, true)} • Sisa kuota alokasi setelah disimpan: ${formatRupiah(check.remainingAfter, true)}`
        : `Maksimal kuota tersedia: ${formatRupiah(check.maxAllowedForSupplier, true)}`;
      saveBtn.disabled = false;
    }
  }

  function resetSupplierForm() {
    document.getElementById('formSupplier').reset();
    document.getElementById('supEditId').value = '';
    document.getElementById('supTop').value = 30;
    document.getElementById('btnSaveSupplier').textContent = '+ Tambah Supplier';
    document.getElementById('btnSaveSupplier').disabled = false;
    document.getElementById('btnCancelSupEdit').style.display = 'none';
    updateSupplierAllocationPreview();
  }

  function populateSupplierForm(id) {
    const sup = Store.getSupplierById(id);
    if (!sup) return;
    document.getElementById('supEditId').value = sup.id;
    document.getElementById('supName').value = sup.name;
    document.getElementById('supLimit').value = sup.limit;
    document.getElementById('supPic').value = sup.pic || '';
    document.getElementById('supPhone').value = sup.phone || '';
    document.getElementById('supTop').value = sup.topDays || 0;
    document.getElementById('btnSaveSupplier').textContent = 'Simpan Perubahan Supplier';
    document.getElementById('btnCancelSupEdit').style.display = 'inline-flex';
    updateSupplierAllocationPreview();
    document.getElementById('supName').focus();
  }

  function renderSettingsLists() {
    const state = Store.getState();
    const alloc = Store.getLimitAllocationSummary();

    const supList = document.getElementById('settingsSupplierList');
    const itemsHtml = state.suppliers
      .map(
        (s) => `
        <div class="inline-list-item">
          <div>
            <strong>${escapeHtml(s.name)}</strong>
            <div class="sub-meta">Limit: <strong>${formatRupiah(s.limit, true)}</strong> • PIC: ${escapeHtml(s.pic || '-')} • TOP ${s.topDays || 0} hari</div>
          </div>
          <div style="display:flex;gap:6px;">
            <button type="button" class="btn btn-outline btn-xs" data-set-edit-sup="${escapeHtml(s.id)}">Edit</button>
            <button type="button" class="btn btn-ghost btn-xs" style="color:#dc2626;" data-set-del-sup="${escapeHtml(s.id)}">Hapus</button>
          </div>
        </div>`
      )
      .join('');

    const totalSummaryHtml = `
      <div class="inline-list-summary ${alloc.isOverCap ? 'is-overcap' : ''}">
        <span>Total Plafon Seluruh Supplier (${alloc.supplierCount} Supplier)</span>
        <span>${formatRupiah(alloc.totalSupplierLimit, true)} / Batasan ${formatRupiah(alloc.cap, true)}</span>
      </div>
    `;

    supList.innerHTML = itemsHtml + totalSummaryHtml;

    const catList = document.getElementById('settingsCategoryList');
    catList.innerHTML = state.categories
      .map(
        (c) => `
        <span class="badge badge-sudah-faktur" style="padding:5px 10px;">
          ${escapeHtml(c)}
          <button type="button" data-del-cat="${escapeHtml(c)}" style="border:none;background:none;color:#1d4ed8;font-weight:800;cursor:pointer;padding:0 0 0 4px;">&times;</button>
        </span>`
      )
      .join('');
  }

  // =========================================================================
  // MODAL 6: Multi-Branch & Account Management (Superadmin Only)
  // =========================================================================
  async function handleSwitchBranch(branchId) {
    try {
      await Store.switchBranch(branchId);
      ui.scopeSupplier = 'ALL';
      ui.scopeCategory = 'ALL';
      ui.statusFilter = 'ALL';
      renderAll();
    } catch (err) {
      showToast(err.message || 'Gagal berpindah cabang.', 'error');
    }
  }

  function openBranchesModal() {
    const state = Store.getState();
    if (!state.auth || !state.auth.isSuperadmin) {
      showToast('Akses khusus Superadmin.', 'error');
      return;
    }
    resetBranchForm();
    resetUserForm();
    renderBranchesAndUsersLists();
    openModal('modalBranches');
  }

  function resetBranchForm() {
    document.getElementById('formBranch').reset();
    document.getElementById('branchEditId').value = '';
    document.getElementById('branchGlobalLimit').value = 50000000;
    document.getElementById('branchIsActive').value = '1';
    document.getElementById('branchLimitPreview').textContent = formatRupiah(50000000, true);
    document.getElementById('branchInitAccountBlock').style.display = 'flex';
    document.getElementById('branchInitUsername').required = true;
    document.getElementById('branchInitPassword').required = true;
    document.getElementById('btnSaveBranch').textContent = '+ Tambah Cabang & Akun';
    document.getElementById('btnCancelBranchEdit').style.display = 'none';
  }

  function populateBranchForm(branchId) {
    const b = (Store.getState().branches || []).find((x) => String(x.id) === String(branchId));
    if (!b) return;
    document.getElementById('branchEditId').value = b.id;
    document.getElementById('branchName').value = b.name;
    document.getElementById('branchCode').value = b.code;
    document.getElementById('branchGlobalLimit').value = b.globalLimit;
    document.getElementById('branchLimitPreview').textContent = formatRupiah(b.globalLimit, true);
    document.getElementById('branchPhone').value = b.phone || '';
    document.getElementById('branchAddress').value = b.address || '';
    document.getElementById('branchIsActive').value = b.isActive ? '1' : '0';
    document.getElementById('branchInitAccountBlock').style.display = 'none';
    document.getElementById('branchInitUsername').required = false;
    document.getElementById('branchInitPassword').required = false;
    document.getElementById('btnSaveBranch').textContent = 'Simpan Perubahan Cabang';
    document.getElementById('btnCancelBranchEdit').style.display = 'inline-flex';
    document.getElementById('branchName').focus();
  }

  function syncUserRoleBranchField() {
    const role = document.getElementById('userRole').value;
    const grp = document.getElementById('userBranchGroup');
    const sel = document.getElementById('userBranchId');
    if (role === 'superadmin') {
      grp.style.display = 'none';
      sel.required = false;
    } else {
      grp.style.display = 'flex';
      sel.required = true;
    }
  }

  function resetUserForm() {
    document.getElementById('formUser').reset();
    document.getElementById('userEditId').value = '';
    document.getElementById('userRole').value = 'branch_admin';
    document.getElementById('userIsActive').value = '1';
    document.getElementById('userPasswordLabel').textContent = 'Password *';
    document.getElementById('userPassword').placeholder = 'Minimal 6 karakter';
    document.getElementById('userPassword').required = true;
    document.getElementById('btnSaveUser').textContent = '+ Tambah Akun Username';
    document.getElementById('btnCancelUserEdit').style.display = 'none';
    populateUserBranchDropdown();
    syncUserRoleBranchField();
  }

  function populateUserBranchDropdown(selectedBranchId = null) {
    const branches = Store.getState().branches || [];
    const sel = document.getElementById('userBranchId');
    sel.innerHTML = branches
      .map((b) => `<option value="${escapeHtml(b.id)}">${escapeHtml(b.name)} (${escapeHtml(b.code)})</option>`)
      .join('');
    if (selectedBranchId) sel.value = selectedBranchId;
  }

  function populateUserForm(userId) {
    const u = (Store.getState().users || []).find((x) => String(x.id) === String(userId));
    if (!u) return;
    populateUserBranchDropdown(u.branchId);
    document.getElementById('userEditId').value = u.id;
    document.getElementById('userUsername').value = u.username;
    document.getElementById('userName').value = u.name;
    document.getElementById('userRole').value = u.role;
    if (u.branchId) document.getElementById('userBranchId').value = u.branchId;
    document.getElementById('userIsActive').value = u.isActive ? '1' : '0';
    document.getElementById('userPassword').value = '';
    document.getElementById('userPassword').required = false;
    document.getElementById('userPasswordLabel').textContent = 'Reset Password (Kosongkan jika tetap)';
    document.getElementById('userPassword').placeholder = 'Isi hanya jika ingin ganti password';
    document.getElementById('btnSaveUser').textContent = 'Simpan Perubahan Akun';
    document.getElementById('btnCancelUserEdit').style.display = 'inline-flex';
    syncUserRoleBranchField();
    document.getElementById('userUsername').focus();
  }

  function renderBranchesAndUsersLists() {
    const state = Store.getState();
    const branches = state.branches || [];
    const users = state.users || [];

    populateUserBranchDropdown(document.getElementById('userBranchId').value || null);

    const bList = document.getElementById('branchesList');
    bList.innerHTML = branches
      .map(
        (b) => `
        <div class="inline-list-item">
          <div>
            <strong>${escapeHtml(b.name)} <span class="branch-tag">${escapeHtml(b.code)}</span></strong>
            ${b.isActive ? '' : '<span class="badge badge-overdue" style="margin-left:6px;">Nonaktif</span>'}
            <div class="sub-meta">
              Batasan Total: <strong>${formatRupiah(b.globalLimit, true)}</strong> • Plafon Supplier: <strong>${formatRupiah(b.totalSupplierLimit, true)}</strong> (${b.supplierCount} sup) • ${b.activePoCount} PO Aktif
            </div>
            <div class="sub-meta">
              Username Cabang: <strong>${b.usernames && b.usernames.length ? escapeHtml(b.usernames.join(', ')) : 'Belum ada akun'}</strong>
            </div>
          </div>
          <div style="display:flex;gap:6px;flex-wrap:wrap;justify-content:flex-end;">
            <button type="button" class="btn btn-primary btn-xs" data-branch-open="${escapeHtml(b.id)}">Buka</button>
            <button type="button" class="btn btn-outline btn-xs" data-branch-edit="${escapeHtml(b.id)}">Edit</button>
            <button type="button" class="btn btn-ghost btn-xs" style="color:#dc2626;" data-branch-del="${escapeHtml(b.id)}">Hapus</button>
          </div>
        </div>`
      )
      .join('');

    const uList = document.getElementById('usersList');
    uList.innerHTML = users
      .map((u) => {
        const isSuper = u.role === 'superadmin';
        const isSelf = state.auth && String(state.auth.id) === String(u.id);
        return `
          <div class="inline-list-item">
            <div>
              <strong>@${escapeHtml(u.username)}</strong> — ${escapeHtml(u.name)}
              <span class="user-role-tag ${isSuper ? 'is-superadmin' : ''}" style="margin-left:6px;">${isSuper ? 'SUPERADMIN' : escapeHtml(u.branchName || 'CABANG')}</span>
              ${u.isActive ? '' : '<span class="badge badge-overdue" style="margin-left:4px;">Nonaktif</span>'}
              ${isSelf ? '<span class="sub-meta" style="display:inline;margin-left:6px;color:#0b6bcb;font-weight:700;">(Sedang Login)</span>' : ''}
            </div>
            <div style="display:flex;gap:6px;">
              <button type="button" class="btn btn-outline btn-xs" data-user-edit="${escapeHtml(u.id)}">Edit / Password</button>
              ${isSelf ? '' : `<button type="button" class="btn btn-ghost btn-xs" style="color:#dc2626;" data-user-del="${escapeHtml(u.id)}">Hapus</button>`}
            </div>
          </div>`;
      })
      .join('');
  }

  // =========================================================================
  // Event Binding
  // =========================================================================
  function bindEvents() {
    document.getElementById('btnNewPO').addEventListener('click', () => openPOModal(null));
    document.getElementById('btnOpenSettings').addEventListener('click', () => openSettingsModal(null));
    document.getElementById('btnOpenBranches').addEventListener('click', openBranchesModal);
    document.getElementById('btnOpenChangePass').addEventListener('click', () => {
      document.getElementById('formChangePassword').reset();
      openModal('modalPassword');
    });
    document.getElementById('btnQuickEditLimit').addEventListener('click', () => {
      openSettingsModal(ui.scopeSupplier !== 'ALL' ? ui.scopeSupplier : null);
    });
    document.getElementById('btnQuickManageCap').addEventListener('click', () => openSettingsModal(null));
    document.getElementById('btnOpenBackup').addEventListener('click', () => openModal('modalBackup'));
    document.getElementById('btnPrint').addEventListener('click', () => window.print());

    document.getElementById('scopeBranch').addEventListener('change', (e) => {
      handleSwitchBranch(e.target.value);
    });
    document.getElementById('scopeSupplier').addEventListener('change', (e) => {
      ui.scopeSupplier = e.target.value;
      renderAll();
    });
    document.getElementById('scopeCategory').addEventListener('change', (e) => {
      ui.scopeCategory = e.target.value;
      renderAll();
    });
    document.getElementById('btnResetScope').addEventListener('click', () => {
      ui.scopeSupplier = 'ALL';
      ui.scopeCategory = 'ALL';
      renderAll();
    });

    document.querySelectorAll('#breakdownTableBody tr').forEach((row) => {
      row.addEventListener('click', () => drillDownToStatus(row.dataset.status));
    });

    document.querySelectorAll('.drilldown-card').forEach((card) => {
      card.addEventListener('click', () => drillDownToStatus(card.dataset.status));
    });

    document.querySelectorAll('.chart-legend .legend-item').forEach((item) => {
      item.addEventListener('click', () => drillDownToStatus(item.dataset.status));
    });

    document.querySelectorAll('.chart-toggle button').forEach((btn) => {
      btn.addEventListener('click', () => {
        ui.chartMode = btn.dataset.chartMode;
        document.querySelectorAll('.chart-toggle button').forEach((b) => b.classList.remove('active'));
        btn.classList.add('active');
        renderDashboard();
      });
    });

    document.querySelectorAll('.tab-btn').forEach((btn) => {
      btn.addEventListener('click', () => switchTab(btn.dataset.tab));
    });

    document.querySelectorAll('#statusFilterPills .pill-filter').forEach((pill) => {
      pill.addEventListener('click', () => {
        ui.statusFilter = pill.dataset.status;
        renderDashboard();
        renderActiveTransactions();
      });
    });

    document.getElementById('searchActive').addEventListener('input', (e) => {
      ui.searchActive = e.target.value;
      renderActiveTransactions();
    });
    document.getElementById('searchHistory').addEventListener('input', (e) => {
      ui.searchHistory = e.target.value;
      renderHistoryTransactions();
    });

    document.getElementById('activeTxBody').addEventListener('click', handleTableAction);
    document.getElementById('historyTxBody').addEventListener('click', handleTableAction);

    document.getElementById('btnAddSupplierFromTab').addEventListener('click', () => openSettingsModal(null));
    document.getElementById('supplierCardsGrid').addEventListener('click', (e) => {
      const filterBtn = e.target.closest('[data-sup-filter]');
      if (filterBtn) {
        ui.scopeSupplier = filterBtn.dataset.supFilter;
        renderAll();
        window.scrollTo({ top: 0, behavior: 'smooth' });
        return;
      }
      const editBtn = e.target.closest('[data-sup-edit]');
      if (editBtn) {
        openSettingsModal(editBtn.dataset.supEdit);
      }
    });

    document.getElementById('btnSyncDefaultCategories').addEventListener('click', async () => {
      try {
        const res = await Store.syncDefaultCategories();
        renderSettingsLists();
        renderAll();
        showToast(res.message || 'Kategori standar Snaprint berhasil dimuat.', 'success');
      } catch (err) {
        showToast(err.message || 'Gagal memuat kategori standar.', 'error');
      }
    });

    // Modal PO events
    document.getElementById('poBranch').addEventListener('change', (e) => {
      const bid = e.target.value;
      populatePOSuppliersForBranch(bid, null);
      if (!document.getElementById('poId').value) {
        document.getElementById('poNumber').value = Store.generateNextPONumber(bid);
      }
      updateLiveOverlimitPreview();
    });
    document.getElementById('poStatus').addEventListener('change', syncPODocExtraField);
    document.getElementById('poSupplier').addEventListener('change', updateLiveOverlimitPreview);
    document.getElementById('poAmount').addEventListener('input', updateLiveOverlimitPreview);
    document.getElementById('formPO').addEventListener('submit', handlePOSubmit);

    // Modal Branches & Users events (Superadmin)
    document.getElementById('branchGlobalLimit').addEventListener('input', (e) => {
      document.getElementById('branchLimitPreview').textContent = formatRupiah(Number(e.target.value) || 0, true);
    });
    document.getElementById('btnCancelBranchEdit').addEventListener('click', resetBranchForm);
    document.getElementById('formBranch').addEventListener('submit', async (e) => {
      e.preventDefault();
      const editId = document.getElementById('branchEditId').value || null;
      const payload = {
        id: editId,
        name: document.getElementById('branchName').value,
        code: document.getElementById('branchCode').value,
        globalLimit: Math.max(0, Math.round(Number(document.getElementById('branchGlobalLimit').value) || 0)),
        phone: document.getElementById('branchPhone').value,
        address: document.getElementById('branchAddress').value,
        isActive: document.getElementById('branchIsActive').value === '1'
      };
      if (!editId) {
        payload.username = document.getElementById('branchInitUsername').value;
        payload.password = document.getElementById('branchInitPassword').value;
        payload.picName = document.getElementById('branchInitPicName').value;
      }
      try {
        const res = await Store.saveBranch(payload);
        resetBranchForm();
        renderBranchesAndUsersLists();
        renderAll();
        showToast(res.message || 'Cabang berhasil disimpan.', 'success');
      } catch (err) {
        showToast(err.message || 'Gagal menyimpan cabang.', 'error');
      }
    });

    document.getElementById('branchesList').addEventListener('click', async (e) => {
      const openBtn = e.target.closest('[data-branch-open]');
      if (openBtn) {
        await handleSwitchBranch(openBtn.dataset.branchOpen);
        closeModal('modalBranches');
        return;
      }
      const editBtn = e.target.closest('[data-branch-edit]');
      if (editBtn) {
        populateBranchForm(editBtn.dataset.branchEdit);
        return;
      }
      const delBtn = e.target.closest('[data-branch-del]');
      if (delBtn) {
        if (!confirm('Hapus cabang ini beserta akun cabangnya?')) return;
        try {
          const res = await Store.deleteBranch(delBtn.dataset.branchDel);
          renderBranchesAndUsersLists();
          renderAll();
          showToast(res.message || 'Cabang dihapus.', 'warning');
        } catch (err) {
          showToast(err.message || 'Gagal menghapus cabang.', 'error');
        }
      }
    });

    document.getElementById('userRole').addEventListener('change', syncUserRoleBranchField);
    document.getElementById('btnCancelUserEdit').addEventListener('click', resetUserForm);
    document.getElementById('formUser').addEventListener('submit', async (e) => {
      e.preventDefault();
      const editId = document.getElementById('userEditId').value || null;
      const role = document.getElementById('userRole').value;
      const payload = {
        id: editId,
        username: document.getElementById('userUsername').value,
        name: document.getElementById('userName').value,
        role,
        branchId: role === 'superadmin' ? null : Number(document.getElementById('userBranchId').value),
        isActive: document.getElementById('userIsActive').value === '1'
      };
      const pass = document.getElementById('userPassword').value;
      if (pass) payload.password = pass;

      try {
        const res = await Store.saveUser(payload);
        resetUserForm();
        renderBranchesAndUsersLists();
        renderAll();
        showToast(res.message || 'Akun username berhasil disimpan.', 'success');
      } catch (err) {
        showToast(err.message || 'Gagal menyimpan akun.', 'error');
      }
    });

    document.getElementById('usersList').addEventListener('click', async (e) => {
      const editBtn = e.target.closest('[data-user-edit]');
      if (editBtn) {
        populateUserForm(editBtn.dataset.userEdit);
        return;
      }
      const delBtn = e.target.closest('[data-user-del]');
      if (delBtn) {
        if (!confirm('Hapus akun username ini?')) return;
        try {
          const res = await Store.deleteUser(delBtn.dataset.userDel);
          renderBranchesAndUsersLists();
          renderAll();
          showToast(res.message || 'Akun berhasil dihapus.', 'warning');
        } catch (err) {
          showToast(err.message || 'Gagal menghapus akun.', 'error');
        }
      }
    });

    // Modal Change Own Password
    document.getElementById('formChangePassword').addEventListener('submit', async (e) => {
      e.preventDefault();
      try {
        const res = await Store.changePassword({
          currentPassword: document.getElementById('cpCurrent').value,
          newPassword: document.getElementById('cpNew').value,
          confirmPassword: document.getElementById('cpConfirm').value
        });
        closeModal('modalPassword');
        showToast(res.message || 'Password berhasil diperbarui.', 'success');
      } catch (err) {
        showToast(err.message || 'Gagal mengganti password.', 'error');
      }
    });

    // Modal Workflow submit
    document.getElementById('formWorkflow').addEventListener('submit', handleWorkflowSubmit);

    // Modal Settings events
    document.getElementById('setGlobalLimit').addEventListener('input', syncSettingsCapPreview);
    document.getElementById('supLimit').addEventListener('input', updateSupplierAllocationPreview);
    document.getElementById('btnSaveGeneralSettings').addEventListener('click', async () => {
      try {
        const res = await Store.updateSettings({
          globalLimitMode: 'auto_sum',
          globalLimit: Math.max(0, Math.round(Number(document.getElementById('setGlobalLimit').value) || 0)),
          overlimitPolicy: document.getElementById('setOverlimitPolicy').value,
          warningThresholdPct: Math.min(100, Math.max(50, Number(document.getElementById('setWarnThreshold').value) || 85))
        });
        syncSettingsCapPreview();
        renderSettingsLists();
        updateSupplierAllocationPreview();
        renderAll();
        const alloc = Store.getLimitAllocationSummary();
        showToast(res.message || 'Batasan Limit Total & kebijakan disimpan.', alloc.isOverCap ? 'warning' : 'success');
      } catch (err) {
        showToast(err.message || 'Gagal menyimpan pengaturan.', 'error');
      }
    });

    document.getElementById('formSupplier').addEventListener('submit', async (e) => {
      e.preventDefault();
      const editId = document.getElementById('supEditId').value || null;
      const supLimit = Math.max(0, Math.round(Number(document.getElementById('supLimit').value) || 0));
      const allocCheck = Store.validateSupplierLimitAllocation(supLimit, editId);
      if (allocCheck.blocked) {
        showToast(
          `Total plafon seluruh supplier (${formatRupiah(allocCheck.projectedTotal, true)}) melebihi Batasan Limit Total (${formatRupiah(allocCheck.cap, true)}). Maksimal: ${formatRupiah(allocCheck.maxAllowedForSupplier, true)}.`,
          'error'
        );
        return;
      }

      try {
        const res = await Store.saveSupplier({
          id: editId,
          name: document.getElementById('supName').value,
          limit: supLimit,
          pic: document.getElementById('supPic').value,
          phone: document.getElementById('supPhone').value,
          topDays: Number(document.getElementById('supTop').value) || 0
        });
        resetSupplierForm();
        renderSettingsLists();
        syncSettingsCapPreview();
        updateSupplierAllocationPreview();
        renderAll();
        showToast(res.message || 'Data supplier berhasil disimpan.', 'success');
      } catch (err) {
        showToast(err.message || 'Gagal menyimpan supplier.', 'error');
      }
    });

    document.getElementById('btnCancelSupEdit').addEventListener('click', resetSupplierForm);

    document.getElementById('settingsSupplierList').addEventListener('click', async (e) => {
      const editBtn = e.target.closest('[data-set-edit-sup]');
      if (editBtn) {
        populateSupplierForm(editBtn.dataset.setEditSup);
        return;
      }
      const delBtn = e.target.closest('[data-set-del-sup]');
      if (delBtn) {
        try {
          const res = await Store.deleteSupplier(delBtn.dataset.setDelSup);
          renderSettingsLists();
          syncSettingsCapPreview();
          updateSupplierAllocationPreview();
          renderAll();
          showToast(res.message || 'Supplier dihapus.', 'success');
        } catch (err) {
          showToast(err.message || 'Gagal menghapus supplier.', 'error');
        }
      }
    });

    document.getElementById('btnAddCategory').addEventListener('click', async () => {
      const input = document.getElementById('newCategoryInput');
      const val = input.value.trim();
      if (!val) return;
      try {
        const res = await Store.addCategory(val);
        input.value = '';
        renderSettingsLists();
        renderAll();
        showToast(res.message || 'Kategori bahan ditambahkan.', 'success');
      } catch (err) {
        showToast(err.message || 'Gagal menambah kategori.', 'error');
      }
    });

    document.getElementById('settingsCategoryList').addEventListener('click', async (e) => {
      const btn = e.target.closest('[data-del-cat]');
      if (btn) {
        try {
          await Store.deleteCategory(btn.dataset.delCat);
          renderSettingsLists();
          renderAll();
        } catch (err) {
          showToast(err.message || 'Gagal menghapus kategori.', 'warning');
        }
      }
    });

    document.getElementById('btnClearProduction').addEventListener('click', async () => {
      if (!confirm('Kosongkan seluruh data contoh transaksi di database SQL untuk mulai menggunakan data asli Snaprint?')) {
        return;
      }
      try {
        const res = await Store.clearForProduction();
        ui.scopeSupplier = 'ALL';
        ui.scopeCategory = 'ALL';
        ui.statusFilter = 'ALL';
        renderSettingsLists();
        document.getElementById('setGlobalLimit').value = Store.getState().settings.globalLimit;
        syncSettingsCapPreview();
        updateSupplierAllocationPreview();
        renderAll();
        showToast(res.message || 'Database SQL berhasil dikosongkan.', 'success');
      } catch (err) {
        showToast(err.message || 'Gagal mengosongkan data.', 'error');
      }
    });

    document.getElementById('btnResetDemo').addEventListener('click', async () => {
      if (!confirm('Muat ulang data demo Snaprint ke database SQL? Data saat ini akan diganti dengan data simulasi.')) {
        return;
      }
      try {
        const res = await Store.resetToDemo();
        ui.scopeSupplier = 'ALL';
        ui.scopeCategory = 'ALL';
        ui.statusFilter = 'ALL';
        renderSettingsLists();
        document.getElementById('setGlobalLimit').value = Store.getState().settings.globalLimit;
        syncSettingsCapPreview();
        updateSupplierAllocationPreview();
        renderAll();
        showToast(res.message || 'Data demo Snaprint berhasil dimuat ulang.', 'success');
      } catch (err) {
        showToast(err.message || 'Gagal memuat ulang data demo.', 'error');
      }
    });

    // Backup & Export events
    document.getElementById('btnExportCSV').addEventListener('click', () => {
      Store.exportCSV();
      showToast('Mengunduh laporan Excel (.CSV) dari database SQL...', 'success');
    });
    document.getElementById('btnExportJSON').addEventListener('click', () => {
      Store.exportJSON();
      showToast('Mengunduh file backup (.JSON) dari database SQL...', 'success');
    });
    document.getElementById('inputImportJSON').addEventListener('change', (e) => {
      const file = e.target.files[0];
      if (!file) return;
      const reader = new FileReader();
      reader.onload = async () => {
        try {
          const res = await Store.importJSON(reader.result);
          ui.scopeSupplier = 'ALL';
          ui.scopeCategory = 'ALL';
          ui.statusFilter = 'ALL';
          renderAll();
          closeModal('modalBackup');
          showToast(res.message || 'Database SQL berhasil di-restore!', 'success');
        } catch (err) {
          showToast(err.message || 'Gagal membaca/restore file JSON.', 'error');
        }
      };
      reader.readAsText(file);
      e.target.value = '';
    });

    document.querySelectorAll('[data-close-modal]').forEach((btn) => {
      btn.addEventListener('click', () => {
        const modal = btn.closest('.modal-backdrop');
        if (modal) modal.classList.remove('open');
      });
    });

    document.querySelectorAll('.modal-backdrop').forEach((backdrop) => {
      backdrop.addEventListener('click', (e) => {
        if (e.target === backdrop) backdrop.classList.remove('open');
      });
    });

    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape') closeAllModals();
    });
  }

  async function handleTableAction(e) {
    const btn = e.target.closest('[data-action]');
    if (!btn) return;
    const action = btn.dataset.action;
    const id = btn.dataset.id;

    if (action === 'sj') {
      openWorkflowModal(id, 'sj');
    } else if (action === 'faktur') {
      openWorkflowModal(id, 'faktur');
    } else if (action === 'pay') {
      openWorkflowModal(id, 'pay');
    } else if (action === 'detail') {
      openDetailModal(id);
    } else if (action === 'edit') {
      openPOModal(id);
    } else if (action === 'delete') {
      const tx = Store.getState().transactions.find((t) => String(t.id) === String(id));
      if (tx && confirm(`Hapus transaksi ${tx.poNumber} (${tx.itemDesc}) dari database SQL?`)) {
        try {
          const res = await Store.deleteTransaction(id);
          renderAll();
          showToast(res.message || `Transaksi ${tx.poNumber} dihapus.`, 'warning');
        } catch (err) {
          showToast(err.message || 'Gagal menghapus transaksi.', 'error');
        }
      }
    } else if (action === 'revert') {
      if (confirm('Kembalikan status transaksi ini ke Sudah Ada Faktur (belum lunas)?')) {
        try {
          const res = await Store.revertToUnpaid(id);
          renderAll();
          showToast(res.message || 'Status lunas dibatalkan.', 'warning');
        } catch (err) {
          showToast(err.message || 'Gagal membatalkan status lunas.', 'error');
        }
      }
    }
  }

  document.addEventListener('DOMContentLoaded', () => {
    bindEvents();
    renderAll();
  });
})(window, document);
