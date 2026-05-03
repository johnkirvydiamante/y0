<?php
// check_slots.php
include 'logic.php';

$court_id = $_GET['court_id'] ?? '';
$date = $_GET['date'] ?? '';

$booked_slots = [];

if ($court_id && $date) {
    /** 
     * THE LOGIC:
     * This query finds all reservations that are NOT 'Completed' and NOT 'Cancelled'.
     * This means 'Pending', 'Seen', and 'Confirmed' bookings will STAY BLOCKED.
     * Only when you click 'Mark as Completed' in the admin will the slot disappear from this list.
     */
    $query = "SELECT time_slot FROM reservations 
              WHERE court_id = '$court_id' 
              AND booking_date = '$date' 
              AND status NOT IN ('Completed', 'Cancelled')";
              
    $result = mysqli_query($conn, $query);
    
    while ($row = mysqli_fetch_assoc($result)) {
        $booked_slots[] = $row['time_slot'];
    }
}

header('Content-Type: application/json');
echo json_encode($booked_slots);
?>