<?php
session_start();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: login.html');
    exit;
}

$emailInput = $_POST['email'] ?? null;
$password = $_POST['password'] ?? null;
$email = is_string($emailInput)
    ? filter_var(trim($emailInput), FILTER_VALIDATE_EMAIL)
    : false;

if (!$email || !is_string($password) || $password === '') {
    header('Location: login.html?status=invalid');
    exit;
}

require __DIR__ . '/database.php';

$statement = $conn->prepare('SELECT id, name, password FROM users WHERE email = ? LIMIT 1');
$statement->bind_param('s', $email);
$statement->execute();
$user = $statement->get_result()->fetch_assoc();
$statement->close();

if (!$user || !password_verify($password, $user['password'])) {
    header('Location: login.html?status=invalid');
    exit;
}

session_regenerate_id(true);
$_SESSION['user_id'] = (int) $user['id'];
$_SESSION['username'] = $user['name'];

header('Location: dashboard.php');
exit;
