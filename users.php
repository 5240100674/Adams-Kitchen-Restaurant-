<?php
require_once 'config.php';
require_once 'auth.php';
$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_user'])) {
        $u = trim($_POST['username'] ?? ''); $f = trim($_POST['full_name'] ?? '');
        $r = $_POST['role'] ?? ''; $p = $_POST['password'] ?? '';
        if ($u === '' || $f === '' || !in_array($r, ['Manager', 'Cashier', 'Waiter', 'Chef'], true) || strlen($p) < 8) {
            $msg = 'error:Fill in every field; the password needs at least 8 characters.';
        } elseif (db_one($conn, "SELECT user_Id FROM users WHERE username=?", 's', [$u])) {
            $msg = 'error:That username is taken.';
        } else {
            db_run($conn, "INSERT INTO users (username, password_Hash, full_Name, role) VALUES (?,?,?,?)", 'ssss', [$u, password_hash($p, PASSWORD_DEFAULT), $f, $r]);
            $msg = 'success:Account created.';
        }
    }
    if (isset($_POST['delete_user'])) {
        $id = (int) $_POST['user_id'];
        if ($id === (int) $_SESSION['user']['id']) $msg = 'error:You cannot delete your own account.';
        else { db_run($conn, "DELETE FROM users WHERE user_Id=?", 'i', [$id]); $msg = 'success:Account deleted.'; }
    }
}
$users = db_all($conn, "SELECT user_Id, username, full_Name, role, created_At FROM users ORDER BY user_Id");
require_once 'header.php';
?>
<div class="topbar"><h1>🔑 User Accounts</h1></div>
<?php if ($msg) { $cls = strpos($msg, 'success') === 0 ? 'success' : 'error'; echo "<div class='alert alert-$cls'>" . e(substr($msg, strpos($msg, ':') + 1)) . "</div>"; } ?>
<div class="section"><h2>➕ New account</h2>
<form method="POST"><div class="form-grid">
<div class="form-group"><label>Full name *</label><input name="full_name" required></div>
<div class="form-group"><label>Username *</label><input name="username" required></div>
<div class="form-group"><label>Role *</label><select name="role"><?php foreach (['Waiter', 'Cashier', 'Chef', 'Manager'] as $r): ?><option><?= $r ?></option><?php endforeach; ?></select></div>
<div class="form-group"><label>Password * (8+ chars)</label><input type="password" name="password" required minlength="8"></div>
</div><br><button name="add_user" class="btn btn-primary">Create account</button></form></div>

<div class="section"><h2>📋 Accounts</h2>
<table><tr><th>Username</th><th>Name</th><th>Role</th><th>Created</th><th></th></tr>
<?php foreach ($users as $u): ?>
<tr><td><?= e($u['username']) ?></td><td><?= e($u['full_Name']) ?></td><td><?= e($u['role']) ?></td><td><?= e($u['created_At']) ?></td>
<td><form method="POST" class="inline-form" onsubmit="return confirm('Delete this account?')"><input type="hidden" name="user_id" value="<?= (int) $u['user_Id'] ?>"><button name="delete_user" class="btn btn-danger">🗑</button></form></td></tr>
<?php endforeach; ?></table></div>
<div class="footer">Adams Kitchen Bar & Lounge | ICT 241 | Group 8 |USTED</div>
</div></body></html><?php mysqli_close($conn); ?>
