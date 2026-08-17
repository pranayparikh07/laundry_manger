<?php
require_once 'db.php';

$customer_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Fetch Customer Details
$stmt = $pdo->prepare("SELECT * FROM customers WHERE id = ?");
$stmt->execute([$customer_id]);
$customer = $stmt->fetch();

if (!$customer) {
    header("Location: index.php?error=customer_not_found");
    exit;
}

// Compute live stats for the customer
// 1. Last Visit (Days ago)
$stmt_last_visit = $pdo->prepare("SELECT MAX(order_date) as last_date FROM orders WHERE customer_id = ?");
$stmt_last_visit->execute([$customer_id]);
$last_visit_row = $stmt_last_visit->fetch();
$days_ago = 'Never';
if ($last_visit_row['last_date']) {
    $last_date = new DateTime($last_visit_row['last_date']);
    $today = new DateTime();
    $interval = $today->diff($last_date);
    $days_ago = $interval->days . " Day(s) ago";
} else {
    $days_ago = "New Customer";
}

// 2. Pending Orders
$stmt_pending = $pdo->prepare("SELECT COUNT(*) as pending_count FROM orders WHERE customer_id = ? AND status IN ('Pending', 'Processing', 'Ready')");
$stmt_pending->execute([$customer_id]);
$pending_count = $stmt_pending->fetch()['pending_count'];

// 3. Outstanding Amount
$stmt_due = $pdo->prepare("SELECT SUM(balance_due) as total_due FROM orders WHERE customer_id = ? AND status != 'Cancelled'");
$stmt_due->execute([$customer_id]);
$live_due = floatval($stmt_due->fetch()['total_due'] ?? 0);

if ($live_due != $customer['outstanding_amount']) {
    $stmt_update_due = $pdo->prepare("UPDATE customers SET outstanding_amount = ? WHERE id = ?");
    $stmt_update_due->execute([$live_due, $customer_id]);
    $customer['outstanding_amount'] = $live_due;
}

