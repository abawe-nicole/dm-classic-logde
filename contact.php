<?php
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: contact.html');
    exit;
}

$nameInput = $_POST['name'] ?? null;
$emailInput = $_POST['email'] ?? null;
$messageInput = $_POST['message'] ?? null;
$name = is_string($nameInput) ? trim($nameInput) : '';
$email = is_string($emailInput)
    ? filter_var(trim($emailInput), FILTER_VALIDATE_EMAIL)
    : false;
$message = is_string($messageInput) ? trim($messageInput) : '';

if (
    $name === '' || strlen($name) > 120 || !$email ||
    $message === '' || strlen($message) > 5000
) {
    header('Location: contact.html?status=invalid');
    exit;
}

require __DIR__ . '/database.php';
$statement = $conn->prepare('INSERT INTO contact_messages (name, email, message) VALUES (?, ?, ?)');
$statement->bind_param('sss', $name, $email, $message);

try {
    $statement->execute();
} catch (mysqli_sql_exception $exception) {
    error_log('Contact message submission failed: ' . $exception->getMessage());
    header('Location: contact.html?status=error');
    exit;
}

header('Location: contact.html?status=success');
exit;
