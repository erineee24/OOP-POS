  <!-- SALE RECEIPT MODAL (opened with ?receipt=SALE_ID) -->
  @php($closeTo = route('pos.index'))
  <div data-modal data-receipt class="fixed inset-0 z-50">
    <a href="{{ $closeTo }}" data-modal-close aria-label="Close" class="fixed inset-0 bg-slate-950/70 backdrop-blur-xs no-print"></a>
    <div class="fixed inset-0 z-10 flex items-center justify-center p-4 pointer-events-none">
      <div class="pointer-events-auto bg-white w-full max-w-md rounded-xl shadow-2xl border border-slate-300 overflow-hidden">
        <div class="px-4 py-3 bg-slate-900 text-white border-b-4 border-emerald-500 flex items-center justify-between no-print">
          <div class="flex items-center gap-2">
            <i class="fa-solid fa-circle-check text-emerald-400"></i>
            <span class="font-extrabold text-sm">SALE COMPLETED — CUSTOMER RECEIPT</span>
          </div>
          <a href="{{ $closeTo }}" aria-label="Close" class="w-7 h-7 rounded bg-slate-800 hover:bg-slate-700 text-white flex items-center justify-center cursor-pointer"><i class="fa-solid fa-xmark text-xs"></i></a>
        </div>

        <div id="printableReceiptArea" class="print-area p-5 bg-white font-mono text-xs text-slate-800 max-h-[70vh] overflow-y-auto" data-scroll-key="receipt">
          @include('partials.receipt-body', ['sale' => $receipt])
        </div>

        <div class="px-4 py-3 bg-slate-100 border-t border-slate-300 flex items-center justify-between gap-2 no-print">
          <button type="button" data-print class="px-4 py-2 rounded-lg bg-white hover:bg-slate-50 text-slate-800 border border-slate-300 text-xs font-bold transition cursor-pointer flex items-center gap-1.5">
            <i class="fa-solid fa-print text-emerald-600"></i><span>Print Receipt</span>
          </button>
          <a href="{{ $closeTo }}" data-next-customer class="px-5 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-extrabold transition cursor-pointer">NEXT CUSTOMER (ENTER)</a>
        </div>
      </div>
    </div>
  </div>
