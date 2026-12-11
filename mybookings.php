<?php
session_start();
if (!isset($_SESSION['student_id'])) {
    header('Location: index.php'); exit;
}
require_once 'db.php';
$studentId = (int) $_SESSION['student_id'];
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
function h($value) { return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8'); }
$stmt = $conn->prepare('SELECT b.booking_id, b.booking_date, b.start_time, b.end_time, b.status, r.room_name FROM bookings b JOIN rooms r ON b.room_id = r.room_id WHERE b.student_id = ? ORDER BY b.booking_date, b.start_time');
$stmt->bind_param('i', $studentId);
$stmt->execute();
$result = $stmt->get_result();
$notice = $_SESSION['booking_notice'] ?? '';
unset($_SESSION['booking_notice']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>My Bookings</title>
<link rel="stylesheet" href="style.css">
<script src="mybookings.js" defer></script>
</head>
<body class="bookings-page">
<nav class="site-nav" aria-label="Main navigation">
    <a href="page1.php">Home</a>
    <a href="study_rooms.php">Study Rooms</a>
    <a href="booking.php">Booking</a>
    <a href="mybookings.php" aria-current="page">My Bookings</a>
    <a href="mybookings.php#about">About Us</a>
    <a href="logout.php">Logout</a>
</nav>
<main class="booking-container">
    <h1>My Bookings</h1>
    <p>Welcome, <?= h($_SESSION['username'] ?? 'Student') ?>. View and manage your reservations.</p>
    <?php if ($notice !== ''): ?><p class="notice" role="status"><?= h($notice) ?></p><?php endif; ?>
    <section class="booking-card">
        <div class="booking-toolbar">
            <label for="booking-search">Search bookings</label>
            <input type="search" id="booking-search" placeholder="Room, date or status">
            <span id="booking-count" aria-live="polite"><?= $result->num_rows ?> booking(s)</span>
        </div>
        <div class="table-wrap">
        <table>
            <thead><tr><th>ID</th><th>Room</th><th>Date</th><th>Start</th><th>End</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
            <?php while ($row = $result->fetch_assoc()): ?>
            <tr class="booking-row">
                <td><?= h($row['booking_id']) ?></td>
                <td><?= h($row['room_name']) ?></td>
                <td><?= h($row['booking_date']) ?></td>
                <td><?= h(substr($row['start_time'], 0, 5)) ?></td>
                <td><?= h(substr($row['end_time'], 0, 5)) ?></td>
                <td><?= h($row['status']) ?></td>
                <td class="actions">
                    <a class="booking-button" href="edit-booking.php?id=<?= (int) $row['booking_id'] ?>">Edit</a>
                    <details class="delete-details">
                        <summary class="booking-button danger">Delete</summary>
                        <form action="delete-booking.php" method="post" class="delete-form">
                            <input type="hidden" name="id" value="<?= (int) $row['booking_id'] ?>">
                            <input type="hidden" name="csrf_token" value="<?= h($_SESSION['csrf_token']) ?>">
                            <p>Delete this booking permanently?</p>
                            <button type="submit" class="booking-button danger">Confirm delete</button>
                            <button type="button" class="booking-button secondary cancel-delete">Cancel</button>
                        </form>
                    </details>
                </td>
            </tr>
            <?php endwhile; ?>
            <tr id="empty-bookings" <?= $result->num_rows ? 'hidden' : '' ?>><td colspan="7">No bookings found.</td></tr>
            </tbody>
        </table>
        </div>
        <p><a class="booking-button" href="booking.php">New Booking</a></p>
    </section>
    <section id="about" class="booking-card">
        <h2>About Us</h2>
        <p>Study Rooms Booking System helps university students find and reserve study rooms easily. Students can view available rooms, make reservations and manage their own bookings in one place.</p>
    </section>
</main>
<footer class="booking-footer">Study Rooms Booking System &copy; 2026</footer>
</body>
</html>
