<?php
session_start();

if (!isset($_SESSION['admin_id'], $_SESSION['admin_csrf'])) {
    header('Location: staff-login.html');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: admin.php');
    exit;
}

$token = $_POST['csrf_token'] ?? null;
$bookingId = filter_var($_POST['booking_id'] ?? null, FILTER_VALIDATE_INT);
$status = $_POST['status'] ?? null;
$allowedStatuses = ['pending', 'confirmed', 'cancelled'];

if (
    !is_string($token) ||
    !hash_equals($_SESSION['admin_csrf'], $token) ||
    $bookingId === false || $bookingId < 1 ||
    !is_string($status) || !in_array($status, $allowedStatuses, true)
) {
    header('Location: admin.php?status=invalid#bookings');
    exit;
}

require __DIR__ . '/database.php';
$statement = $conn->prepare('UPDATE bookings SET status = ? WHERE id = ?');
$statement->bind_param('si', $status, $bookingId);

try {
    $statement->execute();
} catch (mysqli_sql_exception $exception) {
    error_log('Admin booking update failed: ' . $exception->getMessage());
    header('Location: admin.php?status=error#bookings');
    exit;
}

if ($statement->affected_rows === 0) {
    $check = $conn->prepare('SELECT id FROM bookings WHERE id = ?');
    $check->bind_param('i', $bookingId);
    $check->execute();
    $exists = $check->get_result()->num_rows > 0;
    if (!$exists) {
        header('Location: admin.php?status=invalid#bookings');
        exit;
    }
}

header('Location: admin.php?status=updated#bookings');
exit;
