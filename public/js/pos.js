/*
 * Browser-side behaviour for the POS. All data and business rules live in PHP.
 *
 * WHY THIS FILE EXISTS (the "buttons send me back to the top" fix)
 * Every register button is a normal form post that the server answers with a redirect.
 * A normal post reloads the whole page, so the browser jumps back to the top and the
 * receipt tape / key pad lose their scroll position. Here every form submit and link
 * click is sent in the background (fetch); we then swap ONLY the content inside
 * #app-root and put the scroll positions back exactly where they were.
 * If JavaScript is off, everything still works as plain page loads.
 */
(function () {
  'use strict';

  var ROOT_ID = 'app-root';
  var queue = Promise.resolve();      // clicks are handled strictly one after another, none are dropped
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

  // ---------- Live clock (the element is looked up each tick because #app-root gets swapped) ----------
  function tick() {
    var clock = document.getElementById('liveClock');
    if (clock) {
      clock.textContent = new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit', second: '2-digit' });
    }
  }

  // ---------- Things to do after every render (first load and every swap) ----------
  function afterRender() {
    tick();
    document.querySelectorAll('#toastContainer [data-beep]').forEach(function (el) {
      playBeep(el.getAttribute('data-beep'));
    });
    document.querySelectorAll('#toastContainer [data-toast]').forEach(function (toast) {
      setTimeout(function () {
        toast.classList.add('opacity-0', 'translate-y-2');
        setTimeout(function () { toast.remove(); }, 220);
      }, 2500);
    });
  }

  // ---------- Remember / restore scroll positions and focus ----------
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
      el.scrollTop = grew ? el.scrollHeight : before.top;   // new line added -> show it, otherwise stay put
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
        if (!fresh || !root) { throw new Error('no app root'); }   // e.g. error page or login page

        root.innerHTML = fresh.innerHTML;
        document.title = doc.title;

        if (options.push && r.url !== currentUrl) {
          history.pushState(null, '', r.url);
        } else {
          history.replaceState(null, '', r.url);
        }
        currentUrl = r.url;

        var samePage = new URL(r.url).pathname === snap.path;
        restore(snap, samePage);          // same page: stay where you were. New page: start at the top.
        afterRender();
      })
      .catch(function () {
        // Anything unexpected (expired session, server error page, ...): fall back to a normal page load.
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

  // A checkbox / select marked data-autosubmit submits its form as soon as it changes.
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

  // Browser back / forward
  window.addEventListener('popstate', function () {
    if (location.href !== currentUrl) {
      currentUrl = location.href;
      enqueue(location.href, { method: 'GET', push: false });
    }
  });

  // ---------- Keyboard: Esc closes a pop-up, Enter = "Next customer" on the receipt ----------
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') {
      var close = document.querySelector('[data-modal] [data-modal-close]');
      if (close) { close.click(); }
    } else if (e.key === 'Enter' && document.querySelector('[data-receipt]')) {
      var tag = (document.activeElement && document.activeElement.tagName) || '';
      if (tag === 'INPUT' || tag === 'TEXTAREA' || tag === 'SELECT') { return; }
      e.preventDefault();
      var next = document.querySelector('[data-next-customer]');
      if (next) { next.click(); }
    }
  });

  setInterval(tick, 1000);
  afterRender();

  // Only on a real page load: show the newest receipt line. (After a swap, restore() decides instead.)
  document.querySelectorAll('[data-scroll-bottom-on-grow]').forEach(function (el) {
    el.scrollTop = el.scrollHeight;
  });
})();
