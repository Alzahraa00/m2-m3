
<?php
session_start();

if (!isset($_SESSION['student_id'])) {
    header("Location: index.php");
    exit();
}

$username = $_SESSION['username'];
?>

<!DOCTYPE html>
<html>
<head>
    <title>Study Rooms - Dashboard</title>

    <style>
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
        }

        .logout {
            background-color: #F3EBDD;
            color: #172A46;
            padding: 10px 20px;
            text-decoration: none;
            border-radius: 6px;
        }

        .welcome {
            text-align: center;
            margin: 60px 0 40px;
        }

        .welcome h1 {
            font-size: 32px;
        }

        .welcome p {
            color: #666;
        }

        .container {
            display: flex;
            justify-content: center;
            flex-wrap: wrap;
            gap: 25px;
            padding: 20px;
        }

        .card {
            background-color: white;
            width: 230px;
            padding: 30px 20px;
            text-align: center;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }

        .card h3 {
            color: #172A46;
        }

        .card p {
            color: #777;
            min-height: 35px;
        }

        .card a {
            display: inline-block;
            background-color: #172A46;
            color: #F3EBDD;
            padding: 10px 20px;
            text-decoration: none;
            border-radius: 6px;
            margin-top: 10px;
        }

        .card a:hover {
            background-color: #263F60;
        }
    </style>
</head>

<body>

    <div class="navbar">
        <h2>Study Rooms</h2>
       
        <a href="logout.php" class="logout">Logout</a>
    </div>

    <div class="welcome">
        <h1>Welcome, <?php echo htmlspecialchars($username); ?>!</h1>
        <p>Choose a service to continue.</p>
    </div>

    <div class="container">

        <div class="card">
            <h3>Study Rooms</h3>
            <p>View available study rooms.</p>
            <a href="study_rooms.php">View Rooms</a>
        </div>

        <div class="card">
            <h3>Manage Rooms</h3>
            <p>Manage study room information.</p>
            <a href="manage-rooms.php">Manage Rooms</a>
        </div>

        <div class="card">
            <h3>Booking</h3>
            <p>Book a study room.</p>
            <a href="booking.php">Book Now</a>
        </div>

    </div>

</body>
</html>
