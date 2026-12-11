<?php
session_start();
if (!isset($_SESSION['student_id'])) {
    header('Location: index.php'); exit;
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405); header('Allow: POST'); exit('POST required.');
}
$token = $_POST['csrf_token'] ?? '';
if (!is_string($token) || empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $token)) {
    http_response_code(403); exit('Invalid request.');
}
$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if (!$id) { http_response_code(400); exit('Invalid booking ID.'); }
require_once 'db.php';
$studentId = (int) $_SESSION['student_id'];
$stmt = $conn->prepare('DELETE FROM bookings WHERE booking_id = ? AND student_id = ?');
$stmt->bind_param('ii', $id, $studentId);
$stmt->execute();
$_SESSION['booking_notice'] = $stmt->affected_rows === 1 ? 'Booking deleted successfully.' : 'Booking not found or already deleted.';
header('Location: mybookings.php');
exit;
