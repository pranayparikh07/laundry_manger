<?php
require_once 'db.php';

// Handle order status updates via GET triggers
if (isset($_GET['action_order_id']) && isset($_GET['transition_status'])) {
    $ord_id = intval($_GET['action_order_id']);
    $new_status = $_GET['transition_status'];
    
    // Validate status values
    if (in_array($new_status, ['Pending', 'Processing', 'Ready', 'Completed'])) {
        // Fetch order details
        $stmt_check = $pdo->prepare("SELECT * FROM orders WHERE id = ?");
        $stmt_check->execute([$ord_id]);
        $chk_order = $stmt_check->fetch();

        if ($chk_order) {
            // Settle balance check if moving to Completed
            if ($new_status === 'Completed' && $chk_order['balance_due'] > 0) {
                // Must redirect operator to pay balance
                header("Location: customer-details.php?id=" . $chk_order['customer_id'] . "&error=payment_required_to_complete");
                exit;
            }

            $stmt_up = $pdo->prepare("UPDATE orders SET status = ? WHERE id = ?");
            $stmt_up->execute([$new_status, $ord_id]);
            header("Location: order-queue.php?success=status_updated");
            exit;
        }
    }
}

// Fetch active orders grouped by status
$stmt_orders = $pdo->query("SELECT o.*, c.name as customer_name, c.mobile as customer_mobile 
                            FROM orders o 
                            JOIN customers c ON o.customer_id = c.id 
                            WHERE o.status IN ('Pending', 'Processing', 'Ready') 
                            ORDER BY o.due_date ASC");
$active_orders = $stmt_orders->fetchAll();

// Group orders by status
$pending_queue = [];
$processing_queue = [];
$ready_queue = [];

foreach ($active_orders as $o) {
    if ($o['status'] === 'Pending') $pending_queue[] = $o;
    elseif ($o['status'] === 'Processing') $processing_queue[] = $o;
    elseif ($o['status'] === 'Ready') $ready_queue[] = $o;
}

include 'header.php';
?>

<!-- Title Area -->
<div class="mb-6 flex flex-col md:flex-row md:items-center md:justify-between space-y-4 md:space-y-0">
    <div>
        <h1 class="text-2xl font-bold text-[#4a3734] tracking-tight">Active Operations Queue</h1>
        <p class="text-[#7a625e] text-sm font-medium">Track washing status, iron schedules, and update delivery checklists.</p>
    </div>
    <div class="text-xs font-semibold bg-white border border-[#e2d5d2] px-4 py-2 rounded-xl text-[#7a625e] shadow-sm">
        Queue Size: <strong class="text-[#4a3734]"><?php echo count($active_orders); ?> active jobs</strong>
    </div>
</div>

<?php if (isset($_GET['success'])): ?>
    <div class="mb-6 bg-[#e6f4ea] border border-[#a3cfb0] text-[#137333] px-4 py-3 rounded-xl text-sm font-semibold" role="alert">
        <span>Order status updated successfully in operations pipeline!</span>
    </div>
<?php endif; ?>

<!-- Kanban Queue Grid -->
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

    <!-- Column 1: Pending (Recently Checked in) -->
    <div class="space-y-4">
        <div class="bg-[#fef5f4] border border-[#f5dbd5] p-3.5 rounded-2xl flex justify-between items-center shadow-sm">
            <h3 class="text-[#cca096] font-extrabold text-sm flex items-center space-x-2">
                <span class="w-2.5 h-2.5 rounded-full bg-[#cca096] block"></span>
                <span>PENDING / INTAKE</span>
            </h3>
            <span class="bg-[#cca096]/10 text-[#cca096] font-bold text-xs px-2.5 py-0.5 rounded-md border border-[#cca096]/20"><?php echo count($pending_queue); ?></span>
        </div>

        <div class="space-y-3">
            <?php if (empty($pending_queue)): ?>
                <div class="text-center py-8 text-slate-400 bg-white border border-dashed border-[#e2d5d2] rounded-2xl text-xs font-medium">
                    No pending orders in intake.
                </div>
            <?php else: ?>
                <?php foreach ($pending_queue as $order): ?>
                    <div class="bg-white border border-[#f2e6e3] rounded-2xl p-4 shadow-sm hover:border-[#cca096] transition-all">
                        <div class="flex justify-between items-start">
                            <span class="text-xs font-black text-[#cca096] bg-[#fef5f4] border border-[#f5dbd5] px-2 py-0.5 rounded"><?php echo htmlspecialchars($order['order_number']); ?></span>
                            <span class="text-[10px] text-rose-500 font-bold uppercase tracking-wider"><?php echo $order['express_service'] ? '<i class="bi bi-lightning-charge-fill text-amber-500"></i> Express' : 'Standard'; ?></span>
                        </div>
                        <h4 class="font-bold text-[#4a3734] mt-2.5 text-sm"><?php echo htmlspecialchars($order['customer_name']); ?></h4>
                        <div class="text-[10px] text-[#7a625e] font-semibold mt-1">Due: <?php echo date('d M Y h:i A', strtotime($order['due_date'])); ?></div>
                        
                        <div class="mt-3.5 pt-3 border-t border-slate-100 flex justify-between items-center">
                            <span class="text-xs font-black text-[#4a3734]">₹<?php echo number_format($order['grand_total'], 2); ?></span>
                            <a href="order-queue.php?action_order_id=<?php echo $order['id']; ?>&transition_status=Processing"
                                class="px-3 py-1.5 bg-[#cca096] hover:bg-[#b38278] text-white font-bold text-[10px] rounded-lg shadow-sm transition-colors uppercase">
                                Start Washing
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <!-- Column 2: Processing (Washing/Ironing) -->
    <div class="space-y-4">
        <div class="bg-blue-50 border border-blue-100 p-3.5 rounded-2xl flex justify-between items-center shadow-sm">
            <h3 class="text-blue-700 font-extrabold text-sm flex items-center space-x-2">
                <span class="w-2.5 h-2.5 rounded-full bg-blue-500 block"></span>
                <span>PROCESSING / WASHING</span>
            </h3>
            <span class="bg-blue-100 text-blue-700 font-bold text-xs px-2.5 py-0.5 rounded-md border border-blue-200"><?php echo count($processing_queue); ?></span>
        </div>

        <div class="space-y-3">
            <?php if (empty($processing_queue)): ?>
                <div class="text-center py-8 text-slate-400 bg-white border border-dashed border-[#e2d5d2] rounded-2xl text-xs font-medium">
                    No active jobs in washing queue.
                </div>
            <?php else: ?>
                <?php foreach ($processing_queue as $order): ?>
                    <div class="bg-white border border-[#f2e6e3] rounded-2xl p-4 shadow-sm hover:border-[#cca096] transition-all">
                        <div class="flex justify-between items-start">
                            <span class="text-xs font-black text-blue-600 bg-blue-50 border border-blue-100 px-2 py-0.5 rounded"><?php echo htmlspecialchars($order['order_number']); ?></span>
                            <span class="text-[10px] text-rose-500 font-bold uppercase tracking-wider"><?php echo $order['express_service'] ? '<i class="bi bi-lightning-charge-fill text-amber-500"></i> Express' : 'Standard'; ?></span>
                        </div>
                        <h4 class="font-bold text-[#4a3734] mt-2.5 text-sm"><?php echo htmlspecialchars($order['customer_name']); ?></h4>
                        <div class="text-[10px] text-[#7a625e] font-semibold mt-1">Due: <?php echo date('d M Y h:i A', strtotime($order['due_date'])); ?></div>
                        
                        <div class="mt-3.5 pt-3 border-t border-slate-100 flex justify-between items-center">
                            <span class="text-xs font-black text-[#4a3734]">₹<?php echo number_format($order['grand_total'], 2); ?></span>
                            <a href="order-queue.php?action_order_id=<?php echo $order['id']; ?>&transition_status=Ready"
                                class="px-3 py-1.5 bg-blue-600 hover:bg-blue-700 text-white font-bold text-[10px] rounded-lg shadow-sm transition-colors uppercase">
                                Mark as Ready
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <!-- Column 3: Ready (Waiting for Payment & Pickup) -->
    <div class="space-y-4">
        <div class="bg-purple-50 border border-purple-100 p-3.5 rounded-2xl flex justify-between items-center shadow-sm">
            <h3 class="text-purple-700 font-extrabold text-sm flex items-center space-x-2">
                <span class="w-2.5 h-2.5 rounded-full bg-purple-500 block"></span>
                <span>READY FOR PICKUP</span>
            </h3>
            <span class="bg-purple-100 text-purple-700 font-bold text-xs px-2.5 py-0.5 rounded-md border border-purple-200"><?php echo count($ready_queue); ?></span>
        </div>

        <div class="space-y-3">
            <?php if (empty($ready_queue)): ?>
                <div class="text-center py-8 text-slate-400 bg-white border border-dashed border-[#e2d5d2] rounded-2xl text-xs font-medium">
                    No orders waiting for collection.
                </div>
            <?php else: ?>
                <?php foreach ($ready_queue as $order): ?>
                    <div class="bg-white border border-[#f2e6e3] rounded-2xl p-4 shadow-sm hover:border-[#cca096] transition-all">
                        <div class="flex justify-between items-start">
                            <span class="text-xs font-black text-purple-600 bg-purple-50 border border-purple-100 px-2 py-0.5 rounded"><?php echo htmlspecialchars($order['order_number']); ?></span>
                            <span class="text-[10px] text-rose-500 font-bold uppercase tracking-wider"><?php echo $order['express_service'] ? '<i class="bi bi-lightning-charge-fill text-amber-500"></i> Express' : 'Standard'; ?></span>
                        </div>
                        <h4 class="font-bold text-[#4a3734] mt-2.5 text-sm"><?php echo htmlspecialchars($order['customer_name']); ?></h4>
                        <div class="text-[10px] text-[#7a625e] font-semibold mt-1">Due: <?php echo date('d M Y h:i A', strtotime($order['due_date'])); ?></div>
                        
                        <div class="mt-3.5 pt-3 border-t border-slate-100 flex justify-between items-center">
                            <div>
                                <span class="text-xs font-black text-[#4a3734] block">₹<?php echo number_format($order['grand_total'], 2); ?></span>
                                <?php if ($order['balance_due'] > 0): ?>
                                    <span class="text-[9px] font-bold text-rose-500 block">Due: ₹<?php echo number_format($order['balance_due'], 0); ?></span>
                                <?php else: ?>
                                    <span class="text-[9px] font-bold text-emerald-500 block">Fully Paid</span>
                                <?php endif; ?>
                            </div>
                            
                            <?php if ($order['balance_due'] > 0): ?>
                                <a href="customer-details.php?id=<?php echo $order['customer_id']; ?>"
                                    class="px-2.5 py-1.5 bg-rose-600 hover:bg-rose-700 text-white font-bold text-[10px] rounded-lg shadow-sm transition-colors uppercase">
                                    Collect ₹<?php echo number_format($order['balance_due'], 0); ?>
                                </a>
                            <?php else: ?>
                                <a href="order-queue.php?action_order_id=<?php echo $order['id']; ?>&transition_status=Completed"
                                    class="px-2.5 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-[10px] rounded-lg shadow-sm transition-colors uppercase">
                                    Complete / Deliver
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

</div>

<?php
include 'footer.php';
?>
