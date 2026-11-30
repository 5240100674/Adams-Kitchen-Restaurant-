<?php
require_once 'config.php';
require_once 'auth.php';

$statuses = ['Open', 'Served', 'Paid', 'Cancelled'];
$fCustomer = (int) ($_GET['customer_id'] ?? 0);
$fStatus   = $_GET['status'] ?? '';
$fFrom     = $_GET['from'] ?? '';
$fTo       = $_GET['to'] ?? '';

$where = []; $types = ''; $params = [];
if ($fCustomer > 0)                { $where[] = 'o.customer_Id = ?'; $types .= 'i'; $params[] = $fCustomer; }
if (in_array($fStatus, $statuses, true)) { $where[] = 'o.status = ?';      $types .= 's'; $params[] = $fStatus; }
if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $fFrom)) { $where[] = 'o.order_Date >= ?'; $types .= 's'; $params[] = $fFrom; }
if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $fTo))   { $where[] = 'o.order_Date <= ?'; $types .= 's'; $params[] = $fTo; }
$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$rows = db_all($conn, "SELECT o.order_Id AS Order_ID, o.order_Date AS Order_Date, c.customer_Name AS Customer,
        c.phone AS Phone, c.customer_Type AS Customer_Type, e.emp_Name AS Employee,
        mi.item_Name AS Item, oi.quantity AS Qty, oi.unit_Price AS Unit_Price, oi.subtotal AS Subtotal,
        o.total_Amount AS Order_Total, o.status AS Order_Status,
        inv.invoice_Id AS Invoice_ID, p.payment_Status AS Payment_Status
    FROM orders o
    JOIN customer c ON c.customer_Id = o.customer_Id
    LEFT JOIN employee e ON e.emp_Id = o.emp_Id
    JOIN orderitem oi ON oi.order_Id = o.order_Id
    JOIN menuitem mi ON mi.menu_Item_Id = oi.menu_Item_Id
    LEFT JOIN invoice inv ON inv.order_Id = o.order_Id
    LEFT JOIN payment p ON p.invoice_Id = inv.invoice_Id
    $whereSql ORDER BY o.order_Id DESC, oi.order_Item_Id", $types, $params);

// CSV export has to run before header.php prints any HTML
if (($_GET['export'] ?? '') === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="adams_kitchen_report.csv"');
    $out = fopen('php://output', 'w');
    if ($rows) {
        fputcsv($out, array_keys($rows[0]));
        foreach ($rows as $r) fputcsv($out, $r);
    }
    fclose($out);
    exit;
}

// Totals come from orders (not the joined rows, which repeat once per item)
$sum = db_one($conn, "SELECT COUNT(*) AS n, COALESCE(SUM(o.total_Amount),0) AS total,
        COALESCE(SUM(CASE WHEN o.status='Paid' THEN o.total_Amount END),0) AS paid FROM orders o $whereSql", $types, $params);
$customers = db_all($conn, "SELECT customer_Id, customer_Name FROM customer ORDER BY customer_Name");
$top = db_all($conn, "SELECT mi.item_Name, SUM(oi.quantity) AS qty, SUM(oi.subtotal) AS revenue
    FROM orderitem oi JOIN orders o ON o.order_Id=oi.order_Id JOIN menuitem mi ON mi.menu_Item_Id=oi.menu_Item_Id
    $whereSql GROUP BY mi.menu_Item_Id, mi.item_Name ORDER BY qty DESC LIMIT 5", $types, $params);

require_once 'header.php';
$qs = $_GET; unset($qs['export']);
?>
<div class="topbar"><h1>📊 Reports</h1></div>

<div class="section"><h2>🔍 Filter</h2>
<form method="GET" class="search-bar">
<select name="customer_id"><option value="0">All customers</option>
<?php foreach ($customers as $c): ?><option value="<?= (int) $c['customer_Id'] ?>" <?= $fCustomer === (int) $c['customer_Id'] ? 'selected' : '' ?>><?= e($c['customer_Name']) ?></option><?php endforeach; ?></select>
<select name="status"><option value="">All statuses</option>
<?php foreach ($statuses as $s): ?><option <?= $fStatus === $s ? 'selected' : '' ?>><?= $s ?></option><?php endforeach; ?></select>
<input type="date" name="from" value="<?= e($fFrom) ?>"> <input type="date" name="to" value="<?= e($fTo) ?>">
<button class="btn btn-primary">Apply</button>
<a href="reports.php" class="btn btn-cancel">Clear</a>
<a href="reports.php?<?= e(http_build_query($qs + ['export' => 'csv'])) ?>" class="btn btn-edit">⬇ Export CSV</a>
</form></div>

<div class="cards">
<div class="card"><div class="info"><h3><?= (int) $sum['n'] ?></h3><p>Orders</p></div></div>
<div class="card"><div class="info"><h3>GHS <?= number_format($sum['total'], 2) ?></h3><p>Order value</p></div></div>
<div class="card"><div class="info"><h3>GHS <?= number_format($sum['paid'], 2) ?></h3><p>Paid</p></div></div>
</div>

<div class="section"><h2>🏆 Top items</h2>
<table><tr><th>Item</th><th>Qty sold</th><th>Revenue (GHS)</th></tr>
<?php foreach ($top as $t): ?><tr><td><?= e($t['item_Name']) ?></td><td><?= (int) $t['qty'] ?></td><td><?= number_format($t['revenue'], 2) ?></td></tr><?php endforeach; ?>
<?php if (!$top): ?><tr><td colspan="3">No data for this filter.</td></tr><?php endif; ?></table></div>

<div class="section"><h2>📋 Order lines</h2>
<table><tr><th>Order</th><th>Date</th><th>Customer</th><th>Item</th><th>Qty</th><th>Subtotal</th><th>Status</th><th>Payment</th></tr>
<?php foreach ($rows as $r): ?>
<tr><td><a href="order_detail.php?id=<?= (int) $r['Order_ID'] ?>">#<?= (int) $r['Order_ID'] ?></a></td><td><?= e($r['Order_Date']) ?></td><td><?= e($r['Customer']) ?></td>
<td><?= e($r['Item']) ?></td><td><?= (int) $r['Qty'] ?></td><td>GHS <?= number_format($r['Subtotal'], 2) ?></td>
<td><span class="badge badge-<?= strtolower($r['Order_Status']) ?>"><?= e($r['Order_Status']) ?></span></td><td><?= e($r['Payment_Status'] ?? '—') ?></td></tr>
<?php endforeach; ?>
<?php if (!$rows): ?><tr><td colspan="8">No orders match.</td></tr><?php endif; ?></table></div>
<div class="footer">Adams Kitchen Bar & Lounge | ICT 241 | Group 8 |USTED</div>
</div></body></html><?php mysqli_close($conn); ?>
