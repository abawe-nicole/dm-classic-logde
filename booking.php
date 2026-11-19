<?php
session_start();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: booking.html');
    exit;
}

$nameInput = $_POST['name'] ?? null;
$emailInput = $_POST['email'] ?? null;
$phoneInput = $_POST['phone'] ?? null;
$roomInput = $_POST['room'] ?? null;
$checkInValue = $_POST['checkin'] ?? null;
$checkOutValue = $_POST['checkout'] ?? null;
$requestInput = $_POST['message'] ?? '';
$name = is_string($nameInput) ? trim($nameInput) : '';
$email = is_string($emailInput)
    ? filter_var(trim($emailInput), FILTER_VALIDATE_EMAIL)
    : false;
$phone = is_string($phoneInput) ? trim($phoneInput) : '';
$room = is_string($roomInput) ? $roomInput : '';
$checkInInput = is_string($checkInValue) ? $checkInValue : '';
$checkOutInput = is_string($checkOutValue) ? $checkOutValue : '';
$guests = filter_var($_POST['guests'] ?? null, FILTER_VALIDATE_INT);
$request = is_string($requestInput) ? trim($requestInput) : '';
$allowedRooms = ['single', 'double', 'suite'];
$checkIn = DateTimeImmutable::createFromFormat('!Y-m-d', $checkInInput);
$checkOut = DateTimeImmutable::createFromFormat('!Y-m-d', $checkOutInput);

if (
    $name === '' || strlen($name) > 120 || !$email ||
    $phone === '' || strlen($phone) > 40 ||
    !in_array($room, $allowedRooms, true) ||
    !$checkIn || $checkIn->format('Y-m-d') !== $checkInInput ||
    !$checkOut || $checkOut->format('Y-m-d') !== $checkOutInput ||
    $checkInInput < date('Y-m-d') || $checkOut <= $checkIn ||
    $guests === false || $guests < 1 || $guests > 10 ||
    strlen($request) > 2000
) {
    header('Location: booking.html?status=invalid');
    exit;
}

require __DIR__ . '/database.php';

$roomStatement = $conn->prepare(
    'SELECT inventory, capacity FROM rooms WHERE room_type = ?'
);
$roomStatement->bind_param('s', $room);
$roomStatement->execute();
$roomDetails = $roomStatement->get_result()->fetch_assoc();

if (
    !$roomDetails ||
    $guests === false ||
    $guests > (int) $roomDetails['capacity']
) {
    header('Location: booking.html?status=invalid');
    exit;
}

$availabilityStatement = $conn->prepare(
    'SELECT COUNT(*) AS occupied
     FROM bookings
     WHERE room = ?
       AND status IN ("pending", "confirmed")
       AND check_in < ?
       AND check_out > ?'
);
$availabilityStatement->bind_param('sss', $room, $checkOutInput, $checkInInput);
$availabilityStatement->execute();
$availability = $availabilityStatement->get_result()->fetch_assoc();

if ((int) $availability['occupied'] >= (int) $roomDetails['inventory']) {
    header('Location: booking.html?status=unavailable');
    exit;
}

$userId = isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : null;
$statement = $conn->prepare(
    'INSERT INTO bookings
        (user_id, guest_name, email, phone, room, check_in, check_out, guests, special_request)
     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
);
$statement->bind_param(
    'issssssis',
    $userId,
    $name,
    $email,
    $phone,
    $room,
    $checkInInput,
    $checkOutInput,
    $guests,
    $request
);

try {
    $statement->execute();
} catch (mysqli_sql_exception $exception) {
    error_log('Booking submission failed: ' . $exception->getMessage());
    header('Location: booking.html?status=error');
    exit;
}

header('Location: booking.html?status=success');
exit;
