<?php
// Database + SMS settings.
// Order of precedence: environment variables > config.local.php > defaults below.
$cfg = [
    'db_host' => 'localhost',
    'db_user' => 'root',
    'db_pass' => '',
    'db_name' => 'adams_kitchen_db',
    'db_port' => 3306,
    'sms_provider'  => 'log',
    'sms_api_key'   => '',
    'sms_sender_id' => 'AdamsKitchn',
];

if (is_file(__DIR__ . '/config.local.php')) {
    $cfg = array_merge($cfg, (array) include __DIR__ . '/config.local.php');
}
$envMap = [
    'DB_HOST' => 'db_host', 'DB_USER' => 'db_user', 'DB_PASS' => 'db_pass',
    'DB_NAME' => 'db_name', 'DB_PORT' => 'db_port',
    'SMS_PROVIDER' => 'sms_provider', 'SMS_API_KEY' => 'sms_api_key', 'SMS_SENDER_ID' => 'sms_sender_id',
];
foreach ($envMap as $env => $key) {
    $v = getenv($env);
    if ($v !== false && $v !== '') $cfg[$key] = $v;
}

$conn = @mysqli_connect($cfg['db_host'], $cfg['db_user'], $cfg['db_pass'], $cfg['db_name'], (int) $cfg['db_port']);
if (!$conn) {
    die("<h2 style='color:red;font-family:Arial;'>❌ Connection Failed: " . htmlspecialchars(mysqli_connect_error()) .
        "</h2><p style='font-family:Arial;'>Check <code>config.local.php</code> (copy it from <code>config.sample.php</code>) and that the database has been imported.</p>");
}
mysqli_set_charset($conn, "utf8mb4");
