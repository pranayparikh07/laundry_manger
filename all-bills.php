<?php
require_once 'db.php';

$stmt_bills = $pdo->query("SELECT o.*, c.name AS customer_name, c.mobile AS customer_mobile
                           FROM orders o
                           JOIN customers c ON o.customer_id = c.id
                           ORDER BY o.order_date DESC, o.id DESC");
$bills = $stmt_bills->fetchAll();

include 'header.php';
?>

<div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
    <div>
        <h1 class="text-2xl font-bold text-[#4a3734] tracking-tight">All Bills</h1>
        <p class="text-[#7a625e] text-sm font-medium">Bills grouped by order date, newest first.</p>
    </div>
    <a href="dashboard.php" class="inline-flex items-center space-x-2 px-4 py-2 bg-white border border-[#e2d5d2] hover:bg-[#fef5f4] text-[#7a625e] rounded-xl text-sm font-bold shadow-sm transition-colors">
        <i class="bi bi-arrow-left"></i>
        <span>Dashboard</span>
    </a>
</div>

<div class="bg-white rounded-2xl border border-[#f2e6e3] overflow-hidden shadow-sm">
    <?php if (!$bills): ?>
        <div class="p-8 text-center text-slate-400 text-sm">No bills have been created yet.</div>
    <?php else: ?>
        <div class="overflow-x-auto">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr class="bg-[#fef5f4]/30">
                        <th class="px-6 py-3 text-xs font-bold text-[#7a625e] uppercase">Order #</th>
                        <th class="px-6 py-3 text-xs font-bold text-[#7a625e] uppercase">Customer</th>
                        <th class="px-6 py-3 text-xs font-bold text-[#7a625e] uppercase">Order Date</th>
                        <th class="px-6 py-3 text-xs font-bold text-[#7a625e] uppercase text-end">Grand Total</th>
                        <th class="px-6 py-3 text-xs font-bold text-[#7a625e] uppercase text-center">Status</th>
                        <th class="px-6 py-3 text-xs font-bold text-[#7a625e] uppercase text-end">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#f2e6e3]">
                    <?php $current_date = ''; ?>
                    <?php foreach ($bills as $bill): ?>
                        <?php if ($current_date !== $bill['order_date']): ?>
                            <?php $current_date = $bill['order_date']; ?>
                            <tr class="bg-[#fffbfb]">
                                <td colspan="6" class="px-6 py-2 text-xs font-black uppercase tracking-wide text-[#cca096]">
                                    <?php echo date('l, d M Y', strtotime($current_date)); ?>
                                </td>
                            </tr>
                        <?php endif; ?>
                        <tr>
                            <td class="px-6 py-4 font-bold text-[#cca096]"><?php echo htmlspecialchars($bill['order_number']); ?></td>
                            <td class="px-6 py-4">
                                <span class="block text-sm font-bold text-[#4a3734]"><?php echo htmlspecialchars($bill['customer_name']); ?></span>
                                <span class="block text-[10px] text-slate-400"><?php echo htmlspecialchars($bill['customer_mobile']); ?></span>
                            </td>
                            <td class="px-6 py-4 text-sm text-[#7a625e]"><?php echo date('d M Y', strtotime($bill['order_date'])); ?></td>
                            <td class="px-6 py-4 text-end text-sm font-bold text-[#4a3734]">₹<?php echo number_format($bill['grand_total'], 2); ?></td>
                            <td class="px-6 py-4 text-center text-xs font-bold text-[#7a625e]"><?php echo htmlspecialchars($bill['status']); ?></td>
                            <td class="px-6 py-4 text-end whitespace-nowrap">
                                <a href="invoice.php?id=<?php echo $bill['id']; ?>" class="inline-flex items-center space-x-1 px-2.5 py-1.5 bg-white border border-[#e2d5d2] hover:bg-[#cca096] text-[#7a625e] hover:text-white rounded-lg text-xs font-bold transition-all shadow-sm">
                                    <i class="bi bi-receipt"></i><span>View Bill</span>
                                </a>
                                <a href="order-booking.php?edit_id=<?php echo $bill['id']; ?>" class="inline-flex items-center space-x-1 px-2.5 py-1.5 bg-white border border-[#e2d5d2] hover:bg-[#fef5f4] text-[#7a625e] rounded-lg text-xs font-bold transition-all shadow-sm">
                                    <i class="bi bi-pencil-square"></i><span>Edit</span>
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php include 'footer.php'; ?>
