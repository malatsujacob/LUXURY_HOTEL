<?php
require_once 'db_config.php';

// Fetch rooms
$rooms_stmt = $pdo->query("SELECT * FROM rooms WHERE status = 'available'");
$rooms = $rooms_stmt->fetchAll();

// Fetch menu items
$menu_stmt = $pdo->query("SELECT * FROM menu_items");
$menu_items = $menu_stmt->fetchAll();

$action_message = '';

// Handle Booking Submission
if (isset($_POST['book_room'])) {
    if (!isset($_SESSION['user_id'])) {
        header('Location: login.php');
        exit;
    }
    $user_id = $_SESSION['user_id'];
    $room_id = $_POST['room_id'];
    $check_in = $_POST['check_in_date'];
    $check_out = $_POST['check_out_date'];
    $payment_method = $_POST['payment_method'];

    $room_stmt = $pdo->prepare("SELECT price_per_night FROM rooms WHERE id = ?");
    $room_stmt->execute([$room_id]);
    $room = $room_stmt->fetch();
    
    $days = (strtotime($check_out) - strtotime($check_in)) / (60 * 60 * 24);
    if ($days <= 0) $days = 1; 
    $total_amount = $room['price_per_night'] * $days;

    $book_sql = $pdo->prepare("INSERT INTO bookings (user_id, room_id, check_in_date, check_out_date, total_amount, payment_method) VALUES (?, ?, ?, ?, ?, ?)");
    $book_sql->execute([$user_id, $room_id, $check_in, $check_out, $total_amount, $payment_method]);
    
    $update_room = $pdo->prepare("UPDATE rooms SET status = 'booked' WHERE id = ?");
    $update_room->execute([$room_id]);

    $action_message = "<script>alert('Booking successful! Total Deducted: " . number_format($total_amount) . " UGX via " . $payment_method . "'); window.location.href='index.php';</script>";
}

// Handle Food & Drink Order Submission
if (isset($_POST['order_menu'])) {
    if (!isset($_SESSION['user_id'])) {
        header('Location: login.php');
        exit;
    }
    $user_id = $_SESSION['user_id'];
    $item_id = $_POST['item_id'];
    $quantity = intval($_POST['quantity']);
    $payment_method = $_POST['payment_method'];

    $item_stmt = $pdo->prepare("SELECT price FROM menu_items WHERE id = ?");
    $item_stmt->execute([$item_id]);
    $item = $item_stmt->fetch();
    $total_price = $item['price'] * $quantity;

    $order_sql = $pdo->prepare("INSERT INTO orders (user_id, item_id, quantity, total_price, payment_method) VALUES (?, ?, ?, ?, ?)");
    $order_sql->execute([$user_id, $item_id, $quantity, $total_price, $payment_method]);

    $action_message = "<script>alert('Order placed successfully! Total Deducted: " . number_format($total_price) . " UGX via " . $payment_method . "'); window.location.href='index.php';</script>";
}

