<?php
session_start();
require_once 'db_config.php';

// Ensure the user is logged in as a customer
if (!isset($_SESSION['user_id'])) {
    die("Access Denied: Please log in to complete your purchase transaction.");
}

$user_id = $_SESSION['user_id'];
$payment_msg = '';

// Check if there is an active item or room booking stored in session to charge
// Defaulting to Luwombo Chicken Rice Combo simulation total if empty (e.g., 35,000 UGX)
$amount_to_charge = isset($_SESSION['checkout_total']) ? floatval($_SESSION['checkout_total']) : 35000;
$service_description = isset($_SESSION['checkout_desc']) ? $_SESSION['checkout_desc'] : "Luwombo Chicken Rice Combo";

if (isset($_POST['execute_payment'])) {
    $payment_method = $_POST['payment_operator']; // MTN, AIRTEL, or CARD
    $account_identifier = '';
    $payment_status = 'failed';

    // Extract relevant billing details based on the input field filled by the customer
    if ($payment_method === 'CARD') {
        $account_identifier = trim($_POST['card_number']);
        $expiry = trim($_POST['card_expiry']);
        $cvv = trim($_POST['card_cvv']);
        
        // Match a standard 16 digit architecture string length verification
        if (strlen(str_replace(' ', '', $account_identifier)) === 16) {
            $payment_status = 'success';
        } else {
            $payment_msg = "<div class='alert error'>Transaction Terminated: Invalid Credit Card Account Architecture.</div>";
        }
    } else {
        // Mobile Money Processing Flow
        $account_identifier = trim($_POST['mm_phone']);
        $pin = trim($_POST['mm_pin']);
        
        if (strlen($account_identifier) >= 9) {
            $payment_status = 'success';
        } else {
            $payment_msg = "<div class='alert error'>Transaction Terminated: Invalid Telecom Identification String.</div>";
        }
    }

    // If simulated gateway authorizes the funds collection loop, insert structural rows
    if ($payment_status === 'success') {
        try {
            $pdo->beginTransaction();

            // Mask the account details for visual security in the database logs (e.g., XXXXXXX1234)
            $masked_reference = strtoupper($payment_method) . " (" . substr($account_identifier, -4) . ")";

            // If it's a food combo order, insert into orders table
            if (strpos(strtolower($service_description), 'combo') !== false || strpos(strtolower($service_description), 'rice') !== false) {
                // Fetch or assume a dynamic menu item ID (assuming ID 1 for runtime validation)
                $item_id = 1; 
                $quantity = 1;
                
                $order_stmt = $pdo->prepare("INSERT INTO orders (user_id, item_id, quantity, total_price, payment_method, account_reference, order_time) VALUES (?, ?, ?, ?, ?, ?, NOW())");
                $order_stmt->execute([$user_id, $item_id, $quantity, $amount_to_charge, $payment_method, $masked_reference]);
            } else {
                // Otherwise treat as a premium hotel room reservation row
                $room_id = 1; 
                $check_in = date('Y-m-d');
                $check_out = date('Y-m-d', strtotime('+1 day'));
                
                $book_stmt = $pdo->prepare("INSERT INTO bookings (user_id, room_id, check_in_date, check_out_date, total_amount, payment_method, account_reference, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, NOW())");
                $book_stmt->execute([$user_id, $room_id, $check_in, $check_out, $amount_to_charge, $payment_method, $masked_reference]);
            }

            $pdo->commit();
            $payment_msg = "
                <div class='alert success'>
                    <h3>Payment Processed Successfully!</h3>
                    <p><strong>Deducted:</strong> " . number_format($amount_to_charge) . " UGX</p>
                    <p><strong>Reference Identity:</strong> " . htmlspecialchars($masked_reference) . " cleared.</p>
                    <p>Transaction records sent to admin dashboard panel.</p>
                </div>";
        } catch (PDOException $e) {
            $pdo->rollBack();
            $payment_msg = "<div class='alert error'>Critical Core Banking System Error: " . $e->getMessage() . "</div>";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Secure Centralized Payment Gateway</title>
    <style>
        body { font-family: 'Segoe UI', Tahoma, Arial, sans-serif; background: #121212; color: #fff; padding: 30px; margin: 0; }
        .checkout-wrapper { max-width: 600px; margin: 0 auto; background: #1c1c1c; border-radius: 8px; border: 1px solid #333; overflow: hidden; }
        .gateway-header { background: #d4af37; padding: 20px; text-align: center; color: #111; }
        .gateway-header h2 { margin: 0; font-size: 20px; text-transform: uppercase; letter-spacing: 1px; }
        .gateway-body { padding: 25px; }
        .order-summary { background: #262626; padding: 15px; border-radius: 4px; margin-bottom: 25px; border-left: 4px solid #d4af37; }
        .method-selector { display: flex; gap: 10px; margin-bottom: 20px; }
        .method-option { flex: 1; text-align: center; padding: 12px; background: #262626; border: 2px solid #333; border-radius: 4px; cursor: pointer; font-weight: bold; font-size: 13px; }
        .method-option.active { border-color: #d4af37; color: #d4af37; background: #2d281a; }
        .input-group { margin-bottom: 15px; }
        label { display: block; margin-bottom: 6px; color: #aaa; font-size: 13px; }
        input[type="text"], input[type="password"], select { width: 100%; padding: 12px; background: #2a2a2a; border: 1px solid #444; color: #fff; border-radius: 4px; box-sizing: border-box; font-size: 15px; }
        .row-flex { display: flex; gap: 15px; }
        .btn-pay { width: 100%; padding: 15px; background: #d4af37; color: #111; font-weight: bold; border: none; border-radius: 4px; font-size: 16px; cursor: pointer; text-transform: uppercase; letter-spacing: 0.5px; margin-top: 15px; }
        .btn-pay:hover { background: #fff; }
        .alert { padding: 15px; border-radius: 4px; margin-bottom: 20px; line-height: 1.4; }
        .alert.success { background: #1b4332; border: 1px solid #2d6a4f; color: #75e6da; }
        .alert.error { background: #5c0f12; border: 1px solid #9b2226; color: #ffb3b3; }
        .hidden { display: none; }
    </style>
    <script>
        function togglePaymentFields(method) {
            document.querySelectorAll('.method-option').forEach(el => el.classList.remove('active'));
            document.getElementById('opt-' + method.toLowerCase()).classList.add('active');
            document.getElementById('payment_operator').value = method;

            if (method === 'CARD') {
                document.getElementById('card-fields').classList.remove('hidden');
                document.getElementById('mm-fields').classList.add('hidden');
            } else {
                document.getElementById('card-fields').classList.add('hidden');
                document.getElementById('mm-fields').classList.remove('hidden');
            }
        }
    </script>
</head>
<body>

<div class="checkout-wrapper">
    <div class="gateway-header">
        <h2>Secure Settlement Processing</h2>
    </div>
    
    <div class="gateway-body">
        <?php if (!empty($payment_msg)) echo $payment_msg; ?>

        <div class="order-summary">
            <span style="font-size:11px; text-transform:uppercase; color:#aaa; letter-spacing:0.5px;">Service Description</span>
            <div style="font-size:16px; font-weight:bold; margin: 4px 0 10px 0;"><?php echo htmlspecialchars($service_description); ?></div>
            <span style="font-size:11px; text-transform:uppercase; color:#aaa; letter-spacing:0.5px;">Amount Remitting</span>
            <div style="font-size:24px; font-weight:bold; color:#d4af37;"><?php echo number_format($amount_to_charge); ?> UGX</div>
        </div>

        <form action="checkout.php" method="POST">
            <input type="hidden" name="payment_operator" id="payment_operator" value="MTN">

            <label>Select Your Payment Channel:</label>
            <div class="method-selector">
                <div id="opt-mtn" class="method-option active" onclick="togglePaymentFields('MTN')">MTN Mobile Money</div>
                <div id="opt-airtel" class="method-option" onclick="togglePaymentFields('AIRTEL')">Airtel Money</div>
                <div id="opt-card" class="method-option" onclick="togglePaymentFields('CARD')">Credit/Debit Card</div>
            </div>

            <!-- CUSTOMER MOBILE MONEY INPUT FIELD -->
            <div id="mm-fields">
                <div class="input-group">
                    <label>Enter your Registered Mobile Contact Number:</label>
                    <input type="text" name="mm_phone" placeholder="e.g. 077XXXXXXX / 070XXXXXXX">
                </div>
                <div class="input-group">
                    <label>Enter Secure 4-Digit Mobile Wallet PIN:</label>
                    <input type="password" name="mm_pin" placeholder="••••" maxlength="4">
                </div>
            </div>

            <!-- CUSTOMER CREDIT CARD INPUT FIELDS -->
            <div id="card-fields" class="hidden">
                <div class="input-group">
                    <label>Cardholder Name:</label>
                    <input type="text" name="card_name" placeholder="As it appears on your card">
                </div>
                <div class="input-group">
                    <label>Enter 16-Digit Card Account Number:</label>
                    <input type="text" name="card_number" placeholder="4000 1234 5678 9010" maxlength="19">
                </div>
                <div class="row-flex">
                    <div class="input-group" style="flex:1;">
                        <label>Expiration Date:</label>
                        <input type="text" name="card_expiry" placeholder="MM/YY" maxlength="5">
                    </div>
                    <div class="input-group" style="flex:1;">
                        <label>Security Code (CVV):</label>
                        <input type="password" name="card_cvv" placeholder="123" maxlength="3">
                    </div>
                </div>
            </div>

            <button type="submit" name="execute_payment" class="btn-pay">Authorize Payment & Deduct Balance</button>
        </form>
    </div>
</div>

</body>
</html>