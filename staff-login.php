<?php
session_start();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: staff-login.html');
    exit;
}

$emailInput = $_POST['email'] ?? null;
$password = $_POST['password'] ?? null;
$email = is_string($emailInput)
    ? filter_var(trim($emailInput), FILTER_VALIDATE_EMAIL)
    : false;

if (!$email || !is_string($password) || $password === '') {
    header('Location: staff-login.html?status=invalid');
    exit;
}

require __DIR__ . '/database.php';
$statement = $conn->prepare('SELECT id, name, password FROM administrators WHERE email = ? LIMIT 1');
$statement->bind_param('s', $email);
$statement->execute();
$admin = $statement->get_result()->fetch_assoc();
$statement->close();

if (!$admin || !password_verify($password, $admin['password'])) {
    header('Location: staff-login.html?status=invalid');
    exit;
}

session_regenerate_id(true);
$_SESSION['admin_id'] = (int) $admin['id'];
$_SESSION['admin_name'] = $admin['name'];
$_SESSION['admin_csrf'] = bin2hex(random_bytes(32));

header('Location: admin.php');
exit;
