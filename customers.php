<?php require_once 'config.php'; require_once 'header.php'; ?>
<?php
$msg = "";
if(isset($_POST['add'])){
    $n=mysqli_real_escape_string($conn,$_POST['name']);
    $p=mysqli_real_escape_string($conn,$_POST['phone']);
    $a=mysqli_real_escape_string($conn,$_POST['address']);
    $t=mysqli_real_escape_string($conn,$_POST['type']);
    if(mysqli_query($conn,"INSERT INTO customer(customer_Name,phone,address,customer_Type) VALUES('$n','$p','$a','$t')"))
        $msg="success:Customer added!";
    else $msg="error:".mysqli_error($conn);
}
if(isset($_POST['update'])){
    $id=(int)$_POST['customer_id'];
    $n=mysqli_real_escape_string($conn,$_POST['name']);
    $p=mysqli_real_escape_string($conn,$_POST['phone']);
    $a=mysqli_real_escape_string($conn,$_POST['address']);
    $t=mysqli_real_escape_string($conn,$_POST['type']);
    if(mysqli_query($conn,"UPDATE customer SET customer_Name='$n',phone='$p',address='$a',customer_Type='$t' WHERE customer_Id=$id"))
        $msg="success:Customer updated!";
    else $msg="error:".mysqli_error($conn);
}
if(isset($_GET['delete'])){
    mysqli_query($conn,"DELETE FROM customer WHERE customer_Id=".(int)$_GET['delete']);
    $msg="success:Customer deleted!";
}

$editRow = null;
if(isset($_GET['edit'])){
    $eid=(int)$_GET['edit'];
    $er=mysqli_query($conn,"SELECT * FROM customer WHERE customer_Id=$eid");
    if($er && mysqli_num_rows($er)) $editRow = mysqli_fetch_assoc($er);
}

$q = trim($_GET['q'] ?? '');
if($q !== ''){
    $qEsc = mysqli_real_escape_string($conn, $q);
    $rows = mysqli_query($conn, "SELECT * FROM customer WHERE customer_Name LIKE '%$qEsc%' OR phone LIKE '%$qEsc%' OR address LIKE '%$qEsc%' ORDER BY customer_Id DESC");
} else {
    $rows = mysqli_query($conn, "SELECT * FROM customer ORDER BY customer_Id DESC");
}
?>
<div class="topbar"><h1>👥 Customers</h1><span class="date"><?=date('d M Y')?></span></div>
<?php if($msg){ $cls=strpos($msg,'success')===0?'success':'error'; echo "<div class='alert alert-$cls'>".substr($msg,strpos($msg,':')+1)."</div>"; } ?>

<div class="section">
<h2><?=$editRow ? '✏️ Edit Customer' : '➕ Add Customer'?></h2>
<form method="POST">
<?php if($editRow): ?><input type="hidden" name="customer_id" value="<?=$editRow['customer_Id']?>"><?php endif; ?>
<div class="form-grid">
<div class="form-group"><label>Full Name *</label><input type="text" name="name" required value="<?=htmlspecialchars($editRow['customer_Name'] ?? '')?>"></div>
<div class="form-group"><label>Phone</label><input type="text" name="phone" value="<?=htmlspecialchars($editRow['phone'] ?? '')?>"></div>
<div class="form-group"><label>Address</label><input type="text" name="address" value="<?=htmlspecialchars($editRow['address'] ?? '')?>"></div>
<div class="form-group"><label>Type</label><select name="type">
<?php foreach(['Regular','VIP','Walk-in'] as $opt): ?>
<option <?= (($editRow['customer_Type'] ?? '')===$opt)?'selected':'' ?>><?=$opt?></option>
<?php endforeach; ?>
</select></div>
</div><br>
<?php if($editRow): ?>
<button type="submit" name="update" class="btn btn-primary">💾 Save Changes</button>
<a href="customers.php" class="btn btn-cancel">✖ Cancel</a>
<?php else: ?>
<button type="submit" name="add" class="btn btn-primary">➕ Add Customer</button>
<?php endif; ?>
</form>
</div>

<div class="section">
<h2>🔍 Search Customers</h2>
<form method="GET" class="search-bar">
<input type="text" name="q" placeholder="Search by name, phone or address..." value="<?=htmlspecialchars($q)?>">
<button type="submit" class="btn btn-primary">Search</button>
<?php if($q!==''): ?><a href="customers.php" class="btn btn-cancel">Clear</a><?php endif; ?>
</form>
</div>

<div class="section"><h2>👥 All Customers (<?=mysqli_num_rows($rows)?>)</h2>
<table><tr><th>ID</th><th>Name</th><th>Phone</th><th>Address</th><th>Type</th><th>Action</th></tr>
<?php while($r=mysqli_fetch_assoc($rows)): $tc=strtolower(str_replace('-','',$r['customer_Type'])); ?>
<tr><td><?=$r['customer_Id']?></td><td><?=htmlspecialchars($r['customer_Name'])?></td>
<td><?=$r['phone']?></td><td><?=htmlspecialchars($r['address'])?></td>
<td><span class="badge badge-<?=$tc?>"><?=$r['customer_Type']?></span></td>
<td>
<a href="?edit=<?=$r['customer_Id']?><?=$q!==''?'&q='.urlencode($q):''?>" class="btn btn-edit">✏️</a>
<a href="?delete=<?=$r['customer_Id']?>" class="btn btn-danger" onclick="return confirm('Delete?')">🗑</a>
</td></tr>
<?php endwhile;?></table></div>
<div class="footer">Adams Kitchen Bar & Lounge | ICT 231 | Group 8 | AAMUSTED</div>
</div></body></html><?php mysqli_close($conn);?>
