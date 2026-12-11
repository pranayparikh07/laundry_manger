<?php
require_once 'db.php';

$order_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Fetch order header
$stmt = $pdo->prepare("SELECT o.*, 
                              c.name as customer_name, c.mobile as customer_mobile, c.address as customer_address, c.email as customer_email,
                              u.name as operator_name, u.username as operator_username
                       FROM orders o 
                       JOIN customers c ON o.customer_id = c.id 
                       JOIN users u ON o.user_id = u.id 
                       WHERE o.id = ?");
$stmt->execute([$order_id]);
$order = $stmt->fetch();

if (!$order) {
    header("Location: index.php?error=order_not_found");
    exit;
}

// Fetch dynamic Shop Settings from settings table
$stmt_set = $pdo->query("SELECT * FROM settings");
$settings = [];
while ($row = $stmt_set->fetch()) {
    $settings[$row['settings_key']] = $row['settings_value'];
}

$shop_name   = $settings['shop_name'] ?? 'Tumbledry';
$entity_name = $settings['entity_name'] ?? 'M/s Anish Enterprise';
$shop_address = $settings['address'] ?? '';
$shop_phone   = $settings['phone'] ?? '';
$shop_gstin   = $settings['gstin'] ?? '';

// Fetch order items
$stmt_items = $pdo->prepare("SELECT oi.*, 
                                    g.name as garment_name, 
                                    s.name as service_name
                             FROM order_items oi 
                             LEFT JOIN garments g ON oi.garment_id = g.id 
                             JOIN services s ON oi.service_id = s.id 
                             WHERE oi.order_id = ?");
$stmt_items->execute([$order_id]);
$items = $stmt_items->fetchAll();
$total_quantity = 0;
foreach ($items as $item) {
    $total_quantity += !empty($item['weight'])
        ? max(1, intval($item['number_of_garments'] ?? 0))
        : intval($item['quantity']);
}

$stmt_payment = $pdo->prepare("SELECT payment_method FROM payments WHERE order_id = ? ORDER BY id DESC LIMIT 1");
$stmt_payment->execute([$order_id]);
$payment_method = $stmt_payment->fetchColumn() ?: 'Cash';

// Fetch selected top-ups
$stmt_topups = $pdo->prepare("SELECT ot.*, tu.name as topup_name 
                              FROM order_top_ups ot 
                              JOIN top_ups tu ON ot.top_up_id = tu.id 
                              WHERE ot.order_id = ?");
$stmt_topups->execute([$order_id]);
$order_topups = $stmt_topups->fetchAll();

include 'header.php';
?>

<!-- Title & Back Button (Hidden when printing) -->
<div class="mb-6 flex items-center justify-between no-print">
    <div class="flex items-center space-x-3">
        <a href="customer-details.php?id=<?php echo $order['customer_id']; ?>" 
            class="p-2 bg-white hover:bg-[#fef5f4] text-slate-400 hover:text-[#cca096] rounded-xl border border-[#e2d5d2] transition-colors shadow-sm">
            <i class="bi bi-arrow-left flex"></i>
        </a>
        <div>
            <h1 class="text-xl font-bold text-[#4a3734] tracking-tight">Invoice Receipt Portal</h1>
            <p class="text-xs text-[#7a625e] font-semibold">Generate, download or print thermal tickets and A4 invoices.</p>
        </div>
    </div>
    <div class="flex items-center space-x-3">
        <button onclick="openPrintOptions()"
            class="px-4 py-2 bg-[#cca096] hover:bg-[#b38278] text-white rounded-xl text-xs font-bold flex items-center space-x-1.5 shadow transition-all">
            <i class="bi bi-printer"></i>
            <span>PRINT BILL</span>
        </button>

        <a href="order-booking.php?type=<?php echo $order['order_type']; ?>&customer_id=<?php echo $order['customer_id']; ?>" 
            class="px-4 py-2 bg-white border border-[#e2d5d2] text-[#7a625e] hover:bg-[#fef5f4] rounded-xl text-xs font-bold flex items-center space-x-1.5 transition-colors shadow-sm">
            <i class="bi bi-plus-lg"></i>
            <span>BOOK ANOTHER</span>
        </a>
        <a href="order-booking.php?edit_id=<?php echo $order['id']; ?>"
            class="px-4 py-2 bg-white border border-[#e2d5d2] text-[#7a625e] hover:bg-[#fef5f4] rounded-xl text-xs font-bold flex items-center space-x-1.5 transition-colors shadow-sm">
            <i class="bi bi-pencil-square"></i>
            <span>EDIT BILL</span>
        </a>
    </div>
</div>

<!-- Container for Previews -->
<div class="grid grid-cols-1 lg:grid-cols-12 gap-8 mb-12">
    <!-- Left Column: Thermal Receipt Preview (80mm format) -->
    <div class="lg:col-span-5 space-y-4 thermal-invoice">
        <h3 class="no-print text-sm font-bold text-[#7a625e] uppercase tracking-widest flex items-center space-x-2">
            <i class="bi bi-receipt text-[#cca096]"></i>
            <span>Thermal Bill (80mm)</span>
        </h3>
        
        <!-- Thermal Receipt Container -->
        <div class="bg-white text-slate-900 p-4 rounded-xl shadow border border-slate-200 max-w-[340px] mx-auto text-xs font-mono receipt-content leading-relaxed">
            <!-- Brand Head -->
            <div class="text-center pb-2 border-b border-dashed border-slate-400">
                <h2 class="text-lg font-black tracking-tight uppercase"><?php echo htmlspecialchars($shop_name); ?></h2>
                <div class="text-[9px] text-slate-600 mt-1 leading-tight">
                    <strong><?php echo htmlspecialchars($entity_name); ?></strong><br>
                    <?php echo htmlspecialchars($shop_address); ?><br>
                    Customer Care: <?php echo htmlspecialchars($shop_phone); ?>
                </div>
            </div>
            
            <div class="text-center py-1.5 font-bold uppercase text-[9px] border-b border-dashed border-slate-400">
                Bill of Supply GSTIN: <?php echo htmlspecialchars($shop_gstin); ?>
            </div>

            <!-- Metadata info -->
            <div class="py-2 flex justify-between text-[9px] leading-tight border-b border-dashed border-slate-400">
                <div>
                    <div>Order: <strong class="text-sm font-black"><?php echo htmlspecialchars($order['order_number']); ?></strong></div>
                    <div>Date: <?php echo date('d M Y', strtotime($order['order_date'])); ?></div>
                    <div>Adv: ₹<?php echo number_format($order['advance_paid'], 2); ?></div>
                    <div>Total Dues: <strong class="text-sm">₹<?php echo number_format($order['balance_due'], 2); ?></strong></div>
                </div>
                <div class="text-right">
                    <div>Client: <strong><?php echo htmlspecialchars($order['customer_name']); ?></strong></div>
                    <div>Phone: <?php echo htmlspecialchars($order['customer_mobile']); ?></div>
                    <div>Place: Gujarat</div>
                </div>
            </div>

            <!-- Big sequence tag -->
            <div class="text-center py-4 border-b border-dashed border-slate-400">
                <span class="text-3xl font-black tracking-widest text-slate-800">
                    *<?php echo htmlspecialchars($order['order_number']); ?>*
                </span>
                <div class="text-2xl font-black mt-2">
                    492*
                </div>
            </div>

            <!-- Particulars Table -->
            <div class="py-3">
                <table class="w-full text-[9px] text-left">
                    <thead>
                        <tr class="border-b border-slate-400 font-bold uppercase">
                            <th class="pb-1.5">Particulars</th>
                            <th class="pb-1.5">Service</th>
                            <th class="pb-1.5 text-center">Qty</th>
                            <th class="pb-1.5 text-right">Amount</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        <?php foreach ($items as $item): ?>
                            <tr>
                                <td class="py-1.5">
                                    <?php echo htmlspecialchars($item['garment_name'] ?? 'Weight Laundry'); ?>
                                    <?php if ($item['brand'] && $item['brand'] !== 'Various'): ?>
                                        <div class="text-[8px] text-slate-500 font-semibold">(<?php echo htmlspecialchars($item['brand']); ?>)</div>
                                    <?php endif; ?>
                                </td>
                                <td class="py-1.5">
                                    <?php echo htmlspecialchars($item['service_name']); ?>
                                </td>
                                <td class="py-1.5 text-center font-bold">
                                    <?php echo $item['weight'] ? $item['weight'] . 'kg' : $item['quantity']; ?>
                                </td>
                                <td class="py-1.5 text-right">₹<?php echo number_format($item['amount'], 2); ?></td>
                            </tr>
                        <?php endforeach; ?>
                        <tr class="border-t border-slate-400 font-bold">
                            <td class="py-1.5" colspan="2">Total Quantity</td>
                            <td class="py-1.5 text-center"><?php echo $total_quantity; ?></td>
                            <td></td>
                        </tr>
                        
                        <!-- Top Ups list -->
                        <?php foreach ($order_topups as $tu): ?>
                            <tr>
                                <td class="py-1 text-slate-600 font-medium" colspan="2">
                                    + <?php echo htmlspecialchars($tu['topup_name']); ?>
                                </td>
                                <td class="py-1 text-center font-bold"><?php echo $tu['quantity']; ?></td>
                                <td class="py-1 text-right text-slate-600">₹<?php echo number_format($tu['amount'], 2); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <!-- Totals & Balances -->
            <div class="border-t border-dashed border-slate-400 pt-2 space-y-1 text-right text-[10px]">
                <div class="flex justify-between">
                    <span>Subtotal:</span>
                    <span>₹<?php echo number_format($order['subtotal'], 2); ?></span>
                </div>
                <?php if ($order['discount_amount'] > 0): ?>
                    <div class="flex justify-between text-slate-600">
                        <span>Discount:</span>
                        <span>-₹<?php echo number_format($order['discount_amount'], 2); ?></span>
                    </div>
                <?php endif; ?>
                <?php if ($order['tax_amount'] > 0): ?>
                    <div class="flex justify-between text-slate-600">
                        <span>CGST/SGST (18%):</span>
                        <span>₹<?php echo number_format($order['tax_amount'], 2); ?></span>
                    </div>
                <?php endif; ?>
                <div class="flex justify-between font-black text-xs pt-1.5 border-t border-slate-200">
                    <span>Grand Total:</span>
                    <span>₹<?php echo number_format($order['grand_total'], 2); ?></span>
                </div>
                <div class="flex justify-between font-bold text-slate-600">
                    <span>Advance (<?php echo htmlspecialchars($payment_method); ?>):</span>
                    <span>₹<?php echo number_format($order['advance_paid'], 2); ?></span>
                </div>
                <div class="flex justify-between font-black text-xs text-rose-600 pt-0.5">
                    <span>Balance Due:</span>
                    <span>₹<?php echo number_format($order['balance_due'], 2); ?></span>
                </div>
            </div>

            <!-- Booking and Delivery dates footer details -->
            <div class="mt-4 pt-3 border-t border-dashed border-slate-400 text-[9px] text-slate-600 space-y-1">
                <div>Booked By: <strong><?php echo htmlspecialchars($order['operator_username']); ?></strong></div>
                <div>Delivery Date: <strong><?php echo date('d M Y h:i A', strtotime($order['due_date'])); ?></strong></div>
                <?php if ($order['notes']): ?>
                    <div class="mt-1.5 p-1 border border-slate-200 bg-slate-50 text-slate-800 rounded">
                        <strong>Note:</strong> <?php echo htmlspecialchars($order['notes']); ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Terms -->
            <div class="mt-4 text-[8px] text-slate-500 leading-tight border-t border-dashed border-slate-300 pt-2 text-center">
                <strong>Terms & Conditions:</strong><br>
                Compensation: Applicable only for the orders paid through Tumbledry App. Compensation value up to 10 times of the order value of item.
            </div>
        </div>
    </div>

    <!-- Right Column: A4 Full Invoice Preview -->
    <div class="lg:col-span-7 space-y-4 a4-invoice">
        <h3 class="text-sm font-bold text-[#7a625e] uppercase tracking-widest flex items-center space-x-2">
            <i class="bi bi-file-earmark-spreadsheet text-[#cca096]"></i>
            <span>A4 Document Invoice</span>
        </h3>

        <!-- A4 Page Container -->
        <div class="a4-page bg-white text-slate-900 p-8 rounded-xl shadow border border-slate-200 max-w-[650px] mx-auto text-xs leading-relaxed">
            <!-- Header Grid -->
            <div class="flex justify-between items-start pb-6 border-b border-slate-300">
                <div>
                    <h1 class="text-2xl font-black text-indigo-600 tracking-tight uppercase"><?php echo htmlspecialchars($shop_name); ?></h1>
                    <div class="text-[10px] text-slate-600 mt-1 max-w-xs">
                        <strong><?php echo htmlspecialchars($entity_name); ?></strong><br>
                        <?php echo htmlspecialchars($shop_address); ?><br>
                        Customer Care: <?php echo htmlspecialchars($shop_phone); ?>
                    </div>
                </div>
                <div class="text-right">
                    <h2 class="text-base font-bold text-slate-800">TAX INVOICE / BILL</h2>
                    <div class="text-[10px] text-slate-600 mt-1">
                        <div>GSTIN: <strong><?php echo htmlspecialchars($shop_gstin); ?></strong></div>
                        <div>Invoice: <strong><?php echo htmlspecialchars($order['order_number']); ?></strong></div>
                        <div>Date: <strong><?php echo date('d M Y', strtotime($order['order_date'])); ?></strong></div>
                    </div>
                </div>
            </div>

            <!-- Billing Grid -->
            <div class="grid grid-cols-2 gap-4 py-6 border-b border-slate-200 text-[10px]">
                <div>
                    <span class="block text-slate-500 uppercase font-semibold">BILLED TO:</span>
                    <span class="block font-bold text-sm mt-0.5 text-slate-900"><?php echo htmlspecialchars($order['customer_name']); ?></span>
                    <span class="block text-slate-600 mt-1"><?php echo htmlspecialchars($order['customer_address']); ?></span>
                    <span class="block text-slate-700 font-semibold mt-1">Phone: <?php echo htmlspecialchars($order['customer_mobile']); ?></span>
                    <?php if ($order['customer_email']): ?>
                        <span class="block text-slate-600"><?php echo htmlspecialchars($order['customer_email']); ?></span>
                    <?php endif; ?>
                </div>
                <div class="text-right">
                    <span class="block text-slate-500 uppercase font-semibold">LOGISTICS SUMMARY:</span>
                    <div class="mt-1 space-y-0.5 text-slate-700">
                        <div>Service Desk: <strong><?php echo htmlspecialchars($shop_name); ?> Main Desk</strong></div>
                        <div>Delivery Schedule: <strong><?php echo date('d M Y h:i A', strtotime($order['due_date'])); ?></strong></div>
                        <div>Operator Code: <strong><?php echo htmlspecialchars($order['operator_username']); ?></strong></div>
                        <div>Order Category: <strong><?php echo strtoupper($order['order_type']); ?> BASED</strong></div>
                    </div>
                </div>
            </div>

            <!-- Itemized Table -->
            <div class="py-6">
                <table class="w-full text-left border-collapse text-[10px]">
                    <thead>
                        <tr class="border-b-2 border-slate-300 font-bold uppercase text-slate-700">
                            <th class="pb-2">Particulars / Garment Item</th>
                            <th class="pb-2">Service Type</th>
                            <th class="pb-2 text-center">Brand / Color</th>
                            <th class="pb-2 text-center">Qty / weight</th>
                            <th class="pb-2 text-right">Unit Rate</th>
                            <th class="pb-2 text-right">Total Amount</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        <?php foreach ($items as $item): ?>
                            <tr>
                                <td class="py-2.5">
                                    <span class="font-bold text-slate-800"><?php echo htmlspecialchars($item['garment_name'] ?? 'Weight Laundry Item'); ?></span>
                                    <?php if ($item['defect_description'] && $item['defect_description'] !== 'None'): ?>
                                        <div class="text-[8px] text-rose-500 mt-0.5">Defect: <?php echo htmlspecialchars($item['defect_description']); ?></div>
                                    <?php endif; ?>
                                </td>
                                <td class="py-2.5 text-slate-600"><?php echo htmlspecialchars($item['service_name']); ?></td>
                                <td class="py-2.5 text-center text-slate-500"><?php echo htmlspecialchars($item['brand']); ?> / <?php echo htmlspecialchars($item['color']); ?></td>
                                <td class="py-2.5 text-center font-bold text-slate-800"><?php echo $item['weight'] ? $item['weight'] . ' KG' : $item['quantity'] . ' Pcs'; ?></td>
                                <td class="py-2.5 text-right">₹<?php echo number_format($item['rate'], 2); ?></td>
                                <td class="py-2.5 text-right font-bold text-slate-900">₹<?php echo number_format($item['amount'], 2); ?></td>
                            </tr>
                        <?php endforeach; ?>

                        <!-- Topups summary rows -->
                        <?php foreach ($order_topups as $tu): ?>
                            <tr class="bg-slate-50/50">
                                <td class="py-2 text-slate-600 font-medium" colspan="3">
                                    <i class="bi bi-chevron-right text-[8px] text-[#cca096]"></i> Extra: <?php echo htmlspecialchars($tu['topup_name']); ?>
                                </td>
                                <td class="py-2 text-center text-slate-700 font-bold"><?php echo $tu['quantity']; ?></td>
                                <td class="py-2 text-right text-slate-500">₹<?php echo number_format($tu['rate'], 2); ?></td>
                                <td class="py-2 text-right font-bold text-slate-600">₹<?php echo number_format($tu['amount'], 2); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <!-- Ledger Summary -->
            <div class="grid grid-cols-2 gap-4 pt-6 border-t border-slate-200">
                <div class="text-[9px] text-slate-500">
                    <strong>Payment Declarations:</strong><br>
                    Outstanding payments settled represent account liabilities. Thank you for your business.
                    <?php if ($order['notes']): ?>
                        <div class="mt-2 p-2 border border-slate-200 bg-slate-50 text-slate-800 rounded">
                            <strong>Order Remarks:</strong> <?php echo htmlspecialchars($order['notes']); ?>
                        </div>
                    <?php endif; ?>
                </div>
                <div>
                    <table class="w-full text-right text-[10px] space-y-1.5">
                        <tr>
                            <td class="text-slate-500">Total Quantity:</td>
                            <td class="font-semibold text-slate-800"><?php echo $total_quantity; ?></td>
                        </tr>
                        <tr>
                            <td class="text-slate-500">Subtotal:</td>
                            <td class="font-semibold text-slate-800">₹<?php echo number_format($order['subtotal'], 2); ?></td>
                        </tr>
                        <?php if ($order['discount_amount'] > 0): ?>
                            <tr>
                                <td class="text-slate-500">Discount Applied:</td>
                                <td class="font-semibold text-slate-800">-₹<?php echo number_format($order['discount_amount'], 2); ?></td>
                            </tr>
                        <?php endif; ?>
                        <?php if ($order['tax_amount'] > 0): ?>
                            <tr>
                                <td class="text-slate-500">CGST/SGST Tax (18%):</td>
                                <td class="font-semibold text-slate-800">₹<?php echo number_format($order['tax_amount'], 2); ?></td>
                            </tr>
                        <?php endif; ?>
                        <tr class="border-t border-slate-300">
                            <td class="font-bold text-slate-900 pt-1.5">Grand Total:</td>
                            <td class="font-black text-sm text-[#cca096] pt-1.5">₹<?php echo number_format($order['grand_total'], 2); ?></td>
                        </tr>
                        <tr>
                            <td class="text-slate-500">Paid Amount:</td>
                            <td class="font-semibold text-slate-800">₹<?php echo number_format($order['advance_paid'], 2); ?></td>
                        </tr>
                        <tr class="border-t border-slate-200 text-rose-600">
                            <td class="font-bold pt-1">Balance Due:</td>
                            <td class="font-black text-sm pt-1">₹<?php echo number_format($order['balance_due'], 2); ?></td>
                        </tr>
                    </table>
                </div>
            </div>

            <!-- Sign Off -->
            <div class="mt-8 pt-6 border-t border-slate-200 flex justify-between items-center text-[9px] text-slate-500">
                <div>System generated invoice. No signature required.</div>
                <div class="text-right">Authorized Signatory for <strong><?php echo htmlspecialchars($shop_name); ?></strong></div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade no-print" id="printFormatModal" tabindex="-1" aria-labelledby="printFormatModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content bg-white border border-[#f2e6e3] rounded-2xl text-[#4a3734]">
            <div class="modal-header border-bottom border-[#f2e6e3]">
                <h5 class="modal-title font-bold" id="printFormatModalLabel">Choose bill format</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body flex flex-col sm:flex-row gap-3">
                <button type="button" onclick="printInvoice('thermal')" class="flex-1 px-4 py-3 bg-[#cca096] hover:bg-[#b38278] text-white rounded-xl font-bold">
                    <i class="bi bi-receipt me-1"></i> Thermal (80mm)
                </button>
                <button type="button" onclick="printInvoice('a4')" class="flex-1 px-4 py-3 bg-slate-700 hover:bg-slate-800 text-white rounded-xl font-bold">
                    <i class="bi bi-file-earmark-text me-1"></i> A4 Invoice
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Print Styles -->
<style>
    @media print {
        @page {
            margin: 4mm;
        }

        body {
            background-color: #ffffff !important;
            color: #000000 !important;
            display: block !important;
            overflow: visible !important;
            height: auto !important;
        }
        aside, header, nav, footer, .no-print, .btn, button, .top-nav {
            display: none !important;
        }
        
        body > .flex-1 {
            display: block !important;
            overflow: visible !important;
            height: auto !important;
        }

        main {
            display: block !important;
            overflow: visible !important;
            height: auto !important;
            padding: 0 !important;
        }

        main > .grid {
            display: block !important;
            margin: 0 !important;
        }

        .thermal-invoice, .a4-invoice {
            display: none !important;
        }

        body.print-thermal {
            width: 80mm !important;
            min-width: 80mm !important;
        }

        body.print-thermal main > .grid {
            width: 80mm !important;
        }

        body.print-thermal .thermal-invoice {
            display: block !important;
            width: 80mm !important;
            max-width: 80mm !important;
        }

        body.print-a4 main > .grid {
            width: 100% !important;
        }

        body.print-a4 .a4-invoice {
            display: block !important;
            width: 100% !important;
        }

        body.print-a4 .a4-page {
            width: 100% !important;
            max-width: none !important;
            margin: 0 !important;
            padding: 0 !important;
            border: none !important;
            box-shadow: none !important;
        }
        
        .receipt-content {
            position: static !important;
            width: 80mm !important;
            max-width: 80mm !important;
            border: none !important;
            box-shadow: none !important;
            padding: 0 !important;
            margin: 0 !important;
            break-inside: avoid;
        }
    }
</style>

<script>
    function openPrintOptions() {
        var modalElement = document.getElementById('printFormatModal');
        var modal = bootstrap.Modal.getInstance(modalElement) || new bootstrap.Modal(modalElement);
        modal.show();
    }

    function printInvoice(format) {
        document.body.classList.remove('print-thermal', 'print-a4');
        document.body.classList.add(format === 'a4' ? 'print-a4' : 'print-thermal');

        var modal = bootstrap.Modal.getInstance(document.getElementById('printFormatModal'));
        if (modal) {
            modal.hide();
        }

        window.setTimeout(function() {
            window.print();
        }, 350);
    }

    window.addEventListener('afterprint', function() {
        document.body.classList.remove('print-thermal', 'print-a4');
    });
</script>

<?php
include 'footer.php';
?>
