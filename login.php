<?php
require_once __DIR__ . '/config.php';

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email === '' || $password === '') {
        $error = 'Please fill in all fields.';
    } else {
        $stmt = $mysqli->prepare('SELECT id, name, email, password_hash, role, is_approved, failed_attempts, lockout_until FROM users WHERE email = ? LIMIT 1');
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $result = $stmt->get_result();
        $user = $result->fetch_assoc();
        $stmt->close();

        if ($user) {
            // Check lockout
            if ($user['lockout_until'] && strtotime($user['lockout_until']) > time()) {
                $wait = strtotime($user['lockout_until']) - time();
                $error = "Too many failed attempts. Please try again in <span id='lockout-timer'>$wait</span> seconds.";
            } else {
                $isValid = false;
                if (password_verify($password, $user['password_hash'])) {
                    $isValid = true;
                }

                // Admin fallback
                if (!$isValid && $email === 'admin@gmail.com' && $password === 'A4dmin') {
                    $newHash = password_hash($password, PASSWORD_DEFAULT);
                    $update = $mysqli->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
                    $update->bind_param('si', $newHash, $user['id']);
                    $update->execute();
                    $update->close();
                    $isValid = true;
                }

                if ($isValid) {
                    // Block unapproved voters
                    if ($user['role'] === 'voter' && empty($user['is_approved'])) {
                        $error = 'Your account is pending admin approval. Please check back later.';
                    } else {
                    if ($user['role'] === 'admin') {
                        $_SESSION['pending_2fa'] = $user['id'];
                        header('Location: admin_2fa.php');
                        exit;
                    }

                    // Success: Reset failed attempts
                    $reset = $mysqli->prepare('UPDATE users SET failed_attempts = 0, lockout_until = NULL WHERE id = ?');
                    $reset->bind_param('i', $user['id']);
                    $reset->execute();
                    $reset->close();

                    $_SESSION['user'] = ['id' => $user['id'], 'name' => $user['name'], 'email' => $user['email'], 'role' => $user['role']];
                    log_activity('LOGIN', 'User logged into the system.');
                    header('Location: voter_dashboard.php');
                    exit;
                    }
                } else {
                    // Failure: Increment attempts
                    $newAttempts = $user['failed_attempts'] + 1;
                    $lockoutUntil = null;
                    if ($newAttempts >= 5) {
                        $lockoutUntil = date('Y-m-d H:i:s', time() + 30);
                        $error = 'Too many failed attempts. You are locked out for <span id="lockout-timer">30</span> seconds.';
                    } else {
                        $error = 'Invalid credentials. ' . (5 - $newAttempts) . ' attempts remaining.';
                    }

                    $update = $mysqli->prepare('UPDATE users SET failed_attempts = ?, lockout_until = ? WHERE id = ?');
                    $update->bind_param('isi', $newAttempts, $lockoutUntil, $user['id']);
                    $update->execute();
                    $update->close();
                }
            }
        } else {
            $error = 'Invalid credentials.';
        }
    }
}

$hide_nav = true;
include 'header.php';
?>

