<?php
require_once 'db.php';

$customer_id = isset($_GET['customer_id']) ? intval($_GET['customer_id']) : 0;
$order_type  = isset($_GET['type']) ? $_GET['type'] : 'piece'; // 'piece' or 'weight'
$edit_order_id = isset($_GET['edit_id']) ? intval($_GET['edit_id']) : 0;
$edit_order = null;
$edit_items = [];
$edit_top_ups = [];
$edit_payment_method = 'Cash';

if ($edit_order_id > 0) {
    $stmt_edit = $pdo->prepare("SELECT * FROM orders WHERE id = ?");
    $stmt_edit->execute([$edit_order_id]);
    $edit_order = $stmt_edit->fetch();
    if (!$edit_order) {
        header("Location: index.php?error=order_not_found");
        exit;
    }

    $customer_id = intval($edit_order['customer_id']);
    $order_type = $edit_order['order_type'];

    $stmt_edit_items = $pdo->prepare("SELECT oi.*, g.name AS garment_name, s.name AS service_name
                                     FROM order_items oi
                                     LEFT JOIN garments g ON oi.garment_id = g.id
                                     JOIN services s ON oi.service_id = s.id
                                     WHERE oi.order_id = ?");
    $stmt_edit_items->execute([$edit_order_id]);
    $edit_items = $stmt_edit_items->fetchAll();

    $stmt_edit_top_ups = $pdo->prepare("SELECT ot.*, tu.name AS topup_name
                                       FROM order_top_ups ot
                                       JOIN top_ups tu ON ot.top_up_id = tu.id
                                       WHERE ot.order_id = ?");
    $stmt_edit_top_ups->execute([$edit_order_id]);
    $edit_top_ups = $stmt_edit_top_ups->fetchAll();

    $stmt_payment_method = $pdo->prepare("SELECT payment_method FROM payments WHERE order_id = ? ORDER BY id DESC LIMIT 1");
    $stmt_payment_method->execute([$edit_order_id]);
    $edit_payment_method = $stmt_payment_method->fetchColumn() ?: 'Cash';
}

// Verify customer exists
$stmt = $pdo->prepare("SELECT * FROM customers WHERE id = ?");
$stmt->execute([$customer_id]);
$customer = $stmt->fetch();

if (!$customer) {
    header("Location: index.php?error=customer_not_found");
    exit;
}

// 1. Fetch Categories
$categories = $pdo->query("SELECT * FROM categories WHERE name != 'Weight Based' ORDER BY id")->fetchAll();

// 2. Fetch Services
$services = $pdo->query("SELECT * FROM services ORDER BY id")->fetchAll();
$default_piece_service_id = 0;
$default_weight_service_id = 0;
foreach ($services as $service) {
    $service_name = strtolower(trim($service['name']));
    if ($service['rate_type'] === 'piece') {
        if ($default_piece_service_id === 0) {
            $default_piece_service_id = (int)$service['id'];
        }
        if ($service_name === 'dry clean') {
            $default_piece_service_id = (int)$service['id'];
        }
    } elseif ($service['rate_type'] === 'weight') {
        if ($default_weight_service_id === 0) {
            $default_weight_service_id = (int)$service['id'];
        }
        if (strpos($service_name, 'wash') !== false && strpos($service_name, 'iron') !== false) {
            $default_weight_service_id = (int)$service['id'];
        }
    }
}

// 3. Fetch Garments
$garments = $pdo->query("SELECT g.*, c.name as category_name FROM garments g JOIN categories c ON g.category_id = c.id ORDER BY g.id")->fetchAll();

// 4. Fetch Garment Pricing dictionary
$prices_raw = $pdo->query("SELECT * FROM garment_pricing")->fetchAll();
$pricing_map = [];
foreach ($prices_raw as $pr) {
    $pricing_map[$pr['garment_id'] . '_' . $pr['service_id']] = floatval($pr['price']);
}

// 5. Fetch Top Ups
$top_ups = $pdo->query("SELECT * FROM top_ups WHERE status = 'active' ORDER BY id")->fetchAll();

include 'header.php';
?>

<!-- Title and Navigation Header -->
<div class="mb-4 flex flex-col sm:flex-row sm:items-center sm:justify-between">
    <div class="flex items-center space-x-3">
        <a href="customer-details.php?id=<?php echo $customer_id; ?>" 
            class="p-2 bg-white hover:bg-[#fef5f4] text-slate-400 hover:text-[#cca096] rounded-xl border border-[#e2d5d2] transition-colors shadow-sm">
            <i class="bi bi-arrow-left flex"></i>
        </a>
        <div>
            <h1 class="text-xl font-bold text-[#4a3734] tracking-tight">
                <?php echo $edit_order ? 'Edit Bill' : 'Create Order'; ?> (<?php echo ($order_type === 'piece') ? 'Per Piece Booking' : 'Weight-Based Booking'; ?>)
            </h1>
            <p class="text-xs text-[#7a625e] font-semibold">Add catalog garments or weight details under client name.</p>
        </div>
    </div>
    <div class="text-xs font-semibold bg-white border border-[#e2d5d2] rounded-xl px-4 py-2 text-[#7a625e] shadow-sm mt-2 sm:mt-0">
        Booking for: <strong class="text-[#4a3734]"><?php echo htmlspecialchars($customer['name']); ?></strong> (<?php echo htmlspecialchars($customer['mobile']); ?>)
    </div>
</div>

<div class="grid grid-cols-1 xl:grid-cols-3 gap-6">

    <!-- LEFT & CENTER COLS: Order Booking Cart List / Items Selection -->
    <div class="xl:col-span-2 space-y-6">
        
        <!-- Cart Items Box -->
        <div class="bg-white rounded-2xl border border-[#f2e6e3] p-6 shadow-sm min-h-[220px] flex flex-col justify-between">
            <div>
                <h2 class="text-xs font-bold text-[#7a625e] uppercase tracking-wider mb-4 flex items-center justify-between">
                    <span>Order Cart Details</span>
                    <span id="cart-item-count" class="bg-[#fef5f4] text-[#cca096] text-xs px-2.5 py-0.5 rounded border border-[#f5dbd5] font-bold">0 items</span>
                </h2>
                
                <div class="overflow-x-auto">
                    <table class="table table-hover align-middle mb-0" id="cart-table">
                        <thead>
                            <tr class="border-bottom border-[#f2e6e3]">
                                <th class="text-[#7a625e] text-xs font-bold uppercase py-2">Garment Description</th>
                                <th class="text-[#7a625e] text-xs font-bold uppercase py-2">Service</th>
                                <th class="text-[#7a625e] text-xs font-bold uppercase py-2 text-center">Qty / Wt</th>
                                <th class="text-[#7a625e] text-xs font-bold uppercase py-2 text-end">Rate</th>
                                <th class="text-[#7a625e] text-xs font-bold uppercase py-2 text-end">Total</th>
                                <th class="text-[#7a625e] text-xs font-bold uppercase py-2 text-end">Details</th>
                                <th class="text-[#7a625e] text-xs font-bold uppercase py-2 text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody id="cart-tbody">
                            <!-- Empty Cart Placeholder -->
                            <tr id="empty-cart-row">
                                <td colspan="7" class="py-12 text-center text-slate-400">
                                    <div class="mb-3 text-slate-300"><i class="bi bi-cart-x text-4xl"></i></div>
                                    <?php if ($order_type === 'piece'): ?>
                                        <button type="button" onclick="openGarmentModal()" class="px-5 py-2.5 bg-[#fef5f4] hover:bg-[#cca096] text-[#cca096] hover:text-white rounded-xl text-sm font-semibold border border-[#f5dbd5] transition-all shadow-sm">
                                            Click here to select garment to add to this order
                                        </button>
                                    <?php else: ?>
                                        <button type="button" onclick="openWeightModal()" class="px-5 py-2.5 bg-emerald-50 hover:bg-emerald-600 text-emerald-600 hover:text-white rounded-xl text-sm font-semibold border border-emerald-100 transition-all shadow-sm">
                                            Click here to add weight details to this order
                                        </button>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Booking Utilities / Actions -->
            <div class="mt-6 pt-4 border-t border-[#f2e6e3] flex flex-wrap gap-3 items-center justify-between">
                <div class="flex flex-wrap gap-2">
                    <?php if ($order_type === 'piece'): ?>
                        <button type="button" onclick="openGarmentModal()" class="px-4 py-2 bg-[#cca096] hover:bg-[#b38278] text-white rounded-xl text-xs font-bold flex items-center space-x-1.5 transition-colors shadow">
                            <i class="bi bi-plus-lg"></i> <span>Add Garment</span>
                        </button>
                    <?php else: ?>
                        <button type="button" onclick="openWeightModal()" class="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-bold flex items-center space-x-1.5 transition-colors shadow">
                            <i class="bi bi-plus-lg"></i> <span>Add Weight Item</span>
                        </button>
                    <?php endif; ?>
                    <button type="button" onclick="openTopUpsModal()" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-[#7a625e] rounded-xl text-xs font-bold flex items-center space-x-1.5 transition-colors">
                        <i class="bi bi-plus-circle"></i> <span>Select Top Ups</span>
                    </button>
                </div>
                <div class="text-xs text-slate-400 flex space-x-4">
                    <span id="top-up-badge-container" class="hidden font-bold text-[#cca096]">
                        <i class="bi bi-check-circle-fill text-emerald-500"></i> Top-ups Selected
                    </span>
                </div>
            </div>
        </div>

        <!-- Notes and Flags -->
        <div class="bg-white rounded-2xl border border-[#f2e6e3] p-6 shadow-sm space-y-4">
            <h3 class="text-xs font-bold text-[#7a625e] uppercase tracking-wider mb-2">Order Print Options & Internal Notes</h3>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-[10px] font-bold text-[#7a625e] uppercase tracking-wider">Order remarks (Printed on invoice)</label>
                    <textarea id="order-notes" rows="2" class="mt-1 block w-full px-3.5 py-2.5 bg-[#fffbfb] border border-[#e2d5d2] rounded-xl text-[#4a3734] placeholder-slate-400 text-sm focus:ring-1 focus:ring-[#cca096] focus:outline-none" placeholder="e.g. Please check color bleeds, deliver before due date"><?php echo htmlspecialchars($edit_order['notes'] ?? ''); ?></textarea>
                </div>
                <div>
                    <label class="block text-[10px] font-bold text-[#7a625e] uppercase tracking-wider">Workshop internal notes (Not printed)</label>
                    <textarea id="internal-notes" rows="2" class="mt-1 block w-full px-3.5 py-2.5 bg-[#fffbfb] border border-[#e2d5d2] rounded-xl text-[#4a3734] placeholder-slate-400 text-sm focus:ring-1 focus:ring-[#cca096] focus:outline-none" placeholder="e.g. Loose pocket stitch, double check collar"></textarea>
                </div>
            </div>

            <!-- Layout checkboxes -->
            <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-6 gap-3 pt-3">
                <label class="flex items-center space-x-2.5 cursor-pointer bg-[#fffbfb] p-2.5 rounded-xl border border-[#e2d5d2] hover:border-[#cca096]">
                    <input type="checkbox" id="flag-home-deliver" <?php echo !empty($edit_order['home_delivery']) ? 'checked' : ''; ?> class="rounded text-[#cca096] focus:ring-0 bg-white border-[#e2d5d2]">
                    <span class="text-xs font-semibold text-[#7a625e]">Home Deliver</span>
                </label>
                <label class="flex items-center space-x-2.5 cursor-pointer bg-[#fffbfb] p-2.5 rounded-xl border border-[#e2d5d2] hover:border-[#cca096]">
                    <input type="checkbox" id="flag-send-sms" <?php echo !empty($edit_order['send_sms']) ? 'checked' : ''; ?> class="rounded text-[#cca096] focus:ring-0 bg-white border-[#e2d5d2]">
                    <span class="text-xs font-semibold text-[#7a625e]">Send SMS</span>
                </label>
                <label class="flex items-center space-x-2.5 cursor-pointer bg-[#fffbfb] p-2.5 rounded-xl border border-[#e2d5d2] hover:border-[#cca096]">
                    <input type="checkbox" id="flag-send-email" <?php echo !empty($edit_order['send_email']) ? 'checked' : ''; ?> class="rounded text-[#cca096] focus:ring-0 bg-white border-[#e2d5d2]">
                    <span class="text-xs font-semibold text-[#7a625e]">Send Email</span>
                </label>
                <label class="flex items-center space-x-2.5 cursor-pointer bg-[#fffbfb] p-2.5 rounded-xl border border-[#e2d5d2] hover:border-[#cca096]">
                    <input type="checkbox" id="flag-print-tags" <?php echo !$edit_order || !empty($edit_order['print_tags']) ? 'checked' : ''; ?> class="rounded text-[#cca096] focus:ring-0 bg-white border-[#e2d5d2]">
                    <span class="text-xs font-semibold text-[#7a625e]">Print Tags</span>
                </label>
                <label class="flex items-center space-x-2.5 cursor-pointer bg-[#fffbfb] p-2.5 rounded-xl border border-[#e2d5d2] hover:border-[#cca096]">
                    <input type="checkbox" id="flag-print-receipt" checked class="rounded text-[#cca096] focus:ring-0 bg-white border-[#e2d5d2]">
                    <span class="text-xs font-semibold text-[#7a625e]">Print Receipt</span>
                </label>
                <button type="button" id="btn-express-service" onclick="toggleExpress()" class="p-2.5 rounded-xl border text-xs font-bold border-[#e2d5d2] text-[#7a625e] bg-white hover:border-[#cca096] transition-all flex items-center justify-center space-x-1 shadow-sm">
                    <i class="bi bi-lightning-charge"></i>
                    <span>Express Service</span>
                </button>
            </div>
        </div>

    </div>

    <!-- RIGHT COL: Invoice Side Summary & Actions -->
    <div class="space-y-6">
        <div class="bg-white rounded-2xl border border-[#f2e6e3] p-6 shadow-sm flex flex-col justify-between min-h-[500px]">
            <div>
                <div class="flex justify-between items-center text-xs text-[#7a625e] pb-3 border-b border-[#f2e6e3] font-semibold">
                    <span>Order Date: <strong><?php echo $edit_order ? date('d M Y', strtotime($edit_order['order_date'])) : date('d M Y'); ?></strong></span>
                    <span>Price List: <strong class="text-[#cca096]">Default</strong></span>
                </div>

                <div class="mt-4 space-y-3.5">
                    <!-- Delivery Due date -->
                    <div>
                        <label class="block text-[10px] font-bold text-[#7a625e] uppercase tracking-wider">Delivery Due Date & Time</label>
                        <div class="grid grid-cols-2 gap-2 mt-1.5">
                            <input type="date" id="due-date" value="<?php echo $edit_order ? date('Y-m-d', strtotime($edit_order['due_date'])) : date('Y-m-d', strtotime('+3 days')); ?>" class="block w-full px-3 py-2 bg-[#fffbfb] border border-[#e2d5d2] rounded-xl text-[#4a3734] text-sm focus:ring-1 focus:ring-[#cca096] focus:outline-none font-semibold">
                            <input type="time" id="due-time" value="<?php echo $edit_order ? date('H:i', strtotime($edit_order['due_date'])) : '20:00'; ?>" class="block w-full px-3 py-2 bg-[#fffbfb] border border-[#e2d5d2] rounded-xl text-[#4a3734] text-sm focus:outline-none font-semibold">
                        </div>
                    </div>

                    <!-- Totals and Calculations -->
                    <div class="pt-4 border-t border-[#f2e6e3] space-y-2">
                        <div class="flex justify-between text-sm text-[#7a625e] font-medium">
                            <span>Total Qty / Pieces</span>
                            <span id="summary-pieces" class="font-bold text-[#4a3734]">0</span>
                        </div>
                        <div class="flex justify-between text-sm text-[#7a625e] font-medium">
                            <span>Subtotal (Items + Topups)</span>
                            <span id="summary-subtotal" class="font-bold text-[#4a3734]">₹0.00</span>
                        </div>
                        
                        <!-- Discount Area -->
                        <div class="flex justify-between items-center py-1">
                            <span class="text-sm text-[#7a625e] font-medium">Discount</span>
                            <div class="flex items-center space-x-1.5 max-w-[150px]">
                                <select id="discount-type" onchange="calculateSummary()" class="py-1 px-1.5 bg-[#fffbfb] border border-[#e2d5d2] rounded-lg text-xs text-[#7a625e] font-semibold focus:outline-none">
                                    <option value="flat" <?php echo ($edit_order['discount_type'] ?? 'flat') === 'flat' ? 'selected' : ''; ?>>Flat ₹</option>
                                    <option value="percentage" <?php echo ($edit_order['discount_type'] ?? '') === 'percentage' ? 'selected' : ''; ?>>%</option>
                                </select>
                                <input type="number" id="discount-val" value="<?php echo number_format((float)($edit_order['discount_value'] ?? 0), 2, '.', ''); ?>" oninput="calculateSummary()" class="w-16 py-1 px-2 bg-[#fffbfb] border border-[#e2d5d2] rounded-lg text-xs text-[#4a3734] font-bold text-center focus:outline-none">
                            </div>
                        </div>
                        
                        <div class="flex justify-between text-sm text-[#7a625e] font-medium">
                            <span>Tax (<?php echo number_format((float)($edit_order['tax_rate'] ?? 18), 2); ?>% GST)</span>
                            <span id="summary-tax" class="font-bold text-[#4a3734]">₹0.00</span>
                        </div>

                        <div class="flex justify-between items-center pt-3 border-t border-[#f2e6e3]">
                            <span class="text-base font-bold text-[#4a3734]">Grand Total</span>
                            <span id="summary-grandtotal" class="text-xl font-black text-[#cca096]">₹0.00</span>
                        </div>
                    </div>

                    <!-- Advance Paid Input -->
                    <div class="pt-4 border-t border-[#f2e6e3] space-y-2">
                        <div>
                            <label class="block text-[10px] font-bold text-[#7a625e] uppercase tracking-wider mb-1">Advance Payment Source & Amount</label>
                            <div class="flex space-x-2">
                                <select id="payment-method" class="block w-1/2 px-3 py-2 bg-[#fffbfb] border border-[#e2d5d2] rounded-xl text-[#4a3734] text-sm focus:outline-none font-semibold">
                                    <option value="Cash" <?php echo $edit_payment_method === 'Cash' ? 'selected' : ''; ?>>Cash Source</option>
                                    <option value="Card" <?php echo $edit_payment_method === 'Card' ? 'selected' : ''; ?>>Card Swipe</option>
                                    <option value="UPI" <?php echo $edit_payment_method === 'UPI' ? 'selected' : ''; ?>>UPI Payment</option>
                                    <option value="Wallet" <?php echo $edit_payment_method === 'Wallet' ? 'selected' : ''; ?>>Store Wallet</option>
                                </select>
                                <input type="number" id="advance-paid" value="<?php echo $edit_order ? number_format($edit_order['advance_paid'], 2, '.', '') : '0'; ?>" oninput="calculateSummary()" <?php echo $edit_order ? 'readonly' : ''; ?> class="block w-1/2 px-3 py-2 bg-[#fffbfb] border border-[#e2d5d2] rounded-xl text-[#4a3734] text-sm focus:outline-none focus:ring-1 focus:ring-[#cca096] font-bold" placeholder="₹ Amount">
                            </div>
                        </div>

                        <div class="flex justify-between items-center pt-2">
                            <span class="text-sm font-semibold text-[#7a625e]">Current Due</span>
                            <span id="summary-due" class="text-base font-bold text-rose-600">₹0.00</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Footer Save Actions -->
            <div class="mt-8 space-y-3">
                <button type="button" onclick="submitOrder()" class="w-full py-3.5 bg-[#cca096] hover:bg-[#b38278] text-white rounded-2xl text-sm font-black tracking-wider shadow flex items-center justify-center space-x-2 transition-all">
                    <i class="bi bi-check2-circle text-lg"></i>
                    <span><?php echo $edit_order ? 'Update Bill' : 'Save Order (Ctrl+S)'; ?></span>
                </button>
                
                <button type="button" onclick="getSignature()" class="w-full py-2.5 bg-slate-100 hover:bg-slate-200 text-[#7a625e] rounded-xl text-xs font-bold transition-all">
                    Get Signature
                </button>
            </div>
        </div>
    </div>

</div>

<!-- MODAL 1: GARMENT SELECTOR & CART BUILDER (PIECE BASED - MATCHES PAGE 6) -->
<div class="modal fade" id="garmentModal" tabindex="-1" aria-labelledby="garmentModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-fullscreen-md-down modal-xl modal-dialog-centered">
        <div class="modal-content bg-white border border-[#f2e6e3] rounded-2xl text-[#4a3734] overflow-hidden">
            <!-- Modal Header with search input -->
            <div class="modal-header bg-[#fef5f4]/30 border-bottom border-[#f2e6e3] px-6 py-4 flex flex-col md:flex-row md:items-center justify-between gap-3">
                <h5 class="modal-title font-bold text-[#4a3734] flex items-center space-x-2" id="garmentModalLabel">
                    <i class="bi bi-tag text-[#cca096]"></i>
                    <span>Select Garment to Add</span>
                </h5>
                <div class="relative w-full md:max-w-md">
                    <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                        <i class="bi bi-search"></i>
                    </span>
                    <input type="text" id="modal-garment-search" oninput="filterGarments()" class="block w-full pl-9 pr-4 py-2 bg-[#fffbfb] border border-[#e2d5d2] rounded-xl text-[#4a3734] placeholder-slate-400 text-sm focus:outline-none focus:ring-1 focus:ring-[#cca096] font-semibold" placeholder="Search garment to add...">
                </div>
            </div>

            <div class="modal-body p-0 flex flex-col md:flex-row min-h-[480px]">
                <!-- Left Section: Services/Category Grid -->
                <div class="w-full md:w-2/3 p-6 flex flex-col justify-between border-r border-[#f2e6e3]">
                    <div>
                        <!-- Services Tabs -->
                        <div class="flex flex-wrap gap-2 pb-4 border-b border-slate-100 mb-4" id="service-tabs-container">
                            <?php 
                            $has_piece_service = false;
                            foreach ($services as $s) {
                                if ($s['rate_type'] === 'piece') {
                                    $has_piece_service = true;
                                    break;
                                }
                            }
                            if (!$has_piece_service): ?>
                                <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-2 rounded-xl text-xs font-bold w-full" role="alert">
                                    <i class="bi bi-exclamation-triangle-fill me-1"></i> No piece-based dry cleaning services are configured in your database settings table! Please add services in phpMyAdmin.
                                </div>
                            <?php endif; ?>
                            <?php foreach ($services as $i => $s): ?>
                                <?php if ($s['rate_type'] === 'piece'): ?>
                                    <button type="button" onclick="selectService(<?php echo $s['id']; ?>, '<?php echo htmlspecialchars($s['name']); ?>')" 
                                        id="btn-service-<?php echo $s['id']; ?>"
                                        class="px-4 py-2 rounded-xl text-xs font-bold transition-all service-tab-btn <?php echo ((int)$s['id'] === $default_piece_service_id) ? 'bg-[#cca096] text-white shadow-sm' : 'bg-slate-100 text-[#7a625e] hover:bg-slate-200 border border-transparent'; ?>">
                                        <?php echo htmlspecialchars($s['name']); ?>
                                    </button>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </div>

                        <!-- Categories Tabs -->
                        <div class="flex flex-wrap gap-2 pb-4 border-b border-slate-100 mb-4">
                            <button type="button" onclick="selectCategory(0)" id="btn-cat-all" class="px-3.5 py-1.5 rounded-lg text-xs font-bold transition-all cat-tab-btn bg-[#fef5f4] text-[#cca096] border border-[#f5dbd5]">
                                All
                            </button>
                            <?php foreach ($categories as $cat): ?>
                                <button type="button" onclick="selectCategory(<?php echo $cat['id']; ?>)" 
                                    id="btn-cat-<?php echo $cat['id']; ?>"
                                    class="px-3.5 py-1.5 rounded-lg text-xs font-bold transition-all cat-tab-btn bg-slate-100 text-[#7a625e] hover:bg-slate-200 border border-transparent">
                                    <?php echo htmlspecialchars($cat['name']); ?>
                                </button>
                            <?php endforeach; ?>
                        </div>

                        <!-- Garments Grid catalog (Filtered by Selected Service and Category) -->
                        <div class="grid grid-cols-1 min-[240px]:grid-cols-2 sm:grid-cols-4 md:grid-cols-5 xl:grid-cols-6 gap-3 max-h-[280px] overflow-y-auto pr-2" id="garments-grid">
                            <?php foreach ($garments as $garment): ?>
                                <div class="bg-[#fffbfb] border border-[#e2d5d2] rounded-xl p-3 flex flex-col items-center justify-between text-center cursor-pointer hover:border-[#cca096] hover:bg-white transition-all garment-card"
                                    data-id="<?php echo $garment['id']; ?>"
                                    data-name="<?php echo htmlspecialchars($garment['name']); ?>"
                                    data-cat="<?php echo $garment['category_id']; ?>"
                                    onclick="clickGarmentCard(this)">
                                    <div class="w-11 h-11 rounded-lg overflow-hidden flex items-center justify-center bg-white border border-[#e2d5d2] p-1.5 shadow-sm">
                                        <img src="<?php echo htmlspecialchars($garment['image_path']); ?>" alt="" class="w-8 h-8 object-contain">
                                    </div>
                                    <span class="block text-xs font-bold text-[#4a3734] mt-2 truncate w-full"><?php echo htmlspecialchars($garment['name']); ?></span>
                                    
                                    <!-- Dynamic price tag -->
                                    <span class="block text-[10px] font-black text-[#cca096] mt-1 bg-[#fef5f4] px-2 py-0.5 rounded border border-[#f5dbd5] garment-price-badge" data-garment-id="<?php echo $garment['id']; ?>">
                                        ₹0
                                    </span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>

                <!-- Right Section: Added Garment Attributes -->
                <div class="w-full md:w-1/3 p-6 flex flex-col justify-between bg-[#fef5f4]/20">
                    <div class="space-y-4">
                        <h4 class="text-xs font-bold text-[#7a625e] uppercase tracking-wider border-b border-[#f2e6e3] pb-2">Active Parameters</h4>
                        
                        <div>
                            <span class="text-[10px] text-slate-400 font-bold uppercase block">Selected Garment</span>
                            <span id="selected-garment-name" class="text-base font-bold text-[#4a3734] block mt-0.5">None Selected</span>
                        </div>

                        <!-- Quantity Selector -->
                        <div>
                            <label class="block text-xs font-bold text-[#7a625e] uppercase tracking-wider">Quantity</label>
                            <div class="flex items-center space-x-2 mt-1.5">
                                <button type="button" onclick="adjustQty(-1)" class="w-8 h-8 rounded-lg bg-slate-100 hover:bg-slate-200 border border-slate-200 flex items-center justify-center font-bold text-[#4a3734] transition-colors">-</button>
                                <input type="number" id="selected-garment-qty" value="1" min="1" class="w-16 py-1 bg-white border border-[#e2d5d2] rounded-lg text-center text-[#4a3734] font-bold focus:outline-none">
                                <button type="button" onclick="adjustQty(1)" class="w-8 h-8 rounded-lg bg-slate-100 hover:bg-slate-200 border border-slate-200 flex items-center justify-center font-bold text-[#4a3734] transition-colors">+</button>
                            </div>
                        </div>

                        <!-- Unit Price Override -->
                        <div>
                            <label class="block text-xs font-bold text-[#7a625e] uppercase tracking-wider">Price per Unit (₹)</label>
                            <input type="number" id="selected-garment-rate" value="0.00" class="mt-1.5 block w-full px-3 py-1.5 bg-white border border-[#e2d5d2] rounded-lg text-[#4a3734] font-bold text-sm focus:outline-none">
                        </div>

                        <!-- Garment description options -->
                        <div class="grid grid-cols-2 gap-2">
                            <div>
                                <label class="block text-[10px] font-bold text-[#7a625e] uppercase tracking-wider">Brand</label>
                                <input type="text" id="selected-garment-brand" class="mt-1 block w-full px-3 py-1.5 bg-white border border-[#e2d5d2] rounded-lg text-[#4a3734] text-xs focus:outline-none" placeholder="e.g. Adidas">
                            </div>
                            <div>
                                <label class="block text-[10px] font-bold text-[#7a625e] uppercase tracking-wider">Color</label>
                                <input type="text" id="selected-garment-color" class="mt-1 block w-full px-3 py-1.5 bg-white border border-[#e2d5d2] rounded-lg text-[#4a3734] text-xs focus:outline-none" placeholder="e.g. Blue">
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-[#7a625e] uppercase tracking-wider">Defects / Description</label>
                            <input type="text" id="selected-garment-defect" class="mt-1 block w-full px-3 py-1.5 bg-white border border-[#e2d5d2] rounded-lg text-[#4a3734] text-xs focus:outline-none" placeholder="e.g. Stain on collar, stitch loose">
                        </div>
                    </div>

                    <div class="mt-6 flex space-x-3">
                        <button type="button" class="flex-1 py-2.5 bg-slate-100 text-[#7a625e] rounded-xl text-xs font-bold" data-bs-dismiss="modal">Close</button>
                        <button type="button" onclick="addActiveToCart()" class="flex-1 py-2.5 bg-[#cca096] hover:bg-[#b38278] text-white rounded-xl text-xs font-bold shadow transition-colors">Add to Order</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- MODAL 2: WEIGHT BASED BOOKING MODAL -->
<div class="modal fade" id="weightModal" tabindex="-1" aria-labelledby="weightModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content bg-white border border-[#f2e6e3] rounded-2xl text-[#4a3734]">
            <div class="modal-header border-bottom border-[#f2e6e3] px-6 py-4 bg-[#fef5f4]/30">
                <h5 class="modal-title font-bold text-[#4a3734] flex items-center space-x-2" id="weightModalLabel">
                    <i class="bi bi-box-seam text-emerald-600"></i>
                    <span>Add Weight Based Category</span>
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-6 space-y-4">
                <div>
                    <label class="block text-xs font-bold text-[#7a625e] uppercase tracking-wider mb-2">Weight Service Categories</label>
                    <div class="grid grid-cols-2 gap-2" id="weight-services-container">
                        <?php 
                        $has_weight_service = false;
                        foreach ($services as $s) {
                            if ($s['rate_type'] === 'weight') {
                                $has_weight_service = true;
                                break;
                            }
                        }
                        if (!$has_weight_service): ?>
                            <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-2 rounded-xl text-xs font-bold col-span-2" role="alert">
                                <i class="bi bi-exclamation-triangle-fill me-1"></i> No weight-based dry cleaning services are configured in your database settings table! Please add services in phpMyAdmin.
                            </div>
                        <?php endif; ?>
                        <?php foreach ($services as $s): ?>
                            <?php if ($s['rate_type'] === 'weight'): ?>
                                <button type="button" onclick="selectWeightService(<?php echo $s['id']; ?>, '<?php echo htmlspecialchars($s['name']); ?>', 130)"
                                    class="py-2.5 px-3 rounded-xl text-xs font-bold transition-all weight-service-btn <?php echo ((int)$s['id'] === $default_weight_service_id) ? 'bg-emerald-600 text-white shadow-sm' : 'bg-slate-50 border border-slate-200 text-[#7a625e] hover:text-[#cca096]'; ?>"
                                    id="btn-wservice-<?php echo $s['id']; ?>">
                                    <?php echo htmlspecialchars($s['name']); ?>
                                </button>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3 pt-2">
                    <div>
                        <label class="block text-xs font-bold text-[#7a625e] uppercase tracking-wider">Weight (KG)</label>
                        <input type="number" id="selected-weight-kg" step="0.01" value="1.00" oninput="calculateWeightItemTotal()" class="mt-1 block w-full px-3.5 py-2.5 bg-white border border-[#e2d5d2] rounded-xl text-[#4a3734] font-bold text-sm focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-[#7a625e] uppercase tracking-wider">Price per KG (₹)</label>
                        <input type="number" id="selected-weight-price" value="130" oninput="calculateWeightItemTotal()" class="mt-1 block w-full px-3.5 py-2.5 bg-white border border-[#e2d5d2] rounded-xl text-[#4a3734] font-bold text-sm focus:outline-none">
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold text-[#7a625e] uppercase tracking-wider">Number of Garments</label>
                        <input type="number" id="selected-weight-garments-count" value="1" min="1" class="mt-1 block w-full px-3.5 py-2.5 bg-white border border-[#e2d5d2] rounded-xl text-[#4a3734] text-sm focus:outline-none font-semibold">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-[#7a625e] uppercase tracking-wider">Total Estimate</label>
                        <div class="mt-3.5 text-lg font-black text-emerald-600">₹<span id="weight-item-total-text">130.00</span></div>
                    </div>
                </div>
            </div>
            <div class="modal-footer border-top border-[#f2e6e3] px-6 py-4 flex justify-end space-x-3">
                <button type="button" class="px-4 py-2 bg-slate-100 text-[#7a625e] rounded-xl text-sm font-bold" data-bs-dismiss="modal">Cancel</button>
                <button type="button" onclick="addWeightItemToCart()" class="px-5 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-sm font-black shadow">Add to Cart</button>
            </div>
        </div>
    </div>
</div>

<!-- MODAL 3: TOP UP SERVICES CHECKLIST -->
<div class="modal fade" id="topupsModal" tabindex="-1" aria-labelledby="topupsModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content bg-white border border-[#f2e6e3] rounded-2xl text-[#4a3734] shadow-lg">
            <div class="modal-header border-bottom border-[#f2e6e3] px-6 py-4 bg-[#fef5f4]/30">
                <h5 class="modal-title font-bold text-[#4a3734] flex items-center space-x-2" id="topupsModalLabel">
                    <i class="bi bi-plus-circle text-[#cca096]"></i>
                    <span>Top Up Services Checklist</span>
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-6">
                <div class="text-xs text-[#b38278] bg-[#fcf0ed] border border-[#f5dbd5] p-3.5 rounded-xl mb-4 leading-relaxed font-semibold">
                    <i class="bi bi-info-circle-fill me-1.5 text-[#cca096]"></i>
                    You can select maximum four Top Up Services. The price mentioned here for any would be added to the total bill as it is.
                </div>

                <!-- Top ups list grid -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4" id="top-ups-list-container">
                    <?php foreach ($top_ups as $tu): ?>
                        <div class="bg-[#fffbfb] border border-[#e2d5d2] rounded-xl p-3.5 flex items-center justify-between transition-all top-up-card" id="top-up-card-<?php echo $tu['id']; ?>">
                            <div class="flex items-center space-x-3">
                                <input type="checkbox" id="tu-check-<?php echo $tu['id']; ?>" 
                                    class="tu-checkbox rounded text-[#cca096] focus:ring-0 bg-white border-[#e2d5d2] h-4.5 w-4.5"
                                    data-id="<?php echo $tu['id']; ?>"
                                    data-name="<?php echo htmlspecialchars($tu['name']); ?>"
                                    data-rate="<?php echo floatval($tu['price']); ?>"
                                    onchange="toggleTopUp(this, <?php echo $tu['id']; ?>)">
                                <div>
                                    <span class="block text-sm font-bold text-[#4a3734]"><?php echo htmlspecialchars($tu['name']); ?></span>
                                    <span class="block text-[10px] text-[#7a625e] font-semibold">Rate: ₹<?php echo number_format($tu['price'], 2); ?></span>
                                </div>
                            </div>
                            <!-- Qty adjuster if checked -->
                            <div class="flex items-center space-x-1.5 hidden" id="tu-qty-container-<?php echo $tu['id']; ?>">
                                <input type="number" id="tu-qty-<?php echo $tu['id']; ?>" min="1" value="1" 
                                    class="w-12 text-center py-0.5 bg-white border border-[#e2d5d2] rounded-lg text-xs font-bold text-[#4a3734]"
                                    oninput="updateTopUpQty(<?php echo $tu['id']; ?>)">
                                <span class="text-xs text-[#cca096] font-bold w-12 text-end" id="tu-amt-<?php echo $tu['id']; ?>">₹0.00</span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <div class="modal-footer border-top border-[#f2e6e3] px-6 py-4 flex justify-end">
                <button type="button" class="px-6 py-2.5 bg-[#cca096] hover:bg-[#b38278] text-white rounded-xl text-sm font-black shadow transition-all" data-bs-dismiss="modal">Proceed</button>
            </div>
        </div>
    </div>
</div>

<!-- CLIENT PRICING & LOGIC SCRIPTS -->
<script>
    var pricingTable = <?php echo json_encode($pricing_map); ?>;
    
    var currentServiceId = 0;
    var currentServiceName = '';
    var currentCategoryId = 0; 
    var selectedGarmentId = 0;
    var selectedGarmentName = '';
    
    var selectedWeightServiceId = 0;
    var selectedWeightServiceName = '';
    
    var orderType = '<?php echo $order_type; ?>';
    var customerId = <?php echo $customer_id; ?>;
    var editingOrderId = <?php echo $edit_order_id; ?>;
    var initialOrder = <?php echo json_encode([
        'order' => $edit_order,
        'items' => array_map(function ($item) {
            return [
                'id' => (int)$item['id'],
                'garment_id' => $item['garment_id'] !== null ? (int)$item['garment_id'] : null,
                'garment_name' => $item['garment_name'] ?: 'Weight-Based Laundry',
                'service_id' => (int)$item['service_id'],
                'service_name' => $item['service_name'],
                'quantity' => (int)$item['quantity'],
                'rate' => (float)$item['rate'],
                'amount' => (float)$item['amount'],
                'brand' => $item['brand'],
                'color' => $item['color'],
                'defect_description' => $item['defect_description'],
                'weight' => $item['weight'] !== null ? (float)$item['weight'] : null,
                'number_of_garments' => $item['number_of_garments'] !== null ? (int)$item['number_of_garments'] : null
            ];
        }, $edit_items),
        'top_ups' => array_map(function ($top_up) {
            return [
                'id' => (int)$top_up['top_up_id'],
                'name' => $top_up['topup_name'],
                'rate' => (float)$top_up['rate'],
                'qty' => (int)$top_up['quantity'],
                'amount' => (float)$top_up['amount']
            ];
        }, $edit_top_ups)
    ], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT); ?>;
    var taxRate = editingOrderId ? parseFloat(initialOrder.order.tax_rate) : 18.00;
    var cartItems = [];
    var selectedTopUps = {};
    var isExpress = false;

    document.addEventListener('DOMContentLoaded', function() {
        var defaultPieceService = $("#btn-service-<?php echo $default_piece_service_id; ?>");
        if (defaultPieceService.length) {
            defaultPieceService.click();
        }
        
        var defaultWeightService = $("#btn-wservice-<?php echo $default_weight_service_id; ?>");
        if (defaultWeightService.length) {
            defaultWeightService.click();
        }

        if (initialOrder.order) {
            cartItems = initialOrder.items;
            isExpress = parseInt(initialOrder.order.express_service, 10) === 1;
            if (isExpress) {
                $("#btn-express-service").addClass("border-amber-500 bg-amber-500/10 text-amber-600").removeClass("border-[#e2d5d2] text-[#7a625e] bg-white");
            }
            initialOrder.top_ups.forEach(function(topUp) {
                var checkbox = $("#tu-check-" + topUp.id);
                if (checkbox.length) {
                    checkbox.prop("checked", true);
                    $("#tu-qty-" + topUp.id).val(topUp.qty);
                    $("#tu-qty-container-" + topUp.id).removeClass("hidden");
                    $("#tu-amt-" + topUp.id).text("₹" + parseFloat(topUp.amount).toFixed(2));
                    $("#top-up-card-" + topUp.id).addClass("border-[#cca096] bg-[#fef5f4]/50");
                    selectedTopUps[topUp.id] = topUp;
                }
            });
            renderCartTable();
        }

        $(window).keydown(function(event) {
            if ((event.ctrlKey || event.metaKey) && event.keyCode === 83) { 
                event.preventDefault();
                submitOrder();
            }
        });
    });

    function selectService(id, name) {
        currentServiceId = id;
        currentServiceName = name;
        $(".service-tab-btn").removeClass("bg-[#cca096] text-white shadow-sm").addClass("bg-slate-100 text-[#7a625e]");
        $("#btn-service-" + id).addClass("bg-[#cca096] text-white shadow-sm").removeClass("bg-slate-100 text-[#7a625e]");
        
        updatePriceDisplayBadges();
        resetActiveSelection();
    }

    function selectCategory(id) {
        currentCategoryId = id;
        $(".cat-tab-btn").removeClass("bg-[#fef5f4] text-[#cca096] border-[#f5dbd5]").addClass("bg-slate-100 text-[#7a625e] border-transparent");
        if (id === 0) {
            $("#btn-cat-all").addClass("bg-[#fef5f4] text-[#cca096] border-[#f5dbd5]").removeClass("bg-slate-100 text-[#7a625e] border-transparent");
        } else {
            $("#btn-cat-" + id).addClass("bg-[#fef5f4] text-[#cca096] border-[#f5dbd5]").removeClass("bg-slate-100 text-[#7a625e] border-transparent");
        }
        
        filterGarments();
    }

    function filterGarments() {
        var query = $("#modal-garment-search").val().toLowerCase();
        
        $(".garment-card").each(function() {
            var item = $(this);
            var name = item.data('name').toLowerCase();
            var cat = parseInt(item.data('cat'));
            
            var matchCat = (currentCategoryId === 0 || cat === currentCategoryId);
            var matchQuery = (query === '' || name.indexOf(query) !== -1);
            
            if (matchCat && matchQuery) {
                item.show();
            } else {
                item.hide();
            }
        });
    }

    function updatePriceDisplayBadges() {
        $(".garment-price-badge").each(function() {
            var badge = $(this);
            var garmentId = badge.data('garment-id');
            var key = garmentId + "_" + currentServiceId;
            var price = pricingTable[key] ? pricingTable[key] : 0.00;
            badge.text("₹" + parseFloat(price).toFixed(0));
        });
    }

    function clickGarmentCard(card) {
        var item = $(card);
        selectedGarmentId = parseInt(item.data('id'));
        selectedGarmentName = item.data('name');
        
        $(".garment-card").removeClass("border-[#cca096] bg-[#fef5f4]/50 shadow-sm").addClass("border-[#e2d5d2] bg-[#fffbfb]");
        item.addClass("border-[#cca096] bg-[#fef5f4]/50 shadow-sm").removeClass("border-[#e2d5d2] bg-[#fffbfb]");
        
        $("#selected-garment-name").text(selectedGarmentName);
        
        var key = selectedGarmentId + "_" + currentServiceId;
        var price = pricingTable[key] ? pricingTable[key] : 105.00; 
        $("#selected-garment-rate").val(parseFloat(price).toFixed(2));
        $("#selected-garment-qty").val(1);
    }

    function adjustQty(amount) {
        var qty = parseInt($("#selected-garment-qty").val()) + amount;
        if (qty < 1) qty = 1;
        $("#selected-garment-qty").val(qty);
    }

    function resetActiveSelection() {
        selectedGarmentId = 0;
        selectedGarmentName = '';
        $("#selected-garment-name").text("None Selected");
        $("#selected-garment-rate").val("0.00");
        $("#selected-garment-qty").val(1);
        $("#selected-garment-brand").val("");
        $("#selected-garment-color").val("");
        $("#selected-garment-defect").val("");
        $(".garment-card").removeClass("border-[#cca096] bg-[#fef5f4]/50");
    }

    function openGarmentModal() {
        if (!currentServiceId || !$("#btn-service-" + currentServiceId).length) {
            var defaultPieceService = $("#btn-service-<?php echo $default_piece_service_id; ?>");
            if (defaultPieceService.length) {
                defaultPieceService.trigger("click");
            }
        }
        resetActiveSelection();
        var garmentModal = new bootstrap.Modal(document.getElementById('garmentModal'));
        garmentModal.show();
    }

    function addActiveToCart() {
        if (selectedGarmentId === 0) {
            alert("Please select a garment first!");
            return;
        }
        if (currentServiceId === 0 || isNaN(currentServiceId)) {
            alert("Please select a service category (e.g. Dry Clean, Steam Iron) from the tabs before adding.");
            return;
        }
        
        var qty = parseInt($("#selected-garment-qty").val());
        var rate = parseFloat($("#selected-garment-rate").val());
        var brand = $("#selected-garment-brand").val() || 'Various';
        var color = $("#selected-garment-color").val() || 'Mixed';
        var defect = $("#selected-garment-defect").val() || 'None';
        
        var cartItem = {
            id: Date.now(), 
            garment_id: selectedGarmentId,
            garment_name: selectedGarmentName,
            service_id: currentServiceId,
            service_name: currentServiceName,
            quantity: qty,
            rate: rate,
            amount: qty * rate,
            brand: brand,
            color: color,
            defect_description: defect,
            weight: null,
            number_of_garments: null
        };
        
        cartItems.push(cartItem);
        renderCartTable();
        
        var modal = bootstrap.Modal.getInstance(document.getElementById('garmentModal'));
        modal.hide();
    }

    // Weight Operations
    function selectWeightService(id, name, price) {
        selectedWeightServiceId = id;
        selectedWeightServiceName = name;
        $(".weight-service-btn").removeClass("bg-emerald-600 text-white shadow-sm").addClass("bg-slate-50 border-slate-200 text-[#7a625e]");
        $("#btn-wservice-" + id).addClass("bg-emerald-600 text-white shadow-sm").removeClass("bg-slate-50 border-slate-200 text-[#7a625e]");
        
        $("#selected-weight-price").val(price);
        calculateWeightItemTotal();
    }

    function calculateWeightItemTotal() {
        var kg = parseFloat($("#selected-weight-kg").val() || 0);
        var price = parseFloat($("#selected-weight-price").val() || 0);
        var total = kg * price;
        $("#weight-item-total-text").text(total.toFixed(2));
    }

    function openWeightModal() {
        if (!selectedWeightServiceId || !$("#btn-wservice-" + selectedWeightServiceId).length) {
            var defaultWeightService = $("#btn-wservice-<?php echo $default_weight_service_id; ?>");
            if (defaultWeightService.length) {
                defaultWeightService.trigger("click");
            }
        }
        var weightModal = new bootstrap.Modal(document.getElementById('weightModal'));
        weightModal.show();
    }

    function addWeightItemToCart() {
        if (selectedWeightServiceId === 0) {
            alert("Please select a weight category first!");
            return;
        }

        var kg = parseFloat($("#selected-weight-kg").val());
        var price = parseFloat($("#selected-weight-price").val());
        var total = kg * price;
        var count = parseInt($("#selected-weight-garments-count").val());

        var cartItem = {
            id: Date.now(),
            garment_id: null,
            garment_name: "Weight-Based Laundry",
            service_id: selectedWeightServiceId,
            service_name: selectedWeightServiceName,
            quantity: 1,
            rate: price,
            amount: total,
            brand: "Various",
            color: "Mixed",
            defect_description: "Weight Booking",
            weight: kg,
            number_of_garments: count
        };

        cartItems.push(cartItem);
        renderCartTable();

        var modal = bootstrap.Modal.getInstance(document.getElementById('weightModal'));
        modal.hide();
    }

    // Render cart items
    function renderCartTable() {
        var tbody = $("#cart-tbody");
        tbody.find("tr:not(#empty-cart-row)").remove();
        
        if (cartItems.length === 0) {
            $("#empty-cart-row").show();
            $("#cart-item-count").text("0 items");
        } else {
            $("#empty-cart-row").hide();
            $("#cart-item-count").text(cartItems.length + " items");
            
            cartItems.forEach(function(item) {
                var isWeightItem = item.weight !== null && item.weight !== undefined;
                var sizeText = isWeightItem ? item.weight.toFixed(2) + " KG (" + item.number_of_garments + " pcs)" : item.quantity + " Pcs";
                var sizeMarkup = sizeText;
                var rateMarkup = "₹" + item.rate.toFixed(2);
                if (editingOrderId) {
                    sizeMarkup = isWeightItem
                        ? `<div class="flex flex-col items-center gap-1">
                               <label class="text-[9px] text-slate-500">KG <input type="number" min="0.01" step="0.01" value="${item.weight}" onchange="updateCartItem(${item.id}, 'weight', this.value)" class="w-16 border border-[#e2d5d2] rounded px-1 py-0.5 text-center"></label>
                               <label class="text-[9px] text-slate-500">PCS <input type="number" min="1" step="1" value="${item.number_of_garments}" onchange="updateCartItem(${item.id}, 'number_of_garments', this.value)" class="w-16 border border-[#e2d5d2] rounded px-1 py-0.5 text-center"></label>
                           </div>`
                        : `<input type="number" min="1" step="1" value="${item.quantity}" onchange="updateCartItem(${item.id}, 'quantity', this.value)" class="w-16 border border-[#e2d5d2] rounded px-1 py-1 text-center">`;
                    rateMarkup = `<input type="number" min="0" step="0.01" value="${item.rate.toFixed(2)}" onchange="updateCartItem(${item.id}, 'rate', this.value)" class="w-20 border border-[#e2d5d2] rounded px-1 py-1 text-end">`;
                }
                var rowHtml = `
                    <tr id="row-${item.id}">
                        <td class="py-3 font-bold text-[#4a3734]">${item.garment_name}</td>
                        <td class="py-3 text-[#7a625e] text-xs font-semibold">${item.service_name}</td>
                        <td class="py-3 text-center text-[#4a3734] font-black text-sm">${sizeMarkup}</td>
                        <td class="py-3 text-end text-[#7a625e] text-sm font-semibold">${rateMarkup}</td>
                        <td class="py-3 text-end text-[#4a3734] font-black text-sm">₹${item.amount.toFixed(2)}</td>
                        <td class="py-3 text-end text-[10px] text-[#7a625e] font-semibold">${item.brand} | ${item.color}</td>
                        <td class="py-3 text-end">
                            <button type="button" onclick="removeFromCart(${item.id})" class="text-rose-600 hover:text-rose-500 p-1">
                                <i class="bi bi-trash"></i>
                            </button>
                        </td>
                    </tr>
                `;
                tbody.append(rowHtml);
            });
        }
        
        calculateSummary();
    }

    function updateCartItem(id, field, value) {
        var item = cartItems.find(function(cartItem) {
            return parseInt(cartItem.id, 10) === parseInt(id, 10);
        });
        var updatedValue = parseFloat(value);
        if (!item || !Number.isFinite(updatedValue) || updatedValue < 0) {
            renderCartTable();
            return;
        }

        if (field === 'quantity' || field === 'number_of_garments') {
            updatedValue = Math.max(1, Math.floor(updatedValue));
        }
        item[field] = updatedValue;
        item.amount = item.weight !== null && item.weight !== undefined
            ? item.weight * item.rate
            : item.quantity * item.rate;
        renderCartTable();
    }

    function removeFromCart(id) {
        cartItems = cartItems.filter(function(item) {
            return item.id !== id;
        });
        renderCartTable();
    }

    function openTopUpsModal() {
        var topupsModal = new bootstrap.Modal(document.getElementById('topupsModal'));
        topupsModal.show();
    }

    function toggleTopUp(checkbox, id) {
        var checked = checkbox.checked;
        var name = $(checkbox).data('name');
        var rate = parseFloat($(checkbox).data('rate'));
        
        if (checked) {
            if (Object.keys(selectedTopUps).length >= 4) {
                alert("You can select maximum 4 top up services!");
                checkbox.checked = false;
                return;
            }
            
            selectedTopUps[id] = {
                id: id,
                name: name,
                rate: rate,
                qty: 1,
                amount: rate
            };
            
            $("#top-up-card-" + id).addClass("border-[#cca096] bg-[#fef5f4]/50");
            $("#tu-qty-container-" + id).removeClass("hidden");
            $("#tu-qty-" + id).val(1);
            $("#tu-amt-" + id).text("₹" + rate.toFixed(2));
        } else {
            delete selectedTopUps[id];
            $("#top-up-card-" + id).removeClass("border-[#cca096] bg-[#fef5f4]/50");
            $("#tu-qty-container-" + id).addClass("hidden");
        }
        
        if (Object.keys(selectedTopUps).length > 0) {
            $("#top-up-badge-container").removeClass("hidden");
        } else {
            $("#top-up-badge-container").addClass("hidden");
        }
        
        calculateSummary();
    }

    function updateTopUpQty(id) {
        var qty = parseInt($("#tu-qty-" + id).val() || 1);
        if (qty < 1) qty = 1;
        
        if (selectedTopUps[id]) {
            selectedTopUps[id].qty = qty;
            selectedTopUps[id].amount = qty * selectedTopUps[id].rate;
            $("#tu-amt-" + id).text("₹" + selectedTopUps[id].amount.toFixed(2));
        }
        
        calculateSummary();
    }

    function toggleExpress() {
        isExpress = !isExpress;
        if (isExpress) {
            $("#btn-express-service").addClass("border-amber-500 bg-amber-500/10 text-amber-600").removeClass("border-[#e2d5d2] text-[#7a625e] bg-white");
        } else {
            $("#btn-express-service").removeClass("border-amber-500 bg-amber-500/10 text-amber-600").addClass("border-[#e2d5d2] text-[#7a625e] bg-white");
        }
        calculateSummary();
    }

    function calculateSummary() {
        var subtotal = 0;
        var pieces = 0;
        
        cartItems.forEach(function(item) {
            subtotal += item.amount;
            pieces += item.weight ? item.number_of_garments : item.quantity;
        });
        
        Object.values(selectedTopUps).forEach(function(tu) {
            subtotal += tu.amount;
        });
        
        if (isExpress) {
            subtotal += 50.00; 
        }
        
        var discountType = $("#discount-type").val();
        var discountVal = parseFloat($("#discount-val").val() || 0);
        var discountAmt = 0;
        if (discountType === 'percentage') {
            discountAmt = subtotal * (discountVal / 100);
        } else {
            discountAmt = discountVal;
        }
        discountAmt = Math.min(subtotal, discountAmt);
        
        var preTaxTotal = subtotal - discountAmt;
        var taxAmt = preTaxTotal > 0 ? preTaxTotal * (taxRate / 100) : 0;
        
        var grandTotal = preTaxTotal + taxAmt;
        var advancePaid = parseFloat($("#advance-paid").val() || 0);
        var due = Math.max(0, grandTotal - advancePaid);
        
        $("#summary-pieces").text(pieces);
        $("#summary-subtotal").text("₹" + subtotal.toFixed(2));
        $("#summary-tax").text("₹" + taxAmt.toFixed(2));
        $("#summary-grandtotal").text("₹" + grandTotal.toFixed(2));
        $("#summary-due").text("₹" + due.toFixed(2));
    }

    function getSignature() {
        alert("Signature Capture initialized: Place signature on client tablet console!");
    }

    function submitOrder() {
        if (cartItems.length === 0) {
            alert("Your booking cart is empty! Please add a garment or weight category first.");
            return;
        }
        
        var subtotal = 0;
        cartItems.forEach(function(item) {
            subtotal += item.amount;
        });
        Object.values(selectedTopUps).forEach(function(tu) {
            subtotal += tu.amount;
        });
        if (isExpress) {
            subtotal += 50.00;
        }
        
        var discountType = $("#discount-type").val();
        var discountVal = parseFloat($("#discount-val").val() || 0);
        var discountAmt = 0;
        if (discountType === 'percentage') {
            discountAmt = subtotal * (discountVal / 100);
        } else {
            discountAmt = discountVal;
        }
        
        var preTaxTotal = subtotal - discountAmt;
        var taxAmt = preTaxTotal > 0 ? preTaxTotal * (taxRate / 100) : 0;
        var grandTotal = preTaxTotal + taxAmt;
        var advancePaid = parseFloat($("#advance-paid").val() || 0);
        var due = Math.max(0, grandTotal - advancePaid);
        
        var dueDate = $("#due-date").val();
        var dueTime = $("#due-time").val();
        var fullDueDateTime = dueDate + " " + dueTime + ":00";
        
        var orderData = {
            order_id: editingOrderId,
            customer_id: customerId,
            order_type: orderType,
            due_date: fullDueDateTime,
            notes: $("#order-notes").val(),
            internal_notes: $("#internal-notes").val(),
            home_delivery: $("#flag-home-deliver").is(":checked") ? 1 : 0,
            send_sms: $("#flag-send-sms").is(":checked") ? 1 : 0,
            send_email: $("#flag-send-email").is(":checked") ? 1 : 0,
            print_tags: $("#flag-print-tags").is(":checked") ? 1 : 0,
            express_service: isExpress ? 1 : 0,
            subtotal: subtotal,
            tax_rate: taxRate,
            tax_amount: taxAmt,
            discount_type: discountType,
            discount_value: discountVal,
            discount_amount: discountAmt,
            grand_total: grandTotal,
            advance_paid: advancePaid,
            balance_due: due,
            payment_method: $("#payment-method").val(),
            items: cartItems,
            top_ups: Object.values(selectedTopUps)
        };
        
        $.ajax({
            url: 'save-order.php',
            type: 'POST',
            contentType: 'application/json',
            data: JSON.stringify(orderData),
            success: function(response) {
                try {
                    var res = typeof response === 'string' ? JSON.parse(response) : response;
                    if (res.status === 'success') {
                        window.location.href = "invoice.php?id=" + res.order_id;
                    } else {
                        alert("Error saving order: " + res.message);
                    }
                } catch(e) {
                    alert("Order processed but server response was invalid. Details: " + e.message);
                }
            },
            error: function(xhr, status, error) {
                alert("AJAX Error: " + error);
            }
        });
    }
</script>

<?php
include 'footer.php';
?>
