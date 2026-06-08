/**
 * IT Helpdesk — Print / PDF Export Helper
 * File: assets/js/print-helper.js
 *
 * Problem: Chart.js canvases are sized for the screen viewport.
 * When window.print() fires, the browser reflows the DOM but
 * Chart.js doesn't automatically re-render at the new width.
 * This script hooks into the beforeprint / afterprint events
 * to resize every chart to the print width and then restore them.
 *
 * Usage: <script src="../assets/js/print-helper.js"></script>
 *        Place AFTER chart.js and AFTER your chart init scripts.
 */

(function () {
  'use strict';

  // ── Collect all registered Chart.js instances ──────────────
  // Chart.js v4 stores them in Chart.instances (an object keyed by chart id).
  function getAllCharts () {
    // Chart.js v4 API
    if (window.Chart && typeof Chart.instances === 'object') {
      return Object.values(Chart.instances);
    }
    return [];
  }

  // ── Store original sizes so we can restore after print ─────
  let originalSizes = [];

  // ── beforeprint: resize charts to A4 print width ───────────
  // A4 printable width ≈ 182mm = ~688px at 96dpi.
  // We set each chart canvas to fill its container at that width.
  function beforePrint () {
    originalSizes = [];

    getAllCharts().forEach(function (chart) {
      // Check if chart and canvas are valid to prevent "this._fn is not a function"
      if (!chart || !chart.canvas || typeof chart.resize !== 'function') return;

      const canvas = chart.canvas;
      const wrap   = canvas.parentElement; // .chart-canvas-wrap

      // Save current state
      originalSizes.push({
        chart,
        width:  chart.options.aspectRatio ? null : chart.width,
        height: chart.options.aspectRatio ? null : chart.height,
        wStyle: canvas.style.width,
        hStyle: canvas.style.height,
      });

      // Use requestAnimationFrame to ensure the DOM is ready for re-render
      requestAnimationFrame(() => {
          const printWidth  = wrap ? wrap.offsetWidth : 660;
          const printHeight = 200;
          chart.resize(printWidth, printHeight);
      });
    });
  }

  // ── afterprint: restore original chart sizes ────────────────
  function afterPrint () {
    originalSizes.forEach(function (saved) {
      if (saved.chart && typeof saved.chart.resize === 'function') {
          saved.chart.resize(saved.width, saved.height);
      }
    });
    originalSizes = [];
  }

  // ── Wire up events ──────────────────────────────────────────
  // matchMedia is more reliable than onbeforeprint in some browsers
  if (window.matchMedia) {
    const printMQ = window.matchMedia('print');

    // Modern browsers fire change events on the print MQ
    printMQ.addEventListener('change', function (e) {
      if (e.matches) {
        beforePrint();
      } else {
        afterPrint();
      }
    });
  }

  // Fallback for browsers that don't support matchMedia print events
  window.addEventListener('beforeprint', beforePrint);
  window.addEventListener('afterprint',  afterPrint);

  // ── Export PDF button handler ───────────────────────────────
  // Attach to any element with data-action="export-pdf"
  // Gives a tiny delay so beforeprint fires AFTER resize is applied.
  document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('[data-action="export-pdf"]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        // Set document title to control the default PDF filename
        const originalTitle = document.title;
        const now           = new Date();
        const datestamp     = now.toISOString().slice(0, 10); // YYYY-MM-DD

        document.title = 'IT-Helpdesk-Report-' + datestamp;

        // Brief timeout lets the title update flush before print dialog opens
        setTimeout(function () {
          window.print();
          // Restore title after dialog closes (afterprint fires too)
          setTimeout(function () {
            document.title = originalTitle;
          }, 1500);
        }, 80);
      });
    });
  });

})();