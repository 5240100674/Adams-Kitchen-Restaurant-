<?php require_once 'config.php'; require_once 'header.php'; ?>
<?php
$msg="";
if(isset($_POST['add'])){
    $tn=(int)$_POST['table_number'];
    $cap=(int)$_POST['capacity'];
    $st=mysqli_real_escape_string($conn,$_POST['status']);
    if(mysqli_query($conn,"INSERT INTO restauranttable(table_Number,capacity,status) VALUES($tn,$cap,'$st')"))
        $msg="success:Table added!";
    else $msg="error:".mysqli_error($conn);
}
if(isset($_POST['update'])){
    $id=(int)$_POST['table_id'];
    $tn=(int)$_POST['table_number'];
    $cap=(int)$_POST['capacity'];
    $st=mysqli_real_escape_string($conn,$_POST['status']);
    if(mysqli_query($conn,"UPDATE restauranttable SET table_Number=$tn,capacity=$cap,status='$st' WHERE table_Id=$id"))
        $msg="success:Table updated!";
    else $msg="error:".mysqli_error($conn);
}
if(isset($_GET['delete'])){ mysqli_query($conn,"DELETE FROM restauranttable WHERE table_Id=".(int)$_GET['delete']); $msg="success:Deleted!"; }

$editRow = null;
if(isset($_GET['edit'])){
    $eid=(int)$_GET['edit'];
    $er=mysqli_query($conn,"SELECT * FROM restauranttable WHERE table_Id=$eid");
    if($er && mysqli_num_rows($er)) $editRow = mysqli_fetch_assoc($er);
}

$q = trim($_GET['q'] ?? '');
if($q !== ''){
    $qEsc = mysqli_real_escape_string($conn, $q);
    $rows = mysqli_query($conn, "SELECT * FROM restauranttable WHERE table_Number LIKE '%$qEsc%' OR status LIKE '%$qEsc%' ORDER BY table_Number");
} else {
    $rows = mysqli_query($conn, "SELECT * FROM restauranttable ORDER BY table_Number");
}
?>
<div class="topbar"><h1>🪑 Restaurant Tables</h1></div>
<?php if($msg){ $cls=strpos($msg,'success')===0?'success':'error'; echo "<div class='alert alert-$cls'>".substr($msg,strpos($msg,':')+1)."</div>"; } ?>

<div class="section">
<h2><?=$editRow ? '✏️ Edit Table' : '➕ Add Table'?></h2>
<form method="POST">
<?php if($editRow): ?><input type="hidden" name="table_id" value="<?=$editRow['table_Id']?>"><?php endif; ?>
<div class="form-grid">
<div class="form-group"><label>Table Number *</label><input type="number" name="table_number" required value="<?=htmlspecialchars($editRow['table_Number'] ?? '')?>"></div>
<div class="form-group"><label>Capacity *</label><input type="number" name="capacity" required value="<?=htmlspecialchars($editRow['capacity'] ?? '')?>"></div>
<div class="form-group"><label>Status</label><select name="status">
<?php foreach(['Available','Reserved','Occupied'] as $opt): ?>
<option <?= (($editRow['status'] ?? '')===$opt)?'selected':'' ?>><?=$opt?></option>
<?php endforeach; ?>
</select></div>
</div><br>
<?php if($editRow): ?>
<button type="submit" name="update" class="btn btn-primary">💾 Save Changes</button>
<a href="tables.php" class="btn btn-cancel">✖ Cancel</a>
<?php else: ?>
<button type="submit" name="add" class="btn btn-primary">➕ Add Table</button>
<?php endif; ?>
</form>
</div>

<div class="section">
<h2>🔍 Search Tables</h2>
<form method="GET" class="search-bar">
<input type="text" name="q" placeholder="Search by table number or status..." value="<?=htmlspecialchars($q)?>">
<button type="submit" class="btn btn-primary">Search</button>
<?php if($q!==''): ?><a href="tables.php" class="btn btn-cancel">Clear</a><?php endif; ?>
</form>
</div>

<div class="section"><h2>🪑 All Tables</h2>
<table><tr><th>ID</th><th>Table No.</th><th>Capacity</th><th>Status</th><th>Action</th></tr>
<?php while($r=mysqli_fetch_assoc($rows)):
$sc=strtolower($r['status']);?>
<tr><td><?=$r['table_Id']?></td><td>Table <?=$r['table_Number']?></td><td><?=$r['capacity']?> seats</td>
<td><span class="badge badge-<?=$sc=='available'?'confirmed':($sc=='reserved'?'pending':'served')?>"><?=$r['status']?></span></td>
<td>
<a href="?edit=<?=$r['table_Id']?><?=$q!==''?'&q='.urlencode($q):''?>" class="btn btn-edit">✏️</a>
<a href="?delete=<?=$r['table_Id']?>" class="btn btn-danger" onclick="return confirm('Delete?')">🗑</a>
</td></tr>
<?php endwhile;?></table></div>
<div class="footer">Adams Kitchen Bar & Lounge | ICT 241 | Group 8 | USTED</div>
</div></body></html><?php mysqli_close($conn);?>
