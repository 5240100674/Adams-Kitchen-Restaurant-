<?php
// Automated tests. No Composer or PHPUnit needed:   php tests/run_tests.php
// Part 1 (unit tests) always runs. Part 2 (database tests) runs when MySQL is reachable
// and db/adams_kitchen_db.sql has been imported. It uses transactions and rolls back, so no data is changed.
require_once __DIR__ . '/../functions.php';

$passed = 0; $failed = 0; $skipped = 0;
function check($name, $ok) {
    global $passed, $failed;
    if ($ok) { $passed++; echo "  PASS  $name\n"; } else { $failed++; echo "  FAIL  $name\n"; }
}

echo "Unit tests\n";
check('phone 0244123456 -> 233244123456',  normalize_gh_phone('0244123456') === '233244123456');
check('phone +233 24 412 3456',            normalize_gh_phone('+233 24 412 3456') === '233244123456');
check('phone 244123456 (no leading 0)',    normalize_gh_phone('244123456') === '233244123456');
check('phone too short is rejected',       normalize_gh_phone('0244') === null);
check('empty phone is rejected',           normalize_gh_phone('') === null);
check('order_total sums quantity x price', order_total([['quantity' => 2, 'unit_Price' => 45], ['quantity' => 1, 'unit_Price' => 10.5]]) === 100.5);
check('order_total ignores bad lines',     order_total([['quantity' => 0, 'unit_Price' => 99], ['quantity' => -1, 'unit_Price' => 5]]) === 0.0);
check('confirmed reservation SMS',         strpos(reservation_sms_text('Ama', 'Confirmed', '2026-07-08', '19:00:00', 3, 4), 'CONFIRMED') !== false);
check('pending reservation sends no SMS',  reservation_sms_text('Ama', 'Pending', '2026-07-08', '19:00:00', 3, 4) === '');
check('receipt SMS shows amount',          strpos(receipt_sms_text('Ama', 7, 90, 'Cash'), 'GHS 90.00') !== false);
check('Manager can open users.php',        role_can_access('Manager', 'users.php'));
check('Waiter cannot open reports.php',    !role_can_access('Waiter', 'reports.php'));
check('Cashier can open payments.php',     role_can_access('Cashier', 'payments.php'));
check('Chef cannot open payments.php',     !role_can_access('Chef', 'payments.php'));
check('unknown role gets nothing',         !role_can_access('Intruder', 'index.php'));

echo "\nDatabase tests\n";
mysqli_report(MYSQLI_REPORT_OFF);
$conn = @mysqli_connect(
    getenv('DB_HOST') ?: 'localhost', getenv('DB_USER') ?: 'root', getenv('DB_PASS') ?: '',
    getenv('DB_NAME') ?: 'adams_kitchen_db', (int) (getenv('DB_PORT') ?: 3306)
);
if (!$conn) {
    $skipped++;
    echo "  SKIP  database not reachable (" . mysqli_connect_error() . ")\n";
} else {
    $cfg = ['sms_provider' => 'log'];
    require_once __DIR__ . '/../sms.php';
    mysqli_begin_transaction($conn);

    db_run($conn, "INSERT INTO orders (customer_Id, emp_Id, order_Date, status) VALUES (1, 1, CURDATE(), 'Open')");
    $oid = mysqli_insert_id($conn);
    db_run($conn, "INSERT INTO orderitem (order_Id, menu_Item_Id, quantity, unit_Price) VALUES (?,1,3,50.00)", 'i', [$oid]);
    db_run($conn, "INSERT INTO orderitem (order_Id, menu_Item_Id, quantity, unit_Price) VALUES (?,9,2,10.00)", 'i', [$oid]);
    $sub = db_one($conn, "SELECT subtotal FROM orderitem WHERE order_Id=? AND menu_Item_Id=1", 'i', [$oid]);
    check('DB calculates subtotal = quantity x unit price', (float) $sub['subtotal'] === 150.0);
    recalc_order_total($conn, $oid);
    $tot = db_one($conn, "SELECT total_Amount FROM orders WHERE order_Id=?", 'i', [$oid]);
    check('order total = sum of item subtotals (170.00)', (float) $tot['total_Amount'] === 170.0);

    $dup = @mysqli_query($conn, "INSERT INTO invoice (order_Id, invoice_Date, amount, payment_Method) VALUES ($oid, CURDATE(), 170, 'Cash')");
    $dup2 = @mysqli_query($conn, "INSERT INTO invoice (order_Id, invoice_Date, amount, payment_Method) VALUES ($oid, CURDATE(), 170, 'Cash')");
    check('one invoice per order (second insert rejected)', $dup && !$dup2);

    check('SMS is recorded in log mode',        send_sms($conn, 1, '0244123456', 'test message', 'unit_test') === 'Logged');
    check('SMS with a bad number is Failed',    send_sms($conn, 1, '123', 'test message', 'unit_test') === 'Failed');
    $n = db_one($conn, "SELECT COUNT(*) AS n FROM sms_log WHERE event='unit_test'");
    check('both SMS attempts are in sms_log',   (int) $n['n'] === 2);

    mysqli_rollback($conn);
}

echo "\n$passed passed, $failed failed, $skipped skipped\n";
exit($failed > 0 ? 1 : 0);
