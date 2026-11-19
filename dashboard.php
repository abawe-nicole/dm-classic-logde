<?php
session_start();

if (!isset($_SESSION['user_id'], $_SESSION['username'])) {
    header('Location: login.html');
    exit;
}

require __DIR__ . '/database.php';
$userId = (int) $_SESSION['user_id'];
$statement = $conn->prepare(
    'SELECT room, check_in, check_out, guests, status
     FROM bookings
     WHERE user_id = ?
     ORDER BY created_at DESC'
);
$statement->bind_param('i', $userId);
$statement->execute();
$bookings = $statement->get_result();
$escape = static function ($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
};
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My account | DM Classic Lodge</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<header>
    <nav>
        <a class="logo" href="index.html">DM Classic Lodge</a>
        <ul>
            <li><a href="index.html">Home</a></li>
            <li><a href="booking.html">Book a stay</a></li>
            <li><a href="logout.php">Log out</a></li>
        </ul>
    </nav>
</header>
<main class="dashboard">
    <p class="eyebrow">Guest account</p>
    <h1>Welcome, <?= $escape($_SESSION['username']) ?></h1>
    <p>You are signed in. Your bookings made while logged in will appear here.</p>
    <a class="btn" href="booking.html">Book a room</a>
    <section class="dashboard-card">
        <h2>My bookings</h2>
        <?php if ($bookings->num_rows === 0): ?>
            <p>You do not have any bookings yet.</p>
        <?php else: ?>
            <div style="overflow-x:auto">
                <table class="booking-list">
                    <thead>
                        <tr><th>Room</th><th>Check-in</th><th>Check-out</th><th>Guests</th><th>Status</th></tr>
                    </thead>
                    <tbody>
                    <?php while ($booking = $bookings->fetch_assoc()): ?>
                        <tr>
                            <td><?= $escape(ucfirst($booking['room'])) ?></td>
                            <td><?= $escape($booking['check_in']) ?></td>
                            <td><?= $escape($booking['check_out']) ?></td>
                            <td><?= $escape($booking['guests']) ?></td>
                            <td><?= $escape(ucfirst($booking['status'])) ?></td>
                        </tr>
                    <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
</main>
<footer><h3>DM Classic Lodge</h3><p>Singida, Tanzania · +255 763 480 752</p><p>&copy; <?= date('Y') ?> DM Classic Lodge</p></footer>
</body>
</html>
