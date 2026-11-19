<?php
header('Content-Type: application/json; charset=utf-8');

$roomInput = $_GET['room'] ?? null;
$checkInInput = $_GET['checkin'] ?? null;
$checkOutInput = $_GET['checkout'] ?? null;
$allowedRooms = ['single', 'double', 'suite'];

if (
    !is_string($roomInput) ||
    !in_array($roomInput, $allowedRooms, true) ||
    !is_string($checkInInput) ||
    !is_string($checkOutInput)
) {
    http_response_code(400);
    echo json_encode(['available' => false, 'message' => 'Invalid availability request.']);
    exit;
}

$checkIn = DateTimeImmutable::createFromFormat('!Y-m-d', $checkInInput);
$checkOut = DateTimeImmutable::createFromFormat('!Y-m-d', $checkOutInput);

if (
    !$checkIn || $checkIn->format('Y-m-d') !== $checkInInput ||
    !$checkOut || $checkOut->format('Y-m-d') !== $checkOutInput ||
    $checkOut <= $checkIn ||
    $checkInInput < date('Y-m-d')
) {
    http_response_code(400);
    echo json_encode(['available' => false, 'message' => 'Invalid stay dates.']);
    exit;
}

require __DIR__ . '/database.php';
$roomStatement = $conn->prepare('SELECT inventory FROM rooms WHERE room_type = ?');
$roomStatement->bind_param('s', $roomInput);
$roomStatement->execute();
$room = $roomStatement->get_result()->fetch_assoc();

if (!$room) {
    http_response_code(404);
    echo json_encode(['available' => false, 'message' => 'Room not found.']);
    exit;
}

$bookingStatement = $conn->prepare(
    'SELECT COUNT(*) AS occupied
     FROM bookings
     WHERE room = ?
       AND status IN ("pending", "confirmed")
       AND check_in < ?
       AND check_out > ?'
);
$bookingStatement->bind_param('sss', $roomInput, $checkOutInput, $checkInInput);
$bookingStatement->execute();
$result = $bookingStatement->get_result()->fetch_assoc();
$available = (int) $result['occupied'] < (int) $room['inventory'];

echo json_encode([
    'available' => $available,
    'message' => $available
        ? 'This room is available for the selected dates.'
        : 'This room is fully booked for the selected dates.'
]);
