/**
 * SNAPRINT — Interactive Zero-Dependency SVG Donut Chart
 * Inspired by Shop & Drive "Invoice Status" Donut Chart
 */
(function (window) {
  'use strict';

  function polarToCartesian(cx, cy, r, angleDeg) {
    const rad = ((angleDeg - 90) * Math.PI) / 180;
    return {
      x: cx + r * Math.cos(rad),
      y: cy + r * Math.sin(rad)
    };
  }

  function describeDonutArc(cx, cy, outerR, innerR, startAngle, endAngle) {
    // Handle near-360 full circle gracefully
    const sweep = endAngle - startAngle;
    if (sweep >= 359.99) {
      const mid = startAngle + 180;
      return (
        describeDonutArc(cx, cy, outerR, innerR, startAngle, mid) +
        ' ' +
        describeDonutArc(cx, cy, outerR, innerR, mid, startAngle + 359.98)
      );
    }

    const startOuter = polarToCartesian(cx, cy, outerR, endAngle);
    const endOuter = polarToCartesian(cx, cy, outerR, startAngle);
    const startInner = polarToCartesian(cx, cy, innerR, endAngle);
    const endInner = polarToCartesian(cx, cy, innerR, startAngle);
    const largeArcFlag = sweep <= 180 ? '0' : '1';

    return [
      'M', startOuter.x, startOuter.y,
      'A', outerR, outerR, 0, largeArcFlag, 0, endOuter.x, endOuter.y,
      'L', endInner.x, endInner.y,
      'A', innerR, innerR, 0, largeArcFlag, 1, startInner.x, startInner.y,
      'Z'
    ].join(' ');
  }

  /**
   * Renders interactive SVG Donut Chart
   * @param {HTMLElement} container
   * @param {Object} options { breakdown, mode: 'count' | 'amount', onSelectStatus }
   */
  function renderInvoiceDonut(container, options) {
    const { breakdown, mode = 'count', onSelectStatus } = options;
    const { formatRupiah } = window.SnaprintStore;

    const slices = [
      {
        status: 'SUDAH_FAKTUR',
        label: 'Sudah Ada Faktur',
        color: '#88abd9',
        hoverColor: '#6d96cc',
        count: breakdown.SUDAH_FAKTUR.count,
        amount: breakdown.SUDAH_FAKTUR.amount
      },
      {
        status: 'BELUM_FAKTUR',
        label: 'Belum Ada Faktur',
        color: '#4a7ec7',
        hoverColor: '#3668b3',
        count: breakdown.BELUM_FAKTUR.count,
        amount: breakdown.BELUM_FAKTUR.amount
      },
      {
        status: 'BELUM_SJ',
        label: 'Belum Ada Surat Jalan',
        color: '#f59e0b',
        hoverColor: '#d97706',
        count: breakdown.BELUM_SJ.count,
        amount: breakdown.BELUM_SJ.amount
      }
    ];

    const totalValue = slices.reduce(
      (sum, s) => sum + (mode === 'count' ? s.count : s.amount),
      0
    );

    const width = 460;
    const height = 228;
    const cx = 230;
    const cy = 114;
    const outerR = 76;
    const innerR = 44;

    // Build SVG markup
    let svgInner = '';

    if (totalValue <= 0) {
      svgInner += `
        <circle cx="${cx}" cy="${cy}" r="${(outerR + innerR) / 2}" fill="none" stroke="#e2e8f0" stroke-width="${outerR - innerR}" />
        <text x="${cx}" y="${cy - 4}" text-anchor="middle" fill="#64748b" font-size="13" font-weight="700">0 Aktif</text>
        <text x="${cx}" y="${cy + 14}" text-anchor="middle" fill="#94a3b8" font-size="11">Tidak ada outstanding</text>
      `;
    } else {
      let currentAngle = 90; // Start from right-middle similar to Shop & Drive donut

      // Compute percentages with clean rounding to 100%
      const rawPcts = slices.map((s) => {
        const val = mode === 'count' ? s.count : s.amount;
        return (val / totalValue) * 100;
      });
      const roundedPcts = rawPcts.map((p) => Math.round(p));

      slices.forEach((s, i) => {
        const val = mode === 'count' ? s.count : s.amount;
        const pct = roundedPcts[i];
        s.pct = pct;
        s.exactPct = rawPcts[i];
        if (val <= 0) return;

        const angleSpan = (val / totalValue) * 360;
        const startA = currentAngle;
        const endA = currentAngle + angleSpan;
        currentAngle = endA;

        const pathD = describeDonutArc(cx, cy, outerR, innerR, startA, endA);
        svgInner += `
          <path
            class="donut-slice"
            data-status="${s.status}"
            data-label="${s.label}"
            data-count="${s.count}"
            data-amount="${s.amount}"
            data-pct="${rawPcts[i].toFixed(1)}"
            d="${pathD}"
            fill="${s.color}"
            stroke="#ffffff"
            stroke-width="2"
            style="cursor: pointer; transition: transform 0.16s ease, opacity 0.16s ease; transform-origin: ${cx}px ${cy}px;"
          />
        `;
      });

      // Center summary text
      const centerTop = mode === 'count' ? `${totalValue} PO` : 'Total Used';
      const centerBottom =
        mode === 'count'
          ? 'Aktif'
          : totalValue >= 1e9
            ? `Rp ${(totalValue / 1e9).toFixed(1)}M`
            : totalValue >= 1e6
              ? `Rp ${(totalValue / 1e6).toFixed(1)}Jt`
              : formatRupiah(totalValue, true);

      svgInner += `
        <text x="${cx}" y="${cy - 4}" text-anchor="middle" fill="#0f172a" font-size="14" font-weight="800">${centerTop}</text>
        <text x="${cx}" y="${cy + 14}" text-anchor="middle" fill="#64748b" font-size="11.5" font-weight="600">${centerBottom}</text>
      `;

      // Callout labels (neatly positioned left & right like Shop & Drive reference)
      svgInner += `
        <g font-size="11.5" font-weight="600" fill="#334155">
          <text x="${cx - outerR - 16}" y="${cy + 4}" text-anchor="end">
            Sudah Ada Faktur, ${roundedPcts[0]}%
          </text>
          <text x="${cx + outerR + 16}" y="${cy - 12}" text-anchor="start">
            Belum Ada Surat Jalan, ${roundedPcts[2]}%
          </text>
          <text x="${cx + outerR + 16}" y="${cy + 16}" text-anchor="start">
            Belum Ada Faktur, ${roundedPcts[1]}%
          </text>
        </g>
      `;
    }

    container.innerHTML = `
      <svg viewBox="0 0 ${width} ${height}" width="100%" height="228" style="max-width: 470px; overflow: visible;">
        ${svgInner}
      </svg>
      <div class="chart-tooltip" id="donutTooltip"></div>
    `;

    // Attach hover & click interactivity
    const tooltip = container.querySelector('#donutTooltip');
    const sliceEls = container.querySelectorAll('.donut-slice');

    sliceEls.forEach((el) => {
      el.addEventListener('mouseenter', () => {
        el.style.transform = 'scale(1.045)';
        const label = el.dataset.label;
        const count = el.dataset.count;
        const amount = Number(el.dataset.amount);
        const pct = el.dataset.pct;
        tooltip.innerHTML = `
          <div style="font-weight:700;margin-bottom:2px;">${label}</div>
          <div>${count} dokumen • ${formatRupiah(amount, true)} (${pct}%)</div>
        `;
        tooltip.classList.add('visible');
      });

      el.addEventListener('mousemove', (e) => {
        const rect = container.getBoundingClientRect();
        tooltip.style.left = `${e.clientX - rect.left}px`;
        tooltip.style.top = `${e.clientY - rect.top}px`;
      });

      el.addEventListener('mouseleave', () => {
        el.style.transform = 'scale(1)';
        tooltip.classList.remove('visible');
      });

      el.addEventListener('click', () => {
        if (typeof onSelectStatus === 'function') {
          onSelectStatus(el.dataset.status);
        }
      });
    });
  }

  window.SnaprintChart = {
    renderInvoiceDonut
  };
})(window);
