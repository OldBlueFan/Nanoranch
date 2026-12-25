/* Kitchen — small progressive enhancements. Every page works without this file. */
(function () {
  'use strict';
  var root = document.documentElement;
  function $(s, el) { return (el || document).querySelector(s); }
  function $$(s, el) { return Array.prototype.slice.call((el || document).querySelectorAll(s)); }
  function store(k, v) { try { if (v === undefined) return localStorage.getItem(k); if (v === null) localStorage.removeItem(k); else localStorage.setItem(k, v); } catch (e) { return null; } }

  /* Theme: Light unless this visitor chose Dark. Kitchen-only key; nothing else on nanoranch reads it. */
  var toggle = $('[data-theme-toggle]');
  function paintToggle() {
    var dark = root.dataset.theme === 'dark';
    if (!toggle) return;
    toggle.setAttribute('aria-pressed', dark ? 'true' : 'false');
    toggle.setAttribute('aria-label', 'Appearance: ' + (dark ? 'Dark' : 'Light') + '. Switch to ' + (dark ? 'Light' : 'Dark'));
    $('[data-theme-label]', toggle).textContent = dark ? 'Light' : 'Dark';
  }
  if (toggle) {
    toggle.addEventListener('click', function () {
      var dark = root.dataset.theme !== 'dark';
      root.dataset.theme = dark ? 'dark' : 'light';
      store('kitchen-theme', dark ? 'dark' : 'light');
      paintToggle();
    });
    paintToggle();
  }

  /* Keep the Vault's scroll position when coming back from a record */
  if (/\/vault$/.test(location.pathname)) {
    var key = 'kitchen-scroll:' + location.search;
    var y = sessionStorage.getItem(key);
    if (y) window.scrollTo(0, parseInt(y, 10));
    window.addEventListener('pagehide', function () { try { sessionStorage.setItem(key, String(window.scrollY)); } catch (e) {} });
  }

  var rec = $('[data-record]');
  if (!rec) return;
  var id = rec.getAttribute('data-record');

  var printBtn = $('[data-print]');
  if (printBtn) printBtn.addEventListener('click', function () { window.print(); });

  /* Cooking mode: large type, tap a line to mark it done, progress kept on this device */
  var bar = $('.k-cookbar'), doneKey = 'kitchen-cook:' + id, wake = null;
  var lines = $$('.k-body li, .k-body p');
  function loadDone() { try { return JSON.parse(store(doneKey) || '[]'); } catch (e) { return []; } }
  function saveDone() { store(doneKey, JSON.stringify(lines.map(function (l, i) { return l.classList.contains('is-done') ? i : -1; }).filter(function (i) { return i >= 0; }))); }
  function setCooking(on) {
    document.body.classList.toggle('is-cooking', on);
    bar.hidden = !on;
    lines.forEach(function (l, i) {
      if (on) { l.tabIndex = 0; l.setAttribute('role', 'checkbox'); l.setAttribute('aria-checked', l.classList.contains('is-done') ? 'true' : 'false'); }
      else { l.removeAttribute('tabindex'); l.removeAttribute('role'); l.removeAttribute('aria-checked'); }
    });
    store('kitchen-cooking:' + id, on ? '1' : null);
    if (on && navigator.wakeLock) navigator.wakeLock.request('screen').then(function (w) { wake = w; }).catch(function () {});
    if (!on && wake) { wake.release(); wake = null; }
  }
  function flip(l) { l.classList.toggle('is-done'); l.setAttribute('aria-checked', l.classList.contains('is-done') ? 'true' : 'false'); saveDone(); }
  loadDone().forEach(function (i) { if (lines[i]) lines[i].classList.add('is-done'); });
  lines.forEach(function (l) {
    l.addEventListener('click', function (ev) { if (document.body.classList.contains('is-cooking') && !ev.target.closest('a')) flip(l); });
    l.addEventListener('keydown', function (ev) { if (document.body.classList.contains('is-cooking') && (ev.key === ' ' || ev.key === 'Enter') && ev.target === l) { ev.preventDefault(); flip(l); } });
  });
  var cookBtn = $('[data-cook]');
  if (cookBtn && bar) {
    cookBtn.addEventListener('click', function () { setCooking(true); window.scrollTo(0, 0); });
    $('[data-cook-exit]').addEventListener('click', function () { setCooking(false); cookBtn.focus(); });
    $('[data-cook-reset]').addEventListener('click', function () { lines.forEach(function (l) { l.classList.remove('is-done'); if (l.hasAttribute('aria-checked')) l.setAttribute('aria-checked', 'false'); }); saveDone(); });
    if (store('kitchen-cooking:' + id) === '1') setCooking(true);
    document.addEventListener('visibilitychange', function () { if (!document.hidden && document.body.classList.contains('is-cooking') && navigator.wakeLock && !wake) navigator.wakeLock.request('screen').then(function (w) { wake = w; }).catch(function () {}); else if (document.hidden) wake = null; });
  }

  /* Original viewer: zoom and rotate for viewing only; the file is never altered */
  var viewer = $('.k-viewer');
  if (viewer) {
    var img = $('img', viewer), orig = $('[data-viewer-original]', viewer), turn = 0, opener = null;
    function close() { viewer.hidden = true; viewer.classList.remove('is-zoomed'); document.body.style.overflow = ''; if (opener) opener.focus(); }
    $$('a[data-viewer]').forEach(function (a) {
      a.addEventListener('click', function (ev) {
        if (ev.metaKey || ev.ctrlKey || ev.shiftKey) return;
        ev.preventDefault(); opener = a; turn = 0; img.style.transform = '';
        img.src = a.href; img.alt = ($('img', a) || {}).alt || '';
        var o = a.getAttribute('data-original');
        orig.hidden = !o; if (o) orig.href = o;
        viewer.hidden = false; document.body.style.overflow = 'hidden';
        $('[data-viewer-close]', viewer).focus();
      });
    });
    $('[data-viewer-close]', viewer).addEventListener('click', close);
    $('[data-viewer-rotate]', viewer).addEventListener('click', function () { turn = (turn + 90) % 360; img.style.transform = 'rotate(' + turn + 'deg)'; });
    $('[data-viewer-zoom]', viewer).addEventListener('click', function () { viewer.classList.toggle('is-zoomed'); });
    viewer.addEventListener('keydown', function (ev) {
      if (ev.key === 'Escape') close();
      if (ev.key === 'Tab') { var f = $$('button, a[href]:not([hidden])', viewer); var i = f.indexOf(document.activeElement); ev.preventDefault(); f[(i + (ev.shiftKey ? f.length - 1 : 1)) % f.length].focus(); }
    });
  }
})();
