<?php
session_start();
require_once 'db.php';

header('Content-Type: application/json; charset=UTF-8');

if (!isset($_SESSION['student_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$roomId = isset($_GET['room_id']) ? (int) $_GET['room_id'] : 0;
$date = trim($_GET['date'] ?? '');

if ($roomId <= 0 || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid room or date']);
    exit;
}

$bookedSlots = [];

if (isset($conn) && $conn instanceof mysqli) {
    $stmt = $conn->prepare("
        SELECT start_time, end_time
        FROM bookings
        WHERE room_id = ?
          AND booking_date = ?
          AND status <> 'cancelled'
        ORDER BY start_time ASC
    ");
    $stmt->bind_param('is', $roomId, $date);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $bookedSlots[] = $row;
    }
    $stmt->close();
} else {
    http_response_code(500);
    echo json_encode(['error' => 'Database connection not found']);
    exit;
}

$workingHours = [
    '08:00', '09:00', '10:00', '11:00', '12:00',
    '13:00', '14:00', '15:00', '16:00', '17:00',
    '18:00', '19:00', '20:00'
];

$availableTimes = [];
foreach ($workingHours as $slot) {
    $slotStart = strtotime($date . ' ' . $slot . ':00');
    $slotEnd = $slotStart + 3600;
    $isBooked = false;

    foreach ($bookedSlots as $booked) {
        $bStart = strtotime($date . ' ' . $booked['start_time']);
        $bEnd = strtotime($date . ' ' . $booked['end_time']);
        if ($slotStart < $bEnd && $slotEnd > $bStart) {
            $isBooked = true;
            break;
        }
    }

    if (!$isBooked) {
        $availableTimes[] = $slot;
    }
}

echo json_encode([
    'room_id' => $roomId,
    'date' => $date,
    'booked' => $bookedSlots,
    'available_times' => $availableTimes,
]);
?>