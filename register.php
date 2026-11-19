<?php
session_start();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: register.html');
    exit;
}

$nameInput = $_POST['name'] ?? null;
$emailInput = $_POST['email'] ?? null;
$password = $_POST['password'] ?? null;
$confirmPassword = $_POST['confirm_password'] ?? null;
$name = is_string($nameInput) ? trim($nameInput) : '';
$email = is_string($emailInput)
    ? filter_var(trim($emailInput), FILTER_VALIDATE_EMAIL)
    : false;

if (
    $name === '' || strlen($name) > 120 || !$email ||
    !is_string($password) || !is_string($confirmPassword) ||
    strlen($password) < 8 || strlen($password) > 72 ||
    $password !== $confirmPassword
) {
    header('Location: register.html?status=invalid');
    exit;
}

require __DIR__ . '/database.php';
$passwordHash = password_hash($password, PASSWORD_DEFAULT);
$statement = $conn->prepare('INSERT INTO users (name, email, password) VALUES (?, ?, ?)');
$statement->bind_param('sss', $name, $email, $passwordHash);

try {
    $statement->execute();
} catch (mysqli_sql_exception $exception) {
    if ($exception->getCode() === 1062) {
        header('Location: register.html?status=exists');
        exit;
    }

    error_log('Account registration failed: ' . $exception->getMessage());
    http_response_code(500);
    exit('Your account could not be created. Please try again later.');
}

session_regenerate_id(true);
$_SESSION['user_id'] = $conn->insert_id;
$_SESSION['username'] = $name;

header('Location: dashboard.php');
exit;
