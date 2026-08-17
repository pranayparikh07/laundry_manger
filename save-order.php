<?php
require_once 'db.php';

header('Content-Type: application/json');

// Ensure only authenticated users can save orders
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized access. Session expired.']);
    exit;
}

$operator_id = $_SESSION['user_id'];

// Get raw input stream
$rawInput = file_get_contents('php://input');
$data = json_decode($rawInput, true);

if (!$data) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid JSON input data.']);
    exit;
}

// Extract variables
$customer_id     = intval($data['customer_id'] ?? 0);
$order_type      = $data['order_type'] ?? 'piece';
$due_date        = $data['due_date'] ?? '';
$notes           = trim($data['notes'] ?? '');
$internal_notes  = trim($data['internal_notes'] ?? '');
$home_delivery   = intval($data['home_delivery'] ?? 0);
$send_sms        = intval($data['send_sms'] ?? 0);
$send_email      = intval($data['send_email'] ?? 0);
$print_tags      = intval($data['print_tags'] ?? 0);
$express_service = intval($data['express_service'] ?? 0);

$subtotal        = floatval($data['subtotal'] ?? 0);
$tax_rate        = floatval($data['tax_rate'] ?? 0);
$tax_amount      = floatval($data['tax_amount'] ?? 0);
$discount_type   = $data['discount_type'] ?? 'flat';
$discount_value  = floatval($data['discount_value'] ?? 0);
$discount_amount = floatval($data['discount_amount'] ?? 0);
$grand_total     = floatval($data['grand_total'] ?? 0);
$advance_paid    = floatval($data['advance_paid'] ?? 0);
$balance_due     = floatval($data['balance_due'] ?? 0);
$payment_method  = $data['payment_method'] ?? 'Cash';

$items           = $data['items'] ?? [];
$top_ups         = $data['top_ups'] ?? [];

// Validate fields
if ($customer_id <= 0 || empty($items)) {
    echo json_encode(['status' => 'error', 'message' => 'Missing customer selection or cart items list.']);
    exit;
}

$pdo->beginTransaction();

try {
    // 1. Generate sequential order number (T7100 + next ID)
    $stmt_seq = $pdo->query("SELECT MAX(id) as max_id FROM orders");
    $max_id = intval($stmt_seq->fetch()['max_id'] ?? 0);
    $order_number = 'T' . (7108 + ($max_id > 0 ? ($max_id) : 0)); // Ensure screenshot matches sequence

    // 2. Insert order header
    $stmt_ord = $pdo->prepare("INSERT INTO orders (
        order_number, customer_id, user_id, order_type, order_date, due_date, status, 
        subtotal, tax_rate, tax_amount, discount_type, discount_value, discount_amount, 
        grand_total, advance_paid, balance_due, notes, home_delivery, send_sms, 
        send_email, print_tags, express_service
    ) VALUES (
        ?, ?, ?, ?, CURDATE(), ?, 'Pending', 
        ?, ?, ?, ?, ?, ?, 
        ?, ?, ?, ?, ?, ?, 
        ?, ?, ?
    )");
    
    $stmt_ord->execute([
        $order_number, $customer_id, $operator_id, $order_type, $due_date,
        $subtotal, $tax_rate, $tax_amount, $discount_type, $discount_value, $discount_amount,
        $grand_total, $advance_paid, $balance_due, $notes, $home_delivery, $send_sms,
        $send_email, $print_tags, $express_service
    ]);
    
    $order_id = $pdo->lastInsertId();

    // 3. Insert order items
    $stmt_item = $pdo->prepare("INSERT INTO order_items (
        order_id, garment_id, service_id, quantity, rate, amount, 
        weight, number_of_garments, brand, color, defect_description
    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");

    foreach ($items as $item) {
        $g_id   = !empty($item['garment_id']) ? intval($item['garment_id']) : null;
        $s_id   = intval($item['service_id']);
        $qty    = intval($item['quantity'] ?? 1);
        $rate   = floatval($item['rate'] ?? 0);
        $amount = floatval($item['amount'] ?? 0);
        
        $weight = isset($item['weight']) ? floatval($item['weight']) : null;
        $num_pcs = isset($item['number_of_garments']) ? intval($item['number_of_garments']) : null;
        
        $brand  = trim($item['brand'] ?? 'Various');
        $color  = trim($item['color'] ?? 'Mixed');
        $defect = trim($item['defect_description'] ?? 'None');

        $stmt_item->execute([
            $order_id, $g_id, $s_id, $qty, $rate, $amount,
            $weight, $num_pcs, $brand, $color, $defect
        ]);
    }

    // 4. Insert Top Ups
    if (!empty($top_ups)) {
        $stmt_tu = $pdo->prepare("INSERT INTO order_top_ups (
            order_id, top_up_id, quantity, rate, amount
        ) VALUES (?, ?, ?, ?, ?)");

        foreach ($top_ups as $tu) {
            $tu_id  = intval($tu['id']);
            $tu_qty = intval($tu['qty'] ?? 1);
            $tu_rt  = floatval($tu['rate'] ?? 0);
            $tu_amt = floatval($tu['amount'] ?? 0);

            $stmt_tu->execute([$order_id, $tu_id, $tu_qty, $tu_rt, $tu_amt]);
        }
    }

    // 5. Log Payment if advance was made
    if ($advance_paid > 0) {
        $stmt_pay = $pdo->prepare("INSERT INTO payments (
            order_id, amount, payment_method, transaction_id
        ) VALUES (?, ?, ?, 'Advance Payment')");
        $stmt_pay->execute([$order_id, $advance_paid, $payment_method]);
    }

    // 6. Update Customer Outstanding ledger and add Loyalty Points
    // Loyalty: 1 point earned per ₹100 of cash paid in advance
    $earned_points = floor($advance_paid / 100);
    
    $stmt_cust = $pdo->prepare("UPDATE customers 
                                SET outstanding_amount = outstanding_amount + ?, 
                                    loyalty_points = loyalty_points + ? 
                                WHERE id = ?");
    $stmt_cust->execute([$balance_due, $earned_points, $customer_id]);

    $pdo->commit();

    echo json_encode([
        'status' => 'success',
        'message' => 'Order successfully saved!',
        'order_id' => $order_id,
        'order_number' => $order_number
    ]);

} catch (\PDOException $e) {
    $pdo->rollBack();
    echo json_encode([
        'status' => 'error',
        'message' => 'Database error while saving order: ' . $e->getMessage()
    ]);
}
?>
