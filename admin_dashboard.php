<?php
session_start();
require_once 'db_config.php';

// Enforce Access Control List (ACL)
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    die("Access Denied: Highly Encrypted Directory. Authorized Personnel Only.");
}

$admin_msg = '';

// 1. HANDLE ENCRYPTED KEY GATEWAY FOR VIEWING PRIVATE REPORTS
$authorized_view_feedback = false;
if (isset($_POST['verify_gateway'])) {
    $passkey = $_POST['gateway_key'];
    // System security passkey check
    if ($passkey === 'Jack.02.+ma') {
        $authorized_view_feedback = true;
    } else {
        $admin_msg = "<p style='color:red;'>Access Key Rejected. Access Denied.</p>";
    }
}

// 2. ACTION: ADD NEW ROOM WITH UPLOAD DIRECTLY FROM LAPTOP
if (isset($_POST['add_room'])) {
    $room_num = intval($_POST['room_number']);
    $room_type = trim($_POST['room_type']);
    $price = floatval($_POST['price']);
    
    // File upload logic
    $target_dir = "uploads/";
    $file_name = basename($_FILES["room_image"]["name"]);
    $target_file = $target_dir . time() . "_" . $file_name;

    if (move_uploaded_file($_FILES["room_image"]["tmp_name"], $target_file)) {
        try {
            $add_stmt = $pdo->prepare("INSERT INTO rooms (room_number, room_type, price_per_night, image_path) VALUES (?, ?, ?, ?)");
            $add_stmt->execute([$room_num, $room_type, $price, $target_file]);
            $admin_msg = "<p style='color:green;'>Room Added Successfully!</p>";
        } catch (PDOException $e) {
            $admin_msg = "<p style='color:red;'>Failed to insert room database logic: " . $e->getMessage() . "</p>";
        }
    } else {
        $admin_msg = "<p style='color:red;'>File Transfer Error. Verify 'uploads' directory permissions.</p>";
    }
}

// 3. ACTION: DELETE CUSTOMER COMMENT
if (isset($_GET['delete_feedback'])) {
    $f_id = intval($_GET['delete_feedback']);
    $del_stmt = $pdo->prepare("DELETE FROM feedback WHERE id = ?");
    $del_stmt->execute([$f_id]);
    $admin_msg = "<p style='color:green;'>Comment purged successfully.</p>";
}

// 4. ACTION: REGISTER NEW ADMIN
if (isset($_POST['register_admin'])) {
    $adm_name = trim($_POST['adm_name']);
    $adm_email = trim($_POST['adm_email']);
    $adm_pass = $_POST['adm_pass'];

    if (!empty($adm_name) && !empty($adm_email) && !empty($adm_pass)) {
        $hash = password_hash($adm_pass, PASSWORD_BCRYPT);
        try {
            $new_adm_stmt = $pdo->prepare("INSERT INTO users (full_name, email, password_hash, role) VALUES (?, ?, ?, 'admin')");
            $new_adm_stmt->execute([$adm_name, $adm_email, $hash]);
            $admin_msg = "<p style='color:green;'>New Admin Account Instantiated Successfully!</p>";
        } catch (PDOException $e) {
            $admin_msg = "<p style='color:red;'>Error creating admin account: " . $e->getMessage() . "</p>";
        }
    }
}

// =========================================================================
// FINANCIAL ACCOUNTING CALCULATIONS (IN UGX)
// =========================================================================
$today_bookings = $pdo->query("SELECT SUM(total_amount) AS total FROM bookings WHERE DATE(created_at) = CURDATE()")->fetch()['total'] ?? 0;
$today_orders = $pdo->query("SELECT SUM(total_price) AS total FROM orders WHERE DATE(order_time) = CURDATE()")->fetch()['total'] ?? 0;
$total_collected_today = $today_bookings + $today_orders;

