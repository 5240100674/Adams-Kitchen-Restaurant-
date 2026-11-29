<?php require_once 'config.php'; require_once 'header.php'; ?>
<?php
$msg="";
if(isset($_POST['update_status'])){
    $id=(int)$_POST['payment_id'];
    $st=mysqli_real_escape_string($conn,$_POST['payment_status']);
    if(mysqli_query($conn,"UPDATE payment SET payment_Status='$st' WHERE payment_Id=$id"))
        $msg="success:Payment status updated!";
    else $msg="error:".mysqli_error($conn);
}

$q = trim($_GET['q'] ?? '');
if($q !== ''){
    $qEsc = mysqli_real_escape_string($conn, $q);
    $rows=mysqli_query($conn,"SELECT p.*,inv.amount,c.customer_Name FROM payment p JOIN invoice inv ON p.invoice_Id=inv.invoice_Id JOIN orders o ON inv.order_Id=o.order_Id JOIN customer c ON o.customer_Id=c.customer_Id WHERE c.customer_Name LIKE '%$qEsc%' OR p.payment_Status LIKE '%$qEsc%' OR p.payment_Method LIKE '%$qEsc%' OR p.payment_Id LIKE '%$qEsc%' ORDER BY p.payment_Id DESC");
} else {
    $rows=mysqli_query($conn,"SELECT p.*,inv.amount,c.customer_Name FROM payment p JOIN invoice inv ON p.invoice_Id=inv.invoice_Id JOIN orders o ON inv.order_Id=o.order_Id JOIN customer c ON o.customer_Id=c.customer_Id ORDER BY p.payment_Id DESC");
}
?>
<div class="topbar"><h1>💳 Payments</h1></div>
<?php if($msg){ $cls=strpos($msg,'success')===0?'success':'error'; echo "<div class='alert alert-$cls'>".substr($msg,strpos($msg,':')+1)."</div>"; } ?>

<div class="section">
<h2>🔍 Search Payments</h2>
<form method="GET" class="search-bar">
<input type="text" name="q" placeholder="Search by payment ID, customer, method or status..." value="<?=htmlspecialchars($q)?>">
<button type="submit" class="btn btn-primary">Search</button>
<?php if($q!==''): ?><a href="payments.php" class="btn btn-cancel">Clear</a><?php endif; ?>
</form>
</div>

<div class="section"><h2>📋 All Payments</h2>
<table><tr><th>Payment ID</th><th>Invoice</th><th>Customer</th><th>Date</th><th>Amount (GHS)</th><th>Method</th><th>Status</th><th>Action</th></tr>
<?php while($r=mysqli_fetch_assoc($rows)):?>
<tr><td>#<?=$r['payment_Id']?></td><td>#<?=$r['invoice_Id']?></td>
<td><?=htmlspecialchars($r['customer_Name'])?></td><td><?=$r['payment_Date']?></td>
<td><b>GHS <?=number_format($r['amount'],2)?></b></td><td><?=$r['payment_Method']?></td>
<td><span class="badge badge-<?=strtolower($r['payment_Status'])?>"><?=$r['payment_Status']?></span></td>
<td>
<form method="POST" class="inline-form">
<input type="hidden" name="payment_id" value="<?=$r['payment_Id']?>">
<select name="payment_status">
<?php foreach(['Pending','Completed','Failed'] as $opt): ?>
<option <?= $r['payment_Status']===$opt?'selected':'' ?>><?=$opt?></option>
<?php endforeach; ?>
</select>
<button type="submit" name="update_status" class="btn btn-edit">💾</button>
</form>
</td></tr>
<?php endwhile;?></table></div>
<div class="footer">Adams Kitchen Bar & Lounge | ICT 241 | Group 8 |USTED</div>
</div></body></html><?php mysqli_close($conn);?>
