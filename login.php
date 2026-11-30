<?php
require_once 'config.php';
require_once 'functions.php';
session_start();

$count = (int) mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) c FROM users"))['c'];
$firstRun = ($count === 0);
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($firstRun) {
        $full = trim($_POST['full_name'] ?? '');
        if ($username === '' || $full === '' || strlen($password) < 8) {
            $error = 'Fill in every field. The password needs at least 8 characters.';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = mysqli_prepare($conn, "INSERT INTO users (username, password_Hash, full_Name, role) VALUES (?,?,?, 'Manager')");
            mysqli_stmt_bind_param($stmt, 'sss', $username, $hash, $full);
            mysqli_stmt_execute($stmt);
            $_SESSION['user'] = ['id' => mysqli_insert_id($conn), 'name' => $full, 'role' => 'Manager'];
            header('Location: index.php');
            exit;
        }
    } else {
        $stmt = mysqli_prepare($conn, "SELECT user_Id, password_Hash, full_Name, role FROM users WHERE username=?");
        mysqli_stmt_bind_param($stmt, 's', $username);
        mysqli_stmt_execute($stmt);
        $u = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
        if ($u && password_verify($password, $u['password_Hash'])) {
            session_regenerate_id(true);
            $_SESSION['user'] = ['id' => $u['user_Id'], 'name' => $u['full_Name'], 'role' => $u['role']];
            header('Location: index.php');
            exit;
        }
        $error = 'Wrong username or password.';
    }
}
?>
<!DOCTYPE html>
<html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Login — Adams Kitchen</title>
<style>
body{font-family:Arial,sans-serif;background:#f4f6f9;display:flex;align-items:center;justify-content:center;min-height:100vh;margin:0}
.box{background:#fff;padding:30px;border-radius:10px;box-shadow:0 2px 10px rgba(0,0,0,.1);width:340px}
h2{color:#7B2D00;margin:0 0 4px} p.sub{color:#888;font-size:12px;margin:0 0 18px}
label{display:block;font-size:12px;font-weight:bold;color:#7B2D00;margin:12px 0 4px}
input{width:100%;padding:9px;border:1px solid #ddd;border-radius:4px;box-sizing:border-box}
button{margin-top:18px;width:100%;padding:10px;background:#7B2D00;color:#FFD700;border:0;border-radius:4px;font-weight:bold;cursor:pointer}
.err{background:#FFEBEE;color:#C62828;padding:8px;border-radius:4px;font-size:13px;margin-bottom:8px}
</style></head><body>
<form class="box" method="POST">
  <h2>🍽️ Adams Kitchen</h2>
  <p class="sub"><?= $firstRun ? 'First-time setup: create the Manager account' : 'Staff login' ?></p>
  <?php if ($error): ?><div class="err"><?= e($error) ?></div><?php endif; ?>
  <?php if ($firstRun): ?>
    <label>Full name</label><input name="full_name" required>
  <?php endif; ?>
  <label>Username</label><input name="username" required autofocus>
  <label>Password</label><input type="password" name="password" required>
  <button type="submit"><?= $firstRun ? 'Create Manager account' : 'Log in' ?></button>
</form>
</body></html>
