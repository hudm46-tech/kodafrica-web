/* Kodafrica UI helpers: theme toggle, double-submit guard, responsive tables */
(function () {
  var KEY = 'kf-theme', root = document.documentElement;
  function current() { return root.getAttribute('data-theme') === 'light' ? 'light' : 'dark'; }
  function apply(mode) {
    root.setAttribute('data-theme', mode);
    try { localStorage.setItem(KEY, mode); localStorage.setItem('theme', mode); } catch (e) {}
    var m = document.querySelector('meta[name="theme-color"]');
    if (m) m.setAttribute('content', mode === 'light' ? '#E6EEFA' : '#050D1C');
    document.querySelectorAll('[data-kf-theme-toggle]').forEach(function (b) { b.setAttribute('aria-pressed', mode === 'light' ? 'true' : 'false'); });
  }
  window.kfTheme = { get: current, set: apply, toggle: function () { apply(current() === 'light' ? 'dark' : 'light'); } };

  document.addEventListener('click', function (e) {
    var t = e.target.closest('[data-kf-theme-toggle]');
    if (t) { e.preventDefault(); window.kfTheme.toggle(); }
  });

  // Stop double submits (slow connections = duplicate records)
  document.addEventListener('submit', function (e) {
    var f = e.target;
    if (e.defaultPrevented || !f || f.hasAttribute('data-no-lock')) return;
    if (f.__kfLocked) { e.preventDefault(); return; }
    f.__kfLocked = true;
    setTimeout(function () {
      f.querySelectorAll('button[type=submit],button:not([type]),input[type=submit]').forEach(function (b) {
        if (b.disabled) return; b.disabled = true; b.setAttribute('data-kf-locked', '1');
      });
    }, 0);
    setTimeout(function () { unlock(f); }, 12000);
  }, false);
  function unlock(f) {
    f.__kfLocked = false;
    f.querySelectorAll('[data-kf-locked]').forEach(function (b) { b.disabled = false; b.removeAttribute('data-kf-locked'); });
  }
  window.addEventListener('pageshow', function (ev) { if (ev.persisted) document.querySelectorAll('form').forEach(unlock); });

  document.addEventListener('DOMContentLoaded', function () {
    apply(current());
    document.querySelectorAll('table').forEach(function (t) {
      var p = t.parentElement;
      if (p && !p.classList.contains('table-wrap') && p.scrollWidth <= p.clientWidth + 1) {
        var w = document.createElement('div'); w.className = 'table-wrap'; p.insertBefore(w, t); w.appendChild(t);
      }
    });
  });
})();
