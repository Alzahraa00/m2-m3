
<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['student_id'])) {
    header("Location: index.php");
    exit();
}

$studentId = (int) $_SESSION['student_id'];

$errors = [];
$successMessage = '';

$selectedRoomId = 0;
$bookingDate = '';
$startTime = '';
$durationHours = '';
$numStudents = '';
$selectedEquipment = [];
$notes = '';

// Get student information
$stmtStudent = $conn->prepare(
    "SELECT student_id, username AS full_name, email
     FROM students
     WHERE student_id = ?
     LIMIT 1"
);

$stmtStudent->bind_param("i", $studentId);
$stmtStudent->execute();

$studentResult = $stmtStudent->get_result();
$student = $studentResult->fetch_assoc();

$stmtStudent->close();

// Get available rooms
$rooms = [];

$roomsResult = $conn->query(
    "SELECT room_id, room_name, capacity, location, availability
     FROM rooms
     ORDER BY room_name"
);

if ($roomsResult) {
    while ($roomRow = $roomsResult->fetch_assoc()) {
        $rooms[] = $roomRow;
    }
}

// Process booking form
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $selectedRoomId = (int)($_POST['room_id'] ?? 0);
    $bookingDate = trim($_POST['booking_date'] ?? '');
    $startTime = trim($_POST['start_time'] ?? '');
    $durationHours = (int)($_POST['duration'] ?? 0);
    $numStudents = (int)($_POST['num_students'] ?? 0);

    $selectedEquipment = $_POST['equipment'] ?? [];
    $notes = trim($_POST['notes'] ?? '');

    // Validate inputs
    if ($selectedRoomId <= 0) {
        $errors[] = "Please select a room.";
    }

    if ($bookingDate === '') {
        $errors[] = "Please select a booking date.";
    } elseif ($bookingDate < date('Y-m-d')) {
        $errors[] = "Booking date cannot be in the past.";
    }

    if ($startTime === '') {
        $errors[] = "Please select a start time.";
    }

    if ($durationHours < 1 || $durationHours > 6) {
        $errors[] = "Duration must be between 1 and 6 hours.";
    }

    if ($numStudents < 1) {
        $errors[] = "Number of students must be at least 1.";
    }

    // Check room
    $room = null;

    if ($selectedRoomId > 0) {

        $stmtRoom = $conn->prepare(
            "SELECT room_id, room_name, capacity, availability
             FROM rooms
             WHERE room_id = ?"
        );

        $stmtRoom->bind_param("i", $selectedRoomId);
        $stmtRoom->execute();

        $roomResult = $stmtRoom->get_result();
        $room = $roomResult->fetch_assoc();

        $stmtRoom->close();

        if (!$room) {
            $errors[] = "Room not found.";
        } elseif (
            strtolower($room['availability']) === 'unavailable'
        ) {
            $errors[] = "This room is unavailable.";
        } elseif ($numStudents > (int)$room['capacity']) {
            $errors[] = "Number of students exceeds room capacity.";
        }
    }

    // Calculate end time
    $startTimestamp = false;
    $startTimeFormatted = '';
    $endTime = '';

    if ($bookingDate !== '' && $startTime !== '' && $durationHours >= 1 && $durationHours <= 6) {

        $startTimestamp = strtotime($bookingDate . ' ' . $startTime);

        if ($startTimestamp !== false) {

            $startTimeFormatted = date('H:i:s', $startTimestamp);

            $endTime = date(
                'H:i:s',
                $startTimestamp + ($durationHours * 3600)
            );

        } else {
            $errors[] = "Invalid booking time.";
        }
    }

    // Check for overlapping bookings
    if (empty($errors)) {

        $stmtCheck = $conn->prepare(
            "SELECT COUNT(*) AS total
             FROM bookings
             WHERE room_id = ?
             AND booking_date = ?
             AND status <> 'cancelled'
             AND start_time < ?
             AND end_time > ?"
        );

        $stmtCheck->bind_param(
            "isss",
            $selectedRoomId,
            $bookingDate,
            $endTime,
            $startTimeFormatted
        );

        $stmtCheck->execute();

        $checkResult = $stmtCheck->get_result();
        $checkRow = $checkResult->fetch_assoc();

        $stmtCheck->close();

        if ((int)$checkRow['total'] > 0) {
            $errors[] = "This room is already booked at this time.";
        }
    }

    // Save booking
    if (empty($errors)) {

        $allowedEquipment = [
            'Whiteboard',
            'Display Screen',
            'Power Sockets'
        ];

        $cleanEquipment = array_values(
            array_intersect($selectedEquipment, $allowedEquipment)
        );

        $equipmentText = !empty($cleanEquipment)
            ? implode(', ', $cleanEquipment)
            : null;

        $notesText = $notes !== '' ? $notes : null;

        $status = "confirmed";

        $stmtInsert = $conn->prepare(
            "INSERT INTO bookings
            (student_id, room_id, booking_date, start_time,
             end_time, status, equipment, notes)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
        );

        $stmtInsert->bind_param(
            "iissssss",
            $studentId,
            $selectedRoomId,
            $bookingDate,
            $startTimeFormatted,
            $endTime,
            $status,
            $equipmentText,
            $notesText
        );

        if ($stmtInsert->execute()) {

            $successMessage = "Booking confirmed successfully!";

            $selectedRoomId = 0;
            $bookingDate = '';
            $startTime = '';
            $durationHours = '';
            $numStudents = '';
            $selectedEquipment = [];
            $notes = '';

        } else {
            $errors[] = "Unable to save booking.";
        }

        $stmtInsert->close();
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Room Booking</title>

    <style>

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background-color: #F3EBDD;
            color: #172A46;
        }

        nav {
            background-color: #172A46;
            padding: 20px;
        }

        nav ul {
            list-style: none;
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 35px;
            margin: 0;
            padding: 0;
            flex-wrap: wrap;
        }

        nav a {
            color: #F3EBDD;
            text-decoration: none;
            font-weight: bold;
        }

        nav a:hover {
            color: white;
        }

        h1 {
            text-align: center;
            margin: 40px 0 30px;
            color: #172A46;
        }

        #booking-form {
            width: 90%;
            max-width: 650px;
            margin: 30px auto;
            padding: 30px;
            background-color: white;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }

        fieldset {
            border: 1px solid #DDD2C0;
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 20px;
        }

        legend {
            color: #172A46;
            font-size: 18px;
            font-weight: bold;
            padding: 0 10px;
        }

        label {
            display: block;
            font-weight: bold;
            margin-bottom: 8px;
        }

        input:not([type="checkbox"]),
        select,
        textarea {
            width: 100%;
            padding: 12px;
            margin: 5px 0 18px;
            border: 1px solid #DDD2C0;
            border-radius: 6px;
            font-size: 15px;
            font-family: Arial, sans-serif;
        }

        input:focus,
        select:focus,
        textarea:focus {
            outline: none;
            border-color: #172A46;
        }

        input[readonly] {
            background-color: #F8F4EC;
        }

        input[type="checkbox"] {
            accent-color: #172A46;
            margin-right: 8px;
        }

        .equipment-option {
            display: flex;
            align-items: center;
            font-weight: normal;
            margin: 12px 0;
        }

        button {
            background-color: #172A46;
            color: #F3EBDD;
            border: none;
            padding: 12px 25px;
            border-radius: 6px;
            cursor: pointer;
            font-size: 15px;
            margin-right: 10px;
        }

        button:hover {
            background-color: #263F60;
        }

        #form-feedback {
            width: 90%;
            max-width: 650px;
            margin: auto;
        }

        .booking-error {
            background-color: #FCE8E6;
            color: #A12B2B;
            padding: 12px 20px;
            border-radius: 8px;
            margin-bottom: 15px;
        }

        .booking-success {
            background-color: #E5F3E8;
            color: #28643A;
            padding: 12px 20px;
            border-radius: 8px;
            margin-bottom: 15px;
        }

        .footer {
            background-color: #172A46;
            color: #F3EBDD;
            text-align: center;
            padding: 15px;
            margin-top: 45px;
        }

        @media (max-width: 600px) {

            nav ul {
                gap: 15px;
            }

            #booking-form {
                padding: 18px;
            }
        }

    </style>
