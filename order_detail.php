<?php
require_once 'config.php';
require_once 'auth.php';      // logs the user in/out and checks role BEFORE any form is processed
require_once 'sms.php';

$orderId = (int) ($_GET['id'] ?? 0);
$order = db_one($conn, "SELECT o.*, c.customer_Name, c.phone, e.emp_Name
    FROM orders o JOIN customer c ON c.customer_Id=o.customer_Id
    LEFT JOIN employee e ON e.emp_Id=o.emp_Id WHERE o.order_Id=?", 'i', [$orderId]);
if (!$order) { $_SESSION['flash'] = 'error:That order could not be found.'; header('Location: orders.php'); exit; }

$locked = in_array($order['status'], ['Paid', 'Cancelled'], true);
$self = 'order_detail.php?id=' . $orderId;
$flash = function ($m) use ($self) { $_SESSION['flash'] = $m; header('Location: ' . $self); exit; };

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add_item' && !$locked) {
        $mid = (int) ($_POST['menu_item_id'] ?? 0);
        $qty = (int) ($_POST['quantity'] ?? 0);
        $item = db_one($conn, "SELECT price FROM menuitem WHERE menu_Item_Id=? AND availability='Available'", 'i', [$mid]);
        if (!$item || $qty < 1) $flash('error:Choose an available item and a quantity of at least 1.');
        db_run($conn, "INSERT INTO orderitem (order_Id, menu_Item_Id, quantity, unit_Price) VALUES (?,?,?,?)", 'iiid', [$orderId, $mid, $qty, $item['price']]);
        recalc_order_total($conn, $orderId);
        $flash('success:Item added.');
    }

    if ($action === 'remove_item' && !$locked) {
        db_run($conn, "DELETE FROM orderitem WHERE order_Item_Id=? AND order_Id=?", 'ii', [(int) $_POST['order_item_id'], $orderId]);
        recalc_order_total($conn, $orderId);
        $flash('success:Item removed.');
    }

    if ($action === 'set_status') {
        $st = $_POST['status'] ?? '';
        if (!in_array($st, ['Open', 'Served', 'Cancelled'], true)) $flash('error:Use the Pay button to mark an order Paid.');
        if ($order['status'] === 'Paid') $flash('error:A paid order cannot be changed.');
        db_run($conn, "UPDATE orders SET status=? WHERE order_Id=?", 'si', [$st, $orderId]);
        $flash('success:Order status updated.');
    }

    if ($action === 'pay' && !$locked) {
        $method = $_POST['payment_method'] ?? 'Cash';
        if (!in_array($method, ['Cash', 'Mobile Money', 'Card', 'Bank Transfer'], true)) $flash('error:Unknown payment method.');
        recalc_order_total($conn, $orderId);
        $total = (float) db_one($conn, "SELECT total_Amount FROM orders WHERE order_Id=?", 'i', [$orderId])['total_Amount'];
        if ($total <= 0) $flash('error:Add at least one item before taking payment.');

        mysqli_begin_transaction($conn);
        try {
            $inv = db_one($conn, "SELECT invoice_Id FROM invoice WHERE order_Id=?", 'i', [$orderId]);
            if ($inv) {
                $invoiceId = (int) $inv['invoice_Id'];
                db_run($conn, "UPDATE invoice SET amount=?, payment_Method=? WHERE invoice_Id=?", 'dsi', [$total, $method, $invoiceId]);
            } else {
                db_run($conn, "INSERT INTO invoice (order_Id, invoice_Date, amount, payment_Method) VALUES (?, CURDATE(), ?, ?)", 'ids', [$orderId, $total, $method]);
                $invoiceId = mysqli_insert_id($conn);
            }
            db_run($conn, "INSERT INTO payment (invoice_Id, payment_Date, payment_Method, payment_Status) VALUES (?, CURDATE(), ?, 'Completed')", 'is', [$invoiceId, $method]);
            db_run($conn, "UPDATE orders SET status='Paid' WHERE order_Id=?", 'i', [$orderId]);
            mysqli_commit($conn);
        } catch (Throwable $ex) {
            mysqli_rollback($conn);
            $flash('error:Payment failed: ' . $ex->getMessage());
        }
        $sms = notify_payment($conn, $orderId, $method);
        $flash("success:Payment recorded and invoice #$invoiceId created. Receipt SMS: $sms.");
    }

    $flash('error:That action is not allowed for this order.');
}

$msg = $_SESSION['flash'] ?? ''; unset($_SESSION['flash']);
$items = db_all($conn, "SELECT oi.*, mi.item_Name FROM orderitem oi JOIN menuitem mi ON mi.menu_Item_Id=oi.menu_Item_Id WHERE oi.order_Id=? ORDER BY oi.order_Item_Id", 'i', [$orderId]);
$menuItems = db_all($conn, "SELECT menu_Item_Id, item_Name, price FROM menuitem WHERE availability='Available' ORDER BY item_Name");
$invoice = db_one($conn, "SELECT * FROM invoice WHERE order_Id=?", 'i', [$orderId]);
$payments = $invoice ? db_all($conn, "SELECT * FROM payment WHERE invoice_Id=? ORDER BY payment_Id DESC", 'i', [$invoice['invoice_Id']]) : [];

