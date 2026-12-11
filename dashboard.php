<?php
require_once 'db.php';

// Compute Live Dashboard Metrics
// 1. Sales & Orders Today
$stmt_today = $pdo->query("SELECT SUM(grand_total) as sales_today, COUNT(*) as count_today FROM orders WHERE order_date = CURDATE() AND status != 'Cancelled'");
$today_row = $stmt_today->fetch();
$sales_today = floatval($today_row['sales_today'] ?? 0);
$orders_today = intval($today_row['count_today'] ?? 0);

// 2. Payments Collected Today
$stmt_pay = $pdo->query("SELECT SUM(amount) as pay_today FROM payments WHERE DATE(payment_date) = CURDATE()");
$pay_today = floatval($stmt_pay->fetch()['pay_today'] ?? 0);

// 3. Expenses Mapped Today (New Feature)
$stmt_exp = $pdo->query("SELECT SUM(amount) as exp_today FROM expenses WHERE expense_date = CURDATE()");
$expenses_today = floatval($stmt_exp->fetch()['exp_today'] ?? 0);

// Calculate Net Income Today
$net_today = $sales_today - $expenses_today;

// 4. Pending Queue
$stmt_pending = $pdo->query("SELECT COUNT(*) as pending_count FROM orders WHERE status IN ('Pending', 'Processing', 'Ready')");
$pending_count = intval($stmt_pending->fetch()['pending_count'] ?? 0);

// 5. Status Breakdown
$status_counts = ['Pending' => 0, 'Processing' => 0, 'Ready' => 0, 'Completed' => 0, 'Cancelled' => 0];
$stmt_status = $pdo->query("SELECT status, COUNT(*) as cnt FROM orders GROUP BY status");
while ($row = $stmt_status->fetch()) {
    $status_counts[$row['status']] = intval($row['cnt']);
}
$total_orders = array_sum($status_counts);

// 6. Total customers and ratings
$stmt_custs = $pdo->query("SELECT COUNT(*) as tot_custs, AVG(rating) as avg_rt FROM customers");
$cust_row = $stmt_custs->fetch();
$total_customers = intval($cust_row['tot_custs'] ?? 0);
$average_rating = floatval($cust_row['avg_rt'] ?? 5.0);

