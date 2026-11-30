<script src="https://cdn.tailwindcss.com"></script>
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=JetBrains+Mono:wght@500;600;700&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" />
  <script>
    tailwind.config = {
      theme: { extend: {
        fontFamily: { sans: ['Inter', 'sans-serif'], mono: ['JetBrains Mono', 'monospace'] },
        colors: { crc: { slate: '#0F172A', navy: '#1E293B', emerald: '#059669', emeraldHover: '#047857', cobalt: '#2563EB' } },
      } },
    };
  </script>
  <style>
    /* Keep the 2-column layout, widen the container, and compact the right column to fit one screen */
    @media (min-width: 1024px) {
      /* Widen the centered container slightly so product cards don't squish */
      #app-root .max-w-\[1600px\],
      #app-root .max-w-7xl {
        max-width: 96% !important;
      }

      /* Lock the POS workspace to fit cleanly under the navbar without outer scrolling */
      #app-root > div:not(:first-child):not(#toastContainer),
      #app-root > main {
        max-height: calc(100vh - 6rem) !important;
      }

      /* Compact the right column (Quick-Key Pad + Calculator) so both fit vertically */
      #app-root [class*="grid-cols"] > div:last-child {
        display: flex !important;
        flex-direction: column !important;
        gap: 0.45rem !important;
        max-height: calc(100vh - 6.5rem) !important;
      }

      /* Shrink the Quick-Key Pad height & tighten product button padding */
      #app-root [class*="grid-cols"] > div:last-child > div:first-child {
        flex: 1 1 auto !important;
        min-height: 0 !important;
        overflow: hidden !important;
      }
      #app-root [class*="grid-cols"] > div:last-child > div:first-child button {
        padding: 0.3rem 0.45rem !important;
        font-size: 11px !important;
        line-height: 1.15 !important;
      }

      /* Compact the Calculator / Tender box at the bottom-right so VOID & TENDER stay visible */
      #app-root [class*="grid-cols"] > div:last-child > div:last-child {
        flex: 0 0 auto !important;
      }
      #app-root [class*="grid-cols"] > div:last-child > div:last-child button {
        padding-top: 0.32rem !important;
        padding-bottom: 0.32rem !important;
        font-size: 12px !important;
      }
      #app-root [class*="grid-cols"] > div:last-child > div:last-child input {
        padding-top: 0.25rem !important;
        padding-bottom: 0.25rem !important;
        font-size: 12px !important;
      }
    }

    /* Print only the receipt / report, never the surrounding screen */
    @media print {
      body * { visibility: hidden !important; }
      .print-area, .print-area * { visibility: visible !important; }
      .print-area { position: absolute; left: 0; top: 0; width: 100%; max-height: none !important; overflow: visible !important; box-shadow: none !important; border: 0 !important; }
      .no-print { display: none !important; }
    }
  </style>