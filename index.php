<?php require_once 'config.php'; require_once 'header.php'; ?>

<?php
$customers    = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) c FROM customer"))['c'];
$employees    = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) c FROM employee"))['c'];
$orders       = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) c FROM orders"))['c'];
$reservations = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) c FROM reservation WHERE status IN ('Pending','Confirmed')"))['c'];
$tables_avail = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) c FROM restauranttable WHERE status='Available'"))['c'];
$menu_items   = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) c FROM menuitem WHERE availability='Available'"))['c'];
$revenue      = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COALESCE(SUM(amount),0) t FROM invoice"))['t'];
$pending_pay  = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) c FROM payment WHERE payment_Status='Pending'"))['c'];

$recent = mysqli_query($conn,"SELECT o.order_Id,o.order_Date,c.customer_Name,c.customer_Type,e.emp_Name,o.total_Amount,o.status
    FROM orders o JOIN customer c ON o.customer_Id=c.customer_Id JOIN employee e ON o.emp_Id=e.emp_Id ORDER BY o.order_Id DESC LIMIT 6");
?>

    <div class="topbar">
        <h1>🏠 Dashboard</h1>
        <span class="date">📅 <?= date('l, d F Y') ?></span>
    </div>

    <div class="cards">
        <div class="card">
            <div class="info"><h3><?= $customers ?></h3><p>Total Customers</p></div>
            <div class="icon-big">👥</div>
        </div>
        <div class="card gold">
            <div class="info"><h3><?= $reservations ?></h3><p>Active Reservations</p></div>
            <div class="icon-big">📅</div>
        </div>
        <div class="card green">
            <div class="info"><h3><?= $orders ?></h3><p>Total Orders</p></div>
            <div class="icon-big">🧾</div>
        </div>
        <div class="card blue">
            <div class="info"><h3><?= $tables_avail ?></h3><p>Tables Available</p></div>
            <div class="icon-big">🪑</div>
        </div>
        <div class="card">
            <div class="info"><h3><?= $employees ?></h3><p>Employees</p></div>
            <div class="icon-big">👔</div>
        </div>
        <div class="card green">
            <div class="info"><h3><?= $menu_items ?></h3><p>Menu Items</p></div>
            <div class="icon-big">📋</div>
        </div>
        <div class="card gold">
            <div class="info"><h3>GHS <?= number_format($revenue,2) ?></h3><p>Total Revenue</p></div>
            <div class="icon-big">💰</div>
        </div>
        <div class="card">
            <div class="info"><h3><?= $pending_pay ?></h3><p>Pending Payments</p></div>
            <div class="icon-big">💳</div>
        </div>
    </div>

    <div class="section">
        <h2>🕐 Recent Orders</h2>
        <table>
            <tr><th>Order ID</th><th>Date</th><th>Customer</th><th>Type</th><th>Employee</th><th>Amount (GHS)</th><th>Status</th></tr>
            <?php while($r = mysqli_fetch_assoc($recent)): 
                $type_cls = strtolower(str_replace('-','',$r['customer_Type']));
            ?>
            <tr>
                <td>#<?= $r['order_Id'] ?></td>
                <td><?= $r['order_Date'] ?></td>
                <td><?= htmlspecialchars($r['customer_Name']) ?></td>
                <td><span class="badge badge-<?= $type_cls ?>"><?= $r['customer_Type'] ?></span></td>
                <td><?= htmlspecialchars($r['emp_Name']) ?></td>
                <td><b>GHS <?= number_format($r['total_Amount'],2) ?></b></td>
                <td><span class="badge badge-<?= strtolower($r['status']) ?>"><?= $r['status'] ?></span></td>
            </tr>
            <?php endwhile; ?>
        </table>
    </div>

    <div class="footer">Adams Kitchen Bar & Lounge &nbsp;|&nbsp; ICT 241 &nbsp;|&nbsp; Group 8 &nbsp;|&nbsp; USTED &nbsp;|&nbsp; </div>
</div>
</body></html>
<?php mysqli_close($conn); ?>