// Handle Client Feedback Submission
if (isset($_POST['submit_feedback'])) {
    if (!isset($_SESSION['user_id'])) {
        header('Location: login.php');
        exit;
    }
    $user_id = $_SESSION['user_id'];
    $comment = trim($_POST['comment']);

    if (!empty($comment)) {
        $feedback_stmt = $pdo->prepare("INSERT INTO feedback (user_id, comment) VALUES (?, ?)");
        $feedback_stmt->execute([$user_id, $comment]);
        $action_message = "<script>alert('Thank you for your report/comment!'); window.location.href='index.php';</script>";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>LUXURY_HOTEL - Welcome</title>
    <link rel="manifest" href="manifest.json">
    <meta name="theme-color" content="#111111">
    <style>
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; margin: 0; padding: 0; background: #fafafa; color: #333; }
        header { background: #111; color: #d4af37; padding: 20px; text-align: center; border-bottom: 3px solid #d4af37; }
        .contact-bar { background: #222; color: #bbb; font-size: 14px; text-align: center; padding: 8px 0; }
        .container { max-width: 1200px; margin: 20px auto; padding: 20px; }
        .navbar { display: flex; justify-content: space-between; align-items: center; background: white; padding: 15px 30px; box-shadow: 0 2px 5px rgba(0,0,0,0.05); }
        .navbar a { text-decoration: none; color: #333; font-weight: bold; margin-left: 20px; }
        .section-title { border-left: 5px solid #d4af37; padding-left: 10px; margin-top: 40px; color: #111; }
        .grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 25px; margin-top: 20px; }
        .card { background: white; border-radius: 8px; box-shadow: 0 4px 15px rgba(0,0,0,0.05); overflow: hidden; display: flex; flex-direction: column; justify-content: space-between; }
        .card img { width: 100%; height: 200px; object-fit: cover; }
        .card-content { padding: 20px; }
        .card-title { font-size: 20px; font-weight: bold; color: #111; margin-bottom: 10px; }
        .price-tag { font-size: 18px; color: #d4af37; font-weight: bold; margin-bottom: 15px; }
        .form-control { width: 100%; padding: 8px; margin: 6px 0; box-sizing: border-box; border: 1px solid #ccc; border-radius: 4px; }
        .btn { width: 100%; padding: 10px; background: #111; color: #d4af37; border: 1px solid #d4af37; border-radius: 4px; font-weight: bold; cursor: pointer; text-transform: uppercase; }
        .btn:hover { background: #d4af37; color: #111; }
        .feedback-box { background: white; padding: 30px; border-radius: 8px; box-shadow: 0 4px 15px rgba(0,0,0,0.05); margin-top: 40px; }
        .pwa-btn-container { text-align: center; margin: 20px 0; display: none; }
        .pwa-install-btn { background: #d4af37; color: #111; padding: 12px 25px; border: none; font-weight: bold; border-radius: 4px; cursor: pointer; font-size: 16px; }
        footer { background: #111; color: #777; text-align: center; padding: 20px; margin-top: 50px; font-size: 14px; }
    </style>
</head>
<body>
<?php if (!empty($action_message)) echo $action_message; ?>

<div class="contact-bar">
    📍 Address: <?php echo HOTEL_ADDRESS; ?> | 📞 Contacts: <?php echo HOTEL_CONTACT_1; ?>, <?php echo HOTEL_CONTACT_2; ?>
</div>

<div class="navbar">
    <div style="font-size: 24px; font-weight: bold; color: #111;">LUXURY<span style="color:#d4af37;">_HOTEL</span></div>
    <div>
        <a href="index.php">Home</a>
        <?php if (isset($_SESSION['user_id'])): ?>
            <span style="margin-left:20px; font-weight:normal;">Welcome, <strong><?php echo htmlspecialchars($_SESSION['full_name']); ?></strong></span>
            <?php if ($_SESSION['role'] === 'admin'): ?>
                <a href="admin_dashboard.php" style="color: red;">Admin Panel</a>
            <?php endif; ?>
            <a href="logout.php" style="color: gray;">Logout</a>
        <?php else: ?>
            <a href="login.php">Login</a>
            <a href="register.php">Register</a>
        <?php endif; ?>
    </div>
</div>

<div class="pwa-btn-container" id="installContainer">
    <button class="pwa-install-btn" id="installAppBtn">📥 Install LUXURY_HOTEL App to Desktop</button>
</div>

<div class="container">
    
    <h2 class="section-title">Available Premium Rooms & Suites</h2>
    <div class="grid">
        <?php if (count($rooms) > 0): ?>
            <?php foreach ($rooms as $room): 
                // Determine Live Image path based on database entry
                $live_room_img = htmlspecialchars($room['image_path']);
                if ($room['room_number'] == 101) { $live_room_img = 'https://images.unsplash.com/photo-1631049307264-da0ec9d70304?w=600'; }
                elseif ($room['room_number'] == 102) { $live_room_img = 'https://images.unsplash.com/photo-1582719508461-905c673771fd?w=600'; }
                elseif ($room['room_number'] == 103) { $live_room_img = 'https://images.unsplash.com/photo-1566665797739-1674de7a421a?w=600'; }
            ?>
                <div class="card">
                    <img src="<?php echo $live_room_img; ?>" onerror="this.src='https://images.unsplash.com/photo-1566073771259-6a8506099945?w=600'" alt="Room Image">
                    <div class="card-content">
                        <div class="card-title">Room No: <?php echo $room['room_number']; ?> — <?php echo htmlspecialchars($room['room_type']); ?></div>
                        <div class="price-tag"><?php echo number_format($room['price_per_night']); ?> <?php echo CURRENCY; ?> / Night</div>
                        
                        <form action="index.php" method="POST">
                            <input type="hidden" name="room_id" value="<?php echo $room['id']; ?>">
                            <label>Check-in Date:</label>
                            <input type="date" name="check_in_date" class="form-control" required min="<?php echo date('Y-m-d'); ?>">
                            <label>Check-out Date:</label>
                            <input type="date" name="check_out_date" class="form-control" required min="<?php echo date('Y-m-d', strtotime('+1 day')); ?>">
                            <label>Payment Operator:</label>
                            <select name="payment_method" class="form-control" required>
                                <option value="MTN MoMo">MTN MoMo (Uganda Shillings)</option>
                                <option value="Airtel Money">Airtel Money (Uganda Shillings)</option>
                                <option value="Credit Card">International Credit Card</option>
                            </select>
                            <button type="submit" name="book_room" class="btn">Confirm & Book Room</button>
                        </form>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <p>No rooms currently vacant. Check back later.</p>
        <?php endif; ?>
    </div>

    <h2 class="section-title">Delectable Food & Drinks Menu</h2>
    <div class="grid">
        <?php foreach ($menu_items as $item): ?>
            <div class="card">
                <img src="<?php echo htmlspecialchars($item['image_url']); ?>" alt="Menu Item">
                <div class="card-content">
                    <div class="card-title"><?php echo htmlspecialchars($item['item_name']); ?> <span style="font-size:12px; color:#999; text-transform:uppercase;">(<?php echo $item['category']; ?>)</span></div>
                    <div class="price-tag"><?php echo number_format($item['price']); ?> <?php echo CURRENCY; ?></div>
                    
                    <form action="index.php" method="POST">
                        <input type="hidden" name="item_id" value="<?php echo $item['id']; ?>">
                        <label>Quantity:</label>
                        <input type="number" name="quantity" class="form-control" value="1" min="1" max="20" required>
                        <label>Payment Operator:</label>
                        <select name="payment_method" class="form-control" required>
                            <option value="MTN MoMo">MTN MoMo</option>
                            <option value="Airtel Money">Airtel Money</option>
                            <option value="Credit Card">Credit Card</option>
                        </select>
                        <button type="submit" name="order_menu" class="btn">Place Order Instantly</button>
                    </form>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <div class="feedback-box">
        <h3>Submit System Report / Client Comments</h3>
        <form action="index.php" method="POST">
            <textarea name="comment" rows="5" class="form-control" placeholder="Write your compliments or issues directly to hotel administration..." required></textarea>
            <button type="submit" name="submit_feedback" class="btn" style="margin-top: 10px;">Send Feedback</button>
        </form>
    </div>

</div>

<footer>
    &copy; 2026 LUXURY_HOTEL - <?php echo HOTEL_ADDRESS; ?>. All Rights Reserved. Secure Transactions Managed in Local Currency (UGX).
</footer>

<script>
    if ('serviceWorker' in navigator) {
        window.addEventListener('load', () => {
            navigator.serviceWorker.register('sw.js')
            .then(reg => console.log('PWA Service Worker registered successfully.'))
            .catch(err => console.log('Service Worker registration failure:', err));
        });
    }

    // Capture install prompt event for desktop installer application banner
    let deferredPrompt;
    const installContainer = document.getElementById('installContainer');
    const installAppBtn = document.getElementById('installAppBtn');

    window.addEventListener('beforeinstallprompt', (e) => {
        e.preventDefault();
        deferredPrompt = e;
        installContainer.style.display = 'block';
    });

    installAppBtn.addEventListener('click', async () => {
        if (deferredPrompt) {
            deferredPrompt.prompt();
            const { outcome } = await deferredPrompt.userChoice;
            if (outcome === 'accepted') {
                console.log('User installed LUXURY_HOTEL on desktop shortcut.');
            }
            deferredPrompt = null;
            installContainer.style.display = 'none';
        }
    });

    window.addEventListener('appinstalled', () => {
        installContainer.style.display = 'none';
        console.log('LUXURY_HOTEL App settled on desktop successfully.');
    });
</script>
</body>
</html>