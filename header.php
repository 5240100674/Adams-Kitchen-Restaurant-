<?php require_once __DIR__ . '/auth.php'; ?>
<?php
// Shared sidebar and styles for Adams Kitchen Web App
$current = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Adams Kitchen Bar & Lounge</title>
    <style>
        * { margin:0; padding:0; box-sizing:border-box; }
        body { font-family:Arial,sans-serif; background:#f4f6f9; color:#333; }

        .sidebar {
            width:230px; background:#7B2D00; color:white;
            height:100vh; position:fixed; top:0; left:0; overflow-y:auto;
        }
        .sidebar .logo {
            padding:18px 14px; background:#5C1F00;
            text-align:center; border-bottom:1px solid #9C3A00;
        }
        .sidebar .logo h2 { font-size:15px; color:#FFD700; }
        .sidebar .logo span { font-size:10px; color:#FFAA80; display:block; margin-top:3px; }
        .sidebar nav a {
            display:block; padding:12px 18px; color:#FFCCAA;
            text-decoration:none; font-size:13px;
            border-left:3px solid transparent; transition:all 0.2s;
        }
        .sidebar nav a:hover, .sidebar nav a.active {
            background:#9C3A00; color:#FFD700; border-left:3px solid #FFD700;
        }
        .sidebar .nav-section {
            padding:8px 18px 4px; font-size:10px;
            color:#FF9966; text-transform:uppercase; letter-spacing:1px;
            margin-top:6px;
        }

        .main { margin-left:230px; padding:22px; }
        .topbar {
            background:white; padding:14px 20px; border-radius:8px;
            margin-bottom:20px; display:flex; justify-content:space-between;
            align-items:center; box-shadow:0 1px 4px rgba(0,0,0,0.08);
        }
        .topbar h1 { font-size:20px; color:#7B2D00; }
        .topbar .date { font-size:12px; color:#888; }

        .section {
            background:white; border-radius:10px; padding:20px;
            box-shadow:0 1px 4px rgba(0,0,0,0.08); margin-bottom:20px;
        }
        .section h2 {
            font-size:15px; color:#7B2D00; margin-bottom:14px;
            padding-bottom:10px; border-bottom:2px solid #FFD700;
        }

        table { width:100%; border-collapse:collapse; font-size:13px; }
        th { background:#7B2D00; color:#FFD700; padding:10px 12px; text-align:left; }
        td { padding:10px 12px; border-bottom:1px solid #f0f0f0; }
        tr:hover td { background:#FFF8F5; }

        .badge { padding:3px 10px; border-radius:12px; font-size:11px; font-weight:bold; }
        .badge-confirmed, .badge-completed, .badge-paid { background:#E8F5E9; color:#2E7D32; }
        .badge-pending  { background:#FFF8E1; color:#F57F17; }
        .badge-cancelled{ background:#FFEBEE; color:#C62828; }
        .badge-served   { background:#E3F2FD; color:#1565C0; }
        .badge-open     { background:#F3E5F5; color:#6A1B9A; }
        .badge-vip      { background:#FFF8E1; color:#E65100; font-weight:bold; }
        .badge-regular  { background:#E3F2FD; color:#1565C0; }
        .badge-walkin   { background:#F5F5F5; color:#555; }

        .form-grid { display:grid; grid-template-columns:1fr 1fr 1fr; gap:14px; }
        .form-group { display:flex; flex-direction:column; gap:5px; }
        .form-group label { font-size:12px; font-weight:bold; color:#7B2D00; }
        .form-group input, .form-group select, .form-group textarea {
            padding:8px 10px; border:1px solid #ddd; border-radius:4px; font-size:13px;
        }
        .form-group input:focus, .form-group select:focus {
            border-color:#7B2D00; outline:none;
        }

        .btn { padding:5px 12px; border:none; border-radius:4px; cursor:pointer; font-size:12px; text-decoration:none; display:inline-block; }
        .btn-primary { background:#7B2D00; color:white; padding:10px 22px; font-size:13px; }
        .btn-primary:hover { background:#9C3A00; }
        .btn-danger  { background:#F44336; color:white; }
        .btn-danger:hover { background:#C62828; }
        .btn-edit    { background:#2196F3; color:white; }
        .btn-edit:hover { background:#1565C0; }
        .btn-cancel  { background:#888; color:white; }
        .btn-cancel:hover { background:#555; }

        .search-bar { display:flex; gap:10px; margin-bottom:16px; }
        .search-bar input { flex:1; padding:8px 12px; border:1px solid #ddd; border-radius:4px; font-size:13px; }
        .search-bar button { white-space:nowrap; }

        .inline-form { display:flex; gap:6px; align-items:center; }
        .inline-form select, .inline-form input { padding:4px 6px; border:1px solid #ddd; border-radius:4px; font-size:12px; }
        tr.editing td { background:#FFF8F5; }

        .alert { padding:10px 16px; border-radius:6px; margin-bottom:14px; font-size:13px; }
        .alert-success { background:#E8F5E9; color:#2E7D32; border:1px solid #A5D6A7; }
        .alert-error   { background:#FFEBEE; color:#C62828; border:1px solid #EF9A9A; }

        .cards { display:grid; grid-template-columns:repeat(4,1fr); gap:16px; margin-bottom:20px; }
        .card {
            background:white; border-radius:10px; padding:18px;
            box-shadow:0 1px 4px rgba(0,0,0,0.08);
            border-left:4px solid #7B2D00;
            display:flex; justify-content:space-between; align-items:center;
        }
        .card.gold   { border-left-color:#FFD700; }
        .card.green  { border-left-color:#4CAF50; }
        .card.blue   { border-left-color:#2196F3; }
        .card .info h3 { font-size:26px; font-weight:bold; color:#7B2D00; }
        .card.gold  .info h3 { color:#E65100; }
        .card.green .info h3 { color:#2E7D32; }
        .card.blue  .info h3 { color:#1565C0; }
        .card .info p  { font-size:12px; color:#888; margin-top:3px; }
        .card .icon-big { font-size:32px; opacity:0.2; }

        .footer { text-align:center; font-size:11px; color:#aaa; padding:14px 0; }
    </style>
</head>
<body>
<div class="sidebar">
    <div class="logo">
        <img src="logo.jpg" alt="image" width="40">
        <h2> Adams Kitchen</h2>
        <span>Bar & Lounge Management</span>
        <span>ICT 241 | Group 8 | USTED</span>
    </div>
    <nav>
        <div class="nav-section">Main</div>
        <?php if(role_can_access($_SESSION['user']['role'],'index.php')): ?><a href="index.php"       class="<?= $current=='index.php'?'active':'' ?>">🏠 Dashboard</a><?php endif; ?>

        <div class="nav-section">People</div>
        <?php if(role_can_access($_SESSION['user']['role'],'customers.php')): ?><a href="customers.php"   class="<?= $current=='customers.php'?'active':'' ?>">👥 Customers</a><?php endif; ?>
        <?php if(role_can_access($_SESSION['user']['role'],'employees.php')): ?><a href="employees.php"   class="<?= $current=='employees.php'?'active':'' ?>">👔 Employees</a><?php endif; ?>

        <div class="nav-section">Operations</div>
        <?php if(role_can_access($_SESSION['user']['role'],'reservations.php')): ?><a href="reservations.php" class="<?= $current=='reservations.php'?'active':'' ?>">📅 Reservations</a><?php endif; ?>
        <?php if(role_can_access($_SESSION['user']['role'],'orders.php')): ?><a href="orders.php"       class="<?= $current=='orders.php'?'active':'' ?>">🧾 Orders</a><?php endif; ?>
        <?php if(role_can_access($_SESSION['user']['role'],'tables.php')): ?><a href="tables.php"       class="<?= $current=='tables.php'?'active':'' ?>">🪑 Tables</a><?php endif; ?>

        <div class="nav-section">Menu</div>
        <?php if(role_can_access($_SESSION['user']['role'],'menu.php')): ?><a href="menu.php"         class="<?= $current=='menu.php'?'active':'' ?>">📋 Menu Items</a><?php endif; ?>

        <div class="nav-section">Finance</div>
        <?php if(role_can_access($_SESSION['user']['role'],'invoices.php')): ?><a href="invoices.php"     class="<?= $current=='invoices.php'?'active':'' ?>">🧾 Invoices</a><?php endif; ?>
        <?php if(role_can_access($_SESSION['user']['role'],'payments.php')): ?><a href="payments.php"     class="<?= $current=='payments.php'?'active':'' ?>">💳 Payments</a><?php endif; ?>
        <?php if(role_can_access($_SESSION['user']['role'],'reports.php')): ?><a href="reports.php" class="<?= $current=='reports.php'?'active':'' ?>">📊 Reports</a><?php endif; ?>

        <?php if($_SESSION['user']['role']==='Manager'): ?>
        <div class="nav-section">Admin</div>
        <a href="sms_log.php" class="<?= $current=='sms_log.php'?'active':'' ?>">📱 SMS Log</a>
        <a href="users.php" class="<?= $current=='users.php'?'active':'' ?>">🔑 User Accounts</a>
        <?php endif; ?>
    </nav>
    <div style="padding:14px 18px;border-top:1px solid #9C3A00;font-size:12px;color:#FFCCAA;">
        👤 <?= e($_SESSION['user']['name']) ?><br>
        <span style="color:#FF9966;"><?= e($_SESSION['user']['role']) ?></span> ·
        <a href="logout.php" style="color:#FFD700;">Log out</a>
    </div>
</div>
<div class="main">