require_once 'header.php';
?>
<div class="topbar"><h1>🧾 Order #<?= (int) $order['order_Id'] ?></h1><a href="orders.php" class="btn btn-cancel">← Back to orders</a></div>
<?php if ($msg) { $cls = strpos($msg, 'success') === 0 ? 'success' : 'error'; echo "<div class='alert alert-$cls'>" . e(substr($msg, strpos($msg, ':') + 1)) . "</div>"; } ?>

<div class="section">
<h2>Order details</h2>
<p><b>Customer:</b> <?= e($order['customer_Name']) ?> (<?= e($order['phone']) ?>) &nbsp; <b>Employee:</b> <?= e($order['emp_Name']) ?> &nbsp;
<b>Date:</b> <?= e($order['order_Date']) ?> &nbsp; <b>Status:</b> <span class="badge badge-<?= strtolower($order['status']) ?>"><?= e($order['status']) ?></span></p>
</div>

<div class="section"><h2>Items</h2>
<table><tr><th>Item</th><th>Qty</th><th>Unit price</th><th>Subtotal</th><th></th></tr>
<?php foreach ($items as $it): ?>
<tr><td><?= e($it['item_Name']) ?></td><td><?= (int) $it['quantity'] ?></td>
<td>GHS <?= number_format($it['unit_Price'], 2) ?></td><td>GHS <?= number_format($it['subtotal'], 2) ?></td>
<td><?php if (!$locked): ?><form method="POST" class="inline-form" onsubmit="return confirm('Remove this item?')">
<input type="hidden" name="action" value="remove_item"><input type="hidden" name="order_item_id" value="<?= (int) $it['order_Item_Id'] ?>">
<button class="btn btn-danger">🗑</button></form><?php endif; ?></td></tr>
<?php endforeach; ?>
<?php if (!$items): ?><tr><td colspan="5">No items yet.</td></tr><?php endif; ?>
<tr><td colspan="3" style="text-align:right"><b>Total</b></td><td colspan="2"><b>GHS <?= number_format($order['total_Amount'], 2) ?></b></td></tr>
</table></div>

<?php if (!$locked): ?>
<div class="section"><h2>➕ Add item</h2>
<form method="POST" class="inline-form">
<input type="hidden" name="action" value="add_item">
<select name="menu_item_id"><?php foreach ($menuItems as $m): ?><option value="<?= (int) $m['menu_Item_Id'] ?>"><?= e($m['item_Name']) ?> — GHS <?= number_format($m['price'], 2) ?></option><?php endforeach; ?></select>
<input type="number" name="quantity" value="1" min="1" style="width:70px">
<button class="btn btn-primary">Add</button></form></div>

<div class="section"><h2>Status and payment</h2>
<form method="POST" class="inline-form" style="margin-bottom:12px">
<input type="hidden" name="action" value="set_status">
<select name="status"><?php foreach (['Open', 'Served', 'Cancelled'] as $s): ?><option <?= $order['status'] === $s ? 'selected' : '' ?>><?= $s ?></option><?php endforeach; ?></select>
<button class="btn btn-edit">💾 Update status</button></form>
<form method="POST" class="inline-form">
<input type="hidden" name="action" value="pay">
<select name="payment_method"><?php foreach (['Cash', 'Mobile Money', 'Card', 'Bank Transfer'] as $m): ?><option><?= $m ?></option><?php endforeach; ?></select>
<button class="btn btn-primary">💳 Take payment &amp; create invoice</button></form></div>
<?php endif; ?>

<?php if ($invoice): ?>
<div class="section"><h2>Invoice #<?= (int) $invoice['invoice_Id'] ?></h2>
<p><b>Date:</b> <?= e($invoice['invoice_Date']) ?> &nbsp; <b>Amount:</b> GHS <?= number_format($invoice['amount'], 2) ?> &nbsp; <b>Method:</b> <?= e($invoice['payment_Method']) ?></p>
<?php foreach ($payments as $p): ?><p>Payment #<?= (int) $p['payment_Id'] ?> — <?= e($p['payment_Date']) ?> — <?= e($p['payment_Method']) ?> — <span class="badge badge-<?= strtolower($p['payment_Status']) ?>"><?= e($p['payment_Status']) ?></span></p><?php endforeach; ?>
</div>
<?php endif; ?>
<div class="footer">Adams Kitchen Bar & Lounge | ICT 241 | Group 8 |USTED</div>
</div></body></html><?php mysqli_close($conn); ?>