// 7. Recent 10 Orders
$stmt_recent = $pdo->query("SELECT o.*, c.name as customer_name, c.mobile as customer_mobile 
                            FROM orders o 
                            JOIN customers c ON o.customer_id = c.id 
                            ORDER BY o.id DESC LIMIT 10");
$recent_orders = $stmt_recent->fetchAll();

include 'header.php';
?>

<!-- Title Area -->
<div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
    <div>
        <h1 class="text-2xl font-bold text-[#4a3734] tracking-tight">Daily Business Dashboard</h1>
        <p class="text-[#7a625e] text-sm font-medium">Real-time statistics of transactions, catalog order flows, and performance metrics.</p>
    </div>
    <a href="index.php" class="inline-flex items-center justify-center space-x-2 px-4 py-2.5 bg-[#cca096] hover:bg-[#b38278] text-white rounded-xl text-sm font-bold shadow-sm transition-colors">
        <i class="bi bi-receipt"></i>
        <span>Create Invoice</span>
    </a>
</div>

<!-- Diagnostics Grid -->
<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
    
    <!-- Sales Today Card -->
    <div class="bg-white rounded-2xl border border-[#f2e6e3] p-6 shadow-sm flex items-center justify-between">
        <div>
            <span class="text-xs font-bold text-[#7a625e] uppercase tracking-wider block">Sales Revenue (Today)</span>
            <span class="text-2xl font-black text-[#cca096] mt-2 block">₹<?php echo number_format($sales_today, 2); ?></span>
            <span class="text-[10px] text-slate-400 font-semibold mt-1 block">Exclude Cancelled orders</span>
        </div>
        <div class="w-12 h-12 rounded-xl bg-[#fef5f4] text-[#cca096] flex items-center justify-center text-2xl border border-[#f5dbd5] shadow-sm">
            <i class="bi bi-graph-up"></i>
        </div>
    </div>

    <!-- Expenses Today Card (New Feature) -->
    <div class="bg-white rounded-2xl border border-[#f2e6e3] p-6 shadow-sm flex items-center justify-between">
        <div>
            <span class="text-xs font-bold text-[#7a625e] uppercase tracking-wider block">Expenses (Today)</span>
            <span class="text-2xl font-black text-rose-600 mt-2 block">₹<?php echo number_format($expenses_today, 2); ?></span>
            <span class="text-[10px] text-slate-400 font-semibold mt-1 block">Log in Expense Ledger</span>
        </div>
        <div class="w-12 h-12 rounded-xl bg-red-50 text-rose-500 flex items-center justify-center text-2xl border border-red-100 shadow-sm">
            <i class="bi bi-calculator"></i>
        </div>
    </div>

    <!-- Net Income Today Card (Computed) -->
    <div class="bg-white rounded-2xl border border-[#f2e6e3] p-6 shadow-sm flex items-center justify-between">
        <div>
            <span class="text-xs font-bold text-[#7a625e] uppercase tracking-wider block">Net Income (Today)</span>
            <?php if ($net_today >= 0): ?>
                <span class="text-2xl font-black text-emerald-600 mt-2 block">+₹<?php echo number_format($net_today, 2); ?></span>
                <span class="text-[10px] text-emerald-500 font-bold mt-1 block"><i class="bi bi-arrow-up-right-circle"></i> Profit margin active</span>
            <?php else: ?>
                <span class="text-2xl font-black text-rose-600 mt-2 block">-₹<?php echo number_format(abs($net_today), 2); ?></span>
                <span class="text-[10px] text-rose-500 font-bold mt-1 block"><i class="bi bi-arrow-down-left-circle"></i> Deficit margin active</span>
            <?php endif; ?>
        </div>
        <div class="w-12 h-12 rounded-xl <?php echo $net_today >= 0 ? 'bg-emerald-50 text-emerald-600 border border-emerald-100' : 'bg-rose-50 text-rose-500 border border-rose-100'; ?> flex items-center justify-center text-2xl shadow-sm">
            <i class="bi bi-piggy-bank"></i>
        </div>
    </div>

    <!-- Active Processing Queue Card -->
    <div class="bg-white rounded-2xl border border-[#f2e6e3] p-6 shadow-sm flex items-center justify-between">
        <div>
            <span class="text-xs font-bold text-[#7a625e] uppercase tracking-wider block">Active Queue Size</span>
            <span class="text-2xl font-black text-[#cca096] mt-2 block"><?php echo $pending_count; ?> Pending</span>
            <span class="text-[10px] text-slate-400 font-semibold mt-1 block">Excluding completed/cancelled</span>
        </div>
        <div class="w-12 h-12 rounded-xl bg-[#fef5f4] text-[#cca096] flex items-center justify-center text-2xl border border-[#f5dbd5] shadow-sm">
            <i class="bi bi-hourglass-split"></i>
        </div>
    </div>

</div>

<!-- Split content: Queue Status and General Store stats -->
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-8">
    
    <!-- Queue Status distribution block -->
    <div class="lg:col-span-2 bg-white rounded-2xl border border-[#f2e6e3] p-6 shadow-sm flex flex-col justify-between">
        <div>
            <h3 class="text-sm font-bold text-[#4a3734] uppercase tracking-wider mb-4">Operations Queue Breakdown</h3>
            
            <div class="space-y-4">
                <!-- Status progress bar -->
                <div>
                    <div class="flex justify-between text-xs font-semibold text-[#7a625e] mb-1.5">
                        <span>Dry Cleaning Queue Distribution</span>
                        <span><?php echo $total_orders; ?> total orders booked</span>
                    </div>
                    <div class="w-full bg-[#fffbfb] border border-[#f2e6e3] rounded-full h-4 overflow-hidden flex shadow-inner">
                        <?php 
                        if ($total_orders > 0): 
                            $p_pending = ($status_counts['Pending'] / $total_orders) * 100;
                            $p_process = ($status_counts['Processing'] / $total_orders) * 100;
                            $p_ready = ($status_counts['Ready'] / $total_orders) * 100;
                            $p_comp = ($status_counts['Completed'] / $total_orders) * 100;
                            $p_cancel = ($status_counts['Cancelled'] / $total_orders) * 100;
                        ?>
                            <div style="width: <?php echo $p_pending; ?>%" class="bg-[#b38278]" title="Pending: <?php echo $status_counts['Pending']; ?>"></div>
                            <div style="width: <?php echo $p_process; ?>%" class="bg-blue-400" title="Processing: <?php echo $status_counts['Processing']; ?>"></div>
                            <div style="width: <?php echo $p_ready; ?>%" class="bg-purple-400" title="Ready: <?php echo $status_counts['Ready']; ?>"></div>
                            <div style="width: <?php echo $p_comp; ?>%" class="bg-emerald-500" title="Completed: <?php echo $status_counts['Completed']; ?>"></div>
                            <div style="width: <?php echo $p_cancel; ?>%" class="bg-red-400" title="Cancelled: <?php echo $status_counts['Cancelled']; ?>"></div>
                        <?php else: ?>
                            <div style="width: 100%" class="bg-slate-200" title="No orders booked"></div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Legenda indicators -->
                <div class="grid grid-cols-2 sm:grid-cols-5 gap-3 pt-2 text-[11px]">
                    <div class="flex items-center space-x-2">
                        <span class="w-3 h-3 rounded bg-[#b38278] block"></span>
                        <span class="text-[#7a625e] font-semibold">Pending: <?php echo $status_counts['Pending']; ?></span>
                    </div>
                    <div class="flex items-center space-x-2">
                        <span class="w-3 h-3 rounded bg-blue-400 block"></span>
                        <span class="text-[#7a625e] font-semibold">Process: <?php echo $status_counts['Processing']; ?></span>
                    </div>
                    <div class="flex items-center space-x-2">
                        <span class="w-3 h-3 rounded bg-purple-400 block"></span>
                        <span class="text-[#7a625e] font-semibold">Ready: <?php echo $status_counts['Ready']; ?></span>
                    </div>
                    <div class="flex items-center space-x-2">
                        <span class="w-3 h-3 rounded bg-emerald-500 block"></span>
                        <span class="text-[#7a625e] font-semibold">Done: <?php echo $status_counts['Completed']; ?></span>
                    </div>
                    <div class="flex items-center space-x-2">
                        <span class="w-3 h-3 rounded bg-red-400 block"></span>
                        <span class="text-[#7a625e] font-semibold">Cancel: <?php echo $status_counts['Cancelled']; ?></span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- General Store info -->
    <div class="bg-white rounded-2xl border border-[#f2e6e3] p-6 shadow-sm text-center flex flex-col justify-between">
        <div>
            <h3 class="text-sm font-bold text-[#7a625e] uppercase tracking-wider mb-2">Registered Accounts Summary</h3>
            <div class="text-3xl font-black text-[#4a3734] mt-4"><?php echo $total_customers; ?></div>
            <span class="text-xs font-semibold text-slate-400 uppercase tracking-widest mt-1 block">Active Clients</span>
        </div>

        <div class="border-t border-[#f2e6e3] pt-4 mt-4 flex justify-between items-center text-xs">
            <span class="text-[#7a625e] font-semibold">Reputation Rating</span>
            <div class="flex items-center space-x-1">
                <span class="font-bold text-[#4a3734] me-1.5"><?php echo number_format($average_rating, 1); ?></span>
                <?php 
                $r = round($average_rating);
                for ($i = 1; $i <= 5; $i++) {
                    if ($i <= $r) {
                        echo '<i class="bi bi-star-fill text-[#d4af37]"></i>';
                    } else {
                        echo '<i class="bi bi-star text-slate-300"></i>';
                    }
                }
                ?>
            </div>
        </div>
    </div>

</div>

<!-- Recent Orders Table -->
<div class="bg-white rounded-2xl border border-[#f2e6e3] overflow-hidden shadow-sm">
    <div class="px-6 py-4 bg-[#fef5f4]/30 border-b border-[#f2e6e3] flex flex-wrap justify-between items-center gap-3">
        <h3 class="text-sm font-bold text-[#4a3734] flex items-center space-x-2">
            <i class="bi bi-list-check text-[#cca096]"></i>
            <span>Recent Booking Receipts (Last 10)</span>
        </h3>
        <a href="all-bills.php" class="inline-flex items-center space-x-2 px-4 py-2 bg-[#cca096] hover:bg-[#b38278] text-white rounded-xl text-xs font-bold shadow-sm transition-colors">
            <i class="bi bi-receipt"></i>
            <span>View All Bills</span>
        </a>
    </div>
    
    <?php if (empty($recent_orders)): ?>
        <div class="p-8 text-center text-slate-400 text-sm">
            No bookings registered in system databases yet.
        </div>
    <?php else: ?>
        <div class="overflow-x-auto">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr class="bg-[#fef5f4]/30">
                        <th class="px-6 py-3 text-xs font-bold text-[#7a625e] uppercase">Order #</th>
                        <th class="px-6 py-3 text-xs font-bold text-[#7a625e] uppercase">Customer</th>
                        <th class="px-6 py-3 text-xs font-bold text-[#7a625e] uppercase text-center">Type</th>
                        <th class="px-6 py-3 text-xs font-bold text-[#7a625e] uppercase">Order Date</th>
                        <th class="px-6 py-3 text-xs font-bold text-[#7a625e] uppercase text-end">Grand Total</th>
                        <th class="px-6 py-3 text-xs font-bold text-[#7a625e] uppercase text-end">Balance Due</th>
                        <th class="px-6 py-3 text-xs font-bold text-[#7a625e] uppercase text-center">Status</th>
                        <th class="px-6 py-3 text-xs font-bold text-[#7a625e] uppercase text-end">Operation</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#f2e6e3]">
                    <?php foreach ($recent_orders as $order): ?>
                        <tr>
                            <td class="px-6 py-4 font-bold text-[#cca096]">
                                <?php echo htmlspecialchars($order['order_number']); ?>
                            </td>
                            <td class="px-6 py-4">
                                <div>
                                    <span class="block text-sm font-bold text-[#4a3734]"><?php echo htmlspecialchars($order['customer_name']); ?></span>
                                    <span class="block text-[10px] text-slate-400 mt-0.5 font-medium"><?php echo htmlspecialchars($order['customer_mobile']); ?></span>
                                </div>
                            </td>
                            <td class="px-6 py-4 text-center">
                                <?php if ($order['order_type'] === 'piece'): ?>
                                    <span class="bg-[#fef5f4] text-[#cca096] px-2 py-0.5 rounded border border-[#f5dbd5] text-[10px] font-bold uppercase">Piece</span>
                                <?php else: ?>
                                    <span class="bg-emerald-50 text-emerald-600 px-2 py-0.5 rounded border border-emerald-100 text-[10px] font-bold uppercase">Weight</span>
                                <?php endif; ?>
                            </td>
                            <td class="px-6 py-4 text-[#7a625e] text-sm">
                                <?php echo date('d M Y', strtotime($order['order_date'])); ?>
                            </td>
                            <td class="px-6 py-4 text-end text-sm font-bold text-[#4a3734]">
                                ₹<?php echo number_format($order['grand_total'], 2); ?>
                            </td>
                            <td class="px-6 py-4 text-end">
                                <?php if ($order['balance_due'] > 0): ?>
                                    <span class="text-sm font-bold text-rose-600">₹<?php echo number_format($order['balance_due'], 2); ?></span>
                                <?php else: ?>
                                    <span class="text-[10px] bg-emerald-50 border border-emerald-200 text-emerald-700 px-2.5 py-0.5 rounded font-bold uppercase">Paid</span>
                                <?php endif; ?>
                            </td>
                            <td class="px-6 py-4 text-center">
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

<?php
include 'footer.php';
?>
