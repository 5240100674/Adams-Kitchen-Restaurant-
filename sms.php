<?php
// SMS service. Every message is recorded in sms_log.
//   sms_provider = 'log'     -> only record it (default, safe for demos and tests)
//   sms_provider = 'arkesel' -> also send it through the Arkesel SMS API (https://arkesel.com)
require_once __DIR__ . '/functions.php';

function send_sms($conn, $customerId, $phone, $message, $event) {
    global $cfg;
    $provider = $cfg['sms_provider'] ?? 'log';
    $to = normalize_gh_phone($phone);
    $msg = mb_substr((string) $message, 0, 480);
    $status = 'Logged';
    $response = null;

    if ($to === null) {
        $status = 'Failed';
        $response = 'Invalid phone number';
        $to = (string) $phone;
    } elseif ($provider === 'arkesel') {
        if (empty($cfg['sms_api_key']) || !function_exists('curl_init')) {
            $status = 'Failed';
            $response = 'Missing API key or PHP curl extension';
        } else {
            $ch = curl_init('https://sms.arkesel.com/api/v2/sms/send');
            curl_setopt_array($ch, [
                CURLOPT_POST => true,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT => 10,
                CURLOPT_HTTPHEADER => ['api-key: ' . $cfg['sms_api_key'], 'Content-Type: application/json'],
                CURLOPT_POSTFIELDS => json_encode([
                    'sender' => $cfg['sms_sender_id'] ?? 'AdamsKitchn',
                    'message' => $msg,
                    'recipients' => [$to],
                ]),
            ]);
            $out = curl_exec($ch);
            $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $err = curl_error($ch);
            curl_close($ch);
            $response = $out === false ? $err : $out;
            $status = ($out !== false && $code >= 200 && $code < 300) ? 'Sent' : 'Failed';
        }
    }

    if ($conn) {
        $stmt = mysqli_prepare($conn, "INSERT INTO sms_log (customer_Id, phone, message, event, provider, status, response) VALUES (?,?,?,?,?,?,?)");
        if (!$stmt) {
            $status = 'Failed';
            $response = 'SMS log error: ' . mysqli_error($conn);
        } else {
            $cid = $customerId ? (int) $customerId : null;
            mysqli_stmt_bind_param($stmt, 'issssss', $cid, $to, $msg, $event, $provider, $status, $response);
            if (!mysqli_stmt_execute($stmt)) {
                $status = 'Failed';
                $response = 'SMS log error: ' . mysqli_stmt_error($stmt);
            }
            mysqli_stmt_close($stmt);
        }
    }
    return $status;
}

/** Send the confirmed/cancelled SMS for one reservation. */
function notify_reservation($conn, $reservationId) {
    $id = (int) $reservationId;
    $res = mysqli_query($conn, "SELECT r.*, c.customer_Name, c.phone, t.table_Number
        FROM reservation r JOIN customer c ON r.customer_Id=c.customer_Id
        JOIN restauranttable t ON r.table_Id=t.table_Id WHERE r.reservation_Id=$id");
    $r = $res ? mysqli_fetch_assoc($res) : null;
    if (!$r || empty($r['phone'])) return null;
    $text = reservation_sms_text($r['customer_Name'], $r['status'], $r['reservation_Date'], $r['reservation_time'], $r['table_Number'], $r['num_Guests']);
    if ($text === '') return null;
    return send_sms($conn, $r['customer_Id'], $r['phone'], $text, 'reservation_' . strtolower($r['status']));
}

/** Send the payment receipt SMS for one order. */
function notify_payment($conn, $orderId, $method) {
    $id = (int) $orderId;
    $res = mysqli_query($conn, "SELECT o.order_Id, o.total_Amount, c.customer_Id, c.customer_Name, c.phone
        FROM orders o JOIN customer c ON o.customer_Id=c.customer_Id WHERE o.order_Id=$id");
    $o = $res ? mysqli_fetch_assoc($res) : null;
    if (!$o || empty($o['phone'])) return null;
    return send_sms($conn, $o['customer_Id'], $o['phone'], receipt_sms_text($o['customer_Name'], $o['order_Id'], $o['total_Amount'], $method), 'payment_receipt');
}