// 4. Fetch Order History
$stmt_history = $pdo->prepare("SELECT o.*, u.name as operator_name 
                               FROM orders o 
                               JOIN users u ON o.user_id = u.id 
                               WHERE o.customer_id = ? 
                               ORDER BY o.id DESC");
$stmt_history->execute([$customer_id]);
$order_history = $stmt_history->fetchAll();

// Handle Edit Customer Post
$edit_success = '';
$edit_error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'edit_customer') {
    $name    = trim($_POST['name'] ?? '');
    $mobile  = trim($_POST['mobile'] ?? '');
    $email   = trim($_POST['email'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $rating  = floatval($_POST['rating'] ?? 5);

    if (!empty($name) && !empty($mobile)) {
        try {
            $stmt_update = $pdo->prepare("UPDATE customers SET name = ?, mobile = ?, email = ?, address = ?, rating = ? WHERE id = ?");
            $stmt_update->execute([$name, $mobile, $email, $address, $rating, $customer_id]);
            
            header("Location: customer-details.php?id=$customer_id&success=updated");
            exit;
        } catch (\PDOException $e) {
            $edit_error = "Error updating customer: " . $e->getMessage();
        }
    } else {
        $edit_error = "Name and Mobile fields are required!";
    }
}

// Handle Direct Payment Settlement (Outstanding Payment)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'record_payment') {
    $order_id_pay = intval($_POST['pay_order_id'] ?? 0);
    $pay_amount   = floatval($_POST['pay_amount'] ?? 0);
    $pay_method   = $_POST['pay_method'] ?? 'Cash';
    $txn_id       = trim($_POST['pay_txn_id'] ?? '');

    if ($order_id_pay > 0 && $pay_amount > 0) {
        $stmt_ord = $pdo->prepare("SELECT * FROM orders WHERE id = ? AND customer_id = ?");
        $stmt_ord->execute([$order_id_pay, $customer_id]);
        $order_pay = $stmt_ord->fetch();

        if ($order_pay) {
            $new_advance = $order_pay['advance_paid'] + $pay_amount;
            $new_due = max(0, $order_pay['grand_total'] - $new_advance);
            
            $new_status = $order_pay['status'];
            if ($new_due == 0 && $order_pay['status'] === 'Ready') {
                $new_status = 'Completed'; 
            }

            $pdo->beginTransaction();
            try {
                // Update order
                $stmt_up_ord = $pdo->prepare("UPDATE orders SET advance_paid = ?, balance_due = ?, status = ? WHERE id = ?");
                $stmt_up_ord->execute([$new_advance, $new_due, $new_status, $order_id_pay]);

                // Insert payment log
                $stmt_pay = $pdo->prepare("INSERT INTO payments (order_id, amount, payment_method, transaction_id) VALUES (?, ?, ?, ?)");
                $stmt_pay->execute([$order_id_pay, $pay_amount, $pay_method, $txn_id]);

                // Grant loyalty points
                $earned_points = floor($pay_amount / 100);
                if ($earned_points > 0) {
                    $stmt_pts = $pdo->prepare("UPDATE customers SET loyalty_points = loyalty_points + ? WHERE id = ?");
                    $stmt_pts->execute([$earned_points, $customer_id]);
                }

                $pdo->commit();
                header("Location: customer-details.php?id=$customer_id&success=payment_recorded");
                exit;
            } catch (\PDOException $e) {
                $pdo->rollBack();
                $edit_error = "Payment failed: " . $e->getMessage();
            }
        }
    }
}

include 'header.php';
?>

<!-- Title & Back Link -->
<div class="mb-6 flex flex-col md:flex-row md:items-center md:justify-between space-y-4 md:space-y-0">
    <div class="flex items-center space-x-3">
        <a href="index.php" class="p-2 bg-white hover:bg-[#fef5f4] text-slate-400 hover:text-[#cca096] rounded-xl border border-[#e2d5d2] transition-colors shadow-sm">
            <i class="bi bi-arrow-left flex"></i>
        </a>
        <div>
            <h1 class="text-2xl font-bold text-[#4a3734] tracking-tight">Customer Profile</h1>
            <p class="text-[#7a625e] text-sm font-medium">Overview of account credentials, statistics, and booking services.</p>
        </div>
    </div>
    <div class="flex flex-wrap gap-2 items-center">
        <button type="button" data-bs-toggle="modal" data-bs-target="#editCustomerModal"
            class="px-4 py-2.5 bg-white hover:bg-[#fef5f4] border border-[#e2d5d2] text-[#7a625e] rounded-xl text-sm font-semibold flex items-center space-x-2 transition-colors shadow-sm">
            <i class="bi bi-pencil-square text-base"></i>
            <span>EDIT PROFILE</span>
        </button>

        <a href="order-booking.php?type=piece&customer_id=<?php echo $customer_id; ?>"
            class="px-4 py-2.5 bg-[#cca096] hover:bg-[#b38278] text-white rounded-xl shadow text-sm font-bold flex items-center space-x-2 transition-colors">
            <i class="bi bi-tags text-base"></i>
            <span>ORDER PER PIECE</span>
        </a>

        <a href="order-booking.php?type=weight&customer_id=<?php echo $customer_id; ?>"
            class="px-4 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl shadow text-sm font-bold flex items-center space-x-2 transition-colors">
            <i class="bi bi-box-seam text-base"></i>
            <span>ORDER PER WEIGHT</span>
        </a>
    </div>
</div>

<?php if (isset($_GET['success'])): ?>
    <div class="mb-6 bg-[#e6f4ea] border border-[#a3cfb0] text-[#137333] px-4 py-3 rounded-xl text-sm font-semibold" role="alert">
        <span>
            <?php 
            if ($_GET['success'] === 'created') echo "Customer account successfully registered!";
            elseif ($_GET['success'] === 'updated') echo "Customer details successfully updated!";
            elseif ($_GET['success'] === 'payment_recorded') echo "Direct Payment logged and ledger balances updated!";
            ?>
        </span>
    </div>
<?php endif; ?>

<!-- Split Layout -->
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    
    <!-- Left Column: Customer Badge Card -->
    <div class="bg-white rounded-2xl border border-[#f2e6e3] p-6 flex flex-col items-center justify-between text-center min-h-[380px] shadow-sm">
        <div class="w-full flex flex-col items-center">
            <div class="w-20 h-20 rounded-full bg-gradient-to-br from-[#cca096] to-[#e8bebe] flex items-center justify-center text-3xl font-black text-white shadow-sm border border-white">
                <?php echo strtoupper(substr($customer['name'], 0, 1)); ?>
            </div>
            
            <h2 class="mt-4 text-lg font-bold text-[#4a3734]"><?php echo htmlspecialchars($customer['name']); ?></h2>
            <p class="text-xs text-[#7a625e] mt-1 flex items-center justify-center font-medium">
                <i class="bi bi-geo-alt me-1.5 text-[#cca096]"></i>
                <?php echo htmlspecialchars($customer['address'] ?? 'No Address Listed'); ?>
            </p>
            
            <div class="mt-4 space-y-1 text-xs">
                <span class="block font-semibold text-[#4a3734]">
                    <i class="bi bi-telephone text-[#cca096] me-2"></i><?php echo htmlspecialchars($customer['mobile']); ?>
                </span>
                <?php if ($customer['email']): ?>
                    <span class="block text-[#7a625e]">
                        <i class="bi bi-envelope text-[#cca096] me-2"></i><?php echo htmlspecialchars($customer['email']); ?>
                    </span>
                <?php endif; ?>
            </div>
        </div>

        <div class="mt-6 border-t border-slate-100 pt-4 w-full flex flex-col items-center">
            <div class="flex items-center space-x-1 mb-2">
                <?php 
                $r = round($customer['rating']);
                for ($i = 1; $i <= 5; $i++) {
                    if ($i <= $r) {
                        echo '<i class="bi bi-star-fill text-[#d4af37] text-base"></i>';
                    } else {
                        echo '<i class="bi bi-star text-slate-300 text-base"></i>';
                    }
                }
                ?>
            </div>
            <div class="mt-1 text-xs font-bold text-[#cca096] flex items-center justify-center">
                <i class="bi bi-check-circle-fill text-emerald-500 me-1"></i> Account Verified
            </div>
        </div>
    </div>

    <!-- Right Columns: Live Stats Grid -->
    <div class="lg:col-span-2 grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-6">
        
        <!-- Stat Card 1: Last Visit -->
        <div class="bg-white rounded-2xl border border-[#f2e6e3] p-5 flex flex-col items-center justify-center text-center shadow-sm">
            <div class="w-11 h-11 rounded-full bg-[#fef5f4] text-[#cca096] flex items-center justify-center text-xl mb-3 border border-[#f5dbd5]">
                <i class="bi bi-alarm"></i>
            </div>
            <span class="block text-sm font-bold text-[#4a3734]"><?php echo $days_ago; ?></span>
            <span class="text-[10px] font-bold text-[#7a625e] uppercase tracking-wider mt-1">Last Visit</span>
        </div>

        <!-- Stat Card 2: Pending Orders -->
        <div class="bg-white rounded-2xl border border-[#f2e6e3] p-5 flex flex-col items-center justify-center text-center shadow-sm">
            <div class="w-11 h-11 rounded-full bg-[#fef5f4] text-[#cca096] flex items-center justify-center text-xl mb-3 border border-[#f5dbd5]">
                <i class="bi bi-file-earmark-text"></i>
            </div>
            <span class="block text-xl font-black text-[#4a3734]"><?php echo $pending_count; ?></span>
            <span class="text-[10px] font-bold text-[#7a625e] uppercase tracking-wider mt-1">Pending Orders</span>
        </div>

        <!-- Stat Card 3: Outstanding Ledger -->
        <div class="bg-white rounded-2xl border border-[#f2e6e3] p-5 flex flex-col items-center justify-center text-center shadow-sm">
            <div class="w-11 h-11 rounded-full bg-red-50 text-rose-500 flex items-center justify-center text-xl mb-3 border border-red-100">
                <i class="bi bi-cash-stack"></i>
            </div>
            <span class="block text-xl font-black text-rose-600">₹<?php echo number_format($customer['outstanding_amount'], 2); ?></span>
            <span class="text-[10px] font-bold text-rose-500 uppercase tracking-wider mt-1">Outstanding Amount</span>
        </div>

        <!-- Stat Card 4: Available Credits -->
        <div class="bg-white rounded-2xl border border-[#f2e6e3] p-5 flex flex-col items-center justify-center text-center shadow-sm">
            <div class="w-11 h-11 rounded-full bg-emerald-50 text-emerald-600 flex items-center justify-center text-xl mb-3 border border-emerald-100">
                <i class="bi bi-piggy-bank"></i>
            </div>
            <span class="block text-xl font-black text-emerald-600">₹<?php echo number_format($customer['available_credits'], 2); ?></span>
            <span class="text-[10px] font-bold text-emerald-600 uppercase tracking-wider mt-1">Available Credits</span>
        </div>

        <!-- Stat Card 5: Rating score -->
        <div class="bg-white rounded-2xl border border-[#f2e6e3] p-5 flex flex-col items-center justify-center text-center shadow-sm">
            <div class="w-11 h-11 rounded-full bg-[#fef5f4] text-[#d4af37] flex items-center justify-center text-xl mb-3 border border-[#f5dbd5]">
                <i class="bi bi-star"></i>
            </div>
            <span class="block text-xl font-black text-[#4a3734]"><?php echo number_format($customer['rating'], 1); ?></span>
            <span class="text-[10px] font-bold text-[#7a625e] uppercase tracking-wider mt-1">Customer Rating</span>
        </div>

        <!-- Stat Card 6: Loyalty Points -->
        <div class="bg-white rounded-2xl border border-[#f2e6e3] p-5 flex flex-col items-center justify-center text-center shadow-sm">
            <div class="w-11 h-11 rounded-full bg-purple-50 text-purple-600 flex items-center justify-center text-xl mb-3 border border-purple-100">
                <i class="bi bi-award"></i>
            </div>
            <span class="block text-xl font-black text-[#4a3734]"><?php echo $customer['loyalty_points']; ?></span>
            <span class="text-[10px] font-bold text-purple-600 uppercase tracking-wider mt-1">Loyalty Points</span>
        </div>

    </div>
</div>

<!-- Order History List -->
<div class="mt-8 bg-white rounded-2xl border border-[#f2e6e3] overflow-hidden shadow-sm">
    <div class="px-6 py-4 bg-[#fef5f4]/30 border-b border-[#f2e6e3] flex justify-between items-center">
        <h3 class="text-sm font-bold text-[#4a3734] flex items-center space-x-2">
            <i class="bi bi-clock-history text-[#cca096]"></i>
            <span>Order History & Invoices</span>
        </h3>
    </div>
    <?php if (empty($order_history)): ?>
        <div class="p-8 text-center text-slate-400">
            No booking orders logged for this client yet.
        </div>
    <?php else: ?>
        <div class="overflow-x-auto">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr class="bg-[#fef5f4]/30">
                        <th class="px-6 py-3 text-xs font-bold text-[#7a625e] uppercase">Order #</th>
                        <th class="px-6 py-3 text-xs font-bold text-[#7a625e] uppercase">Type</th>
                        <th class="px-6 py-3 text-xs font-bold text-[#7a625e] uppercase">Booked On</th>
                        <th class="px-6 py-3 text-xs font-bold text-[#7a625e] uppercase">Due Date</th>
                        <th class="px-6 py-3 text-xs font-bold text-[#7a625e] uppercase">Total Amount</th>
                        <th class="px-6 py-3 text-xs font-bold text-[#7a625e] uppercase">Balance Due</th>
                        <th class="px-6 py-3 text-xs font-bold text-[#7a625e] uppercase">Status</th>
                        <th class="px-6 py-3 text-xs font-bold text-[#7a625e] uppercase text-end">Operations</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#f2e6e3]">
                    <?php foreach ($order_history as $order): ?>
                        <tr>
                            <td class="px-6 py-4 font-bold text-[#4a3734]"><?php echo htmlspecialchars($order['order_number']); ?></td>
                            <td class="px-6 py-4 text-xs font-semibold text-slate-300">
                                <?php echo ($order['order_type'] === 'piece') ? '<span class="bg-[#fef5f4] text-[#cca096] px-2 py-0.5 rounded border border-[#f5dbd5] text-[10px] font-bold">Per Piece</span>' : '<span class="bg-emerald-50 text-emerald-600 px-2 py-0.5 rounded border border-emerald-100 text-[10px] font-bold">Weight-Based</span>'; ?>
                            </td>
                            <td class="px-6 py-4 text-[#7a625e] text-sm"><?php echo date('d M Y', strtotime($order['order_date'])); ?></td>
                            <td class="px-6 py-4 text-[#7a625e] text-sm font-semibold"><?php echo date('d M Y h:i A', strtotime($order['due_date'])); ?></td>
                            <td class="px-6 py-4 text-sm font-bold text-[#4a3734]">₹<?php echo number_format($order['grand_total'], 2); ?></td>
                            <td class="px-6 py-4">
                                <?php if ($order['balance_due'] > 0): ?>
                                    <span class="text-sm font-bold text-rose-600">₹<?php echo number_format($order['balance_due'], 2); ?></span>
                                <?php else: ?>
                                    <span class="text-xs bg-emerald-50 text-emerald-600 px-2 py-0.5 rounded font-bold">Paid</span>
                                <?php endif; ?>
                            </td>
                            <td class="px-6 py-4">
                                <?php
                                $status = $order['status'];
                                $badge_class = 'bg-slate-100 text-slate-600';
                                if ($status === 'Pending') $badge_class = 'bg-[#fcf0ed] border border-[#f5dbd5] text-[#b38278]';
                                elseif ($status === 'Processing') $badge_class = 'bg-blue-50 border border-blue-200 text-blue-700';
                                elseif ($status === 'Ready') $badge_class = 'bg-purple-50 border border-purple-200 text-purple-700';
                                elseif ($status === 'Completed') $badge_class = 'bg-emerald-50 border border-emerald-200 text-emerald-700';
                                elseif ($status === 'Cancelled') $badge_class = 'bg-red-50 border border-red-200 text-red-700';
                                ?>
                                <span class="px-2.5 py-1 rounded-lg text-xs font-bold <?php echo $badge_class; ?>">
                                    <?php echo $status; ?>
                                </span>
                            </td>
                            <td class="px-6 py-4 text-end space-x-2">
                                <?php if ($order['balance_due'] > 0 && $order['status'] !== 'Cancelled'): ?>
                                    <button type="button" 
                                        onclick="openPaymentModal(<?php echo $order['id']; ?>, <?php echo $order['balance_due']; ?>, '<?php echo $order['order_number']; ?>')"
                                        class="px-2.5 py-1.5 bg-[#cca096] hover:bg-[#b38278] text-white rounded-lg text-xs font-bold transition-colors shadow">
                                        Collect ₹<?php echo number_format($order['balance_due'], 0); ?>
                                    </button>
                                <?php endif; ?>
                                <a href="invoice.php?id=<?php echo $order['id']; ?>"
                                    class="inline-flex items-center space-x-1 px-2.5 py-1.5 bg-white border border-[#e2d5d2] hover:bg-[#cca096] text-[#7a625e] hover:text-white rounded-lg text-xs font-bold transition-all shadow-sm">
                                    <i class="bi bi-printer"></i>
                                    <span>Invoice</span>
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<!-- Edit Customer Modal -->
<div class="modal fade" id="editCustomerModal" tabindex="-1" aria-labelledby="editCustomerModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content bg-white border border-[#f2e6e3] rounded-2xl text-[#4a3734]">
            <div class="modal-header border-bottom border-[#f2e6e3] px-6 py-4 bg-[#fef5f4]/30">
                <h5 class="modal-title font-bold text-[#4a3734] flex items-center space-x-2" id="editCustomerModalLabel">
                    <i class="bi bi-pencil-square text-[#cca096]"></i>
                    <span>EDIT CLIENT DETAILS</span>
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="customer-details.php?id=<?php echo $customer_id; ?>" method="POST">
                <input type="hidden" name="action" value="edit_customer">
                <div class="modal-body p-6 space-y-4">
                    <div>
                        <label class="block text-xs font-bold text-[#7a625e] uppercase tracking-wider">Full Name *</label>
                        <input name="name" type="text" required value="<?php echo htmlspecialchars($customer['name']); ?>"
                            class="mt-1 block w-full px-4 py-2.5 bg-[#fffbfb] border border-[#e2d5d2] rounded-xl text-[#4a3734] font-semibold text-sm focus:outline-none focus:ring-1 focus:ring-[#cca096] transition-all">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-[#7a625e] uppercase tracking-wider">Mobile Number *</label>
                        <input name="mobile" type="tel" required value="<?php echo htmlspecialchars($customer['mobile']); ?>"
                            class="mt-1 block w-full px-4 py-2.5 bg-[#fffbfb] border border-[#e2d5d2] rounded-xl text-[#4a3734] font-semibold text-sm focus:outline-none focus:ring-1 focus:ring-[#cca096] transition-all">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-[#7a625e] uppercase tracking-wider">Email Address</label>
                        <input name="email" type="email" value="<?php echo htmlspecialchars($customer['email']); ?>"
                            class="mt-1 block w-full px-4 py-2.5 bg-[#fffbfb] border border-[#e2d5d2] rounded-xl text-[#4a3734] font-semibold text-sm focus:outline-none focus:ring-1 focus:ring-[#cca096] transition-all">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-[#7a625e] uppercase tracking-wider">Billing Address</label>
                        <textarea name="address" rows="3"
                            class="mt-1 block w-full px-4 py-2.5 bg-[#fffbfb] border border-[#e2d5d2] rounded-xl text-[#4a3734] font-semibold text-sm focus:outline-none focus:ring-1 focus:ring-[#cca096] transition-all"><?php echo htmlspecialchars($customer['address']); ?></textarea>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-[#7a625e] uppercase tracking-wider">Client Rating</label>
                        <select name="rating" class="mt-1 block w-full px-4 py-2.5 bg-[#fffbfb] border border-[#e2d5d2] rounded-xl text-[#4a3734] font-semibold text-sm focus:outline-none focus:ring-1 focus:ring-[#cca096] transition-all">
                            <option value="5.0" <?php echo ($customer['rating'] == 5.0) ? 'selected' : ''; ?>>5.0 (Excellent)</option>
                            <option value="4.5" <?php echo ($customer['rating'] == 4.5) ? 'selected' : ''; ?>>4.5 (Very Good)</option>
                            <option value="4.0" <?php echo ($customer['rating'] == 4.0) ? 'selected' : ''; ?>>4.0 (Good)</option>
                            <option value="3.0" <?php echo ($customer['rating'] == 3.0) ? 'selected' : ''; ?>>3.0 (Average)</option>
                            <option value="2.0" <?php echo ($customer['rating'] == 2.0) ? 'selected' : ''; ?>>2.0 (Poor)</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer border-top border-[#f2e6e3] px-6 py-4 flex justify-end space-x-3">
                    <button type="button" class="px-4 py-2 bg-slate-100 text-[#7a625e] rounded-xl text-sm font-bold" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="px-5 py-2 bg-[#cca096] text-white rounded-xl text-sm font-black shadow">Save Changes</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Collect Payment Modal (No External Gateways, Dynamic Source Option) -->
<div class="modal fade" id="paymentModal" tabindex="-1" aria-labelledby="paymentModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content bg-white border border-[#f2e6e3] rounded-2xl text-[#4a3734]">
            <div class="modal-header border-bottom border-[#f2e6e3] px-6 py-4 bg-[#fef5f4]/30">
                <h5 class="modal-title font-bold text-[#4a3734] flex items-center space-x-2" id="paymentModalLabel">
                    <i class="bi bi-cash-coin text-[#cca096]"></i>
                    <span>COLLECT PAYMENT (ORDER: <span id="pay_title_order"></span>)</span>
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="customer-details.php?id=<?php echo $customer_id; ?>" method="POST">
                <input type="hidden" name="action" value="record_payment">
                <input type="hidden" name="pay_order_id" id="pay_order_id_field" value="0">
                <div class="modal-body p-6 space-y-4">
                    <div>
                        <label class="block text-xs font-bold text-[#7a625e] uppercase tracking-wider">Remaining Balance Dues</label>
                        <div class="text-2xl font-black text-rose-500 mt-1">₹<span id="pay_balance_text">0.00</span></div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-[#7a625e] uppercase tracking-wider">Settling Amount (Rupees) *</label>
                        <input name="pay_amount" id="pay_amount_input" type="number" step="0.01" required 
                            class="mt-1 block w-full px-4 py-2.5 bg-[#fffbfb] border border-[#e2d5d2] rounded-xl text-[#4a3734] placeholder-slate-400 focus:outline-none focus:ring-1 focus:ring-[#cca096] transition-all font-bold text-sm"
                            placeholder="Enter amount to pay">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-[#7a625e] uppercase tracking-wider">Payment Source *</label>
                        <select name="pay_method" class="mt-1.5 block w-full px-4 py-2.5 bg-[#fffbfb] border border-[#e2d5d2] rounded-xl text-[#4a3734] font-semibold text-sm focus:outline-none focus:ring-1 focus:ring-[#cca096] transition-all">
                            <option value="Cash">Cash Source</option>
                            <option value="Card">Card Swipe Terminal</option>
                            <option value="UPI">UPI (GooglePay / PhonePe / Paytm)</option>
                            <option value="Wallet">Store Wallet Credits</option>
                        </select>
                        <span class="text-[10px] text-slate-400 font-semibold block mt-1"><i class="bi bi-info-circle"></i> Settle balance instantly. No gateway integration.</span>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-[#7a625e] uppercase tracking-wider">Reference Memo ID / Description</label>
                        <input name="pay_txn_id" type="text"
                            class="mt-1 block w-full px-4 py-2.5 bg-[#fffbfb] border border-[#e2d5d2] rounded-xl text-[#4a3734] placeholder-slate-400 focus:outline-none focus:ring-1 focus:ring-[#cca096] transition-all text-xs"
                            placeholder="e.g. Cash Memo #, Bank Ref ID">
                    </div>
                </div>
                <div class="modal-footer border-top border-[#f2e6e3] px-6 py-4 flex justify-end space-x-3">
                    <button type="button" class="px-4 py-2 bg-slate-100 text-[#7a625e] rounded-xl text-sm font-bold" data-bs-dismiss="modal">Close</button>
                    <button type="submit" class="px-5 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-sm font-black shadow transition-colors">Confirm Cash Received</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    function openPaymentModal(orderId, balance, orderNum) {
        document.getElementById('pay_order_id_field').value = orderId;
        document.getElementById('pay_title_order').innerText = orderNum;
        document.getElementById('pay_balance_text').innerText = parseFloat(balance).toFixed(2);
        document.getElementById('pay_amount_input').value = parseFloat(balance).toFixed(2);
        document.getElementById('pay_amount_input').setAttribute('max', balance);
        
        var paymentModal = new bootstrap.Modal(document.getElementById('paymentModal'));
        paymentModal.show();
    }
</script>

<?php
include 'footer.php';
?>
