<?php require_once 'config.php'; require_once 'header.php'; ?>
<?php
$msg="";
if(isset($_POST['update_method'])){
    $id=(int)$_POST['invoice_id'];
    $pm=mysqli_real_escape_string($conn,$_POST['payment_method']);
    if(mysqli_query($conn,"UPDATE invoice SET payment_Method='$pm' WHERE invoice_Id=$id"))
        $msg="success:Invoice updated!";
    else $msg="error:".mysqli_error($conn);
}

$q = trim($_GET['q'] ?? '');
if($q !== ''){
    $qEsc = mysqli_real_escape_string($conn, $q);
    $rows=mysqli_query($conn,"SELECT inv.*,c.customer_Name,o.total_Amount,o.status AS order_status FROM invoice inv JOIN orders o ON inv.order_Id=o.order_Id JOIN customer c ON o.customer_Id=c.customer_Id WHERE c.customer_Name LIKE '%$qEsc%' OR inv.invoice_Id LIKE '%$qEsc%' OR inv.order_Id LIKE '%$qEsc%' OR inv.payment_Method LIKE '%$qEsc%' ORDER BY inv.invoice_Id DESC");
} else {
    $rows=mysqli_query($conn,"SELECT inv.*,c.customer_Name,o.total_Amount,o.status AS order_status FROM invoice inv JOIN orders o ON inv.order_Id=o.order_Id JOIN customer c ON o.customer_Id=c.customer_Id ORDER BY inv.invoice_Id DESC");
}
?>
<div class="topbar"><h1>🧾 Invoices</h1></div>
<?php if($msg){ $cls=strpos($msg,'success')===0?'success':'error'; echo "<div class='alert alert-$cls'>".substr($msg,strpos($msg,':')+1)."</div>"; } ?>

<div class="section">
<h2>🔍 Search Invoices</h2>
<form method="GET" class="search-bar">
<input type="text" name="q" placeholder="Search by invoice/order ID, customer or method..." value="<?=htmlspecialchars($q)?>">
<button type="submit" class="btn btn-primary">Search</button>
<?php if($q!==''): ?><a href="invoices.php" class="btn btn-cancel">Clear</a><?php endif; ?>
</form>
</div>

<div class="section"><h2>📋 All Invoices</h2>
<table><tr><th>Invoice ID</th><th>Order ID</th><th>Customer</th><th>Date</th><th>Amount (GHS)</th><th>Payment Method</th><th>Order Status</th><th>Action</th></tr>
<?php while($r=mysqli_fetch_assoc($rows)):?>
<tr><td>#<?=$r['invoice_Id']?></td><td>#<?=$r['order_Id']?></td>
<td><?=htmlspecialchars($r['customer_Name'])?></td><td><?=$r['invoice_Date']?></td>
<td><b>GHS <?=number_format($r['amount'],2)?></b></td>
<td><?=$r['payment_Method']?></td>
<td><span class="badge badge-<?=strtolower($r['order_status'])?>"><?=$r['order_status']?></span></td>
<td>
<form method="POST" class="inline-form">
<input type="hidden" name="invoice_id" value="<?=$r['invoice_Id']?>">
<select name="payment_method">
<?php foreach(['Cash','Mobile Money','Card','Bank Transfer'] as $opt): ?>
<option <?= $r['payment_Method']===$opt?'selected':'' ?>><?=$opt?></option>
<?php endforeach; ?>
</select>
<button type="submit" name="update_method" class="btn btn-edit">💾</button>
</form>
</td></tr>
<?php endwhile;?></table></div>
<div class="footer">Adams Kitchen Bar & Lounge | ICT 241 | Group 8 | USTED</div>
</div></body></html><?php mysqli_close($conn);?>