</head>

<body>

    <nav>
        <ul>
            <li><a href="/StudyRooms/page1.php">Home</a></li>
            <li><a href="/StudyRooms/study_rooms.php">Study Rooms</a></li>
            <li><a href="/StudyRooms/booking.php">Booking</a></li>
            <li><a href="/StudyRooms/mybookings.php">My Bookings</a></li>
            <li>
                 <a href="/StudyRooms/logout.php">Logout</a>
            </li>
        </ul>
    </nav>

    <h1>Booking Form</h1>

    <div id="form-feedback">

        <?php if (!empty($errors)): ?>
            <div class="booking-error">
                <ul>
                    <?php foreach ($errors as $error): ?>
                        <li>
                            <?php echo htmlspecialchars($error); ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <?php if ($successMessage !== ''): ?>
            <div class="booking-success">
                <?php echo htmlspecialchars($successMessage); ?>
            </div>
        <?php endif; ?>

    </div>

    <form id="booking-form" method="POST" action="booking.php">

        <fieldset>
            <legend>Student Information</legend>

            <label>Full Name</label>
            <input type="text"
                   value="<?php echo htmlspecialchars($student['full_name'] ?? ''); ?>"
                   readonly>

            <label>Student ID</label>
            <input type="text"
                   value="<?php echo htmlspecialchars((string)$studentId); ?>"
                   readonly>

            <label>University Email</label>
            <input type="email"
                   value="<?php echo htmlspecialchars($student['email'] ?? ''); ?>"
                   readonly>
        </fieldset>

        <fieldset>
            <legend>Booking Details</legend>

            <label for="room_id">Select Room</label>

            <select id="room_id" name="room_id" required>
                <option value="">-- Select Room --</option>

                <?php foreach ($rooms as $r): ?>
                    <option value="<?php echo (int)$r['room_id']; ?>"
                        <?php echo ((int)$r['room_id'] === $selectedRoomId) ? 'selected' : ''; ?>>

                        <?php echo htmlspecialchars($r['room_name']); ?>
                        (Capacity: <?php echo (int)$r['capacity']; ?>)

                    </option>
                <?php endforeach; ?>

            </select>

            <label for="booking_date">Date</label>
            <input type="date"
                   id="booking_date"
                   name="booking_date"
                   min="<?php echo date('Y-m-d'); ?>"
                   value="<?php echo htmlspecialchars($bookingDate); ?>"
                   required>

            <label for="start_time">Start Time</label>
            <input type="time"
                   id="start_time"
                   name="start_time"
                   value="<?php echo htmlspecialchars($startTime); ?>"
                   required>

            <label for="duration">Duration (Hours)</label>
            <input type="number"
                   id="duration"
                   name="duration"
                   min="1"
                   max="6"
                   value="<?php echo htmlspecialchars((string)$durationHours); ?>"
                   required>

            <label for="num_students">Number of Students</label>
            <input type="number"
                   id="num_students"
                   name="num_students"
                   min="1"
                   value="<?php echo htmlspecialchars((string)$numStudents); ?>"
                   required>

        </fieldset>

        <fieldset>
            <legend>Additional Requirements</legend>

            <label class="equipment-option">
                <input type="checkbox" name="equipment[]" value="Whiteboard"
                <?php echo in_array('Whiteboard', $selectedEquipment, true) ? 'checked' : ''; ?>>
                Whiteboard
            </label>

            <label class="equipment-option">
                <input type="checkbox" name="equipment[]" value="Display Screen"
                <?php echo in_array('Display Screen', $selectedEquipment, true) ? 'checked' : ''; ?>>
                Display Screen
            </label>

            <label class="equipment-option">
                <input type="checkbox" name="equipment[]" value="Power Sockets"
                <?php echo in_array('Power Sockets', $selectedEquipment, true) ? 'checked' : ''; ?>>
                Power Sockets
            </label>

            <label for="notes">Notes</label>
            <textarea id="notes"
                      name="notes"
                      rows="3"><?php echo htmlspecialchars($notes); ?></textarea>

        </fieldset>

        <button type="submit">Submit</button>
        <button type="reset">Reset</button>

    </form>

    <div class="footer">
        &copy; 2026 Study Room Booking System
    </div>

    <script src="booking.js"></script>

</body>
</html>
