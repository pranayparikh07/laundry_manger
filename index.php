<?php
require_once 'db.php';

$search_query = trim($_GET['q'] ?? '');
$search_type  = $_GET['type'] ?? 'customer'; // 'customer' or 'invoice'
$results = [];

// Handle Search Operations
if ($search_query !== '') {
    if ($search_type === 'customer') {
        $q = "%$search_query%";
        $stmt = $pdo->prepare("SELECT * FROM customers WHERE name LIKE ? OR mobile LIKE ? OR address LIKE ? OR id = ? ORDER BY id DESC LIMIT 50");
        $stmt->execute([$q, $q, $q, is_numeric($search_query) ? intval($search_query) : 0]);
        $results = $stmt->fetchAll();
    } else {
        $q = "%$search_query%";
        $stmt = $pdo->prepare("SELECT o.*, c.name as customer_name, c.mobile as customer_mobile 
                               FROM orders o 
                               JOIN customers c ON o.customer_id = c.id 
                               WHERE o.order_number LIKE ? OR c.name LIKE ? OR c.mobile LIKE ?
                               ORDER BY o.id DESC LIMIT 50");
        $stmt->execute([$q, $q, $q]);
        $results = $stmt->fetchAll();
    }
} else {
    // Show recent records
    if ($search_type === 'customer') {
        $stmt = $pdo->query("SELECT * FROM customers ORDER BY id DESC LIMIT 5");
        $results = $stmt->fetchAll();
    } else {
        $stmt = $pdo->query("SELECT o.*, c.name as customer_name, c.mobile as customer_mobile 
                             FROM orders o 
                             JOIN customers c ON o.customer_id = c.id 
                             ORDER BY o.id DESC LIMIT 5");
        $results = $stmt->fetchAll();
    }
}

// Handle Add Customer POST request
$error_msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_customer') {
    $name    = trim($_POST['name'] ?? '');
    $mobile  = trim($_POST['mobile'] ?? '');
    $email   = trim($_POST['email'] ?? '');
    $address = trim($_POST['address'] ?? '');

    if (!empty($name) && !empty($mobile)) {
        try {
            $stmt = $pdo->prepare("INSERT INTO customers (name, mobile, email, address, rating, loyalty_points) VALUES (?, ?, ?, ?, 5.0, 0)");
            $stmt->execute([$name, $mobile, $email, $address]);
            $new_customer_id = $pdo->lastInsertId();
            
            header("Location: customer-details.php?id=" . $new_customer_id . "&success=created");
            exit;
        } catch (\PDOException $e) {
            if ($e->getCode() == 23000) {
                $error_msg = "A customer with this mobile number already exists!";
            } else {
                $error_msg = "Error registering customer: " . $e->getMessage();
            }
        }
    } else {
        $error_msg = "Customer Name and Mobile Number are required!";
    }
}

include 'header.php';
?>

<!-- Title Header -->
<div class="mb-6 flex flex-col md:flex-row md:items-center md:justify-between space-y-4 md:space-y-0">
    <div>
        <h1 class="text-2xl font-bold text-[#4a3734] tracking-tight">Main Console Dashboard</h1>
        <p class="text-[#7a625e] text-sm font-medium">Register new clients, locate bills, and initiate order bookings.</p>
    </div>
    <div class="flex flex-wrap gap-2 items-center">
        <!-- New Customer trigger -->
        <button type="button" data-bs-toggle="modal" data-bs-target="#addCustomerModal"
            class="px-4 py-2.5 bg-[#cca096] hover:bg-[#b38278] text-white rounded-xl shadow transition-colors text-sm font-bold flex items-center space-x-2">
            <i class="bi bi-person-plus text-base"></i>
            <span>ADD NEW CUSTOMER</span>
        </button>

        <a href="dashboard.php" 
            class="px-4 py-2.5 bg-white hover:bg-[#fef5f4] border border-[#e2d5d2] text-[#7a625e] rounded-xl text-sm font-semibold flex items-center space-x-2 transition-colors shadow-sm">
            <i class="bi bi-graph-up-arrow text-base"></i>
            <span>DAILY DASHBOARD</span>
        </a>
    </div>
</div>

<?php if ($error_msg): ?>
    <div class="mb-6 bg-[#fce8e6] border border-[#f5c2c1] text-[#c5221f] px-4 py-3 rounded-xl text-sm font-semibold" role="alert">
        <span><?php echo htmlspecialchars($error_msg); ?></span>
    </div>
<?php endif; ?>

<!-- Central Search Box -->
<div class="bg-white rounded-2xl border border-[#f2e6e3] p-6 md:p-8 max-w-4xl mx-auto shadow-sm">
    <form method="GET" action="index.php" class="space-y-6">
        <!-- Radio Select Toggles -->
        <div class="flex flex-col md:flex-row space-y-3 md:space-y-0 md:space-x-8 justify-center items-start md:items-center">
            <label class="flex items-center space-x-3 cursor-pointer group">
                <input type="radio" name="type" value="customer" <?php echo ($search_type === 'customer') ? 'checked' : ''; ?>
                    class="h-5 w-5 text-[#cca096] focus:ring-[#cca096] border-[#e2d5d2] bg-[#fffbfb] focus:ring-offset-white"
                    onchange="this.form.submit()">
                <span class="text-sm font-semibold text-[#7a625e] group-hover:text-[#4a3734] transition-colors">
                    Search Customer (Name, Address, Mobile, ID)
                </span>
            </label>
            
            <label class="flex items-center space-x-3 cursor-pointer group">
                <input type="radio" name="type" value="invoice" <?php echo ($search_type === 'invoice') ? 'checked' : ''; ?>
                    class="h-5 w-5 text-[#cca096] focus:ring-[#cca096] border-[#e2d5d2] bg-[#fffbfb] focus:ring-offset-white"
                    onchange="this.form.submit()">
                <span class="text-sm font-semibold text-[#7a625e] group-hover:text-[#4a3734] transition-colors">
                    Search Invoice for Delivery/Payment
                </span>
            </label>
        </div>

        <!-- Text Input & Search Button -->
        <div class="flex flex-col sm:flex-row space-y-3 sm:space-y-0 sm:space-x-3">
            <div class="relative flex-1">
                <span class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none text-slate-400">
                    <i class="bi bi-search text-lg"></i>
                </span>
                <input type="text" name="q" value="<?php echo htmlspecialchars($search_query); ?>"
                    class="block w-full pl-11 pr-4 py-3.5 bg-[#fffbfb] border border-[#e2d5d2] rounded-xl text-[#4a3734] placeholder-slate-400 focus:outline-none focus:ring-1 focus:ring-[#cca096] transition-all text-base font-semibold"
                    placeholder="<?php echo ($search_type === 'customer') ? 'Enter Customer Name, Phone, or Address...' : 'Enter Invoice ID...'; ?>">
            </div>
            <button type="submit" 
                class="px-8 py-3.5 bg-[#cca096] hover:bg-[#b38278] text-white rounded-xl font-bold tracking-wide shadow transition-colors flex items-center justify-center space-x-2">
                <span>Search</span>
            </button>
        </div>
    </form>
</div>

<!-- Results Area -->
<div class="mt-8 max-w-4xl mx-auto">
    <div class="flex justify-between items-center mb-4">
        <h2 class="text-lg font-bold text-[#4a3734]">
            <?php echo ($search_query !== '') ? 'Search Results' : 'Recent Records'; ?> 
            <span class="text-xs bg-white text-[#7a625e] px-2.5 py-1 rounded-md border border-[#f2e6e3] ms-2 font-semibold">
                <?php echo count($results); ?> entries found
            </span>
        </h2>
    </div>

    <?php if (empty($results)): ?>
        <div class="bg-white border border-[#f2e6e3] rounded-2xl p-12 text-center shadow-sm">
            <div class="text-slate-300 mb-3">
                <i class="bi bi-folder-x text-5xl"></i>
            </div>
            <h3 class="text-[#7a625e] font-bold">No entries match your search</h3>
            <p class="text-slate-400 text-sm mt-1">Try check the spelling or search by different keyword terms.</p>
        </div>
    <?php else: ?>
        <div class="bg-white rounded-2xl border border-[#f2e6e3] overflow-hidden shadow-sm">
            <?php if ($search_type === 'customer'): ?>
                <!-- Customers Table -->
                <div class="overflow-x-auto">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="bg-[#fef5f4] border-bottom border-[#f2e6e3]">
                            <tr>
                                <th class="px-6 py-4 text-xs font-bold uppercase tracking-wider text-[#7a625e] hide-wearable">ID</th>
                                <th class="px-6 py-4 text-xs font-bold uppercase tracking-wider text-[#7a625e]">Name & Details</th>
                                <th class="px-6 py-4 text-xs font-bold uppercase tracking-wider text-[#7a625e] hide-wearable">Mobile</th>
                                <th class="px-6 py-4 text-xs font-bold uppercase tracking-wider text-[#7a625e]">Outstanding</th>
                                <th class="px-6 py-4 text-xs font-bold uppercase tracking-wider text-[#7a625e] text-end">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#f2e6e3]">
                            <?php foreach ($results as $customer): ?>
                                <tr>
                                    <td class="px-6 py-4 font-semibold text-slate-400 hide-wearable">
                                        #<?php echo str_pad($customer['id'], 5, '0', STR_PAD_LEFT); ?>
                                    </td>
                                    <td class="px-6 py-4">
                                        <div class="flex items-center space-x-3">
                                            <div class="w-9 h-9 rounded-full bg-[#fef5f4] border border-[#f5dbd5] flex items-center justify-center font-black text-[#cca096]">
                                                <?php echo strtoupper(substr($customer['name'], 0, 1)); ?>
                                            </div>
                                            <div>
                                                <span class="block text-sm font-bold text-[#4a3734]"><?php echo htmlspecialchars($customer['name']); ?></span>
                                                <span class="block text-xs text-[#7a625e] mt-0.5 truncate max-w-xs"><?php echo htmlspecialchars($customer['address']); ?></span>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 text-[#4a3734] text-sm font-medium hide-wearable">
                                        <?php echo htmlspecialchars($customer['mobile']); ?>
                                    </td>
                                    <td class="px-6 py-4">
                                        <?php if ($customer['outstanding_amount'] > 0): ?>
                                            <span class="text-sm font-bold text-rose-600">₹<?php echo number_format($customer['outstanding_amount'], 2); ?></span>
                                        <?php else: ?>
                                            <span class="text-sm font-semibold text-slate-400">₹0.00</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="px-6 py-4 text-end">
                                        <a href="customer-details.php?id=<?php echo $customer['id']; ?>"
                                            class="inline-flex items-center space-x-1.5 px-3.5 py-2 bg-[#fef5f4] hover:bg-[#cca096] border border-[#f5dbd5] text-[#cca096] hover:text-white rounded-lg text-xs font-bold transition-all shadow-sm">
                                            <span>View Profile</span>
                                            <i class="bi bi-chevron-right"></i>
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <!-- Invoices Table -->
                <div class="overflow-x-auto">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="bg-[#fef5f4] border-bottom border-[#f2e6e3]">
                            <tr>
                                <th class="px-6 py-4 text-xs font-bold uppercase tracking-wider text-[#7a625e]">Invoice ID</th>
                                <th class="px-6 py-4 text-xs font-bold uppercase tracking-wider text-[#7a625e]">Customer</th>
                                <th class="px-6 py-4 text-xs font-bold uppercase tracking-wider text-[#7a625e] hide-wearable">Order Date</th>
                                <th class="px-6 py-4 text-xs font-bold uppercase tracking-wider text-[#7a625e] hide-wearable">Due Date</th>
                                <th class="px-6 py-4 text-xs font-bold uppercase tracking-wider text-[#7a625e]">Grand Total</th>
                                <th class="px-6 py-4 text-xs font-bold uppercase tracking-wider text-[#7a625e]">Status</th>
                                <th class="px-6 py-4 text-xs font-bold uppercase tracking-wider text-[#7a625e] text-end">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#f2e6e3]">
                            <?php foreach ($results as $order): ?>
                                <tr>
                                    <td class="px-6 py-4 font-bold text-[#cca096]">
                                        <?php echo htmlspecialchars($order['order_number']); ?>
                                    </td>
                                    <td class="px-6 py-4">
                                        <div>
                                            <span class="block text-sm font-bold text-[#4a3734]"><?php echo htmlspecialchars($order['customer_name']); ?></span>
                                            <span class="block text-xs text-[#7a625e] mt-0.5"><?php echo htmlspecialchars($order['customer_mobile']); ?></span>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 text-[#7a625e] text-sm hide-wearable">
                                        <?php echo date('d M Y', strtotime($order['order_date'])); ?>
                                    </td>
                                    <td class="px-6 py-4 text-[#7a625e] text-sm font-semibold hide-wearable">
                                        <?php echo date('d M Y h:i A', strtotime($order['due_date'])); ?>
                                    </td>
                                    <td class="px-6 py-4 text-sm font-bold text-[#4a3734]">
                                        ₹<?php echo number_format($order['grand_total'], 2); ?>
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
                                    <td class="px-6 py-4 text-end">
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
    <?php endif; ?>
</div>

<!-- Add Customer Modal -->
<div class="modal fade" id="addCustomerModal" tabindex="-1" aria-labelledby="addCustomerModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content bg-white border border-[#f2e6e3] rounded-2xl text-[#4a3734]">
            <div class="modal-header border-bottom border-[#f2e6e3] px-6 py-4 bg-[#fef5f4]/30">
                <h5 class="modal-title font-bold text-[#4a3734] flex items-center space-x-2" id="addCustomerModalLabel">
                    <i class="bi bi-person-plus text-[#cca096]"></i>
                    <span>ADD NEW CUSTOMER</span>
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="index.php" method="POST">
                <input type="hidden" name="action" value="add_customer">
                <div class="modal-body p-6 space-y-4">
                    <div>
                        <label for="cust_name" class="block text-xs font-bold text-[#7a625e] uppercase tracking-wider">Full Name *</label>
                        <input id="cust_name" name="name" type="text" required 
                            class="mt-1 block w-full px-4 py-2.5 bg-[#fffbfb] border border-[#e2d5d2] rounded-xl text-[#4a3734] placeholder-slate-400 focus:outline-none focus:ring-1 focus:ring-[#cca096] transition-all text-sm font-semibold"
                            placeholder="e.g. Vishwajeet Vala">
                    </div>

                    <div>
                        <label for="cust_mobile" class="block text-xs font-bold text-[#7a625e] uppercase tracking-wider">Mobile Number *</label>
                        <input id="cust_mobile" name="mobile" type="tel" required 
                            class="mt-1 block w-full px-4 py-2.5 bg-[#fffbfb] border border-[#e2d5d2] rounded-xl text-[#4a3734] placeholder-slate-400 focus:outline-none focus:ring-1 focus:ring-[#cca096] transition-all text-sm font-semibold"
                            placeholder="e.g. 7624070611">
                    </div>

                    <div>
                        <label for="cust_email" class="block text-xs font-bold text-[#7a625e] uppercase tracking-wider">Email Address</label>
                        <input id="cust_email" name="email" type="email"
                            class="mt-1 block w-full px-4 py-2.5 bg-[#fffbfb] border border-[#e2d5d2] rounded-xl text-[#4a3734] placeholder-slate-400 focus:outline-none focus:ring-1 focus:ring-[#cca096] transition-all text-sm font-semibold"
                            placeholder="e.g. name@domain.com">
                    </div>

                    <div>
                        <label for="cust_address" class="block text-xs font-bold text-[#7a625e] uppercase tracking-wider">Billing Address</label>
                        <textarea id="cust_address" name="address" rows="3"
                            class="mt-1 block w-full px-4 py-2.5 bg-[#fffbfb] border border-[#e2d5d2] rounded-xl text-[#4a3734] placeholder-slate-400 focus:outline-none focus:ring-1 focus:ring-[#cca096] transition-all text-sm font-semibold"
                            placeholder="e.g. Sabarmati Ahmedabad Gujarat"></textarea>
                    </div>
                </div>
                <div class="modal-footer border-top border-[#f2e6e3] px-6 py-4 flex justify-end space-x-3">
                    <button type="button" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-[#7a625e] rounded-xl text-sm font-bold" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="px-5 py-2 bg-[#cca096] hover:bg-[#b38278] text-white rounded-xl text-sm font-black transition-colors shadow">Register Customer</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php
include 'footer.php';
?>
