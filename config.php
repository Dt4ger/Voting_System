<?php
session_start();
date_default_timezone_set('Asia/Manila');

// Database configuration
$db_host = '127.0.0.1';
$db_user = 'root';
$db_pass = '';
$db_name = 'voting_system';

$mysqli = new mysqli($db_host, $db_user, $db_pass, $db_name);

if ($mysqli->connect_error) {
    die('Database connection failed: ' . $mysqli->connect_error);
}

// Helper: check if user is logged in
function current_user()
{
    return isset($_SESSION['user']) ? $_SESSION['user'] : null;
}

function require_login()
{
    if (!current_user()) {
        header('Location: login.php');
        exit;
    }
}

function require_role($role)
{
    require_login();
    if (current_user()['role'] !== $role) {
        http_response_code(403);
        echo 'Forbidden';
        exit;
    }
}

function h($string)
{
    return htmlspecialchars($string, ENT_QUOTES, 'UTF-8');
}

function log_activity($action, $details = '')
{
    global $mysqli;
    $u = current_user();
    $user_id = $u ? $u['id'] : null;

    $stmt = $mysqli->prepare("INSERT INTO audit_logs (user_id, action, details) VALUES (?, ?, ?)");
    $stmt->bind_param("iss", $user_id, $action, $details);
    $stmt->execute();
    $stmt->close();
}

