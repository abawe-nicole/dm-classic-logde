<?php
session_start();

if (!isset($_SESSION['admin_id'], $_SESSION['admin_csrf'])) {
    header('Location: staff-login.html');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: admin.php#rooms');
    exit;
}

$token = $_POST['csrf_token'] ?? null;
$roomTypes = ['single', 'double', 'suite'];

if (
    !is_string($token) ||
    !hash_equals($_SESSION['admin_csrf'], $token)
) {
    header('Location: admin.php?status=invalid#rooms');
    exit;
}

$roomInput = $_POST['room_type'] ?? null;
$nameInput = $_POST['name'] ?? null;
$priceInput = filter_var($_POST['price_tzs'] ?? null, FILTER_VALIDATE_INT);
$capacityInput = filter_var($_POST['capacity'] ?? null, FILTER_VALIDATE_INT);
$inventoryInput = filter_var($_POST['inventory'] ?? null, FILTER_VALIDATE_INT);

if (
    !is_string($roomInput) ||
    !in_array($roomInput, $roomTypes, true) ||
    !is_string($nameInput) ||
    trim($nameInput) === '' ||
    strlen(trim($nameInput)) > 80 ||
    $priceInput === false || $priceInput < 0 || $priceInput > 100000000 ||
    $capacityInput === false || $capacityInput < 1 || $capacityInput > 20 ||
    $inventoryInput === false || $inventoryInput < 0 || $inventoryInput > 100
) {
    header('Location: admin.php?status=invalid#rooms');
    exit;
}

require __DIR__ . '/database.php';
$name = trim($nameInput);
$statement = $conn->prepare(
    'UPDATE rooms
     SET name = ?, price_tzs = ?, capacity = ?, inventory = ?
     WHERE room_type = ?'
);
$statement->bind_param('siiss', $name, $priceInput, $capacityInput, $inventoryInput, $roomInput);

try {
    $statement->execute();
} catch (mysqli_sql_exception $exception) {
    error_log('Room update failed: ' . $exception->getMessage());
    header('Location: admin.php?status=error#rooms');
    exit;
}

header('Location: admin.php?status=rooms_updated#rooms');
exit;
