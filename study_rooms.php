
<?php
session_start();

if (!isset($_SESSION['student_id'])) {
    header("Location: index.php");
    exit();
}

include 'db.php';

$search = $_GET['search'] ?? '';
$availability = $_GET['availability'] ?? 'all';

$sql = "SELECT * FROM rooms WHERE
        (room_name LIKE ? OR location LIKE ?)";

if ($availability != 'all') {
    $sql .= " AND availability = ?";
}

$stmt = mysqli_prepare($conn, $sql);

$searchValue = "%" . $search . "%";

if ($availability == 'all') {
    mysqli_stmt_bind_param(
        $stmt, "ss", $searchValue, $searchValue
    );
} else {
    mysqli_stmt_bind_param(
        $stmt, "sss",
        $searchValue, $searchValue, $availability
    );
}

mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Study Rooms</title>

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
            display: flex;
            justify-content: center;
            gap: 35px;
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

        h1, h2 {
            text-align: center;
            color: #172A46;
        }

        h1 {
            margin-top: 40px;
        }

        h2 {
            margin-top: 25px;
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

        table {
            width: 90%;
            margin: 25px auto;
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

        .manage-link {
            display: block;
            width: fit-content;
            margin: 30px auto;
            padding: 11px 22px;
            background-color: #172A46;
            color: #F3EBDD;
            text-decoration: none;
            border-radius: 6px;
        }

        .manage-link:hover {
            background-color: #263F60;
        }

        footer {
            background-color: #172A46;
            color: #F3EBDD;
            text-align: center;
            padding: 15px;
            margin-top: 45px;
        }
    </style>
</head>

<body>

<nav>
    <a href="page1.php">Home</a>
    <a href="study_rooms.php">Study Rooms</a>
    <a href="booking.php">Booking</a>
    <a href="mybookings.php">My Bookings</a>
    <a href="logout.php">Logout</a>
</nav>

<h1>Study Rooms</h1>

<h2>Available Study Rooms</h2>

<form method="GET" action="">

    <label>Search:</label>

    <input type="text" name="search"
    value="<?php echo htmlspecialchars($search); ?>"
    placeholder="Room name or location">

    <label>Availability:</label>

    <select name="availability">

        <option value="all">All Rooms</option>

        <option value="Available"
        <?php if ($availability == 'Available') echo 'selected'; ?>>
            Available
        </option>

        <option value="Booked"
        <?php if ($availability == 'Booked') echo 'selected'; ?>>
            Booked
        </option>

    </select>

    <button type="submit">Search</button>

</form>

<table>

    <tr>
        <th>Room ID</th>
        <th>Room Name</th>
        <th>Capacity</th>
        <th>Location</th>
        <th>Availability</th>
    </tr>

    <?php while ($room = mysqli_fetch_assoc($result)) { ?>

    <tr>

        <td><?php echo $room['room_id']; ?></td>

        <td><?php echo htmlspecialchars($room['room_name']); ?></td>

        <td><?php echo $room['capacity']; ?> Students</td>

        <td><?php echo htmlspecialchars($room['location']); ?></td>

        <td><?php echo htmlspecialchars($room['availability']); ?></td>

    </tr>

    <?php } ?>

</table>

<a href="manage-rooms.php" class="manage-link">
    Manage Rooms
</a>

<footer>
    Study Rooms Reservation System
</footer>

</body>
</html>

<?php
mysqli_stmt_close($stmt);
mysqli_close($conn);
?>
