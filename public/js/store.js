/**
 * SNAPRINT — Kontrol Budget Pembelian Bahan (Laravel + SQL Edition)
 * API-Synchronized Store, Live Budget Simulation & Formatting Utilities
 */
(function (window, document) {
  'use strict';

  const STATUS = {
    BELUM_SJ: 'BELUM_SJ',
    BELUM_FAKTUR: 'BELUM_FAKTUR',
    SUDAH_FAKTUR: 'SUDAH_FAKTUR',
    LUNAS: 'LUNAS'
  };

  const STATUS_META = {
    BELUM_SJ: {
      code: 'BELUM_SJ',
      label: 'Belum Ada Surat Jalan',
      upper: 'BELUM ADA SURAT JALAN',
      badgeClass: 'badge-belum-sj',
      color: '#f59e0b'
    },
    BELUM_FAKTUR: {
      code: 'BELUM_FAKTUR',
      label: 'Belum Ada Faktur',
      upper: 'BELUM ADA FAKTUR',
      badgeClass: 'badge-belum-faktur',
      color: '#3b71ca'
    },
    SUDAH_FAKTUR: {
      code: 'SUDAH_FAKTUR',
      label: 'Sudah Ada Faktur',
      upper: 'SUDAH ADA FAKTUR',
      badgeClass: 'badge-sudah-faktur',
      color: '#88abd9'
    },
    LUNAS: {
      code: 'LUNAS',
      label: 'LUNAS',
      upper: 'LUNAS',
      badgeClass: 'badge-lunas',
      color: '#16a34a'
    }
  };

  const CATEGORY_DESCRIPTIONS = {
    'Flexi & Banner': 'Flexi China 280/340gr, Korea/Korchin 440gr, Jerman, Backlite',
    'Media Indoor (Albatros, Luster & Kanvas)': 'Albatros, Luster, Photo Paper, Duratrans, Canvas Indoor',
    'Sticker & Vinyl': 'Vinyl Glossy/Matte, Ritrama, Orajet, Transparan, Chromo, One Way Vision',
    'Kertas & Art Carton': 'Art Paper, Art Carton, HVS, Ivory, Fancy Paper (Jasmine/Concorde), NCR',
    'Tinta & Solvent': 'Tinta Eco-Solvent, Solvent, UV, Sublimasi, DTF, Toner A3+, Cleaning Solution',
    'Laminasi & Finishing': 'Plastik Laminasi Doff/Glossy (Thermal/Cold), Mata Ayam, Lem, Spiral/Jilid',
    'Display & Stand': 'X-Banner, Roll Up Banner, Tripod Stand, Event Desk, Backdrop Portable',
    'Akrilik, PVC & Media Rigid (UV)': 'Akrilik Bening/Warna, Impraboard, Polyfoam/Foamboard, PVC Board, ACP',
    'Tekstil, Sublimasi & DTF': 'Film PET DTF, Powder Lem DTF, Kertas Sublim, Kain Polyester/Satin/Kanvas, Lanyard',
    'Merchandise & Souvenir': 'Mug Coating, Tumbler, Pin/Ganci, ID Card PVC, Totebag Kanvas/Blacu, Plakat',
    'Packaging & Kemasan': 'Karton Duplex, Kraft, Corrugated/Kardus, Paper Bag, Box Produk/Makanan',
    'Stempel & Perlengkapan Kantor': 'Gagang Stempel Flash, Karet & Busa Flash, Tinta Stempel, Map/Amplop',
    'Sparepart & Consumables Mesin': 'Printhead, Damper, Captop, Wiper, Pisau Cutting, Belt & Sparepart Mesin',
    Lainnya: 'Kebutuhan bahan cetak dan operasional pendukung lainnya'
  };

  let state = window.__SNAPRINT_INITIAL_STATE__ || {
    version: 1,
    settings: {
      companyName: 'SNAPRINT',
      globalLimitMode: 'manual',
      globalLimit: 220000000,
      overlimitPolicy: 'block',
      warningThresholdPct: 85
    },
    categories: ['Lainnya'],
    suppliers: [],
    transactions: []
  };

  function getCsrfToken() {
    const meta = document.querySelector('meta[name="csrf-token"]');
    return meta ? meta.getAttribute('content') : '';
  }

  async function apiRequest(url, method = 'GET', body = null) {
    const options = {
      method,
      headers: {
        Accept: 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
        'X-CSRF-TOKEN': getCsrfToken(),
        'X-Active-Branch': state.activeBranchId ? String(state.activeBranchId) : ''
      }
    };

    if (body !== null) {
      options.headers['Content-Type'] = 'application/json';
      options.body = JSON.stringify(body);
    }

    const res = await fetch(url, options);
    if (res.status === 401) {
      window.location.href = '/login';
      throw new Error('Sesi login telah berakhir. Silakan login kembali.');
    }
    let data = {};
    try {
      data = await res.json();
    } catch (e) {
      data = {};
    }

    if (!res.ok) {
      let msg = data.message || `Terjadi kesalahan server (${res.status}).`;
      if (data.errors) {
        const firstKey = Object.keys(data.errors)[0];
        if (firstKey && Array.isArray(data.errors[firstKey]) && data.errors[firstKey][0]) {
          msg = data.errors[firstKey][0];
        }
      }
      const err = new Error(msg);
      err.status = res.status;
      err.payload = data;
      throw err;
    }

    if (data.state) {
      state = data.state;
    }
    return data;
  }

  function todayISO() {
    const d = new Date();
    const y = d.getFullYear();
    const m = String(d.getMonth() + 1).padStart(2, '0');
    const day = String(d.getDate()).padStart(2, '0');
    return `${y}-${m}-${day}`;
  }

  function addDaysISO(dateStr, days) {
    const d = dateStr ? new Date(dateStr + 'T00:00:00') : new Date();
    d.setDate(d.getDate() + Number(days || 0));
    const y = d.getFullYear();
    const m = String(d.getMonth() + 1).padStart(2, '0');
    const day = String(d.getDate()).padStart(2, '0');
    return `${y}-${m}-${day}`;
  }

  function formatRupiah(num, withPrefix = false) {
    const n = Math.round(Number(num) || 0);
    const sign = n < 0 ? '-' : '';
    const formatted = Math.abs(n).toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.');
    return withPrefix ? `${sign}Rp ${formatted}` : `${sign}${formatted}`;
  }

  function formatDateID(iso) {
    if (!iso) return '-';
    const parts = String(iso).slice(0, 10).split('-');
    if (parts.length !== 3) return iso;
    const months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    const mIdx = parseInt(parts[1], 10) - 1;
    return `${parts[2]} ${months[mIdx] || parts[1]} ${parts[0]}`;
  }

  function getState() {
    return state;
  }

  function getSupplierById(id) {
    return state.suppliers.find((s) => String(s.id) === String(id)) || null;
  }

  function getOutstandingAmount(tx) {
    if (!tx || tx.status === STATUS.LUNAS) return 0;
    const amt = Number(tx.amount) || 0;
    const paid = Number(tx.paidAmount) || 0;
    return Math.max(0, amt - paid);
  }

  function getGlobalLimitCap() {
    return Math.max(0, Number(state.settings.globalLimit) || 0);
  }

  function getTotalSupplierLimit() {
    return state.suppliers.reduce((sum, s) => sum + Math.max(0, Number(s.limit) || 0), 0);
  }

  function getEffectiveGlobalLimit() {
    if (state.activeBranchId === 'ALL' && Array.isArray(state.branches) && state.branches.length > 0) {
      return state.branches.reduce((sum, b) => sum + Math.max(0, Number(b.effectiveLimit) || 0), 0);
    }
    return Math.min(getTotalSupplierLimit(), getGlobalLimitCap());
  }

  function getLimitAllocationSummary() {
    const cap = getGlobalLimitCap();
    const totalSupplierLimit = getTotalSupplierLimit();
    const effectiveLimit = getEffectiveGlobalLimit();
    const remainingAllocation = cap - totalSupplierLimit;
    const isOverCap = totalSupplierLimit > cap;
    const overCapBy = isOverCap ? totalSupplierLimit - cap : 0;
    const allocatedPct = cap > 0 ? (totalSupplierLimit / cap) * 100 : totalSupplierLimit > 0 ? 100 : 0;

    return {
      cap,
      totalSupplierLimit,
      effectiveLimit,
      remainingAllocation,
      isOverCap,
      overCapBy,
      allocatedPct,
      supplierCount: state.suppliers.length
    };
  }

  function validateSupplierLimitAllocation(newLimit, excludeSupplierId = null) {
    const cleanNewLimit = Math.max(0, Math.round(Number(newLimit) || 0));
    const cap = getGlobalLimitCap();
    let otherSuppliersTotal = 0;
    let currentSupplierLimit = 0;

    state.suppliers.forEach((s) => {
      const lim = Math.max(0, Number(s.limit) || 0);
      if (excludeSupplierId !== null && excludeSupplierId !== '' && String(s.id) === String(excludeSupplierId)) {
        currentSupplierLimit = lim;
      } else {
        otherSuppliersTotal += lim;
      }
    });

    const isEditing = excludeSupplierId !== null && excludeSupplierId !== '';
    const projectedTotal = otherSuppliersTotal + cleanNewLimit;
    const maxAllowedForSupplier = Math.max(0, cap - otherSuppliersTotal);
    const remainingAfter = cap - projectedTotal;
    const isOverCap = projectedTotal > cap;
    const blocked = isOverCap && (!isEditing || cleanNewLimit > currentSupplierLimit);

    return {
      cap,
      otherSuppliersTotal,
      currentSupplierLimit,
      newLimit: cleanNewLimit,
      projectedTotal,
      maxAllowedForSupplier,
      remainingAfter,
      isOverCap,
      overBy: isOverCap ? projectedTotal - cap : 0,
      blocked
    };
  }

  function isOverdue(tx) {
    if (!tx || tx.status !== STATUS.SUDAH_FAKTUR || !tx.dueDate) return false;
    return String(tx.dueDate).slice(0, 10) < todayISO();
  }

  function getMetrics(scope = {}) {
    const supplierId = scope.supplierId || 'ALL';
    const category = scope.category || 'ALL';

    const activeTxs = state.transactions.filter((tx) => {
      if (tx.status === STATUS.LUNAS) return false;
      if (supplierId !== 'ALL' && String(tx.supplierId) !== String(supplierId)) return false;
      if (category !== 'ALL' && tx.category !== category) return false;
      return true;
    });

    const breakdown = {
      SUDAH_FAKTUR: { count: 0, amount: 0 },
      BELUM_FAKTUR: { count: 0, amount: 0 },
      BELUM_SJ: { count: 0, amount: 0 }
    };

    let overdueCount = 0;
    let overdueAmount = 0;

    activeTxs.forEach((tx) => {
      const out = getOutstandingAmount(tx);
      if (breakdown[tx.status]) {
        breakdown[tx.status].count += 1;
        breakdown[tx.status].amount += out;
      }
      if (isOverdue(tx)) {
        overdueCount += 1;
        overdueAmount += out;
      }
    });

    const used =
      breakdown.SUDAH_FAKTUR.amount +
      breakdown.BELUM_FAKTUR.amount +
      breakdown.BELUM_SJ.amount;

    const allocation = getLimitAllocationSummary();
    let limit = allocation.effectiveLimit;
    const branchLabel =
      state.activeBranchId === 'ALL'
        ? `Semua Cabang (${(state.branches || []).length} Cabang)`
        : state.activeBranch
          ? state.activeBranch.name
          : 'Global';
    let scopeName = `${branchLabel} — Semua Supplier`;
    let scopeSubtitle = allocation.isOverCap
      ? `Total plafon ${allocation.supplierCount} supplier (${formatRupiah(allocation.totalSupplierLimit, true)}) dibatasi maks. ${formatRupiah(allocation.cap, true)}`
      : `Jumlah plafon ${allocation.supplierCount} supplier (Batasan Limit Total: ${formatRupiah(allocation.cap, true)})`;

    if (supplierId !== 'ALL') {
      const sup = getSupplierById(supplierId);
      limit = sup ? Number(sup.limit) || 0 : 0;
      scopeName = sup ? sup.name : 'Supplier Tidak Ditemukan';
      scopeSubtitle = sup ? `PIC: ${sup.pic || '-'} • TOP: ${sup.topDays || 0} hari` : '';
    }

    if (category !== 'ALL') {
      scopeName += ` • Kategori: ${category}`;
    }

    const available = limit - used;
    const usedPct = limit > 0 ? (used / limit) * 100 : used > 0 ? 100 : 0;

    return {
      scopeName,
      scopeSubtitle,
      limit,
      used,
      available,
      usedPct,
      totalActiveCount: activeTxs.length,
      overdueCount,
      overdueAmount,
      breakdown,
      allocation
    };
  }

  function getAllSupplierMetrics() {
    return state.suppliers.map((sup) => {
      const m = getMetrics({ supplierId: sup.id, category: 'ALL' });
      return { supplier: sup, ...m };
    });
  }

  function getAllCategoryMetrics(scopeSupplier = 'ALL') {
    const scopedTxs = state.transactions.filter((tx) => {
      if (scopeSupplier !== 'ALL' && String(tx.supplierId) !== String(scopeSupplier)) return false;
      return true;
    });

    const totalScopedUsed = scopedTxs.reduce((sum, tx) => {
      if (tx.status === STATUS.LUNAS) return sum;
      return sum + getOutstandingAmount(tx);
    }, 0);

    return state.categories.map((cat) => {
      const breakdown = {
        SUDAH_FAKTUR: { count: 0, amount: 0 },
        BELUM_FAKTUR: { count: 0, amount: 0 },
        BELUM_SJ: { count: 0, amount: 0 }
      };
      let activeCount = 0;
      let used = 0;
      let paidCount = 0;
      let paidAmount = 0;

      scopedTxs.forEach((tx) => {
        if (tx.category !== cat) return;
        if (tx.status === STATUS.LUNAS) {
          paidCount += 1;
          paidAmount += Number(tx.amount) || 0;
          return;
        }
        const out = getOutstandingAmount(tx);
        activeCount += 1;
        used += out;
        if (breakdown[tx.status]) {
          breakdown[tx.status].count += 1;
          breakdown[tx.status].amount += out;
        }
      });

      const sharePct = totalScopedUsed > 0 ? (used / totalScopedUsed) * 100 : 0;

      return {
        category: cat,
        description: CATEGORY_DESCRIPTIONS[cat] || 'Kategori bahan cetak Snaprint Digital Printing',
        activeCount,
        used,
        paidCount,
        paidAmount,
        sharePct,
        breakdown
      };
    });
  }

  function validateBudgetImpact({ supplierId, newOutstandingAmount, excludeTxId = null }) {
    const addAmt = Math.max(0, Number(newOutstandingAmount) || 0);
    const sup = getSupplierById(supplierId);
    const targetBranchId = sup && sup.branchId ? String(sup.branchId) : null;

    let globalCurrentUsed = 0;
    let supplierCurrentUsed = 0;

    state.transactions.forEach((tx) => {
      if (tx.status === STATUS.LUNAS) return;
      if (excludeTxId && String(tx.id) === String(excludeTxId)) return;
      if (targetBranchId && tx.branchId && String(tx.branchId) !== targetBranchId) return;
      const out = getOutstandingAmount(tx);
      globalCurrentUsed += out;
      if (supplierId && String(tx.supplierId) === String(supplierId)) {
        supplierCurrentUsed += out;
      }
    });

    let globalLimitCap = getGlobalLimitCap();
    let totalSupplierLimit = getTotalSupplierLimit();
    if (state.activeBranchId === 'ALL' && targetBranchId && Array.isArray(state.branches)) {
      const b = state.branches.find((x) => String(x.id) === targetBranchId);
      if (b) {
        globalLimitCap = Math.max(0, Number(b.globalLimit) || 0);
        totalSupplierLimit = Math.max(0, Number(b.totalSupplierLimit) || 0);
      }
    }

    const globalLimit = Math.min(totalSupplierLimit, globalLimitCap);
    const globalCurrentAvail = globalLimit - globalCurrentUsed;
    const globalNewUsed = globalCurrentUsed + addAmt;
    const globalNewAvail = globalLimit - globalNewUsed;
    const globalIsOver = globalNewAvail < 0;

    const supLimit = sup ? Number(sup.limit) || 0 : 0;
    const supCurrentAvail = supLimit - supplierCurrentUsed;
    const supNewUsed = supplierCurrentUsed + addAmt;
    const supNewAvail = supLimit - supNewUsed;
    const supIsOver = sup ? supNewAvail < 0 : false;

    const isOver = globalIsOver || supIsOver;
    const policy = state.settings.overlimitPolicy || 'block';

    return {
      global: {
        cap: globalLimitCap,
        totalSupplierLimit,
        limit: globalLimit,
        currentUsed: globalCurrentUsed,
        currentAvailable: globalCurrentAvail,
        newUsed: globalNewUsed,
        newAvailable: globalNewAvail,
        isOver: globalIsOver,
        overBy: globalIsOver ? Math.abs(globalNewAvail) : 0
      },
      supplier: {
        id: supplierId,
        name: sup ? sup.name : '-',
        limit: supLimit,
        currentUsed: supplierCurrentUsed,
        currentAvailable: supCurrentAvail,
        newUsed: supNewUsed,
        newAvailable: supNewAvail,
        isOver: supIsOver,
        overBy: supIsOver ? Math.abs(supNewAvail) : 0
      },
      isOver,
      policy,
      blocked: isOver && policy === 'block'
    };
  }

  function generateNextPONumber(branchId = null) {
    const year = new Date().getFullYear();
    let code = 'SNP';
    const targetId = branchId || (state.activeBranch ? state.activeBranch.id : null);
    if (targetId && Array.isArray(state.branches)) {
      const b = state.branches.find((x) => String(x.id) === String(targetId));
      if (b && b.code) code = String(b.code).toUpperCase().replace(/[^A-Z0-9]/g, '') || 'SNP';
    }
    const prefix = `PO-${code}-${year}-`;
    let maxSeq = 0;
    state.transactions.forEach((tx) => {
      if (tx.poNumber && tx.poNumber.startsWith(prefix)) {
        const num = parseInt(tx.poNumber.slice(prefix.length), 10);
        if (!isNaN(num) && num > maxSeq) maxSeq = num;
      }
    });
    return `${prefix}${String(maxSeq + 1).padStart(3, '0')}`;
  }

  // =========================================================================
  // Async SQL-Backed API Operations (Laravel Endpoints)
  // =========================================================================

  async function refresh(branchId = null) {
    const target = branchId !== null ? branchId : state.activeBranchId;
    const qs = target ? `?branch_id=${encodeURIComponent(target)}` : '';
    const data = await apiRequest(`/api/bootstrap${qs}`, 'GET');
    if (data && data.settings) state = data;
    return state;
  }

  async function switchBranch(branchId) {
    return refresh(branchId);
  }

  async function saveBranch(payload) {
    if (payload.id) {
      return apiRequest(`/api/branches/${encodeURIComponent(payload.id)}`, 'PUT', payload);
    }
    return apiRequest('/api/branches', 'POST', payload);
  }

  async function deleteBranch(id) {
    return apiRequest(`/api/branches/${encodeURIComponent(id)}`, 'DELETE');
  }

  async function saveUser(payload) {
    if (payload.id) {
      return apiRequest(`/api/users/${encodeURIComponent(payload.id)}`, 'PUT', payload);
    }
    return apiRequest('/api/users', 'POST', payload);
  }

  async function deleteUser(id) {
    return apiRequest(`/api/users/${encodeURIComponent(id)}`, 'DELETE');
  }

  async function changePassword(payload) {
    return apiRequest('/api/auth/change-password', 'POST', payload);
  }

  async function createTransaction(payload) {
    return apiRequest('/api/transactions', 'POST', payload);
  }

  async function updateTransaction(id, payload) {
    return apiRequest(`/api/transactions/${encodeURIComponent(id)}`, 'PUT', payload);
  }

  async function deleteTransaction(id) {
    return apiRequest(`/api/transactions/${encodeURIComponent(id)}`, 'DELETE');
  }

  async function advanceToSuratJalan(id, payload) {
    return apiRequest(`/api/transactions/${encodeURIComponent(id)}/surat-jalan`, 'POST', payload);
  }

  async function advanceToFaktur(id, payload) {
    return apiRequest(`/api/transactions/${encodeURIComponent(id)}/faktur`, 'POST', payload);
  }

  async function recordPayment(id, payload) {
    return apiRequest(`/api/transactions/${encodeURIComponent(id)}/payments`, 'POST', payload);
  }

  async function revertToUnpaid(id) {
    return apiRequest(`/api/transactions/${encodeURIComponent(id)}/revert-paid`, 'POST');
  }

  async function updateSettings(payload) {
    return apiRequest('/api/settings', 'PUT', payload);
  }

  async function saveSupplier(supData) {
    if (supData.id) {
      return apiRequest(`/api/suppliers/${encodeURIComponent(supData.id)}`, 'PUT', supData);
    }
    return apiRequest('/api/suppliers', 'POST', supData);
  }

  async function deleteSupplier(id) {
    return apiRequest(`/api/suppliers/${encodeURIComponent(id)}`, 'DELETE');
  }

  async function addCategory(name) {
    return apiRequest('/api/categories', 'POST', { name });
  }

  async function syncDefaultCategories() {
    return apiRequest('/api/categories/sync-defaults', 'POST');
  }

  async function deleteCategory(name) {
    return apiRequest('/api/categories', 'DELETE', { name });
  }

  async function resetToDemo() {
    return apiRequest('/api/data/reset-demo', 'POST');
  }

  async function clearForProduction() {
    return apiRequest('/api/data/clear-production', 'POST');
  }

  function exportCSV() {
    const qs = state.activeBranchId ? `?branch_id=${encodeURIComponent(state.activeBranchId)}` : '';
    window.location.href = `/export/csv${qs}`;
  }

  function exportJSON() {
    const qs = state.activeBranchId ? `?branch_id=${encodeURIComponent(state.activeBranchId)}` : '';
    window.location.href = `/export/json${qs}`;
  }

  async function importJSON(fileText) {
    const parsed = JSON.parse(fileText);
    return apiRequest('/api/import/json', 'POST', parsed);
  }

  window.SnaprintStore = {
    STATUS,
    STATUS_META,
    CATEGORY_DESCRIPTIONS,
    todayISO,
    addDaysISO,
    formatRupiah,
    formatDateID,
    getState,
    refresh,
    switchBranch,
    saveBranch,
    deleteBranch,
    saveUser,
    deleteUser,
    changePassword,
    getSupplierById,
    getOutstandingAmount,
    getGlobalLimitCap,
    getTotalSupplierLimit,
    getEffectiveGlobalLimit,
    getLimitAllocationSummary,
    validateSupplierLimitAllocation,
    isOverdue,
    getMetrics,
    getAllSupplierMetrics,
    getAllCategoryMetrics,
    validateBudgetImpact,
    generateNextPONumber,
    createTransaction,
    updateTransaction,
    deleteTransaction,
    advanceToSuratJalan,
    advanceToFaktur,
    recordPayment,
    revertToUnpaid,
    updateSettings,
    saveSupplier,
    deleteSupplier,
    addCategory,
    syncDefaultCategories,
    deleteCategory,
    resetToDemo,
    clearForProduction,
    exportCSV,
    exportJSON,
    importJSON
  };
})(window, document);
