<?php
require_once 'db.php';
check_super_admin(); // Enforce Super Admin validation

$error_msg = '';
$success_msg = '';

// Handle expense logging (Create)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'log_expense') {
    $title    = trim($_POST['title'] ?? '');
    $amount   = floatval($_POST['amount'] ?? 0);
    $category = $_POST['category'] ?? 'Others';
    $date     = $_POST['expense_date'] ?? date('Y-m-d');
    $notes    = trim($_POST['notes'] ?? '');

    if (!empty($title) && $amount > 0) {
        try {
            $stmt = $pdo->prepare("INSERT INTO expenses (title, amount, category, expense_date, notes) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$title, $amount, $category, $date, $notes]);
            $success_msg = "Expense entry '$title' registered successfully!";
        } catch (\PDOException $e) {
            $error_msg = "Error logging expense details: " . $e->getMessage();
        }
    } else {
        $error_msg = "Expense Title and a valid Amount in Rupees are required!";
    }
}

// Handle expense update (Edit)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_expense') {
    $expense_id = intval($_POST['expense_id'] ?? 0);
    $title      = trim($_POST['title'] ?? '');
    $amount     = floatval($_POST['amount'] ?? 0);
    $category   = $_POST['category'] ?? 'Others';
    $date       = $_POST['expense_date'] ?? date('Y-m-d');
    $notes      = trim($_POST['notes'] ?? '');

    if ($expense_id > 0 && !empty($title) && $amount > 0) {
        try {
            $stmt = $pdo->prepare("UPDATE expenses SET title = ?, amount = ?, category = ?, expense_date = ?, notes = ? WHERE id = ?");
            $stmt->execute([$title, $amount, $category, $date, $notes, $expense_id]);
            $success_msg = "Expense entry '$title' updated successfully!";
        } catch (\PDOException $e) {
            $error_msg = "Error updating expense details: " . $e->getMessage();
        }
    } else {
        $error_msg = "Expense Title and a valid Amount in Rupees are required!";
    }
}

// Handle delete expense entry (Remove)
if (isset($_GET['delete_id'])) {
    $del_id = intval($_GET['delete_id']);
    try {
        $stmt_del = $pdo->prepare("DELETE FROM expenses WHERE id = ?");
        $stmt_del->execute([$del_id]);
        header("Location: admin-expenses.php?success=deleted");
        exit;
    } catch (\PDOException $e) {
        $error_msg = "Failed to delete expense entry: " . $e->getMessage();
    }
}

// Fetch expenses list
$expenses_list = $pdo->query("SELECT * FROM expenses ORDER BY expense_date DESC, id DESC LIMIT 100")->fetchAll();

// Fetch summary metrics
$stmt_sum = $pdo->query("SELECT SUM(amount) as total FROM expenses");
$grand_expenses = floatval($stmt_sum->fetch()['total'] ?? 0);

include 'header.php';
?>

<!-- Title Area -->
<div class="mb-6 flex flex-col md:flex-row md:items-center md:justify-between space-y-4 md:space-y-0">
    <div>
        <h1 class="text-2xl font-bold text-[#4a3734] tracking-tight">Expense Ledger Manager</h1>
        <p class="text-[#7a625e] text-sm font-medium">Log, update, or remove store utility overheads, detergent chemical bulk purchases, and payrolls.</p>
    </div>
    <div class="flex items-center space-x-3">
        <button type="button" data-bs-toggle="modal" data-bs-target="#logExpenseModal"
            class="px-4 py-2.5 bg-[#cca096] hover:bg-[#b38278] text-white rounded-xl shadow-sm text-sm font-bold flex items-center space-x-2 transition-colors">
            <i class="bi bi-plus-lg"></i>
            <span>LOG NEW EXPENSE</span>
        </button>
        <span class="text-xs font-semibold bg-white border border-[#e2d5d2] px-4 py-2 rounded-xl text-[#7a625e] shadow-sm">
            Grand Total Expenses: <strong class="text-rose-600">₹<?php echo number_format($grand_expenses, 2); ?></strong>
        </span>
    </div>
</div>

