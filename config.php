<?php
session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
session_start();

// Database connection
$pdo = new PDO('mysql:host=localhost;dbname=library_ms_db;charset=utf8mb4', 'root', '');
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

// Safe output (prevents HTML injection)
function e($s) {
  return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}

// ---------- CSRF protection ----------
if (empty($_SESSION['csrf'])) {
  $_SESSION['csrf'] = bin2hex(random_bytes(32));
}

// Put this inside every <form method="post">
function csrf_field() {
  return '<input type="hidden" name="csrf" value="' . e($_SESSION['csrf']) . '">';
}

// Every POST request must carry the correct token
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $sent = $_POST['csrf'] ?? '';
  if (!is_string($sent) || !hash_equals($_SESSION['csrf'], $sent)) {
    http_response_code(403);
    exit('<h2>Security check failed</h2><p>Your session expired or the request was not valid. '
       . '<a href="javascript:history.back()">Go back</a>, refresh the page and try again.</p>');
  }
}
// -------------------------------------

// Any logged-in user
function require_login() {
  if (empty($_SESSION['user'])) {
    header('Location: login.php');
    exit;
  }
  // Force a password change after an admin reset
  $page = basename($_SERVER['PHP_SELF']);
  if (!empty($_SESSION['must_change']) && !in_array($page, ['change_password.php', 'logout.php'])) {
    header('Location: change_password.php');
    exit;
  }
}

// Admin only pages
function require_admin() {
  require_login();
  if ($_SESSION['role'] !== 'admin') {
    header('Location: member_dashboard.php');
    exit;
  }
}

// Member only pages
function require_member() {
  require_login();
  if ($_SESSION['role'] !== 'member') {
    header('Location: index.php');
    exit;
  }
}

// Number of days a book can be borrowed
const LOAN_DAYS = 14;