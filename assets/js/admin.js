/**
 * MAHE'S SERVICES — admin panel scripts (same behaviour as the GTC Dashboard)
 * 1. Mobile sidebar (menu button, backdrop, Esc)
 * 2. Collapsible sidebar on computers: icon rail, Ctrl + B, remembered (localStorage "mahe.sidebar")
 * 3. Tooltips of the icon rail
 * 4. Current menu entry kept visible in the sidebar
 * 5. Success messages shown as notifications in the corner (window.maheToast)
 */
(function () {
  'use strict';

  /* ---------- 1. Mobile sidebar ---------- */
  var sidebar = document.getElementById('sidebar');
  var toggle = document.getElementById('sidebar-toggle');
  var backdrop = document.getElementById('sidebar-backdrop');

  function setSidebar(open) {
    if (!sidebar || !toggle) return;
    sidebar.classList.toggle('is-open', open);
    toggle.setAttribute('aria-expanded', String(open));
    if (backdrop) backdrop.hidden = !open;
  }
  if (toggle) toggle.addEventListener('click', function () { setSidebar(!sidebar.classList.contains('is-open')); });
  if (backdrop) backdrop.addEventListener('click', function () { setSidebar(false); });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape') setSidebar(false); });
  window.addEventListener('resize', function () { if (window.innerWidth > 1024) setSidebar(false); });

  /* ---------- 2. Collapsible sidebar (computer) ---------- */
  var root = document.documentElement;
  var collapseBtn = document.getElementById('sidebar-collapse');
  var isMac = /Mac|iPhone|iPad/.test(navigator.platform || navigator.userAgent);
  function collapsed() { return root.classList.contains('sb-collapsed'); }
  function syncCollapseButton() {
    if (!collapseBtn) return;
    var label = collapsed() ? 'Show the menu' : 'Hide the menu';
    collapseBtn.setAttribute('aria-expanded', String(!collapsed()));
    collapseBtn.setAttribute('aria-label', label);
    var l = collapseBtn.querySelector('[data-collapse-label]');
    if (l) l.textContent = label;
  }
  function setCollapsed(c) {
    root.classList.add('sb-anim');
    root.classList.toggle('sb-collapsed', c);
    try { localStorage.setItem('mahe.sidebar', c ? 'collapsed' : 'expanded'); } catch (e) { /* storage unavailable */ }
    syncCollapseButton();
    hideTip();
    setTimeout(function () { window.dispatchEvent(new Event('resize')); }, 240);
  }
  if (collapseBtn && sidebar) {
    if (isMac) { var k = collapseBtn.querySelector('[data-collapse-kbd]'); if (k) k.textContent = '⌘ B'; }
    syncCollapseButton();
    collapseBtn.addEventListener('click', function () { setCollapsed(!collapsed()); });
    document.addEventListener('keydown', function (e) {
      var t = e.target;
      var typing = /^(INPUT|TEXTAREA|SELECT)$/.test(t.tagName) || t.isContentEditable;
      if ((e.key || '').toLowerCase() === 'b' && (e.ctrlKey || e.metaKey) && !e.altKey && !e.shiftKey && !typing && window.innerWidth > 1024) {
        e.preventDefault();
        setCollapsed(!collapsed());
      }
    });
  }

  /* ---------- 3. Tooltips of the icon rail ---------- */
  var tip = null;
  function hideTip() { if (tip) tip.classList.remove('is-visible'); }
  function showTip(link) {
    if (!collapsed() || window.innerWidth <= 1024) return;
    var label = link.getAttribute('data-tip');
    if (!label) return;
    if (!tip) { tip = document.createElement('div'); tip.className = 'sb-tip'; tip.setAttribute('role', 'tooltip'); document.body.appendChild(tip); }
    tip.textContent = label;
    var count = link.querySelector('.sidebar__count');
    if (count && count.style.display !== 'none' && count.textContent.trim()) {
      var c = document.createElement('span'); c.className = 'sb-tip__count'; c.textContent = count.textContent.trim(); tip.appendChild(c);
    }
    var r = link.getBoundingClientRect();
    tip.style.left = (sidebar.getBoundingClientRect().right + 10) + 'px';
    tip.style.top = (r.top + r.height / 2 - tip.offsetHeight / 2) + 'px';
    tip.classList.add('is-visible');
  }
  if (sidebar) {
    sidebar.addEventListener('mouseover', function (e) { var a = e.target.closest('[data-tip]'); if (a) showTip(a); });
    sidebar.addEventListener('mouseout', function (e) { if (!e.relatedTarget || !e.relatedTarget.closest || e.relatedTarget.closest('[data-tip]') !== e.target.closest('[data-tip]')) hideTip(); });
    sidebar.addEventListener('focusin', function (e) { var a = e.target.closest('[data-tip]'); if (a && a.matches(':focus-visible')) showTip(a); });
    sidebar.addEventListener('focusout', hideTip);
    var nav = sidebar.querySelector('.sidebar__nav');
    if (nav) nav.addEventListener('scroll', hideTip, { passive: true });
  }

  /* ---------- 4. Current menu entry kept visible ---------- */
  var activeLink = sidebar && sidebar.querySelector('.sidebar__nav .sidebar__link.is-active');
  function revealActive() {
    var nav = activeLink.parentNode;
    var top = activeLink.offsetTop - nav.offsetTop;
    if (top + activeLink.offsetHeight > nav.scrollTop + nav.clientHeight || top < nav.scrollTop) {
      nav.scrollTop = top - (nav.clientHeight - activeLink.offsetHeight) / 2;
    }
  }
  if (activeLink) {
    revealActive();
    window.addEventListener('load', revealActive);
  }

  /* ---------- 5. Notifications ---------- */
  var host = document.querySelector('[data-toasts]');
  function svg(d) { return '<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' + d + '</svg>'; }
  function hideToast(el) {
    if (el.classList.contains('is-hidden')) return;
    el.classList.add('is-hidden');
    setTimeout(function () { el.remove(); }, 450);
  }
  function autohide(el) {
    var timer = setTimeout(function () { hideToast(el); }, 5000);
    el.addEventListener('mouseenter', function () { clearTimeout(timer); });
    el.addEventListener('mouseleave', function () { timer = setTimeout(function () { hideToast(el); }, 2500); });
  }
  window.maheToast = function (message, type) {
    if (!host) return;
    type = type || 'success';
    var el = document.createElement('div');
    el.className = 'toast alert alert--' + type;
    el.setAttribute('role', type === 'error' ? 'alert' : 'status');
    var paths = { success: '<path d="m5 12 5 5 9-10"/>', error: '<path d="M12 8v5M12 16h.01"/><circle cx="12" cy="12" r="9"/>', info: '<path d="M12 11v5M12 8h.01"/><circle cx="12" cy="12" r="9"/>' };
    el.innerHTML = '<span class="toast__icon">' + svg(paths[type] || paths.info) + '</span><p></p>'
      + '<button type="button" class="toast__close" data-toast-close aria-label="Close">' + svg('<path d="M18 6 6 18M6 6l12 12"/>') + '</button>';
    el.querySelector('p').textContent = message;
    host.appendChild(el);
    autohide(el);
  };
  document.addEventListener('click', function (e) {
    var close = e.target.closest('[data-toast-close]');
    if (close) hideToast(close.closest('.toast'));
  });
  // Success messages of the pages (.msg.ok) become a notification, like on the GTC Dashboard;
  // errors stay in the page, next to what has to be fixed.
  document.querySelectorAll('.dash-content .msg.ok').forEach(function (m) {
    var text = m.textContent.trim();
    if (!text) return;
    window.maheToast(text, 'success');
    m.remove();
  });
})();

