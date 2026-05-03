<?php
// C:\xampp\htdocs\peykol\process_reservation.php
include 'logic.php';

if (isset($_POST['submit_reservation'])) {
    $court_id = mysqli_real_escape_string($conn, $_POST['court_id']);
    $name = mysqli_real_escape_string($conn, $_POST['user_name']);
    $phone = mysqli_real_escape_string($conn, $_POST['user_phone']);
    $date = mysqli_real_escape_string($conn, $_POST['reserve_date']);
    $time = mysqli_real_escape_string($conn, $_POST['reserve_time']);
    $payment = mysqli_real_escape_string($conn, $_POST['payment_method']);

    // Get Court Info for the specific court being booked
    $court_res = mysqli_query($conn, "SELECT * FROM courts WHERE court_id = '$court_id'");
    $court = mysqli_fetch_assoc($court_res);
    $court_name = $court['court_name'];

    // Pricing Logic: Extracts the hour (e.g., "16:00" becomes 16)
    $hour = (int)explode(':', $time)[0];
    
    // If hour is 4PM (16:00) or later, use peak rate
    $total_price = ($hour >= 16) ? $court['peak_rate'] : $court['morning_rate'];

    // Insert into the reservations table
    $query = "INSERT INTO reservations (court_id, court_name, customer_name, phone, booking_date, time_slot, payment_method, total_price, status) 
              VALUES ('$court_id', '$court_name', '$name', '$phone', '$date', '$time', '$payment', '$total_price', 'Pending')";

    if (mysqli_query($conn, $query)) {
        // Redirect back to dashboard.php with the success status
        header("Location: dashboard.php?status=success");
        exit();
    } else {
        echo "Database Error: " . mysqli_error($conn);
    }
}
?>