<?php require_once 'config.php'; require_once 'header.php'; require_once 'sms.php'; ?>
<?php
$msg="";
if(isset($_POST['add'])){
    $cid=(int)$_POST['customer_id']; $eid=(int)$_POST['emp_id']; $tid=(int)$_POST['table_id'];
    $rd=mysqli_real_escape_string($conn,$_POST['res_date']);
    $rt=mysqli_real_escape_string($conn,$_POST['res_time']);
    $ng=(int)$_POST['num_guests'];
    $type=mysqli_real_escape_string($conn,$_POST['res_type']);
    $st=mysqli_real_escape_string($conn,$_POST['status']);
    if(mysqli_query($conn,"INSERT INTO reservation(customer_Id,emp_Id,table_Id,reservation_Date,reservation_time,num_Guests,reservation_Type,status) VALUES($cid,$eid,$tid,'$rd','$rt',$ng,'$type','$st')"))
    {
        $msg="success:Reservation added!";
        if(in_array($st,['Confirmed','Cancelled'],true)){ $sms=notify_reservation($conn,mysqli_insert_id($conn)); $msg.=" SMS: $sms."; }
    }
    else $msg="error:".mysqli_error($conn);
}
if(isset($_POST['update'])){
    $id=(int)$_POST['reservation_id'];
    $prevRes=mysqli_query($conn,"SELECT status FROM reservation WHERE reservation_Id=$id");
    $prevStatus=($prevRes && ($pr=mysqli_fetch_assoc($prevRes))) ? $pr['status'] : null;
    $cid=(int)$_POST['customer_id']; $eid=(int)$_POST['emp_id']; $tid=(int)$_POST['table_id'];
    $rd=mysqli_real_escape_string($conn,$_POST['res_date']);
    $rt=mysqli_real_escape_string($conn,$_POST['res_time']);
    $ng=(int)$_POST['num_guests'];
    $type=mysqli_real_escape_string($conn,$_POST['res_type']);
    $st=mysqli_real_escape_string($conn,$_POST['status']);
    if(mysqli_query($conn,"UPDATE reservation SET customer_Id=$cid,emp_Id=$eid,table_Id=$tid,reservation_Date='$rd',reservation_time='$rt',num_Guests=$ng,reservation_Type='$type',status='$st' WHERE reservation_Id=$id"))
    {
        $msg="success:Reservation updated!";
        if($prevStatus!==$st && in_array($st,['Confirmed','Cancelled'],true)){ $sms=notify_reservation($conn,$id); $msg.=" SMS: $sms."; }
    }
    else $msg="error:".mysqli_error($conn);
}
if(isset($_GET['delete'])){ mysqli_query($conn,"DELETE FROM reservation WHERE reservation_Id=".(int)$_GET['delete']); $msg="success:Deleted!"; }

$editRow = null;
if(isset($_GET['edit'])){
    $eid=(int)$_GET['edit'];
    $er=mysqli_query($conn,"SELECT * FROM reservation WHERE reservation_Id=$eid");
    if($er && mysqli_num_rows($er)) $editRow = mysqli_fetch_assoc($er);
}

$q = trim($_GET['q'] ?? '');
if($q !== ''){
    $qEsc = mysqli_real_escape_string($conn, $q);
    $rows=mysqli_query($conn,"SELECT r.*,c.customer_Name,e.emp_Name,rt.table_Number FROM reservation r JOIN customer c ON r.customer_Id=c.customer_Id LEFT JOIN employee e ON r.emp_Id=e.emp_Id JOIN restauranttable rt ON r.table_Id=rt.table_Id WHERE c.customer_Name LIKE '%$qEsc%' OR r.status LIKE '%$qEsc%' OR r.reservation_Type LIKE '%$qEsc%' OR rt.table_Number LIKE '%$qEsc%' ORDER BY r.reservation_Date DESC");
} else {
    $rows=mysqli_query($conn,"SELECT r.*,c.customer_Name,e.emp_Name,rt.table_Number FROM reservation r JOIN customer c ON r.customer_Id=c.customer_Id LEFT JOIN employee e ON r.emp_Id=e.emp_Id JOIN restauranttable rt ON r.table_Id=rt.table_Id ORDER BY r.reservation_Date DESC");
}
$customers=mysqli_query($conn,"SELECT * FROM customer");
$employees=mysqli_query($conn,"SELECT * FROM employee");
?>
<div class="topbar"><h1>📅 Reservations</h1></div>
<?php if($msg){ $cls=strpos($msg,'success')===0?'success':'error'; echo "<div class='alert alert-$cls'>".substr($msg,strpos($msg,':')+1)."</div>"; } ?>

