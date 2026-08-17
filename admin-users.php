<?php
require_once 'db.php';
check_super_admin(); // Enforce Super Admin validation

$error_msg = '';
$success_msg = '';

// Handle New User creation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_user') {
    $name       = trim($_POST['name'] ?? '');
    $username   = trim($_POST['username'] ?? '');
    $email      = trim($_POST['email'] ?? '');
    $password   = trim($_POST['password'] ?? '');
    $role       = $_POST['role'] ?? 'staff';

    if (!empty($name) && !empty($username) && !empty($email) && !empty($password)) {
        // Securely hash the password using Bcrypt
        $password_hash = password_hash($password, PASSWORD_BCRYPT);
        
        try {
            $stmt = $pdo->prepare("INSERT INTO users (username, email, password, role, name, status) VALUES (?, ?, ?, ?, ?, 'active')");
            $stmt->execute([$username, $email, $password_hash, $role, $name]);
            $success_msg = "Successfully registered user account for operator '$name'!";
        } catch (\PDOException $e) {
            if ($e->getCode() == 23000) {
                $error_msg = "A user account with this username or email already exists!";
            } else {
                $error_msg = "Failed to register user: " . $e->getMessage();
            }
        }
    } else {
        $error_msg = "All fields are required to create a user account!";
    }
}

// Handle User Status toggle (Active/Inactive)
if (isset($_GET['toggle_status_id'])) {
    $toggle_id = intval($_GET['toggle_status_id']);
    
    // Prevent self-deactivation
    if ($toggle_id === $_SESSION['user_id']) {
        header("Location: admin-users.php?error=self_deactivate");
        exit;
    }

    $stmt_fetch = $pdo->prepare("SELECT status FROM users WHERE id = ?");
    $stmt_fetch->execute([$toggle_id]);
    $curr_status = $stmt_fetch->fetch()['status'] ?? '';
    
    if ($curr_status) {
        $new_status = ($curr_status === 'active') ? 'inactive' : 'active';
        $stmt_up = $pdo->prepare("UPDATE users SET status = ? WHERE id = ?");
        $stmt_up->execute([$new_status, $toggle_id]);
        header("Location: admin-users.php?success=status_changed");
        exit;
    }
}

// Query user logs
$users_list = $pdo->query("SELECT * FROM users ORDER BY id DESC")->fetchAll();

include 'header.php';
?>

<!-- Title Header -->
<div class="mb-6 flex flex-col md:flex-row md:items-center md:justify-between space-y-4 md:space-y-0">
    <div>
        <h1 class="text-2xl font-bold text-[#4a3734] tracking-tight">System User Directory</h1>
        <p class="text-[#7a625e] text-sm font-medium">Manage staff logins, passwords and privilege levels.</p>
    </div>
    <div>
        <button type="button" data-bs-toggle="modal" data-bs-target="#addUserModal"
            class="px-4 py-2.5 bg-[#cca096] hover:bg-[#b38278] text-white rounded-xl shadow-sm text-sm font-bold flex items-center space-x-2 transition-colors">
            <i class="bi bi-person-plus"></i>
            <span>ADD NEW OPERATOR</span>
        </button>
    </div>
</div>

<?php if (isset($_GET['success']) && $_GET['success'] === 'status_changed'): ?>
    <div class="mb-6 bg-[#e6f4ea] border border-[#a3cfb0] text-[#137333] px-4 py-3 rounded-xl text-sm font-semibold" role="alert">
        <span>User account operational status updated successfully!</span>
    </div>
<?php endif; ?>

<?php if (isset($_GET['error']) && $_GET['error'] === 'self_deactivate'): ?>
    <div class="mb-6 bg-[#fce8e6] border border-[#f5c2c1] text-[#c5221f] px-4 py-3 rounded-xl text-sm font-semibold" role="alert">
        <span>You cannot deactivate your own active session administrator account!</span>
    </div>
