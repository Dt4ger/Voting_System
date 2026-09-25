<?php
require_once __DIR__ . '/config.php';

$error = '';
$success = '';
$tokenValid = false;
$userId = null;

// Get token from URL
$token = $_GET['token'] ?? '';

if (empty($token)) {
    $error = 'Invalid or missing password reset token.';
} else {
    // Validate token Hash
    $hashedToken = hash('sha256', $token);
    
    $stmt = $mysqli->prepare('SELECT id, reset_expires FROM users WHERE reset_token = ? LIMIT 1');
    $stmt->bind_param('s', $hashedToken);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();
    $stmt->close();

    if ($user) {
        if (strtotime($user['reset_expires']) > time()) {
            $tokenValid = true;
            $userId = $user['id'];
        } else {
            $error = 'This password reset link has expired. Please request a new one.';
        }
    } else {
        $error = 'Invalid password reset link.';
    }
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $tokenValid) {
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    if (empty($password) || empty($confirm)) {
        $error = 'Please fill in all fields.';
    } elseif ($password !== $confirm) {
        $error = 'Passwords do not match.';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters.';
    } else {
        // Update password and clear reset data
        $newHash = password_hash($password, PASSWORD_DEFAULT);
        
        $update = $mysqli->prepare('UPDATE users SET password_hash = ?, reset_token = NULL, reset_expires = NULL WHERE id = ?');
        $update->bind_param('si', $newHash, $userId);
        
        if ($update->execute()) {
            $success = "Your password has been reset successfully. You can now log in.";
            $tokenValid = false; // Hide the reset form
            log_activity('PASSWORD_RESET', "User ID $userId reset their password.");
        } else {
            $error = 'An error occurred while updating your password. Please try again.';
        }
        $update->close();
    }
}

$hide_nav = true;
include 'header.php';
?>

<div class="min-h-screen bg-gradient-to-br from-[#0f172a] via-[#1e293b] to-[#334155] flex items-center justify-center p-4">
    <div class="w-full max-w-md">
        <div class="text-center mb-12 flex flex-col items-center">
            <h1 class="text-5xl font-black text-white tracking-widest leading-none mb-4">VoteWisely</h1>
            <p class="text-sm font-bold text-white/80 uppercase tracking-[0.3em]">ACCOUNT RECOVERY</p>
        </div>

        <div class="bg-white rounded-[2rem] shadow-2xl overflow-hidden border-t-[12px] border-emerald-500">
            <div class="p-10 md:p-14">
                <h2 class="text-xl font-bold text-slate-800 text-center mb-6">Reset Password</h2>

                <?php if ($error): ?>
                    <div class="mb-10 p-4 rounded-xl bg-red-50 border border-red-100 text-red-600 text-center text-sm font-bold leading-relaxed">
                        <?php echo $error; ?>
                    </div>
                <?php endif; ?>

                <?php if ($success): ?>
                    <div class="mb-10 p-4 rounded-xl bg-emerald-50 border border-emerald-100 text-emerald-700 text-center text-sm font-medium leading-relaxed">
                        <?php echo $success; ?>
                    </div>
                    <div class="pt-4">
                        <a href="login.php" class="block w-full text-center py-4 rounded-full bg-[#0866ff] hover:bg-[#1877f2] text-white font-bold text-[17px] shadow-sm transition-colors">
                            Return to Login
                        </a>
                    </div>
                <?php elseif ($tokenValid): ?>
                    <p class="text-sm text-center text-slate-500 font-medium mb-10">Please enter your new password below.</p>
                    
                    <form method="post" class="space-y-6">
                        <div class="relative group">
                            <input id="password" name="password" type="password" required placeholder="New Password" autofocus class="block w-full rounded-2xl border-2 border-slate-100 bg-slate-50 py-4 px-6 text-slate-900 placeholder:text-slate-400 focus:border-emerald-500 focus:bg-white focus:outline-none transition-all font-semibold">
                            <button type="button" onclick="togglePassword('password', 'password-eye')" class="absolute inset-y-0 right-5 flex items-center text-slate-400 hover:text-emerald-600 transition-colors">
                                <i id="password-eye" class="fi fi-rr-eye flex items-center justify-center text-xl"></i>
                            </button>
                        </div>

                        <div class="relative group">
                            <input id="confirm_password" name="confirm_password" type="password" required placeholder="Confirm New Password" class="block w-full rounded-2xl border-2 border-slate-100 bg-slate-50 py-4 px-6 text-slate-900 placeholder:text-slate-400 focus:border-emerald-500 focus:bg-white focus:outline-none transition-all font-semibold">
                            <button type="button" onclick="togglePassword('confirm_password', 'confirm-eye')" class="absolute inset-y-0 right-5 flex items-center text-slate-400 hover:text-emerald-600 transition-colors">
                                <i id="confirm-eye" class="fi fi-rr-eye flex items-center justify-center text-xl"></i>
                            </button>
                        </div>

                        <script>
                            function togglePassword(inputId, eyeId) {
                                const input = document.getElementById(inputId);
                                const eye = document.getElementById(eyeId);
                                if (input.type === 'password') {
                                    input.type = 'text';
                                    eye.className = 'fi fi-rr-eye-crossed flex items-center justify-center text-xl';
                                } else {
                                    input.type = 'password';
                                    eye.className = 'fi fi-rr-eye flex items-center justify-center text-xl';
                                }
                            }
                        </script>

                        <div class="pt-4">
                            <button type="submit" class="w-full py-4 rounded-full bg-emerald-600 hover:bg-emerald-500 text-white font-bold text-[17px] shadow-sm transition-colors">
                                Reset Password
                            </button>
                        </div>
                    </form>
                <?php else: ?>
                    <div class="pt-4">
                        <a href="forgot_password.php" class="block w-full text-center py-4 rounded-full bg-slate-800 hover:bg-slate-700 text-white font-bold text-[17px] shadow-sm transition-colors">
                            Request New Link
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<style>
    input::placeholder {
        font-weight: 500;
        letter-spacing: 0.025em;
    }
</style>

<?php include 'footer.php'; ?>
