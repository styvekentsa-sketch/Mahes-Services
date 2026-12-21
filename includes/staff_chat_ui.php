<?php

declare(strict_types=1);

require_once __DIR__ . '/../classes/StaffChat.php';

/**
 * Shared screen pieces for the private admin <-> operator chat:
 *
 *   mahe_staff_chat_assets()         styles + script (printed once)
 *   mahe_staff_chat_people($people)  the list of people with unread badges
 *   mahe_staff_chat_thread(...)      one conversation with Call / WhatsApp buttons
 */

function mahe_staff_chat_assets(): void
{
    static $printed = false;
    if ($printed) {
        return;
    }
    $printed = true;
    ?>
<style>
  .sc-people{display:flex;flex-direction:column;gap:8px;}
  .sc-person{display:flex;align-items:center;gap:12px;padding:12px 14px;border:1px solid #e6e8ec;border-radius:14px;background:#fff;text-decoration:none;color:#1D2733;min-width:0;}
  .sc-person:hover{border-color:#c5cbd6;}
  .sc-person.active{border-color:#1A2B48;box-shadow:0 0 0 2px rgba(26,43,72,.12);}
  .sc-avatar{width:42px;height:42px;border-radius:50%;background:#1A2B48;color:#fff;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:16px;flex-shrink:0;}
  .sc-person .sc-meta{min-width:0;flex:1;}
  .sc-person .sc-name{font-weight:700;font-size:14.5px;color:#1A2B48;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;}
  .sc-person .sc-last{font-size:12.5px;color:#7a8499;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;margin-top:2px;}
  .sc-badge{display:none;background:#d92d20;color:#fff;border-radius:100px;font-size:11px;font-weight:700;padding:2px 8px;flex-shrink:0;}
  .sc-badge.show{display:inline-block;}
  .sc-role{display:inline-block;font-size:10.5px;font-weight:700;letter-spacing:.04em;text-transform:uppercase;color:#8a6a14;background:#fdf3d8;border-radius:100px;padding:1px 8px;margin-left:6px;vertical-align:1px;}

  .sc{display:flex;flex-direction:column;background:#fff;border:1px solid #e6e8ec;border-radius:16px;overflow:hidden;min-width:0;height:min(640px,calc(100vh - 150px));height:min(640px,calc(100dvh - 150px));min-height:420px;}
  .sc-head{display:flex;align-items:center;gap:12px;padding:12px 14px;border-bottom:1px solid #e6e8ec;background:#f8f9fb;flex-wrap:wrap;}
  .sc-head .sc-who{min-width:0;flex:1 1 160px;}
  .sc-head .sc-who b{display:block;font-size:15px;color:#1A2B48;overflow-wrap:anywhere;}
  .sc-head .sc-who small{display:block;font-size:12px;color:#7a8499;overflow-wrap:anywhere;}
  .sc-actions{display:flex;gap:8px;flex-wrap:wrap;}
  .sc-btn{display:inline-flex;align-items:center;gap:6px;min-height:40px;padding:0 14px;border-radius:100px;border:0;font-size:13.5px;font-weight:700;text-decoration:none;cursor:pointer;background:#1A2B48;color:#fff;font-family:inherit;}
  .sc-btn.wa{background:#1f9d6b;}
  .sc-btn.off{background:#eceff4;color:#8b93a1;cursor:not-allowed;font-weight:600;}
  .sc-msgs{flex:1;overflow-y:auto;padding:14px;background:#f3f4f7;display:flex;flex-direction:column;gap:8px;-webkit-overflow-scrolling:touch;overscroll-behavior:contain;}
  .sc-empty{margin:auto;color:#8b93a1;font-size:13.5px;text-align:center;padding:0 16px;line-height:1.5;}
  .scm{max-width:82%;display:flex;flex-direction:column;gap:2px;}
  .scm.mine{align-self:flex-end;align-items:flex-end;}
  .scm .bubble{background:#fff;border:1px solid #e6e8ec;border-radius:14px 14px 14px 4px;padding:9px 13px;font-size:14.5px;line-height:1.4;color:#1D2733;white-space:pre-wrap;overflow-wrap:anywhere;}
  .scm.mine .bubble{background:#1A2B48;border-color:#1A2B48;color:#fff;border-radius:14px 14px 4px 14px;}
  .scm .tm{font-size:10.5px;color:#9aa1ad;padding:0 4px;}
  .sc-hint{padding:0 14px;font-size:12px;color:#b42318;background:#fff;min-height:0;}
  .sc-hint:not(:empty){padding:6px 14px 0;}
  .sc-form{display:flex;gap:8px;align-items:flex-end;padding:10px 12px 12px;background:#fff;border-top:1px solid #eef0f4;}
  .sc-form textarea{flex:1;min-width:0;resize:none;border:1px solid #d9dde4;border-radius:12px;padding:11px 13px;font:inherit;font-size:15px;max-height:120px;margin:0;}
  .sc-form button{flex-shrink:0;min-height:44px;border:0;border-radius:12px;background:#1A2B48;color:#fff;font-weight:700;padding:0 18px;cursor:pointer;margin:0;font-family:inherit;font-size:14.5px;}
  .sc-form button:disabled{opacity:.5;cursor:default;}
  .sc-note{font-size:12px;color:#7a8499;padding:8px 14px;background:#fff;border-top:1px solid #eef0f4;line-height:1.45;}
</style>
<script>
(function () {
  if (window.MaheStaff) return;

  function initThread(root) {
    if (root._ready) return;
    root._ready = true;
    var api = root.getAttribute('data-api');
    var withId = root.getAttribute('data-with');
    var csrf = root.getAttribute('data-csrf');
    var list = root.querySelector('.sc-msgs');
    var input = root.querySelector('textarea');
    var sendBtn = root.querySelector('.sc-form button');
    var hint = root.querySelector('.sc-hint');
    var lastId = 0, busy = false;

    function setHint(t) { hint.textContent = t || ''; }

    /* Size the chat to the visible screen so the typing bar is never pushed below the fold
       (phones have toolbars, a sticky header and an on-screen keyboard). */
    function barHeight() {
      var bar = document.querySelector('.mobile-topbar');
      return bar ? bar.offsetHeight : 0;
    }
    function fit() {
      var vh = window.visualViewport ? window.visualViewport.height : window.innerHeight;
      if (window.innerWidth <= 800) {
        root.style.height = Math.max(300, Math.round(vh - barHeight() - 16)) + 'px';
      } else {
        var top = root.getBoundingClientRect().top;
        root.style.height = Math.max(420, Math.min(640, Math.round(vh - top - 16))) + 'px';
      }
    }
    function bringIntoView() {
      if (window.innerWidth > 800) return;
      window.scrollBy(0, root.getBoundingClientRect().top - barHeight() - 8);
    }
    fit();
    setTimeout(function () { fit(); bringIntoView(); }, 60);
    window.addEventListener('resize', fit);
    if (window.visualViewport) window.visualViewport.addEventListener('resize', fit);

    function bubble(m) {
      var wrap = document.createElement('div');
      wrap.className = 'scm' + (m.mine ? ' mine' : '');
      var b = document.createElement('div');
      b.className = 'bubble';
      b.textContent = m.body;
      var tm = document.createElement('div');
      tm.className = 'tm';
      tm.textContent = m.time;
      wrap.appendChild(b);
      wrap.appendChild(tm);
      return wrap;
    }

    function render(messages) {
      if (!messages || !messages.length) return;
      var empty = list.querySelector('.sc-empty');
      if (empty) empty.remove();
      var nearBottom = list.scrollHeight - list.scrollTop - list.clientHeight < 90;
      var first = lastId === 0;
      var mineLast = false;
      messages.forEach(function (m) {
        if (m.id <= lastId) return;
        lastId = m.id;
        list.appendChild(bubble(m));
        mineLast = m.mine;
      });
      if (first || nearBottom || mineLast) list.scrollTop = list.scrollHeight;
    }

    function poll() {
      var url = api + '?action=poll&with=' + encodeURIComponent(withId) + '&after=' + lastId + (document.hidden ? '' : '&read=1') + '&_=' + Date.now();
      return fetch(url, { credentials: 'same-origin', cache: 'no-store' })
        .then(function (r) { return r.json().catch(function () { return { ok: false, error: 'Server problem.' }; }); })
        .then(function (d) {
          if (!d.ok) { setHint(d.error || ''); return; }
          setHint('');
          render(d.messages);
        })
        .catch(function () { setHint('No connection. Trying again…'); });
    }

    function send() {
      var text = input.value.trim();
      if (!text || busy) return;
      busy = true;
      sendBtn.disabled = true;
      var body = new URLSearchParams();
      body.set('action', 'send');
      body.set('with', withId);
      body.set('csrf_token', csrf);
      body.set('after', String(lastId));
      body.set('body', text);
      fetch(api, { method: 'POST', credentials: 'same-origin', body: body })
        .then(function (r) { return r.json().catch(function () { return { ok: false, error: 'Server problem.' }; }); })
        .then(function (d) {
          busy = false;
          sendBtn.disabled = false;
          if (!d.ok) { setHint(d.error || 'Could not send.'); return; }
          input.value = '';
          input.style.height = '';
          setHint('');
          render(d.messages);
          list.scrollTop = list.scrollHeight;
          input.focus();
        })
        .catch(function () { busy = false; sendBtn.disabled = false; setHint('Connection problem. Please try again.'); });
    }

    sendBtn.addEventListener('click', send);
    input.addEventListener('keydown', function (e) {
      if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); send(); }
    });
    input.addEventListener('input', function () {
      input.style.height = 'auto';
      input.style.height = Math.min(input.scrollHeight, 120) + 'px';
    });

    (function loop() {
      if (!document.hidden) poll();
      setTimeout(loop, 3000);
    })();
    document.addEventListener('visibilitychange', function () { if (!document.hidden) poll(); });
  }

  /* Poll the unread summary: updates badges on a list of people and any "[data-sc-total]" badge. */
  function watch(api, seconds) {
    function apply(d) {
      if (!d || !d.ok) return;
      var totals = document.querySelectorAll('[data-sc-total]');
      for (var i = 0; i < totals.length; i++) {
        totals[i].textContent = d.total > 99 ? '99+' : String(d.total);
        totals[i].classList.toggle('show', d.total > 0);
        totals[i].style.display = d.total > 0 ? '' : 'none';
      }
      (d.people || []).forEach(function (p) {
        var row = document.querySelector('[data-sc-person="' + p.id + '"]');
        if (!row) return;
        var badge = row.querySelector('.sc-badge');
        if (badge) { badge.textContent = p.unread + ' new'; badge.classList.toggle('show', p.unread > 0 && !row.classList.contains('active')); }
        var last = row.querySelector('.sc-last');
        if (last && p.last) last.textContent = p.last;
      });
    }
    function tick() {
      if (document.hidden) return;
      fetch(api + '?action=summary&_=' + Date.now(), { credentials: 'same-origin', cache: 'no-store' })
        .then(function (r) { return r.ok ? r.json() : null; })
        .then(apply)
        .catch(function () {});
    }
    tick();
    setInterval(tick, (seconds || 20) * 1000);
  }

  window.MaheStaff = { initThread: initThread, watch: watch };
  document.addEventListener('DOMContentLoaded', function () {
    var roots = document.querySelectorAll('.sc[data-api]');
    for (var i = 0; i < roots.length; i++) initThread(roots[i]);
  });
})();
</script>
    <?php
}

/** @param array<int,array<string,mixed>> $people rows from StaffChat::partners() */
function mahe_staff_chat_people(array $people, int $activeId, string $baseUrl): void
{
    ?>
    <div class="sc-people">
    <?php foreach ($people as $p):
        $isActive = (int) $p['id'] === $activeId;
        $last = $p['last_body'] === '' ? 'No messages yet' : (($p['last_mine'] ? 'You: ' : '') . mb_strimwidth((string) $p['last_body'], 0, 60, '…'));
        ?>
      <a class="sc-person<?= $isActive ? ' active' : '' ?>" href="<?= mahe_e($baseUrl) ?>?with=<?= (int) $p['id'] ?>" data-sc-person="<?= (int) $p['id'] ?>">
        <span class="sc-avatar"><?= mahe_e(strtoupper(mb_substr((string) $p['name'], 0, 1))) ?></span>
        <span class="sc-meta">
          <span class="sc-name" style="display:block;"><?= mahe_e($p['name']) ?><?php if ($p['role'] === 'super_admin'): ?><span class="sc-role">Super admin</span><?php endif; ?></span>
          <span class="sc-last" style="display:block;"><?= mahe_e($last) ?></span>
        </span>
        <span class="sc-badge<?= ((int) $p['unread'] > 0 && !$isActive) ? ' show' : '' ?>"><?= (int) $p['unread'] ?> new</span>
      </a>
    <?php endforeach; ?>
    </div>
    <?php
}

/**
 * One conversation.
 *
 * @param array<string,mixed> $partner   the other person (users row)
 * @param string              $callPhone number the Call / WhatsApp buttons use (their own phone, or a fallback)
 * @param string              $callNote  small text under the buttons when no number is available
 */
function mahe_staff_chat_thread(array $partner, string $apiUrl, string $callPhone, string $backHtml = '', string $noPhoneHelp = '', bool $phoneIsOffice = false): void
{
    mahe_staff_chat_assets();
    $tel = StaffChat::telNumber($callPhone);
    $wa = StaffChat::whatsappNumber($callPhone);
    $role = $partner['role'] === 'operator' ? 'Operator' : ($partner['role'] === 'super_admin' ? 'Super admin' : 'Admin');
    ?>
    <div class="sc" data-api="<?= mahe_e($apiUrl) ?>" data-with="<?= (int) $partner['id'] ?>" data-csrf="<?= mahe_e(mahe_csrf_token()) ?>">
      <div class="sc-head">
        <?= $backHtml ?>
        <span class="sc-avatar"><?= mahe_e(strtoupper(mb_substr((string) $partner['name'], 0, 1))) ?></span>
        <div class="sc-who">
          <b><?= mahe_e($partner['name']) ?></b>
          <small><?= mahe_e($role) ?><?= $tel !== '' ? ' &middot; ' . ($phoneIsOffice ? 'Office line ' : '') . mahe_e($callPhone) : '' ?></small>
        </div>
        <div class="sc-actions">
          <?php if ($tel !== ''): ?>
            <a class="sc-btn" href="tel:<?= mahe_e($tel) ?>"><i class="bi bi-telephone-fill"></i> Call</a>
            <a class="sc-btn wa" href="https://wa.me/<?= mahe_e($wa) ?>" target="_blank" rel="noopener"><i class="bi bi-whatsapp"></i> WhatsApp</a>
          <?php else: ?>
            <span class="sc-btn off" title="No phone number saved"><i class="bi bi-telephone-x"></i> No phone saved</span>
          <?php endif; ?>
        </div>
      </div>
      <div class="sc-msgs"><div class="sc-empty">No messages yet.<br>This chat is private &mdash; only you and <?= mahe_e(explode(' ', trim((string) $partner['name']))[0]) ?> can see it. Clients never do.</div></div>
      <div class="sc-hint" role="status"></div>
      <div class="sc-form">
        <textarea rows="1" maxlength="<?= (int) StaffChat::MAX_LENGTH ?>" placeholder="Type a private message&hellip;" aria-label="Message"></textarea>
        <button type="button">Send</button>
      </div>
      <?php if ($tel === '' && $noPhoneHelp !== ''): ?><div class="sc-note"><?= $noPhoneHelp ?></div><?php endif; ?>
    </div>
    <?php
}
