/*
 * Browser-side behaviour for the POS. All data and business rules live in PHP.
 */
(function () {
  'use strict';

  var ROOT_ID = 'app-root';
  var queue = Promise.resolve();
  var currentUrl = location.href;

  // ---------- Scanner-style beeps (Web Audio, no files needed) ----------
  function playBeep(type) {
    try {
      var ctx = new (window.AudioContext || window.webkitAudioContext)();
      var osc = ctx.createOscillator();
      var gain = ctx.createGain();
      osc.connect(gain);
      gain.connect(ctx.destination);
      if (type === 'error') {
        osc.type = 'sawtooth';
        osc.frequency.setValueAtTime(220, ctx.currentTime);
        gain.gain.setValueAtTime(0.06, ctx.currentTime);
        osc.start();
        osc.stop(ctx.currentTime + 0.16);
      } else {
        osc.type = 'sine';
        osc.frequency.setValueAtTime(1046.5, ctx.currentTime);
        gain.gain.setValueAtTime(0.06, ctx.currentTime);
        osc.start();
        osc.stop(ctx.currentTime + 0.07);
      }
    } catch (e) { /* audio blocked by the browser — ignore */ }
  }

  // ---------- Live clock ----------
  function tick() {
    var clock = document.getElementById('liveClock');
    if (clock) {
      clock.textContent = new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit', second: '2-digit' });
    }
  }

  // ---------- Show a high-visibility toast (works even if #toastContainer is missing) ----------
  function showToast(msg, type) {
    var container = document.getElementById('toastContainer');
    if (!container) {
      container = document.createElement('div');
      container.id = 'toastContainer';
      document.body.appendChild(container);
    }
    container.className = 'fixed top-5 left-1/2 -translate-x-1/2 z-[100] flex flex-col items-center gap-2 pointer-events-none no-print';

    var isErr = type === 'error';
    var toast = document.createElement('div');
    toast.setAttribute('data-custom-toast', '');
    toast.className = 'pointer-events-auto flex items-center gap-3 px-6 py-4 rounded-2xl border-2 shadow-2xl font-sans text-sm font-extrabold transition-all duration-200 transform ' +
      (isErr ? 'bg-rose-950 text-white border-rose-500' : 'bg-emerald-600 text-white border-emerald-200');
    toast.innerHTML = '<i class="fa-solid ' + (isErr ? 'fa-circle-xmark text-rose-300' : 'fa-circle-check text-white') + ' text-xl"></i><span>' + msg + '</span>';
    container.appendChild(toast);
    playBeep(isErr ? 'error' : 'scan');

    setTimeout(function () {
      toast.classList.add('opacity-0', '-translate-y-2');
      setTimeout(function () { toast.remove(); }, 250);
    }, 4500);
  }

  // ---------- Things to do after every render (first load and every swap) ----------
  function afterRender() {
    tick();

    // Position toast container at top-center above all modals - cath
    var container = document.getElementById('toastContainer');
    if (container) {
      container.className = 'fixed top-5 left-1/2 -translate-x-1/2 z-[100] flex flex-col items-center gap-2 pointer-events-none no-print';
    }

    // Keep checkout modal open while tapping numpad/bills, clean up once cart empties after checkout -cath
    var wasCheckoutOpen = sessionStorage.getItem('pos_checkout_open') === '1';
    var checkoutModal = document.getElementById('checkoutModal');

    if (checkoutModal && wasCheckoutOpen) {
      checkoutModal.classList.remove('hidden');
      checkoutModal.classList.add('flex');
    } else if (!checkoutModal) {
      sessionStorage.removeItem('pos_checkout_open');
    }

    // Fire Sale Complete notification whenever checkout just succeeded -cath
    var justCompleted = sessionStorage.getItem('pos_just_completed') === '1';
    var params = new URLSearchParams(location.search);
    if (justCompleted || (params.has('receipt') && !checkoutModal)) {
      sessionStorage.removeItem('pos_just_completed');
      var lastBanner = document.getElementById('lastItemBanner');
      var summary = lastBanner ? lastBanner.textContent.replace(/\s+/g, ' ').trim() : 'Sale Complete! Transaction recorded.';
      showToast(summary, 'scan');
    }

    document.querySelectorAll('#toastContainer [data-beep]').forEach(function (el) {
      playBeep(el.getAttribute('data-beep'));
    });
    document.querySelectorAll('#toastContainer [data-toast]').forEach(function (toast) {
      setTimeout(function () {
        toast.classList.add('opacity-0', '-translate-y-2');
        setTimeout(function () { toast.remove(); }, 250);
      }, 4500);
    });
  }

  // ---------- Remember / restore scroll positions and focus ---------- cath
  function snapshot() {
    var snap = { y: window.scrollY, path: location.pathname, inner: {}, focusId: null, selStart: null, selEnd: null };
    document.querySelectorAll('[data-scroll-key]').forEach(function (el) {
      snap.inner[el.getAttribute('data-scroll-key')] = {
        top: el.scrollTop, left: el.scrollLeft, lines: el.getAttribute('data-lines')
      };
    });
    var active = document.activeElement;
    if (active && active.id && active.hasAttribute('data-keep-focus')) {
      snap.focusId = active.id;
      try { snap.selStart = active.selectionStart; snap.selEnd = active.selectionEnd; } catch (e) { /* not a text field */ }
    }
    return snap;
  }

  function restore(snap, keepWindowScroll) {
    window.scrollTo(0, keepWindowScroll ? snap.y : 0);

    document.querySelectorAll('[data-scroll-key]').forEach(function (el) {
      var before = snap.inner[el.getAttribute('data-scroll-key')];
      if (!before) { return; }
      el.scrollLeft = before.left;
      var grew = el.hasAttribute('data-scroll-bottom-on-grow') &&
                 Number(el.getAttribute('data-lines')) > Number(before.lines);
      el.scrollTop = grew ? el.scrollHeight : before.top;
    });

    if (snap.focusId) {
      var field = document.getElementById(snap.focusId);
      if (field) {
        field.focus();
        try {
          var end = field.value.length;
          field.setSelectionRange(snap.selStart === null ? end : snap.selStart, snap.selEnd === null ? end : snap.selEnd);
        } catch (e) { /* not a text field */ }
      }
    }
  }

  // ---------- Fetch a page and swap #app-root ----------
  function visit(url, options) {
    var snap = snapshot();
    var init = {
      method: options.method,
      body: options.body || undefined,
      credentials: 'same-origin',
      redirect: 'follow',
      headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'text/html' }
    };

    return fetch(url, init)
      .then(function (res) {
        var type = res.headers.get('content-type') || '';
        if (type.indexOf('text/html') === -1) { throw new Error('not html'); }
        return res.text().then(function (html) { return { html: html, url: res.url }; });
      })
      .then(function (r) {
        var doc = new DOMParser().parseFromString(r.html, 'text/html');
        var fresh = doc.getElementById(ROOT_ID);
        var root = document.getElementById(ROOT_ID);
        if (!fresh || !root) { throw new Error('no app root'); }

        root.innerHTML = fresh.innerHTML;
        document.title = doc.title;

        if (options.push && r.url !== currentUrl) {
          history.pushState(null, '', r.url);
        } else {
          history.replaceState(null, '', r.url);
        }
        currentUrl = r.url;

        var samePage = new URL(r.url).pathname === snap.path;
        restore(snap, samePage);
        afterRender();
      })
      .catch(function () {
        if (options.method === 'GET') { window.location.href = url; } else { window.location.reload(); }
      });
  }

  function enqueue(url, options) {
    queue = queue.then(function () { return visit(url, options); });
  }

  function sameOrigin(url) {
    try { return new URL(url, location.href).origin === location.origin; } catch (e) { return false; }
  }

  function insideRoot(el) {
    var root = document.getElementById(ROOT_ID);
    return !!root && root.contains(el);
  }

  // ---------- Forms ----------
  document.addEventListener('submit', function (e) {
    var form = e.target;
    if (e.defaultPrevented || !(form instanceof HTMLFormElement)) { return; }
    if (form.hasAttribute('data-noajax') || !insideRoot(form)) { return; }

    var submitter = e.submitter || null;
    var action = (submitter && submitter.getAttribute('formaction')) ? submitter.formAction : form.action;
    var method = ((submitter && submitter.getAttribute('formmethod')) || form.getAttribute('method') || 'get').toUpperCase();

    var message = (submitter && submitter.getAttribute('data-confirm')) || form.getAttribute('data-confirm');
    if (message && !window.confirm(message)) { e.preventDefault(); return; }

    if (!sameOrigin(action)) { return; }
    e.preventDefault();

    // Flag when the user submits the final checkout form
    if (action.indexOf('/checkout') !== -1) {
      sessionStorage.setItem('pos_just_completed', '1');
    }

    var data;
    try { data = new FormData(form, submitter); } catch (err) { data = new FormData(form); }
    if (submitter && submitter.name && !data.has(submitter.name)) { data.append(submitter.name, submitter.value); }

    if (method === 'GET') {
      var target = new URL(action, location.href);
      target.search = '';
      data.forEach(function (value, key) {
        if (typeof value === 'string' && value !== '') { target.searchParams.append(key, value); }
      });
      enqueue(target.toString(), { method: 'GET', push: true });
    } else {
      enqueue(action, { method: 'POST', body: data, push: false });
    }
  });

  document.addEventListener('change', function (e) {
    var el = e.target;
    if (el && el.hasAttribute && el.hasAttribute('data-autosubmit') && el.form) {
      if (el.form.requestSubmit) { el.form.requestSubmit(); } else { el.form.submit(); }
    }
  });

  // ---------- Links ----------
  document.addEventListener('click', function (e) {
    if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) { return; }

    var print = e.target.closest && e.target.closest('[data-print]');
    if (print) { e.preventDefault(); window.print(); return; }

    var link = e.target.closest && e.target.closest('a[href]');
    if (!link || !insideRoot(link)) { return; }
    if ((link.target && link.target !== '_self') || link.hasAttribute('download') || link.hasAttribute('data-noajax')) { return; }
    if (!sameOrigin(link.href)) { return; }
    if (link.getAttribute('href').charAt(0) === '#') { return; }

    var message = link.getAttribute('data-confirm');
    if (message && !window.confirm(message)) { e.preventDefault(); return; }

    e.preventDefault();
    enqueue(link.href, { method: 'GET', push: true });
  });

  window.addEventListener('popstate', function () {
    if (location.href !== currentUrl) {
      currentUrl = location.href;
      enqueue(location.href, { method: 'GET', push: false });
    }
  });

  // ---------- Quantity stepper on the Inventory page: - / + buttons and +5 / +10 / +25 presets ----------
  document.addEventListener('click', function (e) {
    var btn = e.target.closest && e.target.closest('[data-qty-step], [data-qty-set]');
    if (!btn) { return; }
    var form = btn.closest('form');
    var input = form && form.querySelector('input[name="amount"]');
    if (!input) { return; }
    e.preventDefault();

    var min = Number(input.min) || 1;
    var max = Number(input.max) || 999;
    var current = parseInt(input.value, 10);
    if (isNaN(current)) { current = min; }

    var next;
    if (btn.hasAttribute('data-qty-set')) {
      next = current + Number(btn.getAttribute('data-qty-set'));   // presets ADD to what is typed
    } else {
      next = current + Number(btn.getAttribute('data-qty-step'));
    }
    input.value = Math.max(min, Math.min(max, next));
  });

  // ---------- Keyboard: Esc = Close, Enter = Next Customer, P = Print Receipt ----------
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') {
      var close = document.querySelector('[data-modal] [data-modal-close]');
      if (close) { close.click(); }
    } else if (document.querySelector('[data-receipt]')) {
      var tag = (document.activeElement && document.activeElement.tagName) || '';
      if (tag === 'INPUT' || tag === 'TEXTAREA' || tag === 'SELECT') { return; }

      if (e.key === 'Enter') {
        e.preventDefault();
        var next = document.querySelector('[data-next-customer]');
        if (next) { next.click(); }
      } else if (e.key === 'p' || e.key === 'P') {
        e.preventDefault();
        window.print();
      }
    }
  });

  setInterval(tick, 1000);
  afterRender();

  document.querySelectorAll('[data-scroll-bottom-on-grow]').forEach(function (el) {
    el.scrollTop = el.scrollHeight;
  });
})();