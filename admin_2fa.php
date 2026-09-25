<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/vendor/autoload.php';

use RobThree\Auth\TwoFactorAuth;

if (!isset($_SESSION['pending_2fa'])) {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['pending_2fa'];

$stmt = $mysqli->prepare('SELECT id, name, email, totp_secret, role, failed_attempts, lockout_until FROM users WHERE id = ?');
$stmt->bind_param('i', $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$user || $user['role'] !== 'admin') {
    header('Location: login.php');
    exit;
}

$qr = new \RobThree\Auth\Providers\Qr\QRServerProvider();
$tfa = new TwoFactorAuth($qr, 'VoteWisely');
$error = '';
$is_first_time = empty($user['totp_secret']);
$is_locked_out = false;
$wait_time = 0;

if ($user['lockout_until'] && strtotime($user['lockout_until']) > time()) {
    $is_locked_out = true;
    $wait_time = strtotime($user['lockout_until']) - time();
    $error = "Too many failed attempts. Please try again in <span id='lockout-timer'>$wait_time</span> seconds.";
}

if ($is_first_time) {
    if (!isset($_SESSION['temp_totp_secret'])) {
        $_SESSION['temp_totp_secret'] = $tfa->createSecret();
    }
    $secret = $_SESSION['temp_totp_secret'];
    $qrCodeUri = $tfa->getQRCodeImageAsDataUri('Admin - ' . $user['email'], $secret);
} else {
    $secret = $user['totp_secret'];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$is_locked_out) {
    $code = $_POST['totp_code'] ?? '';
    if (empty($code)) {
        $error = 'Please enter the authentication code.';
    } else {
        $isValid = $tfa->verifyCode($secret, $code);
        if ($isValid) {
            if ($is_first_time) {
                $update = $mysqli->prepare('UPDATE users SET totp_secret = ? WHERE id = ?');
                $update->bind_param('si', $secret, $user['id']);
                $update->execute();
                $update->close();
                unset($_SESSION['temp_totp_secret']);
            }
            
            $reset = $mysqli->prepare('UPDATE users SET failed_attempts = 0, lockout_until = NULL WHERE id = ?');
            $reset->bind_param('i', $user['id']);
            $reset->execute();
            $reset->close();

            $_SESSION['user'] = ['id' => $user['id'], 'name' => $user['name'], 'email' => $user['email'], 'role' => $user['role']];
            unset($_SESSION['pending_2fa']);
            log_activity('LOGIN', 'Admin completed 2FA and logged in.');
            header('Location: admin_dashboard.php');
            exit;
        } else {
            $newAttempts = $user['failed_attempts'] + 1;
            $lockoutUntil = null;
            if ($newAttempts >= 5) {
                $lockoutUntil = date('Y-m-d H:i:s', time() + 30);
                $error = 'Too many failed attempts. You are locked out for <span id="lockout-timer">30</span> seconds.';
                $is_locked_out = true;
            } else {
                $error = 'Invalid authentication code. ' . (5 - $newAttempts) . ' attempts remaining.';
            }

            $update = $mysqli->prepare('UPDATE users SET failed_attempts = ?, lockout_until = ? WHERE id = ?');
            $update->bind_param('isi', $newAttempts, $lockoutUntil, $user['id']);
            $update->execute();
            $update->close();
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
            <p class="text-sm font-bold text-white/80 uppercase tracking-[0.3em]">SECURE VOTING SYSTEM</p>
        </div>

        <div class="bg-white rounded-[2rem] shadow-2xl overflow-hidden border-t-[12px] border-blue-600">
            <div class="p-10 md:p-14">
                <h2 class="text-xl font-bold text-slate-800 text-center mb-6">Two-Factor Authentication</h2>
                
                <?php if ($is_first_time): ?>
                    <p class="text-center text-slate-600 mb-6 text-sm">
                        Please set up Two-Factor Authentication. Scan the QR code below with your Authenticator app (e.g. Google Authenticator, Authy).
                    </p>
                    <div class="flex justify-center mb-6">
                        <img src="<?php echo htmlspecialchars($qrCodeUri ?? ''); ?>" alt="QR Code" class="w-48 h-48 border border-slate-200 rounded-xl p-2 bg-white">
                    </div>
                    <p class="text-center text-slate-600 mb-8 text-sm font-mono bg-slate-100 p-2 rounded">
                        Secret: <?php echo htmlspecialchars($secret); ?>
                    </p>
                <?php else: ?>
                    <p class="text-center text-slate-600 mb-8 text-sm">
                        Enter the 6-digit code from your Authenticator app to continue.
                    </p>
                <?php endif; ?>

                <?php if ($error): ?>
                    <div id="error-alert" class="mb-8 p-4 rounded-xl bg-red-50 border border-red-100 text-red-600 text-center text-sm font-bold">
                        <?php echo $error; // allowing span for timer ?>
                    </div>
                <?php endif; ?>

                <form method="post" class="space-y-8">
                    <div class="relative group">
                        <div class="absolute inset-y-0 left-5 flex items-center pointer-events-none">
                            <div class="h-10 w-10 rounded-full bg-slate-100 flex items-center justify-center text-slate-400 group-focus-within:bg-blue-100 group-focus-within:text-blue-600 transition-colors shadow-sm">
                                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                    <rect x="5" y="2" width="14" height="20" rx="2" ry="2"></rect>
                                    <line x1="12" y1="18" x2="12.01" y2="18"></line>
                                </svg>
                            </div>
                        </div>
                        <input id="totp_code" name="totp_code" type="text" inputmode="numeric" pattern="[0-9]*" maxlength="6" required placeholder="000000" autofocus <?php echo $is_locked_out ? 'disabled' : ''; ?>
                            class="block w-full rounded-2xl border-2 border-slate-100 bg-slate-50 py-5 pl-20 pr-6 text-slate-900 placeholder:text-slate-400 focus:border-blue-500 focus:bg-white focus:outline-none transition-all font-semibold tracking-[0.5em] text-center text-xl disabled:opacity-50">
                    </div>

                    <div class="pt-2">
                        <button type="submit" <?php echo $is_locked_out ? 'disabled' : ''; ?> class="w-full py-4 rounded-full bg-[#0866ff] hover:bg-[#1877f2] text-white font-bold text-[17px] shadow-sm transition-colors disabled:opacity-50 disabled:cursor-not-allowed">
                            Verify Code
                        </button>
                    </div>
                    
                    <div class="text-center mt-6">
                        <a href="logout.php" class="text-[14px] text-slate-500 hover:text-red-500 transition-all">Cancel and log out</a>
                    </div>
                </form>

                <?php if ($is_locked_out): ?>
                <script>
                    document.addEventListener('DOMContentLoaded', function () {
                        const timerSpan = document.getElementById('lockout-timer');
                        if (timerSpan) {
                            let timeLeft = parseInt(timerSpan.innerText);
                            const submitBtn = document.querySelector('button[type="submit"]');
                            const codeInput = document.getElementById('totp_code');

                            const interval = setInterval(() => {
                                timeLeft--;
                                if (timeLeft <= 0) {
                                    clearInterval(interval);
                                    const errorAlert = document.getElementById('error-alert');
                                    if (errorAlert) {
                                        errorAlert.className = 'mb-10 p-4 rounded-xl bg-green-50 border border-green-100 text-green-600 text-center text-sm font-bold';
                                        errorAlert.innerText = 'Lockout period ended. You can try verifying again.';
                                    }
                                    if (submitBtn) submitBtn.disabled = false;
                                    if (codeInput) codeInput.disabled = false;
                                } else {
                                    timerSpan.innerText = timeLeft;
                                }
                            }, 1000);
                        }
                    });
                </script>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<style>
    input::placeholder {
        font-weight: 500;
        letter-spacing: 0.5em;
    }
</style>

<?php include 'footer.php'; ?>
