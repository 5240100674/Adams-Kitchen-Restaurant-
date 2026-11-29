<?php
// Login + role check. header.php loads this first, so every page is protected automatically.
require_once __DIR__ . '/functions.php';
if (session_status() === PHP_SESSION_NONE) session_start();

if (empty($_SESSION['user'])) {
    header('Location: login.php');
    exit;
}
if (!role_can_access($_SESSION['user']['role'], $_SERVER['PHP_SELF'])) {
    http_response_code(403);
    echo "<!DOCTYPE html><html><body style='font-family:Arial;padding:40px'><h2>⛔ Access denied</h2>" .
         "<p>Your role (" . e($_SESSION['user']['role']) . ") cannot open this page.</p>" .
         "<p><a href='index.php'>Back to dashboard</a></p></body></html>";
    exit;
}