<?php endif; ?>

<?php if ($success_msg): ?>
    <div class="mb-6 bg-[#e6f4ea] border border-[#a3cfb0] text-[#137333] px-4 py-3 rounded-xl text-sm font-semibold" role="alert">
        <span><?php echo htmlspecialchars($success_msg); ?></span>
    </div>
<?php endif; ?>

<?php if ($error_msg): ?>
    <div class="mb-6 bg-[#fce8e6] border border-[#f5c2c1] text-[#c5221f] px-4 py-3 rounded-xl text-sm font-semibold" role="alert">
        <span><?php echo htmlspecialchars($error_msg); ?></span>
    </div>
<?php endif; ?>

<!-- Users table list card -->
<div class="bg-white rounded-2xl border border-[#f2e6e3] overflow-hidden shadow-sm">
    <div class="px-6 py-4 bg-[#fef5f4]/30 border-b border-[#f2e6e3]">
        <h3 class="text-sm font-bold text-[#4a3734]">Registered Users & Operators</h3>
    </div>
    
    <div class="overflow-x-auto">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr class="bg-[#fef5f4]/30">
                    <th class="px-6 py-3 text-xs font-bold text-[#7a625e] uppercase">Operator Details</th>
                    <th class="px-6 py-3 text-xs font-bold text-[#7a625e] uppercase">Username</th>
                    <th class="px-6 py-3 text-xs font-bold text-[#7a625e] uppercase">Email Address</th>
                    <th class="px-6 py-3 text-xs font-bold text-[#7a625e] uppercase">Privilege Role</th>
                    <th class="px-6 py-3 text-xs font-bold text-[#7a625e] uppercase text-center">Status</th>
                    <th class="px-6 py-3 text-xs font-bold text-[#7a625e] uppercase text-end">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-[#f2e6e3]">
                <?php foreach ($users_list as $u): ?>
                    <tr>
                        <td class="px-6 py-4">
                            <div class="flex items-center space-x-3">
                                <div class="w-9 h-9 rounded-full bg-[#fef5f4] border border-[#f5dbd5] flex items-center justify-center font-bold text-[#cca096] text-sm">
                                    <?php echo strtoupper(substr($u['name'], 0, 1)); ?>
                                </div>
                                <span class="font-bold text-[#4a3734] text-sm"><?php echo htmlspecialchars($u['name']); ?></span>
                            </div>
                        </td>
                        <td class="px-6 py-4 text-[#4a3734] text-sm font-semibold">
                            <?php echo htmlspecialchars($u['username']); ?>
                        </td>
                        <td class="px-6 py-4 text-[#7a625e] text-sm">
                            <?php echo htmlspecialchars($u['email']); ?>
                        </td>
                        <td class="px-6 py-4">
                            <?php if ($u['role'] === 'super_admin'): ?>
                                <span class="bg-[#fef5f4] border border-[#f5dbd5] text-[#cca096] px-2 py-0.5 rounded text-[10px] font-bold uppercase">Super Admin</span>
                            <?php else: ?>
                                <span class="bg-slate-100 text-slate-600 px-2 py-0.5 rounded text-[10px] font-bold uppercase">Staff Operator</span>
                            <?php endif; ?>
                        </td>
                        <td class="px-6 py-4 text-center">
                            <?php if ($u['status'] === 'active'): ?>
                                <span class="bg-emerald-50 border border-emerald-200 text-emerald-700 px-2.5 py-0.5 rounded text-xs font-bold uppercase">Active</span>
                            <?php else: ?>
                                <span class="bg-slate-100 text-slate-400 px-2.5 py-0.5 rounded text-xs font-bold uppercase">Inactive</span>
                            <?php endif; ?>
                        </td>
                        <td class="px-6 py-4 text-end">
                            <?php if ($u['id'] !== $_SESSION['user_id']): ?>
                                <a href="admin-users.php?toggle_status_id=<?php echo $u['id']; ?>"
                                    class="inline-flex items-center space-x-1.5 px-3 py-1.5 bg-white border border-[#e2d5d2] hover:bg-[#cca096] text-[#7a625e] hover:text-white rounded-lg text-xs font-bold transition-all shadow-sm">
                                    <i class="bi bi-shuffle"></i>
                                    <span>Toggle Status</span>
                                </a>
                            <?php else: ?>
                                <span class="text-xs text-slate-400 font-semibold italic">Current Session</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Add User Modal -->
<div class="modal fade" id="addUserModal" tabindex="-1" aria-labelledby="addUserModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content bg-white border border-[#f2e6e3] rounded-2xl text-[#4a3734] shadow-md">
            <div class="modal-header border-bottom border-[#f2e6e3] px-6 py-4 bg-[#fef5f4]/30">
                <h5 class="modal-title font-bold text-[#4a3734] flex items-center space-x-2" id="addUserModalLabel">
                    <i class="bi bi-person-plus text-[#cca096]"></i>
                    <span>REGISTER NEW SYSTEM USER</span>
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="admin-users.php" method="POST">
                <input type="hidden" name="action" value="add_user">
                <div class="modal-body p-6 space-y-4">
                    <div>
                        <label class="block text-xs font-bold text-[#7a625e] uppercase tracking-wider">Operator Full Name *</label>
                        <input name="name" type="text" required 
                            class="mt-1 block w-full px-4 py-2.5 bg-[#fffbfb] border border-[#e2d5d2] rounded-xl text-[#4a3734] placeholder-slate-400 focus:outline-none focus:ring-1 focus:ring-[#cca096] transition-all text-sm font-semibold"
                            placeholder="e.g. Vishwajeet Vala">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-[#7a625e] uppercase tracking-wider">Username *</label>
                        <input name="username" type="text" required 
                            class="mt-1 block w-full px-4 py-2.5 bg-[#fffbfb] border border-[#e2d5d2] rounded-xl text-[#4a3734] placeholder-slate-400 focus:outline-none focus:ring-1 focus:ring-[#cca096] transition-all text-sm font-semibold"
                            placeholder="e.g. vishwajeet_vala">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-[#7a625e] uppercase tracking-wider">Email Address *</label>
                        <input name="email" type="email" required 
                            class="mt-1 block w-full px-4 py-2.5 bg-[#fffbfb] border border-[#e2d5d2] rounded-xl text-[#4a3734] placeholder-slate-400 focus:outline-none focus:ring-1 focus:ring-[#cca096] transition-all text-sm font-semibold"
                            placeholder="name@domain.com">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-[#7a625e] uppercase tracking-wider">Default Secure Password *</label>
                        <input name="password" type="password" required 
                            class="mt-1 block w-full px-4 py-2.5 bg-[#fffbfb] border border-[#e2d5d2] rounded-xl text-[#4a3734] placeholder-slate-400 focus:outline-none focus:ring-1 focus:ring-[#cca096] transition-all text-sm font-semibold"
                            placeholder="••••••••">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-[#7a625e] uppercase tracking-wider">System Role</label>
                        <select name="role" class="mt-1 block w-full px-4 py-2.5 bg-[#fffbfb] border border-[#e2d5d2] rounded-xl text-[#4a3734] font-semibold text-sm focus:outline-none focus:ring-1 focus:ring-[#cca096] transition-all">
                            <option value="staff">Staff Operator</option>
                            <option value="super_admin">Super Admin</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer border-top border-[#f2e6e3] px-6 py-4 flex justify-end space-x-3">
                    <button type="button" class="px-4 py-2 bg-slate-100 text-[#7a625e] rounded-xl text-sm font-bold" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="px-5 py-2 bg-[#cca096] text-white rounded-xl text-sm font-black shadow">Register Account</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php
include 'footer.php';
?>
