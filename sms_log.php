<?php
require_once 'config.php';
require_once 'header.php';
$rows = db_all($conn, "SELECT s.*, c.customer_Name FROM sms_log s LEFT JOIN customer c ON c.customer_Id=s.customer_Id ORDER BY s.sms_Id DESC LIMIT 100");
?>
<div class="topbar"><h1>📱 SMS Log</h1></div>
<div class="section"><h2>Last 100 messages (provider mode: <?= e($cfg['sms_provider']) ?>)</h2>
<table><tr><th>When</th><th>Customer</th><th>Phone</th><th>Event</th><th>Message</th><th>Status</th></tr>
<?php foreach ($rows as $r): ?>
<tr><td><?= e($r['created_At']) ?></td><td><?= e($r['customer_Name'] ?? '—') ?></td><td><?= e($r['phone']) ?></td><td><?= e($r['event']) ?></td>
<td><?= e($r['message']) ?></td><td><span class="badge badge-<?= $r['status'] === 'Failed' ? 'cancelled' : ($r['status'] === 'Sent' ? 'paid' : 'pending') ?>"><?= e($r['status']) ?></span></td></tr>
<?php endforeach; ?>
<?php if (!$rows): ?><tr><td colspan="6">No messages yet. Confirm a reservation or mark an order paid.</td></tr><?php endif; ?></table></div>
<div class="footer">Adams Kitchen Bar & Lounge | ICT 241 | Group 8 |USTED</div>
</div></body></html><?php mysqli_close($conn); ?>
