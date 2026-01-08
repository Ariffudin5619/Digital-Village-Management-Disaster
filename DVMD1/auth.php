<?php
session_start();
require_once __DIR__ . '/db_connect.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: login.php');
    exit;
}

$email = $conn->real_escape_string($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';

if (empty($email) || empty($password)) {
    header('Location: login.php');
    exit;
}

$sql = "SELECT id, password_hash, role, village_id, name, email FROM users WHERE email = '".$email."' LIMIT 1";
$res = $conn->query($sql);
if ($res && $res->num_rows === 1) {
    $row = $res->fetch_assoc();
    if (password_verify($password, $row['password_hash'])) {
        $_SESSION['user_id'] = $row['id'];
        $_SESSION['role'] = $row['role'];
        // store village scope for village-level roles
        $_SESSION['village_id'] = $row['village_id'] ?? null;
        $_SESSION['name'] = $row['name'] ?? null;
        $_SESSION['email'] = $row['email'] ?? null;
        header('Location: dashboard.php');
        exit;
    } else {
        // user exists but password incorrect
        header('Location: login.php?error=wrong_password');
        exit;
    }
} else {
    // no such user/email
    header('Location: login.php?error=invalid_credentials');
    exit;
}
