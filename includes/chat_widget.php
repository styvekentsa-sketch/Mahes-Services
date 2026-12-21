<?php

declare(strict_types=1);

/**
 * Shared UI pieces for the live-job features, used by the operator
 * dashboard and the admin Live Jobs board:
 *
 *   mahe_job_timer($secondsLeft)        a live countdown badge ("1:12:30 left" / "Overdue 05:12")
 *   mahe_chat_widget(...)               a collapsible chat window with unread badge
 *
 * Styles and scripts are printed once per page, however many are used.
 */

function mahe_live_assets(): void
{
    static $printed = false;
    if ($printed) {
        return;
    }
    $printed = true;
    ?>
<style>
  .jt{display:inline-flex;align-items:center;gap:6px;font-variant-numeric:tabular-nums;font-weight:700;font-size:14px;padding:6px 12px;border-radius:100px;background:#e8f1fe;color:#0b4aa8;white-space:nowrap;}
  .jt.jt-soon{background:#fff1d6;color:#8a5a00;}
  .jt.jt-over{background:#fde2e4;color:#b42318;animation:jtpulse 1.4s ease-in-out infinite;}
  .jt.jt-done{background:#d1f2ea;color:#0f5132;}
  .jt.jt-ended{background:#e9ecef;color:#495057;}
  @keyframes jtpulse{0%,100%{box-shadow:0 0 0 0 rgba(180,35,24,.35);}50%{box-shadow:0 0 0 6px rgba(180,35,24,0);}}

  .chat{border:1px solid #e6e8ec;border-radius:12px;background:#fff;overflow:hidden;margin-top:14px;}
  .chat-toggle{display:flex;align-items:center;justify-content:space-between;gap:10px;width:100%;background:#f8f9fb;border:0;border-radius:0;padding:12px 14px;margin:0;font-size:14px;font-weight:700;color:#1A2B48;cursor:pointer;text-align:left;font-family:inherit;}
  .chat-toggle .chat-badge{display:none;background:#d92d20;color:#fff;border-radius:100px;font-size:11px;font-weight:700;padding:2px 8px;}
  .chat-toggle .chat-badge.show{display:inline-block;}
  .chat-toggle .chev{transition:transform .2s;color:#6b7280;}
  .chat.open .chat-toggle .chev{transform:rotate(180deg);}
  .chat-panel{display:none;border-top:1px solid #e6e8ec;}
  .chat.open .chat-panel{display:block;}
  .chat-msgs{height:min(320px,50vh);overflow-y:auto;padding:12px;background:#f3f4f7;display:flex;flex-direction:column;gap:8px;-webkit-overflow-scrolling:touch;}
  .chat-empty{margin:auto;color:#8b93a1;font-size:13px;text-align:center;padding:0 16px;}
  .cm{max-width:84%;display:flex;flex-direction:column;gap:2px;}
  .cm.mine{align-self:flex-end;align-items:flex-end;}
  .cm.sys{align-self:center;max-width:94%;align-items:center;}
  .cm .who{font-size:11px;font-weight:700;color:#6b7280;padding:0 4px;}
  .cm .bubble{background:#fff;border:1px solid #e6e8ec;border-radius:14px 14px 14px 4px;padding:8px 12px;font-size:14px;line-height:1.4;color:#1D2733;white-space:pre-wrap;overflow-wrap:anywhere;}
  .cm.mine .bubble{background:#1A2B48;border-color:#1A2B48;color:#fff;border-radius:14px 14px 4px 14px;}
  .cm.sys .bubble{background:#e8ecf3;border-color:#e8ecf3;color:#445;font-size:12.5px;text-align:center;border-radius:10px;}
  .cm .bubble a{color:inherit;font-weight:700;text-decoration:underline;}
  .cm .tm{font-size:10.5px;color:#9aa1ad;padding:0 4px;}
  .chat-quick{display:flex;gap:6px;flex-wrap:wrap;padding:10px 12px 0;background:#fff;}
  .chat-quick button{background:#eef1f6;color:#1A2B48;border:0;border-radius:100px;padding:7px 12px;font-size:12.5px;font-weight:600;cursor:pointer;margin:0;font-family:inherit;}
  .chat-quick button:disabled{opacity:.5;cursor:default;}
  .chat-form{display:flex;gap:8px;align-items:flex-end;padding:10px 12px 12px;background:#fff;}
  .chat-form textarea{flex:1;min-width:0;resize:none;border:1px solid #d9dde4;border-radius:10px;padding:10px 12px;font:inherit;font-size:14px;max-height:110px;margin:0;}
  .chat-form button{flex-shrink:0;min-height:42px;border:0;border-radius:10px;background:#1A2B48;color:#fff;font-weight:700;padding:0 16px;cursor:pointer;margin:0;font-family:inherit;}
  .chat-form button:disabled{opacity:.5;cursor:default;}
  .chat-hint{padding:0 14px 10px;font-size:12px;color:#b42318;background:#fff;min-height:0;}
  .chat-closed{padding:12px 14px;background:#fff;font-size:13px;color:#6b7280;text-align:center;}
</style>
<script>
(function () {
  if (window.MaheLive) return;

  /* ---------- countdown badges ---------- */
  var t0 = Date.now();
  function pad(n) { return (n < 10 ? '0' : '') + n; }
  function fmt(sec) {
    var h = Math.floor(sec / 3600), m = Math.floor((sec % 3600) / 60), s = sec % 60;
    return (h > 0 ? h + ':' + pad(m) : m) + ':' + pad(s);
  }
  function tickTimers() {
    var nodes = document.querySelectorAll('.jt[data-left]');
    for (var i = 0; i < nodes.length; i++) {
      var n = nodes[i];
      var base = n._t0 === undefined ? t0 : n._t0;
      var left = parseInt(n.getAttribute('data-left'), 10) - Math.floor((Date.now() - base) / 1000);
      var txt = n.querySelector('.jt-text');
      if (left >= 0) {
        txt.textContent = fmt(left) + ' left';
        n.classList.toggle('jt-soon', left < 600);
        n.classList.remove('jt-over');
      } else {
        txt.textContent = 'Overdue ' + fmt(-left);
        n.classList.remove('jt-soon');
        n.classList.add('jt-over');
        if (!n._wasOver) {
          n._wasOver = true;
          n.dispatchEvent(new CustomEvent('jt-overdue', { bubbles: true }));
        }
      }
    }
  }
  setInterval(tickTimers, 1000);
  document.addEventListener('DOMContentLoaded', tickTimers);

  /* ---------- chat windows ---------- */
  function initChat(root) {
    if (root._ready) return;
    root._ready = true;

    var api = root.getAttribute('data-api');
    var booking = root.getAttribute('data-booking');
    var csrf = root.getAttribute('data-csrf');
    var toggle = root.querySelector('.chat-toggle');
    var badge = root.querySelector('.chat-badge');
    var list = root.querySelector('.chat-msgs');
    var input = root.querySelector('textarea');
    var sendBtn = root.querySelector('.chat-form button');
    var hint = root.querySelector('.chat-hint');
    var form = root.querySelector('.chat-form');
    var quick = root.querySelector('.chat-quick');
    var closedNote = root.querySelector('.chat-closed');

    var lastId = 0, readId = 0, unread = 0, isOpenPanel = false, isOpenChat = true, busy = false;
    var storeKey = 'mahe_chat_read_' + booking;
    try { readId = parseInt(localStorage.getItem(storeKey) || '0', 10) || 0; } catch (e) { readId = 0; }
    function markRead() {
      readId = lastId;
      unread = 0;
      try { localStorage.setItem(storeKey, String(lastId)); } catch (e) { /* private mode: fine */ }
    }

    function setHint(t) { hint.textContent = t || ''; }

    function setChatOpen(open) {
      isOpenChat = open;
      form.style.display = open ? '' : 'none';
      if (quick) quick.style.display = open ? '' : 'none';
      closedNote.style.display = open ? 'none' : '';
    }

    function bubble(m) {
      var wrap = document.createElement('div');
      wrap.className = 'cm' + (m.mine ? ' mine' : '') + (m.system ? ' sys' : '');
      if (!m.system) {
        var who = document.createElement('div');
        who.className = 'who';
        who.textContent = m.who;
        wrap.appendChild(who);
      }
      var b = document.createElement('div');
      b.className = 'bubble';
      if (m.kind === 'location') {
        var a = document.createElement('a');
        a.href = 'https://www.google.com/maps?q=' + encodeURIComponent(m.body);
        a.target = '_blank';
        a.rel = 'noopener';
        a.textContent = '📍 Shared location — open in Maps';
        b.appendChild(a);
      } else {
        b.textContent = m.body;
      }
      wrap.appendChild(b);
      var tm = document.createElement('div');
      tm.className = 'tm';
      tm.textContent = m.time;
      wrap.appendChild(tm);
      return wrap;
    }

    function render(messages) {
      if (!messages.length) return;
      var empty = list.querySelector('.chat-empty');
      if (empty) empty.remove();
      var nearBottom = list.scrollHeight - list.scrollTop - list.clientHeight < 80;
      messages.forEach(function (m) {
        if (m.id <= lastId) return;
        lastId = m.id;
        list.appendChild(bubble(m));
        if (!m.mine && !m.system && !isOpenPanel && m.id > readId) unread++;
      });
      if (nearBottom || isOpenPanel) list.scrollTop = list.scrollHeight;
      if (isOpenPanel) markRead();
      updateBadge();
    }

    function updateBadge() {
      if (unread > 0 && !isOpenPanel) {
        badge.textContent = unread + ' new';
        badge.classList.add('show');
        root.dispatchEvent(new CustomEvent('chat-unread', { bubbles: true, detail: { booking: booking, unread: unread } }));
      } else {
        badge.classList.remove('show');
      }
    }

    function request(extra) {
      var body = new URLSearchParams();
      body.set('booking_id', booking);
      body.set('csrf_token', csrf);
      body.set('after', String(lastId));
      Object.keys(extra || {}).forEach(function (k) { body.set(k, extra[k]); });
      return fetch(api, { method: 'POST', credentials: 'same-origin', body: body })
        .then(function (r) { return r.json(); });
    }

    function poll() {
      var url = api + '?action=poll&booking_id=' + encodeURIComponent(booking) + '&after=' + lastId;
      return fetch(url, { credentials: 'same-origin' })
        .then(function (r) { return r.json(); })
        .then(function (d) {
          if (!d.ok) { setHint(d.error); return; }
          setHint('');
          render(d.messages);
          setChatOpen(d.open);
        })
        .catch(function () { /* network blip: try again on the next tick */ });
    }

    function afterSend(d) {
      busy = false;
      sendBtn.disabled = false;
      if (!d.ok) { setHint(d.error || 'Could not send.'); return; }
      setHint('');
      render(d.messages);
      setChatOpen(d.open);
    }

    function send(text, kind) {
      if (busy) return;
      busy = true;
      sendBtn.disabled = true;
      request({ action: 'send', kind: kind || 'text', body: text })
        .then(afterSend)
        .catch(function () { busy = false; sendBtn.disabled = false; setHint('Connection problem. Please try again.'); });
    }

    sendBtn.addEventListener('click', function () {
      var v = input.value.trim();
      if (!v) return;
      input.value = '';
      input.style.height = '';
      send(v, 'text');
    });
    input.addEventListener('keydown', function (e) {
      if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); sendBtn.click(); }
    });
    input.addEventListener('input', function () {
      input.style.height = 'auto';
      input.style.height = Math.min(input.scrollHeight, 110) + 'px';
    });

    if (quick) {
      quick.addEventListener('click', function (e) {
        var b = e.target.closest('button');
        if (!b || b.disabled) return;
        if (b.getAttribute('data-location')) {
          if (!navigator.geolocation) { setHint('Location is not available on this device.'); return; }
          setHint('Getting your location…');
          navigator.geolocation.getCurrentPosition(function (pos) {
            send(pos.coords.latitude.toFixed(6) + ',' + pos.coords.longitude.toFixed(6), 'location');
          }, function () {
            setHint('Could not get your location. Allow location access in your browser and try again.');
          }, { enableHighAccuracy: true, timeout: 12000, maximumAge: 30000 });
          return;
        }
        send(b.getAttribute('data-text'), 'text');
      });
    }

    toggle.addEventListener('click', function () {
      isOpenPanel = !isOpenPanel;
      root.classList.toggle('open', isOpenPanel);
      if (isOpenPanel) {
        markRead();
        updateBadge();
        list.scrollTop = list.scrollHeight;
        poll();
      }
    });

    (function loop() {
      if (!document.hidden) poll();
      setTimeout(loop, isOpenPanel ? 4000 : 12000);
    })();
  }

  /* Re-sync a countdown to the server's figure, or freeze it with a label. */
  function setLeft(node, seconds) {
    node.setAttribute('data-left', String(seconds));
    node._t0 = Date.now();
    node._wasOver = seconds < 0;
    tickTimers();
  }
  function stopTimer(node, label, cls) {
    node.removeAttribute('data-left');
    node.className = 'jt ' + (cls || '');
    var txt = node.querySelector('.jt-text');
    if (txt) txt.textContent = label;
  }

  window.MaheLive = { initChat: initChat, setLeft: setLeft, stopTimer: stopTimer, tick: tickTimers };
  document.addEventListener('DOMContentLoaded', function () {
    var roots = document.querySelectorAll('.chat[data-api]');
    for (var i = 0; i < roots.length; i++) initChat(roots[i]);
  });
})();
</script>
    <?php
}

/** Live countdown badge. $secondsLeft comes from MySQL, so it is correct whatever the browser clock says. */
function mahe_job_timer(?int $secondsLeft): void
{
    mahe_live_assets();

    if ($secondsLeft === null) {
        echo '<span class="jt"><span class="jt-text">No timer</span></span>';
        return;
    }

    echo '<span class="jt" data-left="' . (int) $secondsLeft . '"><span aria-hidden="true">&#9201;</span> <span class="jt-text">&hellip;</span></span>';
}

/**
 * @param int      $bookingId
 * @param string   $apiUrl       relative URL of api/chat.php from the current page
 * @param string[] $quickReplies one-tap messages
 * @param bool     $locationButton show a "Share my location" button
 * @param string   $title        heading on the toggle button
 */
function mahe_chat_widget(int $bookingId, string $apiUrl, array $quickReplies = [], bool $locationButton = false, string $title = 'Chat'): void
{
    mahe_live_assets();
    ?>
    <div class="chat" data-api="<?= mahe_e($apiUrl) ?>" data-booking="<?= (int) $bookingId ?>" data-csrf="<?= mahe_e(mahe_csrf_token()) ?>">
      <button type="button" class="chat-toggle">
        <span>&#128172; <?= mahe_e($title) ?> <span class="chat-badge"></span></span>
        <span class="chev" aria-hidden="true">&#9662;</span>
      </button>
      <div class="chat-panel">
        <div class="chat-msgs"><div class="chat-empty">No messages yet. Say hello &mdash; the client will see it right away.</div></div>
        <?php if ($quickReplies || $locationButton): ?>
        <div class="chat-quick">
          <?php if ($locationButton): ?><button type="button" data-location="1">&#128205; Share my location</button><?php endif; ?>
          <?php foreach ($quickReplies as $q): ?><button type="button" data-text="<?= mahe_e($q) ?>"><?= mahe_e($q) ?></button><?php endforeach; ?>
        </div>
        <?php endif; ?>
        <div class="chat-hint" role="status"></div>
        <div class="chat-form">
          <textarea rows="1" maxlength="1000" placeholder="Type a message&hellip;" aria-label="Message"></textarea>
          <button type="button">Send</button>
        </div>
        <div class="chat-closed" style="display:none;">This job is finished, so the chat is closed.</div>
      </div>
    </div>
    <?php
}