<div class="section">
<h2><?=$editRow ? '✏️ Edit Reservation' : '➕ New Reservation'?></h2>
<form method="POST">
<?php if($editRow): ?><input type="hidden" name="reservation_id" value="<?=$editRow['reservation_Id']?>"><?php endif; ?>
<div class="form-grid">
<div class="form-group"><label>Customer *</label><select name="customer_id" required>
<?php $customers=mysqli_query($conn,"SELECT * FROM customer"); while($c=mysqli_fetch_assoc($customers)):?>
<option value="<?=$c['customer_Id']?>" <?= (($editRow['customer_Id'] ?? null)==$c['customer_Id'])?'selected':'' ?>><?=$c['customer_Name']?></option><?php endwhile;?></select></div>
<div class="form-group"><label>Employee</label><select name="emp_id">
<?php $employees=mysqli_query($conn,"SELECT * FROM employee"); while($e=mysqli_fetch_assoc($employees)):?>
<option value="<?=$e['emp_Id']?>" <?= (($editRow['emp_Id'] ?? null)==$e['emp_Id'])?'selected':'' ?>><?=$e['emp_Name']?></option><?php endwhile;?></select></div>
<div class="form-group"><label>Table *</label><select name="table_id" required>
<?php $tables=mysqli_query($conn,"SELECT * FROM restauranttable"); while($t=mysqli_fetch_assoc($tables)):?>
<option value="<?=$t['table_Id']?>" <?= (($editRow['table_Id'] ?? null)==$t['table_Id'])?'selected':'' ?>>Table <?=$t['table_Number']?> (<?=$t['capacity']?> seats)</option><?php endwhile;?></select></div>
<div class="form-group"><label>Date *</label><input type="date" name="res_date" required value="<?=htmlspecialchars($editRow['reservation_Date'] ?? '')?>"></div>
<div class="form-group"><label>Time *</label><input type="time" name="res_time" required value="<?=htmlspecialchars($editRow['reservation_time'] ?? '')?>"></div>
<div class="form-group"><label>Guests *</label><input type="number" name="num_guests" required value="<?=htmlspecialchars($editRow['num_Guests'] ?? '')?>"></div>
<div class="form-group"><label>Type</label><select name="res_type">
<?php foreach(['Dine-in','Takeaway','Event'] as $opt): ?>
<option <?= (($editRow['reservation_Type'] ?? '')===$opt)?'selected':'' ?>><?=$opt?></option>
<?php endforeach; ?>
</select></div>
<div class="form-group"><label>Status</label><select name="status">
<?php foreach(['Pending','Confirmed','Cancelled','Completed'] as $opt): ?>
<option <?= (($editRow['status'] ?? '')===$opt)?'selected':'' ?>><?=$opt?></option>
<?php endforeach; ?>
</select></div>
</div><br>
<?php if($editRow): ?>
<button type="submit" name="update" class="btn btn-primary">💾 Save Changes</button>
<a href="reservations.php" class="btn btn-cancel">✖ Cancel</a>
<?php else: ?>
<button type="submit" name="add" class="btn btn-primary">➕ Add Reservation</button>
<?php endif; ?>
</form>
</div>

<div class="section">
<h2>🔍 Search Reservations</h2>
<form method="GET" class="search-bar">
<input type="text" name="q" placeholder="Search by customer, table, type or status..." value="<?=htmlspecialchars($q)?>">
<button type="submit" class="btn btn-primary">Search</button>
<?php if($q!==''): ?><a href="reservations.php" class="btn btn-cancel">Clear</a><?php endif; ?>
</form>
</div>

<div class="section"><h2>📅 All Reservations</h2>
<table><tr><th>ID</th><th>Customer</th><th>Employee</th><th>Table</th><th>Date</th><th>Time</th><th>Guests</th><th>Type</th><th>Status</th><th>Action</th></tr>
<?php while($r=mysqli_fetch_assoc($rows)):?>
<tr><td>#<?=$r['reservation_Id']?></td><td><?=htmlspecialchars($r['customer_Name'])?></td>
<td><?=htmlspecialchars($r['emp_Name'])?></td><td>Table <?=$r['table_Number']?></td>
<td><?=$r['reservation_Date']?></td><td><?=$r['reservation_time']?></td>
<td><?=$r['num_Guests']?></td><td><?=$r['reservation_Type']?></td>
<td><span class="badge badge-<?=strtolower($r['status'])?>"><?=$r['status']?></span></td>
<td>
<a href="?edit=<?=$r['reservation_Id']?><?=$q!==''?'&q='.urlencode($q):''?>" class="btn btn-edit">✏️</a>
<a href="?delete=<?=$r['reservation_Id']?>" class="btn btn-danger" onclick="return confirm('Delete?')">🗑</a>
</td></tr>
<?php endwhile;?></table></div>
<div class="footer">Adams Kitchen Bar & Lounge | ICT 241 | Group 8 | USTED</div>
</div></body></html><?php mysqli_close($conn);?>