// Tables: each cell gets the label of its column, so that on a phone a row
// can be shown as a card (CSS .is-stacked) instead of scrolling sideways.
(function () {
  document.querySelectorAll('.dash-content td').forEach(function (td) {
    if (/\S{26,}/.test(td.textContent)) td.classList.add('td-long');
    var txt = td.textContent.trim();
    if (txt && txt.length <= 20 && !/\s/.test(txt) && !td.querySelector('form, details')) td.classList.add('td-short');
  });
  document.querySelectorAll('.dash-content table').forEach(function (t) {
    if (t.classList.contains('no-stack') || t.closest('.no-stack')) return;
    if (!t.tHead && t.querySelector('tbody > tr > th:first-child')) { t.classList.add('is-kv'); return; }
    var head = t.tHead && t.tHead.rows[0];
    if (!head || !t.tBodies.length) return;
    var labels = [];
    Array.prototype.forEach.call(head.cells, function (th) {
      var span = th.colSpan || 1;
      for (var i = 0; i < span; i++) labels.push(th.textContent.trim());
    });
    Array.prototype.forEach.call(t.tBodies, function (tb) {
      Array.prototype.forEach.call(tb.rows, function (tr) {
        var col = 0;
        Array.prototype.forEach.call(tr.cells, function (td) {
          if (td.colSpan <= 1 && labels[col] !== undefined) td.setAttribute('data-label', labels[col]);
          col += td.colSpan || 1;
        });
      });
    });
    t.classList.add('is-stacked');
  });
})();

// The item count of the page ("(6)") goes next to the title in the topbar.
(function () {
  var head = document.querySelector('.dash-content > .page-head');
  var title = document.querySelector('.topbar__title');
  if (!head || !title) return;
  var pill = head.querySelector('h1 > span:not(.badge)');
  if (!pill) return;
  var n = pill.textContent.replace(/[()]/g, '').trim();
  if (!/^[\d\s,.]+$/.test(n)) return;
  var c = document.createElement('span');
  c.className = 'topbar__count';
  c.textContent = n;
  title.appendChild(c);
  pill.remove();
  if (head.children.length === 1 && !head.querySelector('h1 > *')) head.remove();
})();
