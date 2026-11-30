<?php require_once 'config.php'; require_once 'header.php'; ?>
<?php
$msg="";
if(isset($_POST['add'])){
    $mid=(int)$_POST['menu_id'];
    $name=mysqli_real_escape_string($conn,$_POST['item_name']);
    $cat=mysqli_real_escape_string($conn,$_POST['category']);
    $price=(float)$_POST['price'];
    $avail=mysqli_real_escape_string($conn,$_POST['availability']);
    if(mysqli_query($conn,"INSERT INTO menuitem(menu_Id,item_Name,category,price,availability) VALUES($mid,'$name','$cat',$price,'$avail')"))
        $msg="success:Menu item added!";
    else $msg="error:".mysqli_error($conn);
}
if(isset($_POST['update'])){
    $iid=(int)$_POST['menu_item_id'];
    $mid=(int)$_POST['menu_id'];
    $name=mysqli_real_escape_string($conn,$_POST['item_name']);
    $cat=mysqli_real_escape_string($conn,$_POST['category']);
    $price=(float)$_POST['price'];
    $avail=mysqli_real_escape_string($conn,$_POST['availability']);
    if(mysqli_query($conn,"UPDATE menuitem SET menu_Id=$mid,item_Name='$name',category='$cat',price=$price,availability='$avail' WHERE menu_Item_Id=$iid"))
        $msg="success:Menu item updated!";
    else $msg="error:".mysqli_error($conn);
}
if(isset($_GET['delete'])){ mysqli_query($conn,"DELETE FROM menuitem WHERE menu_Item_Id=".(int)$_GET['delete']); $msg="success:Deleted!"; }

$editRow = null;
if(isset($_GET['edit'])){
    $eid=(int)$_GET['edit'];
    $er=mysqli_query($conn,"SELECT * FROM menuitem WHERE menu_Item_Id=$eid");
    if($er && mysqli_num_rows($er)) $editRow = mysqli_fetch_assoc($er);
}

$q = trim($_GET['q'] ?? '');
if($q !== ''){
    $qEsc = mysqli_real_escape_string($conn, $q);
    $rows=mysqli_query($conn,"SELECT mi.*,m.menu_Name FROM menuitem mi JOIN menu m ON mi.menu_Id=m.menu_Id WHERE mi.item_Name LIKE '%$qEsc%' OR mi.category LIKE '%$qEsc%' OR m.menu_Name LIKE '%$qEsc%' ORDER BY m.menu_Name,mi.category");
} else {
    $rows=mysqli_query($conn,"SELECT mi.*,m.menu_Name FROM menuitem mi JOIN menu m ON mi.menu_Id=m.menu_Id ORDER BY m.menu_Name,mi.category");
}
$menus=mysqli_query($conn,"SELECT * FROM menu");
?>
<div class="topbar"><h1>📋 Menu Items</h1></div>
<?php if($msg){ $cls=strpos($msg,'success')===0?'success':'error'; echo "<div class='alert alert-$cls'>".substr($msg,strpos($msg,':')+1)."</div>"; } ?>

<div class="section">
<h2><?=$editRow ? '✏️ Edit Menu Item' : '➕ Add Menu Item'?></h2>
<form method="POST">
<?php if($editRow): ?><input type="hidden" name="menu_item_id" value="<?=$editRow['menu_Item_Id']?>"><?php endif; ?>
<div class="form-grid">
<div class="form-group"><label>Item Name *</label><input type="text" name="item_name" required value="<?=htmlspecialchars($editRow['item_Name'] ?? '')?>"></div>
<div class="form-group"><label>Menu *</label><select name="menu_id">
<?php $menus=mysqli_query($conn,"SELECT * FROM menu"); while($m=mysqli_fetch_assoc($menus)):?>
<option value="<?=$m['menu_Id']?>" <?= (($editRow['menu_Id'] ?? null)==$m['menu_Id'])?'selected':'' ?>><?=$m['menu_Name']?></option><?php endwhile;?></select></div>
<div class="form-group"><label>Category</label><select name="category">
<?php foreach(['Main','Starter','Dessert','Drinks','Special'] as $opt): ?>
<option <?= (($editRow['category'] ?? '')===$opt)?'selected':'' ?>><?=$opt?></option>
<?php endforeach; ?>
</select></div>
<div class="form-group"><label>Price (GHS) *</label><input type="number" step="0.01" name="price" required value="<?=htmlspecialchars($editRow['price'] ?? '')?>"></div>
<div class="form-group"><label>Availability</label><select name="availability">
<?php foreach(['Available','Unavailable'] as $opt): ?>
<option <?= (($editRow['availability'] ?? '')===$opt)?'selected':'' ?>><?=$opt?></option>
<?php endforeach; ?>
</select></div>
</div><br>
<?php if($editRow): ?>
<button type="submit" name="update" class="btn btn-primary">💾 Save Changes</button>
<a href="menu.php" class="btn btn-cancel">✖ Cancel</a>
<?php else: ?>
<button type="submit" name="add" class="btn btn-primary">➕ Add Item</button>
<?php endif; ?>
</form>
</div>

<div class="section">
<h2>🔍 Search Menu Items</h2>
<form method="GET" class="search-bar">
<input type="text" name="q" placeholder="Search by item, category or menu..." value="<?=htmlspecialchars($q)?>">
<button type="submit" class="btn btn-primary">Search</button>
<?php if($q!==''): ?><a href="menu.php" class="btn btn-cancel">Clear</a><?php endif; ?>
</form>
</div>

<div class="section"><h2>📋 All Menu Items</h2>
<table><tr><th>ID</th><th>Item Name</th><th>Menu</th><th>Category</th><th>Price (GHS)</th><th>Availability</th><th>Action</th></tr>
<?php while($r=mysqli_fetch_assoc($rows)):?>
<tr><td><?=$r['menu_Item_Id']?></td><td><?=htmlspecialchars($r['item_Name'])?></td>
<td><?=$r['menu_Name']?></td><td><?=$r['category']?></td>
<td>GHS <?=number_format($r['price'],2)?></td>
<td><span class="badge badge-<?=$r['availability']=='Available'?'confirmed':'cancelled'?>"><?=$r['availability']?></span></td>
<td>
<a href="?edit=<?=$r['menu_Item_Id']?><?=$q!==''?'&q='.urlencode($q):''?>" class="btn btn-edit">✏️</a>
<a href="?delete=<?=$r['menu_Item_Id']?>" class="btn btn-danger" onclick="return confirm('Delete?')">🗑</a>
</td></tr>
<?php endwhile;?></table></div>
<div class="footer">Adams Kitchen Bar & Lounge | ICT 241 | Group 8 | USTED</div>
</div></body></html><?php mysqli_close($conn);?>
