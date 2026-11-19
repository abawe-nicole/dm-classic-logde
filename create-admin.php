<?php
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require __DIR__ . '/database.php';

$readLine = static function (string $prompt): string {
    echo $prompt;
    $input = fgets(STDIN);
    return $input === false ? '' : trim($input);
};

$name = $readLine('Staff name: ');
$email = filter_var($readLine('Staff email: '), FILTER_VALIDATE_EMAIL);
echo 'Staff password (minimum 12 characters): ';
$password = fgets(STDIN);
$password = $password === false ? '' : rtrim($password, "\r\n");

if ($name === '' || strlen($name) > 120 || !$email || strlen($password) < 12 || strlen($password) > 1024) {
    fwrite(STDERR, "Invalid details. Check the name, email and password length.\n");
    exit(1);
}

$passwordHash = password_hash($password, PASSWORD_DEFAULT);
$statement = $conn->prepare('INSERT INTO administrators (name, email, password) VALUES (?, ?, ?)');
$statement->bind_param('sss', $name, $email, $passwordHash);

try {
    $statement->execute();
} catch (mysqli_sql_exception $exception) {
    if ($exception->getCode() === 1062) {
        fwrite(STDERR, "An administrator already uses that email address.\n");
        exit(1);
    }

    error_log('Administrator creation failed: ' . $exception->getMessage());
    fwrite(STDERR, "Could not create the administrator. Check the PHP error log.\n");
    exit(1);
}

echo "Staff account created. You can now sign in at staff-login.html.\n";
