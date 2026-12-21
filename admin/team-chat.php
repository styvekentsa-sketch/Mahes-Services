<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/_chrome.php';
require_once __DIR__ . '/../classes/User.php';
require_once __DIR__ . '/../classes/StaffChat.php';
require_once __DIR__ . '/../includes/staff_chat_ui.php';

$user = mahe_require_admin();

mahe_admin_head('Team Chat', 'team_chat', $user);
?>
<div class="page-head"><h1>Team Chat</h1></div>
<?php
if (!StaffChat::available()):
?>
<div class="msg err">Team chat is not set up yet. In phpMyAdmin, open the SQL tab and run the file <b>database/migrations/2026-10-16_staff_chat.sql</b>, then reload this page.</div>
<?php
    mahe_admin_foot();
    return;
endif;

$people = StaffChat::partners($user);
$withId = (int) ($_GET['with'] ?? 0);
$partner = $withId > 0 ? StaffChat::partnerFor($user, $withId) : null;

// Opening a thread from Operators with only one person: jump straight in.
if (!$partner && count($people) === 1 && !isset($_GET['list'])) {
    $partner = StaffChat::partnerFor($user, (int) $people[0]['id']);
}
$activeId = $partner ? (int) $partner['id'] : 0;
?>
<style>
  .tc-wrap{display:grid;grid-template-columns:320px minmax(0,1fr);gap:16px;align-items:start;}
  .tc-back{display:none;color:#1A2B48;text-decoration:none;font-size:20px;line-height:1;padding:4px 6px 4px 0;}
  .tc-empty{background:#fff;border:1px dashed #cfd5df;border-radius:16px;padding:40px 20px;text-align:center;color:#7a8499;}
  .tc-empty i{display:block;font-size:34px;color:#C5A048;margin-bottom:8px;}
  @media (max-width: 800px){
    .tc-wrap{grid-template-columns:minmax(0,1fr);}
    <?php if ($partner): ?>.tc-list{display:none;}<?php else: ?>.tc-main{display:none;}<?php endif; ?>
    .tc-back{display:inline-block;}
  }
</style>

<p style="font-size:13px;color:#7a8499;margin:-6px 0 14px;">Private messages and calls with your operators. These chats are separate from the job chat with clients, and other admins can't read your conversations.</p>

<div class="tc-wrap">
  <div class="tc-list">
    <?php if (!$people): ?>
      <div class="tc-empty"><i class="bi bi-people"></i>No active operators yet.<br><a class="link" href="operators.php">Add an operator</a> to start chatting.</div>
    <?php else: mahe_staff_chat_people($people, $activeId, 'team-chat.php'); endif; ?>
  </div>

  <div class="tc-main">
    <?php if ($partner):
        $back = '<a class="tc-back" href="team-chat.php?list=1" aria-label="Back to the list"><i class="bi bi-arrow-left"></i></a>';
        $help = 'This operator has no phone number saved. <a class="link" href="operator-details.php?id=' . (int) $partner['id'] . '">Add one in their profile</a> to enable Call and WhatsApp.';
        mahe_staff_chat_thread($partner, '../api/staff-chat.php', (string) ($partner['phone'] ?? ''), $back, $help);
    else: ?>
      <div class="tc-empty"><i class="bi bi-chat-dots"></i>Pick an operator on the left to chat or call.</div>
    <?php endif; ?>
  </div>
</div>
<?php mahe_staff_chat_assets(); ?>
<script>document.addEventListener('DOMContentLoaded', function () { if (window.MaheStaff) MaheStaff.watch('../api/staff-chat.php', 10); });</script>
<?php
mahe_admin_foot();
