<?php
require_once 'includes/session_guard.php';

header('Content-Type: application/json');

$status = [
    'logged_in' => isLoggedIn(),
    'session_data' => [
        'user_id' => $_SESSION['user_id'] ?? null,
        'username' => $_SESSION['username'] ?? null,
        'role' => $_SESSION['user_role'] ?? null,
        'login_time' => $_SESSION['login_time'] ?? null,
        'last_activity' => $_SESSION['last_activity'] ?? null,
        'remember_login' => $_SESSION['remember_login'] ?? false
    ],
    'cookie_data' => [
        'has_remember_token' => isset($_COOKIE['remember_token']),
        'session_id' => session_id()
    ],
    'session_info' => [
        'session_lifetime' => ini_get('session.cookie_lifetime'),
        'current_time' => time(),
        'session_age' => isset($_SESSION['login_time']) ? (time() - $_SESSION['login_time']) : null
    ]
];

echo json_encode($status, JSON_PRETTY_PRINT);
?>