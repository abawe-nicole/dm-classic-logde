<?php
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

require __DIR__ . '/database.php';
$result = $conn->query(
    'SELECT room_type, name, price_tzs, capacity, inventory
     FROM rooms
     ORDER BY price_tzs ASC'
);

$rooms = [];
while ($room = $result->fetch_assoc()) {
    $room['price_tzs'] = (int) $room['price_tzs'];
    $room['capacity'] = (int) $room['capacity'];
    $room['inventory'] = (int) $room['inventory'];
    $rooms[] = $room;
}

echo json_encode(['rooms' => $rooms]);
