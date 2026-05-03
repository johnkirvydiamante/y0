<?php
include 'logic.php';
session_start();

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $court_id = $_POST['court_id'];
    $name = mysqli_real_escape_string($conn, $_POST['customer_name']);
    $phone = mysqli_real_escape_string($conn, $_POST['phone']);
    $date = $_POST['booking_date'];
    $slot = $_POST['time_slot'];

    // Insert into your reservations table
    $query = "INSERT INTO reservations (court_id, customer_name, phone, booking_date, time_slot) 
              VALUES ('$court_id', '$name', '$phone', '$date', '$slot')";

    if (mysqli_query($conn, $query)) {
        echo "<script>alert('Reservation Confirmed for $name!'); window.location.href='dashboard.php';</script>";
    } else {
        echo "Error: " . mysqli_error($conn);
    }
}
?>