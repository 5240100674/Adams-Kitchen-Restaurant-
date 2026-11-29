<?php require_once 'config.php'; require_once 'header.php'; ?>
<?php
$msg="";
if(isset($_POST['add'])){
    $n=mysqli_real_escape_string($conn,$_POST['name']);
    $p=mysqli_real_escape_string($conn,$_POST['phone']);
    $s=(float)$_POST['salary'];
    $r=mysqli_real_escape_string($conn,$_POST['role']);
    if(mysqli_query($conn,"INSERT INTO employee(emp_Name,phone,salary,role) VALUES('$n','$p',$s,'$r')"))
        $msg="success:Employee added!";
    else $msg="error:".mysqli_error($conn);
}
if(isset($_POST['update'])){
    $id=(int)$_POST['emp_id'];
    $n=mysqli_real_escape_string($conn,$_POST['name']);
    $p=mysqli_real_escape_string($conn,$_POST['phone']);
    $s=(float)$_POST['salary'];
    $r=mysqli_real_escape_string($conn,$_POST['role']);
    if(mysqli_query($conn,"UPDATE employee SET emp_Name='$n',phone='$p',salary=$s,role='$r' WHERE emp_Id=$id"))
        $msg="success:Employee updated!";
    else $msg="error:".mysqli_error($conn);
}
if(isset($_GET['delete'])){ mysqli_query($conn,"DELETE FROM employee WHERE emp_Id=".(int)$_GET['delete']); $msg="success:Deleted!"; }

$editRow = null;
if(isset($_GET['edit'])){
    $eid=(int)$_GET['edit'];
    $er=mysqli_query($conn,"SELECT * FROM employee WHERE emp_Id=$eid");
    if($er && mysqli_num_rows($er)) $editRow = mysqli_fetch_assoc($er);
}

$q = trim($_GET['q'] ?? '');
if($q !== ''){
    $qEsc = mysqli_real_escape_string($conn, $q);
    $rows = mysqli_query($conn, "SELECT * FROM employee WHERE emp_Name LIKE '%$qEsc%' OR phone LIKE '%$qEsc%' OR role LIKE '%$qEsc%' ORDER BY emp_Id DESC");
} else {
    $rows = mysqli_query($conn, "SELECT * FROM employee ORDER BY emp_Id DESC");
}
?>
<div class="topbar"><h1>👔 Employees</h1></div>
<?php if($msg){ $cls=strpos($msg,'success')===0?'success':'error'; echo "<div class='alert alert-$cls'>".substr($msg,strpos($msg,':')+1)."</div>"; } ?>

<div class="section">
<h2><?=$editRow ? '✏️ Edit Employee' : '➕ Add Employee'?></h2>
<form method="POST">
<?php if($editRow): ?><input type="hidden" name="emp_id" value="<?=$editRow['emp_Id']?>"><?php endif; ?>
<div class="form-grid">
<div class="form-group"><label>Full Name *</label><input type="text" name="name" required value="<?=htmlspecialchars($editRow['emp_Name'] ?? '')?>"></div>
<div class="form-group"><label>Phone</label><input type="text" name="phone" value="<?=htmlspecialchars($editRow['phone'] ?? '')?>"></div>
<div class="form-group"><label>Salary (GHS)</label><input type="number" step="0.01" name="salary" value="<?=htmlspecialchars($editRow['salary'] ?? '')?>"></div>
<div class="form-group"><label>Role *</label><select name="role">
<?php foreach(['Manager','Waiter','Chef','Cashier','Bartender'] as $opt): ?>
<option <?= (($editRow['role'] ?? '')===$opt)?'selected':'' ?>><?=$opt?></option>
<?php endforeach; ?>
</select></div>
</div><br>
<?php if($editRow): ?>
<button type="submit" name="update" class="btn btn-primary">💾 Save Changes</button>
<a href="employees.php" class="btn btn-cancel">✖ Cancel</a>
<?php else: ?>
<button type="submit" name="add" class="btn btn-primary">➕ Add Employee</button>
<?php endif; ?>
</form>
</div>

<div class="section">
<h2>🔍 Search Employees</h2>
<form method="GET" class="search-bar">
<input type="text" name="q" placeholder="Search by name, phone or role..." value="<?=htmlspecialchars($q)?>">
<button type="submit" class="btn btn-primary">Search</button>
<?php if($q!==''): ?><a href="employees.php" class="btn btn-cancel">Clear</a><?php endif; ?>
</form>
</div>

<div class="section"><h2>👔 All Employees</h2>
<table><tr><th>ID</th><th>Name</th><th>Phone</th><th>Role</th><th>Salary (GHS)</th><th>Action</th></tr>
<?php while($r=mysqli_fetch_assoc($rows)):?>
<tr><td><?=$r['emp_Id']?></td><td><?=htmlspecialchars($r['emp_Name'])?></td>
<td><?=$r['phone']?></td><td><?=$r['role']?></td>
<td>GHS <?=number_format($r['salary'],2)?></td>
<td>
<a href="?edit=<?=$r['emp_Id']?><?=$q!==''?'&q='.urlencode($q):''?>" class="btn btn-edit">✏️</a>
<a href="?delete=<?=$r['emp_Id']?>" class="btn btn-danger" onclick="return confirm('Delete?')">🗑</a>
</td></tr>
<?php endwhile;?></table></div>
<div class="footer">Adams Kitchen Bar & Lounge | ICT 241 | Group 8 | USTED</div>
</div></body></html><?php mysqli_close($conn);?>
