<?php
require_once 'db.php';

$user_id = $_SESSION['user_id'];
$success_msg = '';
$error_msg = '';

// Fetch active user details
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user_info = $stmt->fetch();

if (!$user_info) {
    header("Location: logout.php");
    exit;
}

// Handle Profile Updates
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name             = trim($_POST['name'] ?? '');
    $email            = trim($_POST['email'] ?? '');
    $current_password = $_POST['current_password'] ?? '';
    $new_password     = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    if (!empty($name) && !empty($email) && !empty($current_password)) {
        // First verify current password
        if (password_verify($current_password, $user_info['password'])) {
            try {
                $pdo->beginTransaction();

                // Update name and email
                $stmt_up = $pdo->prepare("UPDATE users SET name = ?, email = ? WHERE id = ?");
                $stmt_up->execute([$name, $email, $user_id]);

                // Update password if new one is supplied
                if (!empty($new_password)) {
                    if ($new_password === $confirm_password) {
                        $hashed_new = password_hash($new_password, PASSWORD_BCRYPT);
                        $stmt_pw = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
                        $stmt_pw->execute([$hashed_new, $user_id]);
                    } else {
                        throw new Exception("New password and confirm password do not match!");
                    }
                }

                $pdo->commit();
                $success_msg = "Account profile details updated successfully!";
                
                // Refresh session variable
                $_SESSION['user_name'] = $name;
                
                // Reload info
                $stmt->execute([$user_id]);
                $user_info = $stmt->fetch();
            } catch (Exception $e) {
                $pdo->rollBack();
                $error_msg = $e->getMessage();
            }
        } else {
            $error_msg = "Current Password validation failed! Details not updated.";
        }
    } else {
        $error_msg = "Your current password is required to save any changes.";
    }
}

include 'header.php';
?>

<!-- Title Header -->
<div class="mb-6">
    <h1 class="text-2xl font-bold text-[#4a3734] tracking-tight">Operator Profile Settings</h1>
    <p class="text-[#7a625e] text-sm font-medium">Update account credentials, login credentials and modify store password.</p>
</div>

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

<div class="max-w-2xl bg-white rounded-2xl border border-[#f2e6e3] shadow-sm p-6 sm:p-8">
    <form action="profile.php" method="POST" class="space-y-5">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-bold text-[#7a625e] uppercase tracking-wider">Full Name</label>
                <input name="name" type="text" required value="<?php echo htmlspecialchars($user_info['name']); ?>"
                    class="mt-1.5 block w-full px-3.5 py-2.5 bg-[#fffbfb] border border-[#e2d5d2] rounded-xl text-[#4a3734] font-semibold text-sm focus:outline-none focus:ring-1 focus:ring-[#cca096] transition-all">
            </div>
            
            <div>
                <label class="block text-xs font-bold text-[#7a625e] uppercase tracking-wider">Username Reference</label>
                <input type="text" disabled value="<?php echo htmlspecialchars($user_info['username']); ?>"
                    class="mt-1.5 block w-full px-3.5 py-2.5 bg-slate-50 border border-[#e2d5d2] rounded-xl text-[#7a625e] font-semibold text-sm cursor-not-allowed">
            </div>
        </div>

        <div>
            <label class="block text-xs font-bold text-[#7a625e] uppercase tracking-wider">Email Address</label>
            <input name="email" type="email" required value="<?php echo htmlspecialchars($user_info['email']); ?>"
                class="mt-1.5 block w-full px-3.5 py-2.5 bg-[#fffbfb] border border-[#e2d5d2] rounded-xl text-[#4a3734] font-semibold text-sm focus:outline-none focus:ring-1 focus:ring-[#cca096] transition-all">
        </div>

        <div class="border-t border-[#f2e6e3] pt-4">
            <h3 class="text-xs font-bold text-[#cca096] uppercase tracking-wider mb-3">Change Account Password (Optional)</h3>
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold text-[#7a625e] uppercase tracking-wider">New Password</label>
                    <input name="new_password" type="password" 
                        class="mt-1.5 block w-full px-3.5 py-2.5 bg-[#fffbfb] border border-[#e2d5d2] rounded-xl text-[#4a3734] text-sm focus:outline-none focus:ring-1 focus:ring-[#cca096] transition-all"
                        placeholder="Leave blank to keep current">
                </div>
                
                <div>
                    <label class="block text-xs font-bold text-[#7a625e] uppercase tracking-wider">Confirm New Password</label>
                    <input name="confirm_password" type="password" 
                        class="mt-1.5 block w-full px-3.5 py-2.5 bg-[#fffbfb] border border-[#e2d5d2] rounded-xl text-[#4a3734] text-sm focus:outline-none focus:ring-1 focus:ring-[#cca096] transition-all"
                        placeholder="Leave blank to keep current">
                </div>
            </div>
        </div>

        <div class="border-t border-[#f2e6e3] pt-4">
            <label class="block text-xs font-bold text-[#cca096] uppercase tracking-wider">Current Account Password *</label>
            <input name="current_password" type="password" required
                class="mt-1.5 block w-full px-3.5 py-2.5 bg-[#fffbfb] border border-[#cca096] rounded-xl text-[#4a3734] text-sm focus:outline-none focus:ring-1 focus:ring-[#cca096] transition-all font-bold"
                placeholder="Enter current password to save changes">
        </div>

        <div class="pt-3 flex justify-end">
            <button type="submit" 
                class="px-6 py-3 bg-[#cca096] hover:bg-[#b38278] text-white font-bold text-sm rounded-xl shadow transition-colors flex items-center space-x-2">
                <i class="bi bi-save"></i>
                <span>Save Profile Changes</span>
            </button>
        </div>
    </form>
</div>

<?php
include 'footer.php';
?>
