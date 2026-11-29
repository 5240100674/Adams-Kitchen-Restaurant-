<?php
// Copy this file to config.local.php and put YOUR settings in it.
// config.local.php is git-ignored, so passwords never reach GitHub.
return [
    'db_host' => 'localhost',
    'db_user' => 'root',
    'db_pass' => '',
    'db_name' => 'adams_kitchen_db',
    'db_port' => 3306,          // XAMPP default is 3306; use 3307 if that is your MySQL port

    // SMS: 'log' only records messages in the sms_log table (safe for demos/tests).
    //      'arkesel' really sends them (needs an API key from arkesel.com).
    'sms_provider'  => 'log',
    'sms_api_key'   => '',
    'sms_sender_id' => 'AdamsKitchn',   // max 11 characters
];
