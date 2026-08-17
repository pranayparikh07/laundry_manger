<?php
require_once 'db.php';

// Redirect if already logged in
if (isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username   = trim($_POST['username'] ?? '');
    $password   = trim($_POST['password'] ?? '');

    if (!empty($username) && !empty($password)) {
        // Fetch user from DB
        $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ? AND status = 'active'");
        $stmt->execute([$username]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            // Password is correct, setup session
            $_SESSION['user_id']     = $user['id'];
            $_SESSION['username']    = $user['username'];
            $_SESSION['user_role']   = $user['role'];
            $_SESSION['user_name']   = $user['name'];

            header('Location: index.php');
            exit;
        } else {
            $error = 'Invalid username or password!';
        }
    } else {
        $error = 'Please fill in all fields!';
    }
}

// Fetch dynamic shop name
try {
    $stmt_name = $pdo->query("SELECT settings_value FROM settings WHERE settings_key = 'shop_name'");
    $shop_login_name = $stmt_name->fetch()['settings_value'] ?? 'Tumbledry';
} catch (\Exception $e) {
    $shop_login_name = 'Tumbledry';
}
?>
<!DOCTYPE html>
<html lang="en" class="h-full bg-[#fffbfb]">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - <?php echo htmlspecialchars($shop_login_name); ?> Console</title>
    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Outfit', 'Inter', sans-serif;
        }
    </style>
</head>
<body class="h-full flex items-center justify-center p-4 sm:p-6 lg:p-8 bg-[#fffbfb]">
    <div class="max-w-4xl w-full bg-white rounded-3xl shadow-xl overflow-hidden flex flex-col md:flex-row border border-[#f2e6e3] min-h-[500px]">
        
        <!-- Left Side: Login Form -->
        <div class="w-full md:w-1/2 p-8 sm:p-12 flex flex-col justify-between bg-white">
            <div>
                <!-- Brand logo for mobile -->
                <div class="flex items-center space-x-2 md:hidden mb-8">
                    <svg class="h-8 w-8 text-[#cca096]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 15a4 4 0 004 4h9a5 5 0 10-.1-9.999 5.002 5.002 0 10-9.78 2.096A4.001 4.001 0 003 15z" />
                    </svg>
                    <span class="text-xl font-extrabold text-[#4a3734] tracking-wide"><?php echo htmlspecialchars($shop_login_name); ?></span>
                </div>

                <h2 class="text-3xl font-black text-[#4a3734] tracking-tight">System Login</h2>
                <p class="mt-2 text-sm text-[#7a625e] font-semibold">Please sign in to access your laundry dashboard.</p>

                <?php if (!empty($error)): ?>
                    <div class="mt-6 bg-[#fce8e6] border border-[#f5c2c1] text-[#c5221f] px-4 py-3 rounded-xl text-sm font-semibold" role="alert">
                        <span><?php echo htmlspecialchars($error); ?></span>
                    </div>
                <?php endif; ?>

                <form action="login.php" method="POST" class="mt-6 space-y-4">
                    <div>
                        <label for="username" class="block text-xs font-bold text-[#7a625e] uppercase tracking-wider">User Name</label>
                        <input id="username" name="username" type="text" required 
                            class="mt-1.5 block w-full px-4 py-3 bg-[#fffbfb] border border-[#e2d5d2] rounded-xl text-[#4a3734] placeholder-slate-400 focus:outline-none focus:ring-1 focus:ring-[#cca096] transition-all text-sm"
                            placeholder="Enter Username" value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>">
                    </div>

                    <div>
                        <label for="password" class="block text-xs font-bold text-[#7a625e] uppercase tracking-wider">Password</label>
                        <input id="password" name="password" type="password" required 
                            class="mt-1.5 block w-full px-4 py-3 bg-[#fffbfb] border border-[#e2d5d2] rounded-xl text-[#4a3734] placeholder-slate-400 focus:outline-none focus:ring-1 focus:ring-[#cca096] transition-all text-sm"
                            placeholder="••••••••">
                    </div>

                    <button type="submit" 
                        class="w-full flex justify-center py-3.5 px-4 border border-transparent rounded-xl shadow-md text-sm font-bold text-white bg-[#cca096] hover:bg-[#b38278] focus:outline-none transition-colors mt-2">
                        Login
                    </button>
                </form>
            </div>

            <div class="mt-8 flex flex-col space-y-2 text-xs text-[#7a625e] font-semibold">
                <div class="flex justify-between items-center">
                    <a href="#" class="hover:text-[#cca096] transition-colors">Forgot Password?</a>
                    <span class="text-slate-400">Single Shop Terminal</span>
                </div>
                <div class="text-center text-slate-400 border-t border-slate-100 pt-3">
                    Server Status: 127.0.0.1 (Online)
                </div>
            </div>
        </div>

        <!-- Right Side: Rose Gold Branding Panel -->
        <div class="w-full md:w-1/2 bg-gradient-to-br from-[#cca096] via-[#b38278] to-[#99675d] p-12 flex flex-col justify-between text-white">
            <!-- Icon/Logo -->
            <div class="flex items-center space-x-3">
                <div class="bg-white/20 p-2.5 rounded-2xl border border-white/30">
                    <svg class="h-8 w-8 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 15a4 4 0 004 4h9a5 5 0 10-.1-9.999 5.002 5.002 0 10-9.78 2.096A4.001 4.001 0 003 15z" />
                    </svg>
                </div>
                <span class="text-2xl font-black tracking-wider"><?php echo htmlspecialchars($shop_login_name); ?></span>
            </div>

            <!-- Central Content -->
            <div class="my-auto py-8">
                <h1 class="text-3xl font-extrabold leading-tight text-white sm:text-4xl">
                    "Cloud Software for Laundries, Dry Cleaners, and Laundromats"
                </h1>
                <p class="mt-4 text-rose-50/90 text-sm leading-relaxed">
                    Designed for boutique and professional dry cleaners. Premium customer metrics tracking, loyalty rewards, and dual receipt thermal layouts.
                </p>
            </div>

            <!-- Micro Metrics/Badges -->
            <div class="grid grid-cols-2 gap-4 border-t border-white/20 pt-6">
                <div>
                    <span class="block text-xl font-bold text-white">142</span>
                    <span class="text-xs text-rose-100/80">Orders Booked Today</span>
                </div>
                <div>
                    <span class="block text-xl font-bold text-white">₹3.5L</span>
                    <span class="text-xs text-rose-100/80">Monthly Revenue</span>
                </div>
            </div>
        </div>

    </div>
</body>
</html>
