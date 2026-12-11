
<?php
session_start();

if (!isset($_SESSION['student_id'])) {
    header("Location: index.php");
    exit();
}

include 'db.php';

$message = "";

// INSERT, UPDATE or DELETE
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $action = $_POST['action'] ?? '';

    if ($action == 'delete') {
        $roomId = (int)($_POST['room_id'] ?? 0);

        $stmt = mysqli_prepare($conn, "DELETE FROM rooms WHERE room_id = ?");
        mysqli_stmt_bind_param($stmt, "i", $roomId);

        if (mysqli_stmt_execute($stmt)) {
            $message = "Room deleted successfully.";
        } else {
            $message = "Cannot delete this room. It may have bookings.";
        }

        mysqli_stmt_close($stmt);

    } else {
        $roomName = trim($_POST['room_name'] ?? '');
        $capacity = $_POST['capacity'] ?? '';
        $location = trim($_POST['location'] ?? '');
        $availability = $_POST['availability'] ?? '';

        if (
            $roomName == '' ||
            !filter_var($capacity, FILTER_VALIDATE_INT) ||
            $capacity < 1 ||
            $capacity > 100 ||
            $location == '' ||
            !in_array($availability, ['Available', 'Booked'])
        ) {
            $message = "Please enter valid room information.";

        } elseif ($action == 'add') {
            $stmt = mysqli_prepare(
                $conn,
                "INSERT INTO rooms
                (room_name, capacity, location, availability)
                VALUES (?, ?, ?, ?)"
            );

            mysqli_stmt_bind_param(
                $stmt, "siss",
                $roomName, $capacity, $location, $availability
            );

            if (mysqli_stmt_execute($stmt)) {
                $message = "Room added successfully.";
            } else {
                $message = "Error adding room.";
            }

            mysqli_stmt_close($stmt);

        } elseif ($action == 'update') {
            $roomId = (int)($_POST['room_id'] ?? 0);

            $stmt = mysqli_prepare(
                $conn,
                "UPDATE rooms
                 SET room_name = ?, capacity = ?,
                     location = ?, availability = ?
                 WHERE room_id = ?"
            );

            mysqli_stmt_bind_param(
                $stmt, "sissi",
                $roomName, $capacity, $location,
                $availability, $roomId
            );

            if (mysqli_stmt_execute($stmt)) {
                $message = "Room updated successfully.";
            } else {
                $message = "Error updating room.";
            }

            mysqli_stmt_close($stmt);
        }
    }
}

// Get room for editing
$editRoom = null;

if (isset($_GET['edit'])) {
    $roomId = (int)$_GET['edit'];

    $stmt = mysqli_prepare(
        $conn,
        "SELECT * FROM rooms WHERE room_id = ?"
    );

    mysqli_stmt_bind_param($stmt, "i", $roomId);
    mysqli_stmt_execute($stmt);

    $resultEdit = mysqli_stmt_get_result($stmt);
    $editRoom = mysqli_fetch_assoc($resultEdit);

    mysqli_stmt_close($stmt);
}

