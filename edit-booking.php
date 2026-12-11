<?php
session_start();
if (!isset($_SESSION['student_id'])) {
    header('Location: index.php'); exit;
}
require_once 'db.php';
function h($value) { return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8'); }
$studentId = (int) $_SESSION['student_id'];
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if (!$id) { http_response_code(400); exit('Invalid booking ID.'); }
$stmt = $conn->prepare('SELECT b.*, r.room_name FROM bookings b JOIN rooms r ON b.room_id = r.room_id WHERE b.booking_id = ? AND b.student_id = ?');
$stmt->bind_param('ii', $id, $studentId);
$stmt->execute();
$booking = $stmt->get_result()->fetch_assoc();
if (!$booking) { http_response_code(404); exit('Booking not found.'); }
if (empty($_SESSION['csrf_token'])) { $_SESSION['csrf_token'] = bin2hex(random_bytes(32)); }
$date = $booking['booking_date'];
$start = substr($booking['start_time'], 0, 5);
$end = substr($booking['end_time'], 0, 5);
$error = '';
function postText($key) { return isset($_POST[$key]) && is_string($_POST[$key]) ? trim($_POST[$key]) : ''; }
function minutes($time) { return (int) substr($time, 0, 2) * 60 + (int) substr($time, 3, 2); }
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $date = postText('booking_date');
    $start = postText('start_time');
    $end = postText('end_time');
    $token = postText('csrf_token');
    $validDate = preg_match('/^\d{4}-\d{2}-\d{2}$/D', $date) && checkdate((int) substr($date, 5, 2), (int) substr($date, 8, 2), (int) substr($date, 0, 4));
    $timePattern = '/^([01]\d|2[0-3]):[0-5]\d$/D';
    if (!hash_equals($_SESSION['csrf_token'], $token)) {
        $error = 'Invalid request. Reload the page and try again.';
    } elseif (!$validDate || $date < date('Y-m-d')) {
        $error = 'Choose a valid date, today or later.';
    } elseif (!preg_match($timePattern, $start) || !preg_match($timePattern, $end) || minutes($end) - minutes($start) < 60 || minutes($end) - minutes($start) > 360) {
        $error = 'Select a booking duration between 1 and 6 hours on the same day.';
    } else {
        $roomId = (int) $booking['room_id'];
        $check = $conn->prepare("SELECT booking_id FROM bookings WHERE room_id = ? AND booking_date = ? AND start_time < ? AND end_time > ? AND booking_id <> ? AND LOWER(COALESCE(status, 'Confirmed')) <> 'cancelled'");
        $check->bind_param('isssi', $roomId, $date, $end, $start, $id);
        $check->execute();
        if ($check->get_result()->num_rows > 0) {
            $error = 'This room is already booked during the selected time.';
        } else {
            $update = $conn->prepare('UPDATE bookings SET booking_date = ?, start_time = ?, end_time = ? WHERE booking_id = ? AND student_id = ?');
            $update->bind_param('sssii', $date, $start, $end, $id, $studentId);
            if ($update->execute()) {
                $_SESSION['booking_notice'] = 'Booking updated successfully.';
                header('Location: mybookings.php'); exit;
            }
            $error = 'Unable to update the booking.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Edit Booking</title><link rel="stylesheet" href="style.css"><script src="mybookings.js" defer></script>
</head>
<body class="bookings-page">
<nav class="site-nav" aria-label="Main navigation">
    <a href="page1.php">Home</a><a href="study_rooms.php">Study Rooms</a><a href="booking.php">Booking</a><a href="mybookings.php" aria-current="page">My Bookings</a><a href="mybookings.php#about">About Us</a><a href="logout.php">Logout</a>
</nav>
<main class="booking-container">
<section class="booking-card edit-card">
<h1>Edit Booking</h1>
<p>Room: <?= h($booking['room_name']) ?></p>
<form method="post" id="edit-form">
    <input type="hidden" name="csrf_token" value="<?= h($_SESSION['csrf_token']) ?>">
    <p id="form-error" class="form-error" role="alert" <?= $error === '' ? 'hidden' : '' ?>><?= h($error) ?></p>
    <label for="booking_date">Booking Date</label>
    <input type="date" id="booking_date" name="booking_date" min="<?= date('Y-m-d') ?>" value="<?= h($date) ?>" required>
    <label for="start_time">Start Time</label>
    <input type="time" id="start_time" name="start_time" value="<?= h($start) ?>" required>
    <label for="end_time">End Time</label>
    <input type="time" id="end_time" name="end_time" value="<?= h($end) ?>" required>
    <p id="duration-preview" aria-live="polite"></p>
    <button type="submit" class="booking-button">Save Changes</button>
    <a class="booking-button secondary" href="mybookings.php">Cancel</a>
</form>
</section>
</main>
<footer class="booking-footer">Study Rooms Booking System &copy; 2026</footer>
</body>
</html>
