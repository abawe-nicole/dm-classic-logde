<?php
session_start();

if (!isset($_SESSION['admin_id'], $_SESSION['admin_name'], $_SESSION['admin_csrf'])) {
    header('Location: staff-login.html');
    exit;
}

require __DIR__ . '/database.php';
$bookingStatement = $conn->prepare(
    'SELECT id, guest_name, email, phone, room, check_in, check_out, guests,
            special_request, status, created_at
     FROM bookings
     ORDER BY created_at DESC
     LIMIT 100'
);
$bookingStatement->execute();
$bookings = $bookingStatement->get_result();

$messageStatement = $conn->prepare(
    'SELECT name, email, message, created_at
     FROM contact_messages
     ORDER BY created_at DESC
     LIMIT 100'
);
$messageStatement->execute();
$messages = $messageStatement->get_result();

$roomStatement = $conn->prepare(
    'SELECT room_type, name, price_tzs, capacity, inventory
     FROM rooms
     ORDER BY price_tzs ASC'
);
$roomStatement->execute();
$rooms = $roomStatement->get_result();

$stats = $conn->query(
    "SELECT
        (SELECT COUNT(*) FROM bookings WHERE status = 'pending') AS pending_bookings,
        (SELECT COUNT(*) FROM bookings WHERE status = 'confirmed') AS confirmed_bookings,
        (SELECT COUNT(*) FROM contact_messages) AS contact_messages"
)->fetch_assoc();
$escape = static function ($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
};
$feedback = $_GET['status'] ?? '';
$feedbackMessages = [
    'updated' => 'The booking status was updated.',
    'invalid' => 'That update was invalid. Please try again.',
    'error' => 'The update could not be saved. Please try again.',
    'rooms_updated' => 'The room settings were updated.'
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Staff dashboard | DM Classic Lodge</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<header><nav>
    <a class="logo" href="admin.php">DM Classic Lodge · Staff</a>
    <ul>
        <li><a href="#bookings">Bookings</a></li>
        <li><a href="#rooms">Rooms</a></li>
        <li><a href="#messages">Messages</a></li>
        <li><a href="admin-logout.php">Log out</a></li>
    </ul>
</nav></header>
<main class="admin-dashboard">
    <section class="admin-heading">
        <div>
            <p class="eyebrow">Staff dashboard</p>
            <h1>Welcome, <?= $escape($_SESSION['admin_name']) ?></h1>
            <p>Review booking requests and read guest messages.</p>
        </div>
    </section>
    <?php if (isset($feedbackMessages[$feedback])): ?>
        <div class="notice <?= in_array($feedback, ['updated', 'rooms_updated'], true) ? '' : 'error' ?>" role="status">
            <?= $escape($feedbackMessages[$feedback]) ?>
        </div>
    <?php endif; ?>
    <section class="admin-stats" aria-label="Booking summary">
        <article class="admin-stat"><span>Pending requests</span><strong><?= $escape($stats['pending_bookings']) ?></strong></article>
        <article class="admin-stat"><span>Confirmed bookings</span><strong><?= $escape($stats['confirmed_bookings']) ?></strong></article>
        <article class="admin-stat"><span>Guest messages</span><strong><?= $escape($stats['contact_messages']) ?></strong></article>
    </section>
    <section id="bookings" class="dashboard-card admin-section">
        <div class="admin-section-heading">
            <div><p class="eyebrow">Reservations</p><h2>Recent booking requests</h2></div>
            <p>Showing the latest 100 requests.</p>
        </div>
        <?php if ($bookings->num_rows === 0): ?>
            <p>No booking requests yet.</p>
        <?php else: ?>
            <div class="admin-table-wrap">
                <table class="booking-list admin-table">
                    <thead>
                        <tr>
                            <th>Guest</th><th>Stay</th><th>Room / guests</th>
                            <th>Request</th><th>Status</th><th>Update</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php while ($booking = $bookings->fetch_assoc()): ?>
                        <tr>
                            <td>
                                <strong><?= $escape($booking['guest_name']) ?></strong>
                                <a href="mailto:<?= $escape($booking['email']) ?>"><?= $escape($booking['email']) ?></a>
                                <span><?= $escape($booking['phone']) ?></span>
                            </td>
                            <td><?= $escape($booking['check_in']) ?><br>to <?= $escape($booking['check_out']) ?></td>
                            <td><?= $escape(ucfirst($booking['room'])) ?><br><?= $escape($booking['guests']) ?> guest(s)</td>
                            <td class="request-cell"><?= $booking['special_request'] !== '' ? $escape($booking['special_request']) : '—' ?></td>
                            <td><span class="status-badge status-<?= $escape($booking['status']) ?>"><?= $escape(ucfirst($booking['status'])) ?></span></td>
                            <td>
                                <form class="status-form" action="admin-action.php" method="post">
                                    <input type="hidden" name="csrf_token" value="<?= $escape($_SESSION['admin_csrf']) ?>">
                                    <input type="hidden" name="booking_id" value="<?= $escape($booking['id']) ?>">
                                    <label class="visually-hidden" for="status-<?= $escape($booking['id']) ?>">Update booking status</label>
                                    <select id="status-<?= $escape($booking['id']) ?>" name="status">
                                        <?php foreach (['pending', 'confirmed', 'cancelled'] as $status): ?>
                                            <option value="<?= $escape($status) ?>" <?= $booking['status'] === $status ? 'selected' : '' ?>>
                                                <?= $escape(ucfirst($status)) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button type="submit">Save</button>
                                </form>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
    <section id="rooms" class="dashboard-card admin-section">
        <div class="admin-section-heading">
            <div><p class="eyebrow">Inventory</p><h2>Room settings</h2></div>
            <p>These settings update public prices and availability.</p>
        </div>
        <div class="room-settings">
            <?php while ($room = $rooms->fetch_assoc()):
                $roomKey = $escape($room['room_type']);
            ?>
                <form class="room-setting-card" action="admin-rooms.php" method="post">
                    <input type="hidden" name="csrf_token" value="<?= $escape($_SESSION['admin_csrf']) ?>">
                    <input type="hidden" name="room_type" value="<?= $roomKey ?>">
                    <h3><?= $escape($room['name']) ?></h3>
                    <label for="room-name-<?= $roomKey ?>">Display name</label>
                    <input id="room-name-<?= $roomKey ?>" name="name" type="text" maxlength="80" value="<?= $escape($room['name']) ?>" required>
                    <label for="room-price-<?= $roomKey ?>">Price per night (TZS)</label>
                    <input id="room-price-<?= $roomKey ?>" name="price_tzs" type="number" min="0" max="100000000" step="100" value="<?= $escape($room['price_tzs']) ?>" required>
                    <label for="room-capacity-<?= $roomKey ?>">Guest capacity</label>
                    <input id="room-capacity-<?= $roomKey ?>" name="capacity" type="number" min="1" max="20" value="<?= $escape($room['capacity']) ?>" required>
                    <label for="room-inventory-<?= $roomKey ?>">Number available</label>
                    <input id="room-inventory-<?= $roomKey ?>" name="inventory" type="number" min="0" max="100" value="<?= $escape($room['inventory']) ?>" required>
                    <button type="submit">Save room</button>
                </form>
            <?php endwhile; ?>
        </div>
    </section>
    <section id="messages" class="dashboard-card admin-section">
        <div class="admin-section-heading">
            <div><p class="eyebrow">Inbox</p><h2>Recent guest messages</h2></div>
            <p>Showing the latest 100 messages.</p>
        </div>
        <?php if ($messages->num_rows === 0): ?>
            <p>No guest messages yet.</p>
        <?php else: ?>
            <div class="message-list">
                <?php while ($message = $messages->fetch_assoc()): ?>
                    <article class="guest-message">
                        <div>
                            <strong><?= $escape($message['name']) ?></strong>
                            <a href="mailto:<?= $escape($message['email']) ?>"><?= $escape($message['email']) ?></a>
                        </div>
                        <time><?= $escape($message['created_at']) ?></time>
                        <p><?= nl2br($escape($message['message'])) ?></p>
                    </article>
                <?php endwhile; ?>
            </div>
        <?php endif; ?>
    </section>
</main>
<footer><h3>DM Classic Lodge</h3><p>Staff dashboard · Singida, Tanzania</p></footer>
</body>
</html>
