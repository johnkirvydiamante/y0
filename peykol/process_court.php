<?php
// check_slots.php
$conn = mysqli_connect("localhost", "root", "", "pickleyo_db");

$court_id = $_GET['court_id'] ?? '';
$date = $_GET['date'] ?? '';

$booked_slots = [];

if ($court_id && $date) {
    // We look for any reservation that isn't 'Cancelled'
    $query = "SELECT time_slot FROM reservations 
              WHERE court_id = '$court_id' 
              AND booking_date = '$date' 
              AND status != 'Cancelled'";
              
    $result = mysqli_query($conn, $query);
    
    while ($row = mysqli_fetch_assoc($result)) {
        $booked_slots[] = $row['time_slot'];
    }
}

// Send the list of booked times back to the JavaScript in index.php
header('Content-Type: application/json');
echo json_encode($booked_slots);
?>