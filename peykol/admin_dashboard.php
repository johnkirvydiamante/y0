<?php 
session_start();
include 'logic.php'; 

// Security Check
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: index.php");
    exit();
}

/** 
 * Check Current View
 */
$is_bookings_view = (isset($_GET['view']) && $_GET['view'] == 'bookings');

/** 
 * Reset Notifications:
 * Marking all 'Pending' as 'Seen' when the Bookings tab is clicked.
 */
if ($is_bookings_view) {
    $reset_notif = "UPDATE reservations SET status = 'Seen' WHERE status = 'Pending'";
    mysqli_query($conn, $reset_notif);
}

// Stats for the Overview Cards (from logic.php)
$totalBookings = getTotalBookings($conn);
$activeCourts = getActiveCourts($conn);
$todayRevenue = getTodayRevenue($conn);

// Fetch all reservations for the table
$result = getReservations($conn);

/** 
 * Badge Count Logic:
 */
$pending_count = 0;
$pending_query = "SELECT COUNT(*) as total FROM reservations WHERE status = 'Pending'";
$p_res = mysqli_query($conn, $pending_query);
if($p_res) {
    $p_row = mysqli_fetch_assoc($p_res);
    $pending_count = $p_row['total'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin Panel | PICKLE YO!</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #00a884; 
            --primary-light: #f0fdfa;
            --dark: #0f172a;
            --text-muted: #64748b;
            --bg-body: #f8fafc;
            --sidebar-width: 280px;
        }

        body {
            background: var(--bg-body);
            color: var(--dark);
            font-family: 'Plus Jakarta Sans', sans-serif;
            margin: 0;
            display: flex;
            min-height: 100vh;
        }

        aside {
            width: var(--sidebar-width);
            background: #fff;
            border-right: 1px solid #e2e8f0;
            display: flex;
            flex-direction: column;
            position: fixed;
            height: 100vh;
        }

        .sidebar-header { padding: 30px 25px; font-weight: 800; font-size: 1.4rem; display: flex; align-items: center; gap: 10px; }
        .sidebar-header span { color: var(--primary); }

        nav { padding: 10px 15px; flex-grow: 1; }
        nav a { display: flex; align-items: center; justify-content: space-between; padding: 12px 15px; color: var(--text-muted); text-decoration: none; font-weight: 600; border-radius: 12px; margin-bottom: 5px; transition: 0.2s; font-size: 0.95rem; }
        nav a.active { background: var(--primary-light); color: var(--primary); }
        nav a:hover:not(.active) { background: #f1f5f9; color: var(--dark); }

        .notif-badge { background: #ff4d4d; color: white; font-size: 0.7rem; font-weight: 800; padding: 2px 8px; border-radius: 20px; line-height: 1; }

        main { margin-left: var(--sidebar-width); flex-grow: 1; padding: 40px 50px; }

        .header-main { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 35px; }
        .header-main h1 { font-weight: 800; font-size: 1.8rem; margin: 0; }

        /* Stat Cards */
        .stats-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 25px; margin-bottom: 40px; }
        .stat-card { background: white; padding: 25px; border-radius: 20px; border: 1px solid #e2e8f0; box-shadow: 0 4px 15px rgba(0,0,0,0.02); }
        .stat-label { color: var(--text-muted); font-size: 0.75rem; font-weight: 800; text-transform: uppercase; letter-spacing: 1px; }
        .stat-value { font-size: 2.2rem; font-weight: 800; margin-top: 10px; display: block; }
        .revenue-text { color: var(--primary); }

        .table-container { background: #fff; border-radius: 24px; border: 1px solid #e2e8f0; overflow: hidden; box-shadow: 0 4px 15px rgba(0,0,0,0.02); }
        table { width: 100%; border-collapse: collapse; text-align: left; }
        th { background: #f8fafc; padding: 18px 25px; color: var(--text-muted); font-weight: 700; font-size: 0.85rem; text-transform: uppercase; border-bottom: 1px solid #e2e8f0; }
        td { padding: 18px 25px; border-bottom: 1px solid #f1f5f9; font-size: 0.95rem; }

        .clickable-row { cursor: pointer; transition: 0.2s; }
        .clickable-row:hover { background: #f8fafc; }

        .status-badge { padding: 6px 12px; border-radius: 10px; font-weight: 700; font-size: 0.75rem; }
        .status-completed { background: #dcfce7; color: #15803d; }
        .status-pending { background: #fef3c7; color: #b45309; }
        .status-seen { background: #f1f5f9; color: #64748b; }

        .modal { display: none; position: fixed; z-index: 1000; left: 0; top: 0; width: 100%; height: 100%; background: rgba(15, 23, 42, 0.4); backdrop-filter: blur(4px); align-items: center; justify-content: center; }
        .modal-content { background: white; padding: 40px; border-radius: 24px; width: 90%; max-width: 500px; box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1); }
        .detail-item { margin-bottom: 20px; }
        .detail-item label { display: block; color: var(--text-muted); font-size: 0.75rem; font-weight: 800; text-transform: uppercase; margin-bottom: 5px; }
        .detail-item p { margin: 0; font-weight: 700; font-size: 1.1rem; }
        
        .btn-close { background: #f1f5f9; color: var(--dark); border: none; padding: 12px; width: 100%; border-radius: 12px; font-weight: 700; cursor: pointer; margin-top: 20px; transition: 0.2s; }
        .btn-complete { background: var(--primary); color: white; border: none; padding: 12px; width: 100%; border-radius: 12px; font-weight: 700; cursor: pointer; margin-top: 10px; transition: 0.2s; }

        .sidebar-footer { padding: 20px; border-top: 1px solid #f1f5f9; }
        .btn-logout-sidebar { display: flex; align-items: center; width: 100%; padding: 12px 15px; color: #ef4444; text-decoration: none; font-weight: 700; border-radius: 12px; transition: 0.2s; }
    </style>
</head>
<body>

    <aside>
        <div class="sidebar-header">PICKLE <span>YO!</span></div>
        <nav>
            <a href="admin_dashboard.php" class="<?php echo !$is_bookings_view ? 'active' : ''; ?>">Overview</a>
            <a href="admin_dashboard.php?view=bookings" class="<?php echo $is_bookings_view ? 'active' : ''; ?>">
                Bookings
                <?php if($pending_count > 0): ?>
                    <span class="notif-badge"><?php echo $pending_count; ?></span>
                <?php endif; ?>
            </a>
            <a href="#">Court Management</a>
            <a href="index.php">View Website</a>
        </nav>
        <div class="sidebar-footer">
            <a href="logout.php" class="btn-logout-sidebar">Logout</a>
        </div>
    </aside>

    <main>
        <!-- Header section updated to include subtitle and button from image_0bbeb9.png -->
        <div class="header-main">
            <div>
                <h1>Dashboard</h1>
                <p style="margin: 5px 0 0; color: var(--text-muted); font-size: 0.95rem;">Manage your facility and reservations.</p>
            </div>
            <a href="add_reservation.php" style="background: var(--primary); color: white; text-decoration: none; padding: 12px 24px; border-radius: 12px; font-weight: 700; font-size: 0.9rem;">+ New Reservation</a>
        </div>

        <?php if(!$is_bookings_view): ?>
        <!-- Stats Cards Grid (Only shows on Overview) -->
        <div class="stats-grid">
            <div class="stat-card">
                <span class="stat-label">Total Bookings</span>
                <span class="stat-value"><?php echo $totalBookings; ?></span>
            </div>
            <div class="stat-card">
                <span class="stat-label">Active Courts</span>
                <span class="stat-value"><?php echo $activeCourts; ?></span>
            </div>
            <div class="stat-card">
                <span class="stat-label">Today's Revenue</span>
                <span class="stat-value revenue-text"><?php echo formatPHP($todayRevenue); ?></span>
            </div>
        </div>
        <?php endif; ?>

        <?php if($is_bookings_view): ?>
        <!-- Customers Table (Only shows on Bookings View) -->
        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>Customer</th>
                        <th>Court</th>
                        <th>Status</th>
                        <th>Date & Time</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($row = mysqli_fetch_assoc($result)): ?>
                    <tr class="clickable-row" onclick='showDetails(<?php echo json_encode($row); ?>)'>
                        <td>
                            <div style="font-weight: 700;"><?php echo htmlspecialchars($row['customer_name']); ?></div>
                            <div style="font-size: 0.8rem; color: var(--text-muted);"><?php echo htmlspecialchars($row['phone']); ?></div>
                        </td>
                        <td>
                            <span style="font-weight: 600; color: var(--dark);">
                                <?php echo ($row['court_id'] == 2) ? "Exclusive Court" : "Court 1"; ?>
                            </span>
                        </td>
                        <td>
                            <?php 
                                $badgeClass = 'status-pending';
                                if($row['status'] == 'Completed') $badgeClass = 'status-completed';
                                if($row['status'] == 'Seen') $badgeClass = 'status-seen';
                            ?>
                            <span class="status-badge <?php echo $badgeClass; ?>">
                                <?php echo strtoupper(htmlspecialchars($row['status'])); ?>
                            </span>
                        </td>
                        <td style="color: var(--text-muted);">
                            <div style="font-weight: 600; color: var(--dark);">
                                <?php echo date('M d, Y', strtotime($row['booking_date'])); ?>
                            </div>
                            <div style="font-size: 0.85rem;">
                                <?php echo htmlspecialchars($row['time_slot']); ?>
                            </div>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </main>

    <!-- Modal and Scripts -->
    <div id="detailsModal" class="modal">
        <div class="modal-content">
            <h2 style="margin-top: 0; margin-bottom: 30px; font-weight: 800; color: var(--primary);">Booking Information</h2>
            <div class="detail-item"><label>Customer</label><p id="det-name"></p></div>
            <div class="detail-item"><label>Court Reserved</label><p id="det-court" style="color: var(--primary);"></p></div>
            <div class="detail-item"><label>Schedule</label><p id="det-schedule"></p></div>
            <div class="detail-item"><label>Current Status</label><p id="det-status"></p></div>
            
            <button class="btn-close" onclick="closeModal()">Close</button>
            <button class="btn-complete" onclick="markAsComplete()">Mark as Completed</button>
        </div>
    </div>

    <script>
        let currentBookingId = null;

        function showDetails(data) {
            currentBookingId = data.id; 
            document.getElementById('det-name').innerText = data.customer_name;
            let courtDisplay = (data.court_id == 2) ? "Exclusive Court" : "Court 1";
            document.getElementById('det-court').innerText = courtDisplay; 
            document.getElementById('det-schedule').innerText = data.booking_date + " | " + data.time_slot;
            document.getElementById('det-status').innerText = data.status.toUpperCase();
            document.getElementById('detailsModal').style.display = 'flex';
        }

        function markAsComplete() {
            if(confirm("Confirm booking completion?")) {
                window.location.href = "logic.php?action=complete&id=" + currentBookingId;
            }
        }

        function closeModal() { 
            document.getElementById('detailsModal').style.display = 'none'; 
        }
    </script>
</body>
</html>