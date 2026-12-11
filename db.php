<?php

$conn = mysqli_connect(
    "localhost",
    "root",
    "",
    "study_rooms",
    3306
);

if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}

?>