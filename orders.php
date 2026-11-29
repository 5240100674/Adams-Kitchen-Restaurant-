<?php require_once 'config.php'; require_once 'header.php'; require_once 'sms.php'; ?>
<?php
$msg="";

if(isset($_POST['add_order'])){
    $cid=(int)$_POST['customer_id'];
    $eid=(int)$_POST['emp_id'];
    $resId = !empty($_POST['reservation_id']) ? (int)$_POST['reservation_id'] : null;
    $itemIds = $_POST['menu_item_id'] ?? [];
    $qtys    = $_POST['quantity'] ?? [];

    // Build a clean list of {menu_Item_Id, quantity} pairs, ignoring empty rows
    $lines = [];
    foreach($itemIds as $i => $mid){
        $mid = (int)$mid;
        $qty = (int)($qtys[$i] ?? 0);
        if($mid > 0 && $qty > 0){
            $lines[] = ['menu_Item_Id' => $mid, 'quantity' => $qty];
        }
    }

    if(empty($lines)){
        $msg = "error:Add at least one menu item with a quantity.";
    } else {
        mysqli_begin_transaction($conn);
        try{
            $today = date('Y-m-d');
            $resSql = $resId ? $resId : "NULL";
            mysqli_query($conn, "INSERT INTO orders(customer_Id,emp_Id,reservation_Id,order_Date,total_Amount,status) VALUES($cid,$eid,$resSql,'$today',0,'Open')");
            $orderId = mysqli_insert_id($conn);

            $total = 0;
            foreach($lines as $line){
                $mid = $line['menu_Item_Id'];
                $qty = $line['quantity'];
                // Look up the real price server-side, never trust a client-supplied price
                $priceRes = mysqli_query($conn, "SELECT price FROM menuitem WHERE menu_Item_Id=$mid");
                if(!$priceRes || mysqli_num_rows($priceRes) === 0){
                    throw new Exception("Menu item not found (ID $mid)");
                }
                $price = (float)mysqli_fetch_assoc($priceRes)['price'];
                mysqli_query($conn, "INSERT INTO orderitem(order_Id,menu_Item_Id,quantity,unit_Price) VALUES($orderId,$mid,$qty,$price)");
                $total += $price * $qty;
            }

            mysqli_query($conn, "UPDATE orders SET total_Amount=$total WHERE order_Id=$orderId");
            mysqli_commit($conn);
            $msg = "success:Order #$orderId created (GHS " . number_format($total,2) . ")!";
        } catch(Exception $e){
            mysqli_rollback($conn);
            $msg = "error:" . $e->getMessage();
        }
    }
}

if(isset($_POST['update_status'])){
    $id=(int)$_POST['order_id'];
    $st=mysqli_real_escape_string($conn,$_POST['status']);
    $pm=mysqli_real_escape_string($conn,$_POST['payment_method'] ?? 'Cash');

    if(mysqli_query($conn,"UPDATE orders SET status='$st' WHERE order_Id=$id")){
        $msg="success:Order status updated!";

        // When an order becomes Paid, auto-create its invoice + payment if they don't exist yet
        if($st === 'Paid'){
            $existingInv = mysqli_query($conn, "SELECT invoice_Id FROM invoice WHERE order_Id=$id");
            if($existingInv && mysqli_num_rows($existingInv) === 0){
                $orderRow = mysqli_fetch_assoc(mysqli_query($conn, "SELECT total_Amount FROM orders WHERE order_Id=$id"));
                $amount = (float)$orderRow['total_Amount'];
                $today = date('Y-m-d');

                mysqli_query($conn, "INSERT INTO invoice(order_Id,invoice_Date,amount,payment_Method) VALUES($id,'$today',$amount,'$pm')");
                $invoiceId = mysqli_insert_id($conn);

                mysqli_query($conn, "INSERT INTO payment(invoice_Id,payment_Date,payment_Method,payment_Status) VALUES($invoiceId,'$today','$pm','Completed')");

                $msg = "success:Order marked Paid — Invoice #$invoiceId and payment created automatically!";
                $sms = notify_payment($conn, $id, $pm);
                $msg .= " Receipt SMS: $sms.";
            }
        }
    } else {
        $msg="error:".mysqli_error($conn);
    }
}


$q = trim($_GET['q'] ?? '');
if($q !== ''){
    $qEsc = mysqli_real_escape_string($conn, $q);
    $rows=mysqli_query($conn,"SELECT o.*,c.customer_Name,c.customer_Type,e.emp_Name FROM orders o JOIN customer c ON o.customer_Id=c.customer_Id JOIN employee e ON o.emp_Id=e.emp_Id WHERE c.customer_Name LIKE '%$qEsc%' OR o.status LIKE '%$qEsc%' OR o.order_Id LIKE '%$qEsc%' ORDER BY o.order_Id DESC");
} else {
    $rows=mysqli_query($conn,"SELECT o.*,c.customer_Name,c.customer_Type,e.emp_Name FROM orders o JOIN customer c ON o.customer_Id=c.customer_Id JOIN employee e ON o.emp_Id=e.emp_Id ORDER BY o.order_Id DESC");
}

