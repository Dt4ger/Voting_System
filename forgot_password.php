<?php
require_once __DIR__ . '/config.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');

    if (empty($email)) {
        $error = 'Please enter your email address.';
    } else {
        $stmt = $mysqli->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $result = $stmt->get_result();
        $user = $result->fetch_assoc();
        $stmt->close();

        if ($user) {
            // Generate token
            $token = bin2hex(random_bytes(32));
            $hashedToken = hash('sha256', $token);
            $expires = date('Y-m-d H:i:s', time() + 3600); // 1 hour

            $update = $mysqli->prepare('UPDATE users SET reset_token = ?, reset_expires = ? WHERE id = ?');
            $update->bind_param('ssi', $hashedToken, $expires, $user['id']);
            $update->execute();
            $update->close();

            // Mock email sending: display link directly to user
            $resetLink = "reset_password.php?token=" . $token;
            $success = "Password reset instructions have been generated. <br><br><b>Local Test Link:</b> <a href='$resetLink' class='font-black underline'>Click here to reset your password</a>";
            log_activity('PASSWORD_RESET_REQUEST', "Password reset requested for email: $email");
        } else {
            // Security best practice: Do not reveal if email exists or not
            $error = "If that email address is in our database, we have sent you an email to reset your password.";
        }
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

        <div class="bg-white rounded-[2rem] shadow-2xl overflow-hidden border-t-[12px] border-indigo-600">
            <div class="p-10 md:p-14">
                <h2 class="text-xl font-bold text-slate-800 text-center mb-6">Forgot Password</h2>
                <p class="text-sm text-center text-slate-500 font-medium mb-10">Enter your email address and we will send you instructions to reset your password.</p>

                <?php if ($error): ?>
                    <div class="mb-10 p-4 rounded-xl bg-red-50 border border-red-100 text-red-600 text-center text-sm font-bold leading-relaxed">
                        <?php echo $error; ?>
                    </div>
                <?php endif; ?>

                <?php if ($success): ?>
                    <div class="mb-10 p-4 rounded-xl bg-emerald-50 border border-emerald-100 text-emerald-700 text-center text-sm font-medium leading-relaxed">
                        <?php echo $success; ?>
                    </div>
                <?php else: ?>
                    <form method="post" class="space-y-8">
                        <div class="relative group">
                            <div class="absolute inset-y-0 left-5 flex items-center pointer-events-none">
                                <div class="h-10 w-10 rounded-full bg-slate-100 flex items-center justify-center text-slate-400 group-focus-within:bg-indigo-100 group-focus-within:text-indigo-600 transition-colors shadow-sm">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2" />
                                        <circle cx="12" cy="7" r="4" />
                                    </svg>
                                </div>
                            </div>
                            <input id="email" name="email" type="email" required placeholder="Email Address" autofocus autocomplete="off" class="block w-full rounded-2xl border-2 border-slate-100 bg-slate-50 py-5 pl-20 pr-6 text-slate-900 placeholder:text-slate-400 focus:border-indigo-500 focus:bg-white focus:outline-none transition-all font-semibold">
                        </div>

                        <div class="pt-4">
                            <button type="submit" class="w-full py-5 rounded-2xl bg-gradient-to-r from-indigo-600 to-purple-700 text-white font-black text-sm uppercase tracking-widest shadow-xl shadow-indigo-500/20 hover:scale-[1.02] active:scale-95 transition-all">
                                SEND RESET LINK
                            </button>
                        </div>
                    </form>
                <?php endif; ?>

                <div class="text-center mt-10">
                    <a href="login.php" class="text-sm font-black text-slate-400 hover:text-slate-600 transition-colors uppercase tracking-tight">Return to Login</a>
                </div>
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