<?php if (isset($_GET['success']) && $_GET['success'] === 'deleted'): ?>
    <div class="mb-6 bg-emerald-50 border border-emerald-200 text-emerald-700 px-4 py-3 rounded-xl text-sm font-semibold" role="alert">
        <span>Expense entry deleted successfully!</span>
    </div>
<?php endif; ?>

<?php if ($success_msg): ?>
    <div class="mb-6 bg-emerald-50 border border-emerald-200 text-emerald-700 px-4 py-3 rounded-xl text-sm font-semibold" role="alert">
        <span><?php echo htmlspecialchars($success_msg); ?></span>
    </div>
<?php endif; ?>

<?php if ($error_msg): ?>
    <div class="mb-6 bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-xl text-sm font-semibold" role="alert">
        <span><?php echo htmlspecialchars($error_msg); ?></span>
    </div>
<?php endif; ?>

<!-- Expense List Table -->
<div class="bg-white rounded-2xl border border-[#f2e6e3] overflow-hidden shadow-sm">
    <div class="px-6 py-4 bg-[#fef5f4]/30 border-b border-[#f2e6e3]">
        <h3 class="text-sm font-bold text-[#4a3734]">Recorded Expense Log</h3>
    </div>
    
    <div class="overflow-x-auto">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr class="bg-[#fef5f4]/30">
                    <th class="px-6 py-3 text-xs font-bold text-[#7a625e] uppercase">Expense Title</th>
                    <th class="px-6 py-3 text-xs font-bold text-[#7a625e] uppercase">Category</th>
                    <th class="px-6 py-3 text-xs font-bold text-[#7a625e] uppercase">Log Date</th>
                    <th class="px-6 py-3 text-xs font-bold text-[#7a625e] uppercase">Remarks / Notes</th>
                    <th class="px-6 py-3 text-xs font-bold text-[#7a625e] uppercase text-end">Amount</th>
                    <th class="px-6 py-3 text-xs font-bold text-[#7a625e] uppercase text-end">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-[#f2e6e3]">
                <?php if (empty($expenses_list)): ?>
                    <tr>
                        <td colspan="6" class="p-8 text-center text-slate-400">
                            No store expenses registered in database.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($expenses_list as $exp): ?>
                        <tr>
                            <td class="px-6 py-4 font-bold text-[#4a3734] text-sm">
                                <?php echo htmlspecialchars($exp['title']); ?>
                            </td>
                            <td class="px-6 py-4 text-xs font-semibold text-[#7a625e]">
                                <span class="bg-[#fef5f4] border border-[#f5dbd5] text-[#cca096] px-2.5 py-1 rounded-lg text-xs font-bold">
                                    <?php echo htmlspecialchars($exp['category']); ?>
                                </span>
                            </td>
                            <td class="px-6 py-4 text-[#7a625e] text-sm">
                                <?php echo date('d M Y', strtotime($exp['expense_date'])); ?>
                            </td>
                            <td class="px-6 py-4 text-[#7a625e] text-xs max-w-xs truncate">
                                <?php echo htmlspecialchars($exp['notes'] ?? 'None'); ?>
                            </td>
                            <td class="px-6 py-4 text-end text-sm font-black text-rose-600">
                                -₹<?php echo number_format($exp['amount'], 2); ?>
                            </td>
                            <td class="px-6 py-4 text-end space-x-3">
                                <button type="button" 
                                    class="text-[#cca096] hover:text-[#b38278] text-xs font-bold transition-colors edit-expense-btn"
                                    data-id="<?php echo $exp['id']; ?>"
                                    data-title="<?php echo htmlspecialchars($exp['title']); ?>"
                                    data-amount="<?php echo htmlspecialchars($exp['amount']); ?>"
                                    data-category="<?php echo htmlspecialchars($exp['category']); ?>"
                                    data-date="<?php echo htmlspecialchars($exp['expense_date']); ?>"
                                    data-notes="<?php echo htmlspecialchars($exp['notes'] ?? ''); ?>">
                                    Edit
                                </button>
                                <a href="admin-expenses.php?delete_id=<?php echo $exp['id']; ?>"
                                    onclick="return confirm('Are you sure you want to delete this expense record?')"
                                    class="text-rose-600 hover:text-rose-700 text-xs font-bold transition-colors">
                                    Delete
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Log Expense Modal (Create) -->
<div class="modal fade" id="logExpenseModal" tabindex="-1" aria-labelledby="logExpenseModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content bg-white border border-[#f2e6e3] rounded-2xl text-[#4a3734]">
            <div class="modal-header border-bottom border-[#f2e6e3] px-6 py-4 bg-[#fef5f4]/30">
                <h5 class="modal-title font-bold text-[#4a3734] flex items-center space-x-2" id="logExpenseModalLabel">
                    <i class="bi bi-plus-circle text-[#cca096]"></i>
                    <span>LOG STORE EXPENSE</span>
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="admin-expenses.php" method="POST">
                <input type="hidden" name="action" value="log_expense">
                <div class="modal-body p-6 space-y-4">
                    <div>
                        <label class="block text-xs font-bold text-[#7a625e] uppercase tracking-wider">Expense Item / Title *</label>
                        <input name="title" type="text" required 
                            class="mt-1 block w-full px-4 py-2.5 bg-[#fffbfb] border border-[#e2d5d2] rounded-xl text-[#4a3734] placeholder-slate-400 focus:outline-none focus:ring-1 focus:ring-[#cca096] transition-all text-sm font-semibold"
                            placeholder="e.g. Shop Electricity Bill July">
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold text-[#7a625e] uppercase tracking-wider">Amount Mapped (₹) *</label>
                            <input name="amount" type="number" step="0.01" required 
                                class="mt-1 block w-full px-4 py-2.5 bg-[#fffbfb] border border-[#e2d5d2] rounded-xl text-[#4a3734] placeholder-slate-400 focus:outline-none focus:ring-1 focus:ring-[#cca096] transition-all text-sm font-bold"
                                placeholder="₹ Amount">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-[#7a625e] uppercase tracking-wider">Date *</label>
                            <input name="expense_date" type="date" required value="<?php echo date('Y-m-d'); ?>"
                                class="mt-1 block w-full px-4 py-2.5 bg-[#fffbfb] border border-[#e2d5d2] rounded-xl text-[#4a3734] text-sm focus:outline-none focus:ring-1 focus:ring-[#cca096] transition-all font-semibold">
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-[#7a625e] uppercase tracking-wider">Expense Category</label>
                        <select name="category" class="mt-1.5 block w-full px-4 py-2.5 bg-[#fffbfb] border border-[#e2d5d2] rounded-xl text-[#4a3734] font-semibold text-sm focus:outline-none focus:ring-1 focus:ring-[#cca096] transition-all">
                            <option value="Detergents/Chemicals">Detergents & Cleaning Chemicals</option>
                            <option value="Utility Bills">Utility Bills (Power, Water, Net)</option>
                            <option value="Rent">Shop Rent Payment</option>
                            <option value="Salaries">Employee Salaries / Wages</option>
                            <option value="Others">Others / Sundry Purchases</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-[#7a625e] uppercase tracking-wider">Description / Remarks</label>
                        <textarea name="notes" rows="2"
                            class="mt-1 block w-full px-4 py-2.5 bg-[#fffbfb] border border-[#e2d5d2] rounded-xl text-[#4a3734] placeholder-slate-400 focus:outline-none focus:ring-1 focus:ring-[#cca096] transition-all text-xs font-semibold"
                            placeholder="e.g. Paid online, transaction ref ID #"></textarea>
                    </div>
                </div>
                <div class="modal-footer border-top border-[#f2e6e3] px-6 py-4 flex justify-end space-x-3">
                    <button type="button" class="px-4 py-2 bg-slate-100 text-[#7a625e] rounded-xl text-sm font-bold" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="px-5 py-2 bg-[#cca096] text-white rounded-xl text-sm font-black shadow transition-all">Log Expense</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Expense Modal (Update) -->
<div class="modal fade" id="editExpenseModal" tabindex="-1" aria-labelledby="editExpenseModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content bg-white border border-[#f2e6e3] rounded-2xl text-[#4a3734]">
            <div class="modal-header border-bottom border-[#f2e6e3] px-6 py-4 bg-[#fef5f4]/30">
                <h5 class="modal-title font-bold text-[#4a3734] flex items-center space-x-2" id="editExpenseModalLabel">
                    <i class="bi bi-pencil-square text-[#cca096]"></i>
                    <span>EDIT STORE EXPENSE</span>
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="admin-expenses.php" method="POST">
                <input type="hidden" name="action" value="update_expense">
                <input type="hidden" name="expense_id" id="edit_expense_id">
                <div class="modal-body p-6 space-y-4">
                    <div>
                        <label class="block text-xs font-bold text-[#7a625e] uppercase tracking-wider">Expense Item / Title *</label>
                        <input name="title" id="edit_title" type="text" required 
                            class="mt-1 block w-full px-4 py-2.5 bg-[#fffbfb] border border-[#e2d5d2] rounded-xl text-[#4a3734] focus:outline-none focus:ring-1 focus:ring-[#cca096] transition-all text-sm font-semibold">
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold text-[#7a625e] uppercase tracking-wider">Amount Mapped (₹) *</label>
                            <input name="amount" id="edit_amount" type="number" step="0.01" required 
                                class="mt-1 block w-full px-4 py-2.5 bg-[#fffbfb] border border-[#e2d5d2] rounded-xl text-[#4a3734] focus:outline-none focus:ring-1 focus:ring-[#cca096] transition-all text-sm font-bold">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-[#7a625e] uppercase tracking-wider">Date *</label>
                            <input name="expense_date" id="edit_expense_date" type="date" required 
                                class="mt-1 block w-full px-4 py-2.5 bg-[#fffbfb] border border-[#e2d5d2] rounded-xl text-[#4a3734] text-sm focus:outline-none focus:ring-1 focus:ring-[#cca096] transition-all font-semibold">
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-[#7a625e] uppercase tracking-wider">Expense Category</label>
                        <select name="category" id="edit_category" class="mt-1.5 block w-full px-4 py-2.5 bg-[#fffbfb] border border-[#e2d5d2] rounded-xl text-[#4a3734] font-semibold text-sm focus:outline-none focus:ring-1 focus:ring-[#cca096] transition-all">
                            <option value="Detergents/Chemicals">Detergents & Cleaning Chemicals</option>
                            <option value="Utility Bills">Utility Bills (Power, Water, Net)</option>
                            <option value="Rent">Shop Rent Payment</option>
                            <option value="Salaries">Employee Salaries / Wages</option>
                            <option value="Others">Others / Sundry Purchases</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-[#7a625e] uppercase tracking-wider">Description / Remarks</label>
                        <textarea name="notes" id="edit_notes" rows="2"
                            class="mt-1 block w-full px-4 py-2.5 bg-[#fffbfb] border border-[#e2d5d2] rounded-xl text-[#4a3734] focus:outline-none focus:ring-1 focus:ring-[#cca096] transition-all text-xs font-semibold"></textarea>
                    </div>
                </div>
                <div class="modal-footer border-top border-[#f2e6e3] px-6 py-4 flex justify-end space-x-3">
                    <button type="button" class="px-4 py-2 bg-slate-100 text-[#7a625e] rounded-xl text-sm font-bold" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="px-5 py-2 bg-[#cca096] text-white rounded-xl text-sm font-black shadow transition-all">Save Changes</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Populate and show the Edit Expense Modal
    const editButtons = document.querySelectorAll('.edit-expense-btn');
    editButtons.forEach(btn => {
        btn.addEventListener('click', function() {
            const id = this.getAttribute('data-id');
            const title = this.getAttribute('data-title');
            const amount = this.getAttribute('data-amount');
            const category = this.getAttribute('data-category');
            const date = this.getAttribute('data-date');
            const notes = this.getAttribute('data-notes');

            document.getElementById('edit_expense_id').value = id;
            document.getElementById('edit_title').value = title;
            document.getElementById('edit_amount').value = amount;
            document.getElementById('edit_category').value = category;
            document.getElementById('edit_expense_date').value = date;
            document.getElementById('edit_notes').value = notes;

            // Trigger Bootstrap modal display
            const editModal = new bootstrap.Modal(document.getElementById('editExpenseModal'));
            editModal.show();
        });
    });
});
</script>

<?php
include 'footer.php';
?>