$customers = mysqli_query($conn, "SELECT * FROM customer ORDER BY customer_Name");
$employees = mysqli_query($conn, "SELECT * FROM employee ORDER BY emp_Name");
$menuItems = mysqli_query($conn, "SELECT * FROM menuitem WHERE availability='Available' ORDER BY item_Name");
$reservations = mysqli_query($conn, "SELECT r.*, c.customer_Name FROM reservation r JOIN customer c ON r.customer_Id=c.customer_Id WHERE r.status IN ('Confirmed','Pending') ORDER BY r.reservation_Date DESC");
?>
<div class="topbar"><h1>🧾 Orders</h1></div>
<?php if($msg){ $cls=strpos($msg,'success')===0?'success':'error'; echo "<div class='alert alert-$cls'>".substr($msg,strpos($msg,':')+1)."</div>"; } ?>

<div class="section">
<h2>➕ Add Order</h2>
<form method="POST" id="orderForm">
<div class="form-grid">
<div class="form-group"><label>Customer *</label><select name="customer_id" required>
<?php while($c=mysqli_fetch_assoc($customers)):?><option value="<?=$c['customer_Id']?>"><?=htmlspecialchars($c['customer_Name'])?></option><?php endwhile;?>
</select></div>
<div class="form-group"><label>Employee *</label><select name="emp_id" required>
<?php while($e=mysqli_fetch_assoc($employees)):?><option value="<?=$e['emp_Id']?>"><?=htmlspecialchars($e['emp_Name'])?></option><?php endwhile;?>
</select></div>
<div class="form-group"><label>Reservation (optional)</label><select name="reservation_id">
<option value="">— None (walk-in) —</option>
<?php while($r=mysqli_fetch_assoc($reservations)):?>
<option value="<?=$r['reservation_Id']?>">#<?=$r['reservation_Id']?> — <?=htmlspecialchars($r['customer_Name'])?> (<?=$r['reservation_Date']?>)</option>
<?php endwhile;?>
</select></div>
</div>

<br>
<label style="font-size:12px;font-weight:bold;color:#7B2D00;">Order Items *</label>
<table id="itemsTable" style="margin-top:8px;">
<tr><th>Menu Item</th><th>Quantity</th><th></th></tr>
<tr class="item-row">
<td><select name="menu_item_id[]">
<?php
mysqli_data_seek($menuItems, 0);
while($m=mysqli_fetch_assoc($menuItems)):?>
<option value="<?=$m['menu_Item_Id']?>"><?=htmlspecialchars($m['item_Name'])?> — GHS <?=number_format($m['price'],2)?></option>
<?php endwhile;?>
</select></td>
<td><input type="number" name="quantity[]" value="1" min="1" style="width:70px;"></td>
<td><button type="button" class="btn btn-danger" onclick="removeRow(this)">✖</button></td>
</tr>
</table>
<br>
<button type="button" class="btn btn-edit" onclick="addRow()">➕ Add Another Item</button>
<br><br>
<button type="submit" name="add_order" class="btn btn-primary">🧾 Create Order</button>
</form>
</div>

<div class="section">
<h2>🔍 Search Orders</h2>
<form method="GET" class="search-bar">
<input type="text" name="q" placeholder="Search by order ID, customer or status..." value="<?=htmlspecialchars($q)?>">
<button type="submit" class="btn btn-primary">Search</button>
<?php if($q!==''): ?><a href="orders.php" class="btn btn-cancel">Clear</a><?php endif; ?>
</form>
</div>

<div class="section"><h2>📋 All Orders</h2>
<table><tr><th>Order ID</th><th>Date</th><th>Customer</th><th>Type</th><th>Employee</th><th>Amount (GHS)</th><th>Status</th><th>Action</th></tr>
<?php while($r=mysqli_fetch_assoc($rows)): $tc=strtolower(str_replace('-','',$r['customer_Type']));?>
<tr><td>#<?=$r['order_Id']?></td><td><?=$r['order_Date']?></td>
<td><?=htmlspecialchars($r['customer_Name'])?></td>
<td><span class="badge badge-<?=$tc?>"><?=$r['customer_Type']?></span></td>
<td><?=htmlspecialchars($r['emp_Name'])?></td>
<td><b>GHS <?=number_format($r['total_Amount'],2)?></b></td>
<td><span class="badge badge-<?=strtolower($r['status'])?>"><?=$r['status']?></span></td>
<td>
<form method="POST" class="inline-form">
<input type="hidden" name="order_id" value="<?=$r['order_Id']?>">
<select name="status">
<?php foreach(['Open','Served','Paid','Cancelled'] as $opt): ?>
<option <?= $r['status']===$opt?'selected':'' ?>><?=$opt?></option>
<?php endforeach; ?>
</select>
<select name="payment_method" title="Used only if status is set to Paid">
<?php foreach(['Cash','Mobile Money','Card','Bank Transfer'] as $opt): ?>
<option><?=$opt?></option>
<?php endforeach; ?>
</select>
<button type="submit" name="update_status" class="btn btn-edit">💾</button>
<a href="order_detail.php?id=<?=$r['order_Id']?>" class="btn btn-edit" title="View / edit items">👁</a>
</form>
</td></tr>
<?php endwhile;?></table></div>
<div class="footer">Adams Kitchen Bar & Lounge | ICT 231 | Group 8 | AAMUSTED</div>
</div>

<script>
function addRow(){
    const table = document.getElementById('itemsTable');
    const firstRow = table.querySelector('.item-row');
    const newRow = firstRow.cloneNode(true);
    newRow.querySelector('input[name="quantity[]"]').value = 1;
    table.appendChild(newRow);
}
function removeRow(btn){
    const table = document.getElementById('itemsTable');
    const rows = table.querySelectorAll('.item-row');
    if(rows.length > 1){
        btn.closest('tr').remove();
    }
}
</script>
</body></html><?php mysqli_close($conn);?>
