<?php
// logic.php
// 1. DATABASE CONNECTION
// Connects to your database 'pickleyo_db'
$conn = mysqli_connect("localhost", "root", "", "pickleyo_db");

if (!$conn) { 
    die("Connection failed: " . mysqli_connect_error()); 
}

/**
 * 2. ADMIN ACTIONS (Status Updates)
 * Handles the 'Mark as Completed' action from the dashboard
 * Updating the status to 'Completed' triggers revenue calculation and frees the time slot
 */
if (isset($_GET['action']) && $_GET['action'] == 'complete' && isset($_GET['id'])) {
    $id = mysqli_real_escape_string($conn, $_GET['id']);
    
    // Update the row status to 'Completed'
    $update_query = "UPDATE reservations SET status = 'Completed' WHERE id = '$id'";
    
    if (mysqli_query($conn, $update_query)) {
        // Redirect back to the bookings view with a success status
        header("Location: admin_dashboard.php?view=bookings&status=updated");
        exit();
    }
}

/**
 * 3. REVENUE LOGIC
 * Sums total_price for all bookings marked as 'Completed'
 */
function getTodayRevenue($conn) {
    // Calculates total revenue from finished sessions
    $query = "SELECT SUM(total_price) as total FROM reservations WHERE status = 'Completed'";
    $result = mysqli_query($conn, $query);
    $row = mysqli_fetch_assoc($result);
    return $row['total'] ?? 0;
}

/**
 * 4. FACILITY LOGIC
 * Fetches general information about the facility from 'facility_info'
 */
function getFacility($conn) {
    $res = mysqli_query($conn, "SELECT * FROM facility_info LIMIT 1");
    if ($res && mysqli_num_rows($res) > 0) {
        return mysqli_fetch_assoc($res);
    }
    // Fallback default values if the table is empty
    return [
        'facility_name' => 'PICKLE YO!', 
        'full_address' => 'Kamagayan, Cebu City'
    ];
}

/**
 * 5. COURT LOGIC
 * Fetches all courts from the 'courts' table for the user-side grid
 */
function getCourts($conn) {
    $query = "SELECT * FROM courts";
    $result = mysqli_query($conn, $query);
    if (!$result) { 
        die("SQL Error in getCourts: " . mysqli_error($conn)); 
    }
    return $result;
}

/**
 * 6. RESERVATION FETCHING
 * Used in the Admin Dashboard to list all bookings for management
 */
function getReservations($conn) {
    $query = "SELECT r.*, c.court_name as live_court_name 
              FROM reservations r 
              LEFT JOIN courts c ON r.court_id = c.court_id 
              ORDER BY r.booking_date DESC, r.time_slot DESC";
    $result = mysqli_query($conn, $query);
    if (!$result) { 
        die("SQL Error in getReservations: " . mysqli_error($conn)); 
    }
    return $result;
}

/**
 * 7. DASHBOARD STAT COUNTERS
 * Functions to provide data for Overview cards
 */
function getTotalBookings($conn) {
    $result = mysqli_query($conn, "SELECT COUNT(*) as total FROM reservations");
    $row = mysqli_fetch_assoc($result);
    return $row['total'] ?? 0;
}

function getActiveCourts($conn) {
    $result = mysqli_query($conn, "SELECT COUNT(*) as total FROM courts");
    $row = mysqli_fetch_assoc($result);
    return $row['total'] ?? 0;
}

/**
 * 8. UTILITY FUNCTIONS
 * Formats numbers into Philippine Peso currency strings
 */
function formatPHP($price) {
    return "₱" . number_format($price, 0);
}
?>