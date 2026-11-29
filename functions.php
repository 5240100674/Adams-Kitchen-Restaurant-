<?php
// Small helper functions. No database or session needed here, so they are easy to unit-test.

function e($s) { return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8'); }

/** Turn a Ghana phone number (0244123456, +233244123456, 233244123456) into 233244123456. Returns null if invalid. */
function normalize_gh_phone($raw) {
    $d = preg_replace('/\D+/', '', (string) $raw);
    if ($d === '') return null;
    if (strpos($d, '233') === 0 && strlen($d) === 12) return $d;
    if (strpos($d, '0') === 0 && strlen($d) === 10) return '233' . substr($d, 1);
    if (strlen($d) === 9) return '233' . $d;
    return null;
}

/** Sum of quantity x unit price for a list of ['quantity'=>..,'unit_Price'=>..] lines. */
function order_total(array $lines) {
    $t = 0.0;
    foreach ($lines as $l) {
        $q = (int) ($l['quantity'] ?? 0);
        $p = (float) ($l['unit_Price'] ?? 0);
        if ($q > 0 && $p >= 0) $t += $q * $p;
    }
    return round($t, 2);
}

function reservation_sms_text($name, $status, $date, $time, $table, $guests) {
    $when = date('D d M', strtotime($date)) . ' at ' . substr($time, 0, 5);
    if ($status === 'Confirmed') {
        return "Hi $name, your Adams Kitchen reservation is CONFIRMED for $when (table $table, $guests guests). See you soon!";
    }
    if ($status === 'Cancelled') {
        return "Hi $name, your Adams Kitchen reservation for $when has been cancelled. Call us to rebook.";
    }
    return '';
}

function receipt_sms_text($name, $orderId, $amount, $method) {
    return "Thank you $name! Payment of GHS " . number_format((float) $amount, 2) .
           " ($method) received for order #$orderId at Adams Kitchen.";
}

/** Which pages each role may open. Manager may open everything. */
function role_pages() {
    return [
        'Cashier' => ['index.php', 'customers.php', 'orders.php', 'order_detail.php', 'invoices.php', 'payments.php'],
        'Waiter'  => ['index.php', 'customers.php', 'reservations.php', 'orders.php', 'order_detail.php', 'tables.php', 'menu.php'],
        'Chef'    => ['index.php', 'orders.php', 'order_detail.php', 'menu.php'],
    ];
}

function role_can_access($role, $page) {
    if ($role === 'Manager') return true;
    $map = role_pages();
    return isset($map[$role]) && in_array(basename($page), $map[$role], true);
}

/** Run a prepared SELECT and return all rows. $types e.g. 'is', $params e.g. [5, 'Paid']. */
function db_all($conn, $sql, $types = '', array $params = []) {
    $stmt = mysqli_prepare($conn, $sql);

    if(!$stmt){
        die("SQL Preparation Error:" .mysqli_error($conn)
        ."<br>Query:" .$sql);
    }
    if ($types !== '') {
        mysqli_stmt_bind_param($stmt, $types, ...$params);
    
    }
    mysqli_stmt_execute($stmt);
    $result=mysqli_stmt_get_result($stmt);

    if(!$result) {
        die("Result Error:" .mysqli_stmt_error($stmt));
    }
    $rows = mysqli_fetch_all($result, MYSQLI_ASSOC);
    
    mysqli_free_result($result);
    mysqli_stmt_close($stmt);
    
    return $rows;
}

function db_one($conn, $sql, $types = '', array $params = []) {
    $rows = db_all($conn, $sql, $types, $params);
    return $rows ? $rows[0] : null;
}

/** Run a prepared INSERT/UPDATE/DELETE. Returns affected rows. */
function db_run($conn, $sql, $types = '', array $params = []) {
    $stmt = mysqli_prepare($conn, $sql);
    if ($types !== '') mysqli_stmt_bind_param($stmt, $types, ...$params);
    mysqli_stmt_execute($stmt);
    $n = mysqli_stmt_affected_rows($stmt);
    mysqli_stmt_close($stmt);
    return $n;
}

/** Put the order's total_Amount back in line with its items. */
function recalc_order_total($conn, $orderId) {
    db_run($conn, "UPDATE orders SET total_Amount = (SELECT COALESCE(SUM(subtotal),0) FROM orderitem WHERE order_Id=?) WHERE order_Id=?", 'ii', [$orderId, $orderId]);
}