$weekly_bookings = $pdo->query("SELECT SUM(total_amount) AS total FROM bookings WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)")->fetch()['total'] ?? 0;
$weekly_orders = $pdo->query("SELECT SUM(total_price) AS total FROM orders WHERE order_time >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)")->fetch()['total'] ?? 0;
$total_collected_weekly = $weekly_bookings + $weekly_orders;

// =========================================================================
// ADVANCED MASTER TRACKING: CLIENT BOOKINGS & FOOD/DRINK ORDERS
// =========================================================================

// Fetch all client room bookings safely matching existing schema columns
$bookings_query = $pdo->query("
    SELECT b.id, u.full_name, r.room_number, r.room_type, b.check_in_date, b.check_out_date, b.total_amount, b.payment_method, b.created_at 
    FROM bookings b
    JOIN users u ON b.user_id = u.id
    JOIN rooms r ON b.room_id = r.id
    ORDER BY b.created_at DESC
");
$all_bookings = $bookings_query->fetchAll();

// Fetch all client food/drink menu orders safely matching existing schema columns
$orders_query = $pdo->query("
    SELECT o.id, u.full_name, m.item_name, m.category, o.quantity, o.total_price, o.payment_method, o.order_time 
    FROM orders o
    JOIN users u ON o.user_id = u.id
    JOIN menu_items m ON o.item_id = m.id
    ORDER BY o.order_time DESC
");
$all_orders = $orders_query->fetchAll();

// Fetch feedback if encryption verification passes
$feedbacks = [];
if ($authorized_view_feedback) {
    $feedbacks = $pdo->query("SELECT f.id, f.comment, f.created_at, u.full_name, u.email FROM feedback f JOIN users u ON f.user_id = u.id ORDER BY f.created_at DESC")->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Control Terminal - LUXURY_HOTEL</title>
    <style>
        body { font-family: 'Segoe UI', Tahoma, Arial, sans-serif; background: #1a1a1a; color: #fff; margin:0; padding:20px; line-height: 1.5; }
        .dashboard-container { max-width: 1250px; margin: 0 auto; }
        .header-panel { display: flex; justify-content: space-between; align-items: center; border-bottom: 2px solid #d4af37; padding-bottom: 20px; }
        .financial-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-top: 20px; }
        .stat-card { background: #2a2a2a; padding: 25px; border-radius: 6px; border-left: 5px solid #d4af37; }
        .stat-card h3 { margin: 0; color: #aaa; font-size: 14px; text-transform: uppercase; letter-spacing: 1px; }
        .stat-card .amount { font-size: 32px; font-weight: bold; color: #d4af37; margin-top: 10px; }
        .management-section { background: #222; padding: 25px; border-radius: 6px; margin-top: 30px; box-shadow: 0 4px 10px rgba(0,0,0,0.3); }
        h2 { color: #d4af37; margin-top: 0; border-bottom: 1px solid #333; padding-bottom: 10px; }
        .form-row { margin-bottom: 15px; }
        label { display: block; margin-bottom: 5px; color: #ccc; }
        input[type="text"], input[type="number"], input[type="email"], input[type="password"], select, input[type="file"] { width: 100%; padding: 10px; background: #333; border: 1px solid #444; color: #fff; border-radius: 4px; box-sizing: border-box; font-size: 14px; }
        .btn-action { background: #d4af37; color: #111; padding: 12px 20px; border: none; font-weight: bold; border-radius: 4px; cursor: pointer; text-transform: uppercase; }
        .btn-action:hover { background: #fff; }
        
        .table-responsive { width: 100%; overflow-x: auto; margin-top: 15px; }
        table { width: 100%; border-collapse: collapse; background: #2a2a2a; text-align: left; font-size: 14px; }
        th, td { padding: 12px 15px; border-bottom: 1px solid #3d3d3d; }
        th { background: #111; color: #d4af37; text-transform: uppercase; font-size: 12px; letter-spacing: 0.5px; }
        tr:hover { background: #333; }
        .badge-food { background: #2e7d32; padding: 3px 8px; border-radius: 4px; font-size: 11px; text-transform: uppercase; }
        .badge-drink { background: #1565c0; padding: 3px 8px; border-radius: 4px; font-size: 11px; text-transform: uppercase; }
        
        .feedback-item { background: #333; padding: 15px; border-radius: 4px; margin-bottom: 10px; border-left: 3px solid #ff4444; display: flex; justify-content: space-between; align-items: center; }
        .delete-btn { background: #ff4444; color: white; padding: 6px 12px; text-decoration: none; border-radius: 4px; font-size: 13px; }
        .delete-btn:hover { background: #cc0000; }
    </style>
</head>
<body>
<div class="dashboard-container">
    <div class="header-panel">
        <div>
            <h1 style="margin:0; color:#d4af37;">LUXURY_HOTEL Control Terminal</h1>
            <p style="margin:5px 0 0 0; color:#aaa;">System Administrator: <strong><?php echo htmlspecialchars($_SESSION['full_name'] ?? 'Admin Panel'); ?></strong></p>
        </div>
        <a href="index.php" style="color:#fff; text-decoration:none; background:#444; padding:10px 15px; border-radius:4px;">Return To Website View</a>
    </div>

    <?php if(!empty($admin_msg)) echo $admin_msg; ?>

    <!-- FINANCIAL STATS -->
    <div class="financial-grid">
        <div class="stat-card">
            <h3>Revenue Collected Today</h3>
            <div class="amount"><?php echo number_format($total_collected_today); ?> UGX</div>
        </div>
        <div class="stat-card">
            <h3>7-Day Running Weekly Revenue</h3>
            <div class="amount"><?php echo number_format($total_collected_weekly); ?> UGX</div>
        </div>
    </div>

    <!-- LIVE ROOM BOOKING TRACKER -->
    <div class="management-section">
        <h2>Live Room Booking Tracker (Dates & Billings Logs)</h2>
        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>Customer Name</th>
                        <th>Room No. & Type</th>
                        <th>Check-In Date</th>
                        <th>Check-Out Date</th>
                        <th>Total Deducted</th>
                        <th>Payment Method Details</th>
                        <th>Transaction Time</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($all_bookings) > 0): ?>
                        <?php foreach ($all_bookings as $bk): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($bk['full_name']); ?></strong></td>
                                <td>Room <?php echo $bk['room_number']; ?> (<?php echo htmlspecialchars($bk['room_type']); ?>)</td>
                                <td style="color:#ffcc00; font-weight:bold;"><?php echo $bk['check_in_date']; ?></td>
                                <td style="color:#ff4444; font-weight:bold;"><?php echo $bk['check_out_date']; ?></td>
                                <td style="color:#d4af37; font-weight:bold;"><?php echo number_format($bk['total_amount']); ?> UGX</td>
                                <td style="font-family: monospace; color: #a29bfe; font-weight: bold;"><?php echo htmlspecialchars($bk['payment_method']); ?></td>
                                <td style="color:#888;"><?php echo $bk['created_at']; ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="7">No room reservation files recorded yet.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- CUSTOMER FOOD & DRINK ORDERS TRACKER -->
    <div class="management-section">
        <h2>Customer Food & Drink Orders Tracker (Exact Time Logs)</h2>
        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>Customer Name</th>
                        <th>Item Description</th>
                        <th>Type</th>
                        <th>Qty</th>
                        <th>Total Paid</th>
                        <th>Payment Method Details</th>
                        <th>Exact Order Time</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($all_orders) > 0): ?>
                        <?php foreach ($all_orders as $ord): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($ord['full_name']); ?></strong></td>
                                <td><?php echo htmlspecialchars($ord['item_name']); ?></td>
                                <td>
                                    <span class="<?php echo ($ord['category'] === 'eatable') ? 'badge-food' : 'badge-drink'; ?>">
                                        <?php echo strtoupper($ord['category']); ?>
                                    </span>
                                </td>
                                <td><?php echo $ord['quantity']; ?></td>
                                <td style="color:#d4af37; font-weight:bold;"><?php echo number_format($ord['total_price']); ?> UGX</td>
                                <td style="font-family: monospace; color: #a29bfe; font-weight: bold;"><?php echo htmlspecialchars($ord['payment_method']); ?></td>
                                <td style="color:#ffcc00; font-weight:bold;"><?php echo $ord['order_time']; ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="7">No menu culinary orders recorded yet.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- DECRYPTED CLIENT REPORTS & COMMENTS PANEL -->
    <div class="management-section">
        <h2>Highly Encrypted Client Feedback Module</h2>
        <?php if (!$authorized_view_feedback): ?>
            <p style="color: #ffcc00;">⚠️ Enter your administrative verification passkey to decrypt client reports/complaints.</p>
            <form action="admin_dashboard.php" method="POST" style="display: flex; gap: 15px;">
                <input type="password" name="gateway_key" placeholder="Enter Admin Encryption Key..." required style="max-width: 400px;">
                <button type="submit" name="verify_gateway" class="btn-action">Verify & Decrypt</button>
            </form>
        <?php else: ?>
            <p style="color: green;">🔓 Data Decrypted Successfully.</p>
            <?php if (count($feedbacks) > 0): ?>
                <?php foreach ($feedbacks as $fb): ?>
                    <div class="feedback-item">
                        <div>
                            <strong><?php echo htmlspecialchars($fb['full_name']); ?></strong> 
                            <span style="color:#d4af37;">(<?php echo htmlspecialchars($fb['email']); ?>)</span>
                            <br>
                            <span style="font-size: 11px; color: #ffcc00; font-weight:bold;">Reported on: <?php echo $fb['created_at']; ?></span>
                            <p style="margin: 8px 0 0 0; color: #eee; font-style: italic;">"<?php echo htmlspecialchars($fb['comment']); ?>"</p>
                        </div>
                        <a href="admin_dashboard.php?delete_feedback=<?php echo $fb['id']; ?>" class="delete-btn" onclick="return confirm('Permanently purge this comment from database?');">Purge Comment</a>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <p>No comments or system reports filed in the database.</p>
            <?php endif; ?>
        <?php endif; ?>
    </div>

    <!-- ADD ROOM INVENTORY MODULE -->
    <div class="management-section">
        <h2>Add Premium Room to Inventory</h2>
        <form action="admin_dashboard.php" method="POST" enctype="multipart/form-data">
            <div class="form-row">
                <label>Room Number:</label>
                <input type="number" name="room_number" placeholder="e.g. 104" required min="101">
            </div>
            <div class="form-row">
                <label>Room Classification / Type:</label>
                <input type="text" name="room_type" placeholder="e.g. Royal Twin Bed Suite" required>
            </div>
            <div class="form-row">
                <label>Price Per Night (UGX):</label>
                <input type="number" name="price" placeholder="e.g. 250000" required>
            </div>
            <div class="form-row">
                <label>Select Room Image File from Laptop Storage:</label>
                <input type="file" name="room_image" accept="image/*" required>
            </div>
            <button type="submit" name="add_room" class="btn-action">Publish Room Instantly</button>
        </form>
    </div>

    <!-- REGISTER NEW ADMIN -->
    <div class="management-section">
        <h2>Register New Administrator Account</h2>
        <form action="admin_dashboard.php" method="POST">
            <div class="form-row">
                <label>Full Legal Name:</label>
                <input type="text" name="adm_name" placeholder="Firstname Lastname" required>
            </div>
            <div class="form-row">
                <label>Corporate Email Address:</label>
                <input type="email" name="adm_email" placeholder="example@gmail.com" required>
            </div>
            <div class="form-row">
                <label>System Password:</label>
                <input type="password" name="adm_pass" placeholder="Secure Password string" required>
            </div>
            <button type="submit" name="register_admin" class="btn-action">Provision Admin Privileges</button>
        </form>
    </div>
</div>
</body>
</html>