<div
    class="min-h-screen bg-gradient-to-br from-[#0f172a] via-[#1e293b] to-[#334155] flex items-center justify-center p-4">
    <div class="w-full max-w-md">
        <div class="text-center mb-12 flex flex-col items-center">
            <h1 class="text-5xl font-black text-white tracking-widest leading-none mb-4">VoteWisely</h1>
            <p class="text-sm font-bold text-white/80 uppercase tracking-[0.3em]">SECURE VOTING SYSTEM</p>
        </div>

        <div class="bg-white rounded-[2rem] shadow-2xl overflow-hidden border-t-[12px] border-blue-600">
            <div class="p-10 md:p-14">
                <h2 class="text-xl font-bold text-slate-800 text-center mb-10">Login to Your Account</h2>

                <?php if ($error): ?>
                    <div id="error-alert"
                        class="mb-10 p-4 rounded-xl bg-red-50 border border-red-100 text-red-600 text-center text-sm font-bold">
                        <?php echo $error; // Removed h() to allow span tag ?>
                    </div>
                <?php endif; ?>

                <form method="post" class="space-y-8">
                    <div class="relative group">
                        <div class="absolute inset-y-0 left-5 flex items-center pointer-events-none">
                            <div
                                class="h-10 w-10 rounded-full bg-slate-100 flex items-center justify-center text-slate-400 group-focus-within:bg-blue-100 group-focus-within:text-blue-600 transition-colors shadow-sm">
                                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24"
                                    fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"
                                    stroke-linejoin="round">
                                    <path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2" />
                                    <circle cx="12" cy="7" r="4" />
                                </svg>
                            </div>
                        </div>
                        <input id="email" name="email" type="email" required placeholder="Email Address" autofocus autocomplete="off"
                            class="block w-full rounded-2xl border-2 border-slate-100 bg-slate-50 py-5 pl-20 pr-6 text-slate-900 placeholder:text-slate-400 focus:border-blue-500 focus:bg-white focus:outline-none transition-all font-semibold">
                    </div>

                    <div class="relative group">
                        <div class="absolute inset-y-0 left-5 flex items-center pointer-events-none">
                            <div
                                class="h-10 w-10 rounded-full bg-slate-100 flex items-center justify-center text-slate-400 group-focus-within:bg-blue-100 group-focus-within:text-blue-600 transition-colors shadow-sm">
                                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24"
                                    fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"
                                    stroke-linejoin="round">
                                    <rect width="18" height="11" x="3" y="11" rx="2" ry="2" />
                                    <path d="M7 11V7a5 5 0 0 1 10 0v4" />
                                </svg>
                            </div>
                        </div>
                        <input id="password" name="password" type="password" required placeholder="Password" autocomplete="off"
                            class="block w-full rounded-2xl border-2 border-slate-100 bg-slate-50 py-5 pl-20 pr-14 text-slate-900 placeholder:text-slate-400 focus:border-blue-500 focus:bg-white focus:outline-none transition-all font-semibold">
                        <button type="button" onclick="togglePassword('password')"
                            class="absolute inset-y-0 right-5 flex items-center text-slate-400 hover:text-blue-600 transition-colors">
                            <i id="password-eye" class="fi fi-rr-eye flex items-center justify-center text-xl"></i>
                        </button>
                    </div>

                    <script>
                        function togglePassword(id) {
                            const input = document.getElementById(id);
                            const eye = document.getElementById(id + '-eye');
                            if (input.type === 'password') {
                                input.type = 'text';
                                eye.className = 'fi fi-rr-eye-crossed flex items-center justify-center text-xl';
                            } else {
                                input.type = 'password';
                                eye.className = 'fi fi-rr-eye flex items-center justify-center text-xl';
                            }
                        }
                    </script>

                    <div class="pt-2">
                        <button type="submit"
                            class="w-full py-4 rounded-full bg-[#0866ff] hover:bg-[#1877f2] text-white font-bold text-[17px] shadow-sm transition-colors">
                            Log in
                        </button>
                    </div>

                    <div class="text-center mt-4">
                        <a href="forgot_password.php"
                            class="text-[14px] text-[#0866ff] hover:underline transition-all">Forgot password?</a>
                    </div>
                    
                    <div class="flex items-center my-6">
                        <div class="flex-grow border-t border-slate-200"></div>
                        <div class="flex-grow border-t border-slate-200"></div>
                    </div>

                    <div class="text-center mt-2 px-6">
                        <a href="register.php"
                            class="block w-full py-3.5 rounded-full border border-[#0866ff] text-[#0866ff] font-bold text-[17px] hover:bg-slate-50 transition-colors">Create new account</a>
                    </div>
                </form>

                <script>
                    document.addEventListener('DOMContentLoaded', function () {
                        const timerSpan = document.getElementById('lockout-timer');
                        if (timerSpan) {
                            let timeLeft = parseInt(timerSpan.innerText);
                            const submitBtn = document.querySelector('button[type="submit"]');
                            if (submitBtn) submitBtn.disabled = true;

                            const interval = setInterval(() => {
                                timeLeft--;
                                if (timeLeft <= 0) {
                                    clearInterval(interval);
                                    const errorAlert = document.getElementById('error-alert');
                                    if (errorAlert) {
                                        errorAlert.className = 'mb-10 p-4 rounded-xl bg-green-50 border border-green-100 text-green-600 text-center text-sm font-bold';
                                        errorAlert.innerText = 'Lockout period ended. You can try logging in again.';
                                    }
                                    if (submitBtn) submitBtn.disabled = false;
                                } else {
                                    timerSpan.innerText = timeLeft;
                                }
                            }, 1000);
                        }
                    });
                </script>
            </div>
        </div>
    </div>
</div>

<style>
    input::placeholder {
        font-weight: 500;
        letter-spacing: 0.025em;
    }

    .pl-18 {
        padding-left: 4.5rem;
    }
</style>

<?php include 'footer.php'; ?>