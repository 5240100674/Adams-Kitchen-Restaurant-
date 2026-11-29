<?php
// Open http://localhost/adams_kitchen/test_connection.php (Manager login required)
// to check the database connection and see how many rows each table has.
require_once 'config.php';
require_once 'auth.php';
if ($_SESSION['user']['role'] !== 'Manager') { http_response_code(403); exit('Managers only.'); }

echo "<h2>Connection: OK</h2>";
$v = mysqli_fetch_row(mysqli_query($conn, 'SELECT VERSION()'))[0];
echo "<p><strong>Server version:</strong> " . e($v) . "</p>";
$res = mysqli_query($conn, 'SHOW FULL TABLES');
$n = 0; $out = '';
while ($row = mysqli_fetch_row($res)) {
    if ($row[1] !== 'BASE TABLE') continue;
    $n++;
    $c = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM `{$row[0]}`"))[0];
    $out .= "<li>" . e($row[0]) . " &mdash; $c rows</li>";
}
echo "<p><strong>Tables found ($n):</strong></p><ul>$out</ul>";
if ($n === 0) echo "<p style='color:#a3372a;'>No tables found. Import <code>db/adams_kitchen_db.sql</code> first.</p>";