// Get all rooms
$result = mysqli_query($conn, "SELECT * FROM rooms ORDER BY room_id");
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Manage Rooms</title>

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

        .navbar {
            background-color: #172A46;
            color: #F3EBDD;
            padding: 20px 40px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .navbar h2 {
            margin: 0;
            color: #F3EBDD;
        }

        .back {
            background-color: #F3EBDD;
            color: #172A46;
            padding: 10px 20px;
            text-decoration: none;
            border-radius: 6px;
        }

        .back:hover {
            background-color: #DDD2C0;
        }

        h1, h2 {
            text-align: center;
            color: #172A46;
        }

        h1 {
            margin-top: 40px;
        }

        .message {
            text-align: center;
            color: #172A46;
            font-weight: bold;
            margin: 20px;
        }

        form {
            width: 90%;
            max-width: 500px;
            margin: 30px auto;
            padding: 25px;
            background-color: white;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }

        label {
            font-weight: bold;
        }

        input, select {
            width: 100%;
            padding: 12px;
            margin: 8px 0 18px;
            border: 1px solid #DDD2C0;
            border-radius: 6px;
            font-size: 15px;
        }

        input:focus, select:focus {
            outline: none;
            border-color: #172A46;
        }

        button {
            background-color: #172A46;
            color: #F3EBDD;
            border: none;
            padding: 11px 20px;
            border-radius: 6px;
            cursor: pointer;
            font-size: 15px;
        }

        button:hover {
            background-color: #263F60;
        }

        .cancel {
            color: #172A46;
            margin-left: 10px;
        }

        table {
            width: 90%;
            margin: 25px auto 50px;
            border-collapse: collapse;
            background-color: white;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }

        th {
            background-color: #172A46;
            color: #F3EBDD;
        }

        th, td {
            padding: 13px;
            text-align: center;
            border-bottom: 1px solid #DDD2C0;
        }

        tr:hover {
            background-color: #F8F4EC;
        }

        td a {
            display: inline-block;
            padding: 9px 15px;
            margin: 3px;
            background-color: #F3EBDD;
            color: #172A46;
            border-radius: 6px;
            text-decoration: none;
        }

        td a:hover {
            background-color: #DDD2C0;
        }

        td form {
            width: auto;
            margin: 0;
            padding: 0;
            display: inline;
            background: transparent;
            box-shadow: none;
        }

        td button {
            background-color: #172A46;
            padding: 9px 15px;
        }

        .footer {
            background-color: #172A46;
            color: #F3EBDD;
            text-align: center;
            padding: 15px;
            margin-top: 40px;
        }
    </style>
</head>

<body>

    <div class="navbar">
        <h2>Study Rooms</h2>
        <a href="page1.php" class="back">Dashboard</a>
    </div>

    <h1>Manage Study Rooms</h1>

    <p class="message">
        <?php echo htmlspecialchars($message); ?>
    </p>

    <h2>
        <?php echo $editRoom ? "Edit Room" : "Add New Room"; ?>
    </h2>

    <form method="POST" action="">

        <input type="hidden" name="action"
        value="<?php echo $editRoom ? 'update' : 'add'; ?>">

        <?php if ($editRoom) { ?>
            <input type="hidden" name="room_id"
            value="<?php echo $editRoom['room_id']; ?>">
        <?php } ?>

        <label>Room Name:</label>
        <input type="text" name="room_name" required
        value="<?php echo htmlspecialchars($editRoom['room_name'] ?? ''); ?>">

        <label>Capacity:</label>
        <input type="number" name="capacity"
        min="1" max="100" required
        value="<?php echo $editRoom['capacity'] ?? ''; ?>">

        <label>Location:</label>
        <input type="text" name="location" required
        value="<?php echo htmlspecialchars($editRoom['location'] ?? ''); ?>">

        <label>Availability:</label>
        <select name="availability" required>

            <option value="Available"
            <?php if (($editRoom['availability'] ?? '') == 'Available') echo 'selected'; ?>>
                Available
            </option>

            <option value="Booked"
            <?php if (($editRoom['availability'] ?? '') == 'Booked') echo 'selected'; ?>>
                Booked
            </option>

        </select>

        <button type="submit">
            <?php echo $editRoom ? "Update Room" : "Add Room"; ?>
        </button>

        <?php if ($editRoom) { ?>
            <a href="manage-rooms.php" class="cancel">Cancel</a>
        <?php } ?>

    </form>

    <h2>All Rooms</h2>

    <table>
        <tr>
            <th>ID</th>
            <th>Room Name</th>
            <th>Capacity</th>
            <th>Location</th>
            <th>Availability</th>
            <th>Actions</th>
        </tr>

        <?php while ($room = mysqli_fetch_assoc($result)) { ?>

        <tr>
            <td><?php echo $room['room_id']; ?></td>

            <td><?php echo htmlspecialchars($room['room_name']); ?></td>

            <td><?php echo $room['capacity']; ?></td>

            <td><?php echo htmlspecialchars($room['location']); ?></td>

            <td><?php echo htmlspecialchars($room['availability']); ?></td>

            <td>
                <a href="manage-rooms.php?edit=<?php echo $room['room_id']; ?>">
                    Edit
                </a>

                <form method="POST" action=""
                onsubmit="return confirm('Delete this room?');">

                    <input type="hidden" name="action" value="delete">

                    <input type="hidden" name="room_id"
                    value="<?php echo $room['room_id']; ?>">

                    <button type="submit">Delete</button>

                </form>
            </td>
        </tr>

        <?php } ?>

    </table>

    <div class="footer">
        Study Rooms Reservation System
    </div>

</body>
</html>

<?php mysqli_close($conn); ?>
