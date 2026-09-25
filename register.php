<?php
require_once __DIR__ . '/config.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['password_confirm'] ?? '';

    if ($name === '' || $email === '' || $password === '' || $confirm === '') {
        $error = 'Please fill in all fields.';
    } elseif ($password !== $confirm) {
        $error = 'Passwords do not match.';
    } elseif (!preg_match('/^[A-Z](?=.*[0-9])[a-zA-Z0-9]{5,}$/', $password)) {
        $error = 'Password must be at least 6 characters, start with an Uppercase letter, and include at least one number.';
    } elseif (!isset($_FILES['valid_id']) || $_FILES['valid_id']['error'] !== UPLOAD_ERR_OK) {
        $error = 'Please upload a valid ID image.';
    } else {
        $stmt = $mysqli->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
        $stmt->bind_param('s', $email);
        $stmt->execute();
        if ($stmt->get_result()->fetch_assoc()) {
            $error = 'An account with that email already exists.';
        } else {
            // Process File Upload
            $file = $_FILES['valid_id'];
            $allowed = ['image/jpeg', 'image/png', 'image/jpg'];
            if (!in_array($file['type'], $allowed)) {
                $error = 'Invalid file type. Only JPG and PNG are allowed.';
            } else {
                $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
                $filename = uniqid('id_') . '.' . $ext;
                $target = __DIR__ . '/uploads/ids/' . $filename;

                if (move_uploaded_file($file['tmp_name'], $target)) {
                    $hash = password_hash($password, PASSWORD_DEFAULT);
                    $role = 'voter';
                    $is_approved = 0;
                    $stmt = $mysqli->prepare('INSERT INTO users (name, email, password_hash, role, valid_id, is_approved) VALUES (?,?,?,?,?,?)');
                    $stmt->bind_param('sssssi', $name, $email, $hash, $role, $filename, $is_approved);
                    if ($stmt->execute()) {
                        $success = 'Registration submitted! Please wait for admin approval before logging in.';
                    } else {
                        $error = 'Unable to create account.';
                    }
                } else {
                    $error = 'Failed to save ID image.';
                }
            }
        }
    }
}

$hide_nav = true;
include 'header.php';
?>

<div
    class="min-h-screen bg-gradient-to-br from-[#0f172a] via-[#1e293b] to-[#334155] flex items-center justify-center p-4 py-12">
    <div class="w-full max-w-md">
        <div class="text-center mb-8 flex flex-col items-center">
            <h1 class="text-5xl font-black text-white tracking-widest leading-none mb-2">VoteWisely</h1>
            <p class="text-xs font-bold text-white/80 uppercase tracking-tighter">VOTER REGISTRATION</p>
        </div>

        <div class="bg-white rounded-[2.5rem] shadow-2xl overflow-hidden border-t-[12px] border-blue-600">
            <div class="p-8 md:p-10">
                <?php if ($error): ?>
                    <div
                        class="mb-6 p-4 rounded-xl bg-red-50 border border-red-100 text-red-600 text-center text-sm font-bold">
                        <?php echo h($error); ?>
                    </div>
                <?php endif; ?>
                <?php if ($success): ?>
                    <div
                        class="mb-6 p-4 rounded-xl bg-emerald-50 border border-emerald-100 text-emerald-600 text-center text-sm font-bold">
                        <?php echo h($success); ?>
                    </div>
                <?php endif; ?>

                <form method="post" enctype="multipart/form-data" class="space-y-5">
                    <div class="space-y-1.5">
                        <label class="block text-[10px] font-black text-slate-400 uppercase tracking-[0.2em] ml-1">Full
                            Name</label>
                        <input type="text" name="name" required placeholder="Juphil Kadusale" autocomplete="off"
                            class="block w-full rounded-2xl border-2 border-slate-100 bg-slate-50 py-3 px-6 text-slate-900 placeholder:text-slate-300 focus:border-blue-500 focus:bg-white focus:outline-none transition-all font-semibold">
                    </div>

                    <div class="space-y-1.5">
                        <label class="block text-[10px] font-black text-slate-400 uppercase tracking-[0.2em] ml-1">Email
                            Address</label>
                        <input type="email" name="email" required placeholder="email@example.com" autocomplete="off"
                            class="block w-full rounded-2xl border-2 border-slate-100 bg-slate-50 py-3 px-6 text-slate-900 placeholder:text-slate-300 focus:border-blue-500 focus:bg-white focus:outline-none transition-all font-semibold">
                    </div>

                    <div class="space-y-1.5">
                        <label class="block text-[10px] font-black text-slate-400 uppercase tracking-[0.2em] ml-1">Valid
                            ID Image</label>
                        <input type="file" name="valid_id" required accept="image/*"
                            class="block w-full rounded-2xl border-2 border-slate-100 bg-slate-50 py-3 px-6 text-slate-900 file:mr-4 file:py-1 file:px-4 file:rounded-full file:border-0 file:text-[10px] file:font-black file:uppercase file:bg-blue-50 file:text-blue-600 hover:file:bg-blue-100 focus:border-blue-500 focus:bg-white focus:outline-none transition-all font-semibold cursor-pointer">
                    </div>

                    <div class="space-y-1.5">
                        <label
                            class="block text-[10px] font-black text-slate-400 uppercase tracking-[0.2em] ml-1">Password</label>
                        <div class="group">
                            <div class="relative">
                                <input type="password" name="password" id="password" required placeholder="••••••••"
                                    class="block w-full rounded-2xl border-2 border-slate-100 bg-slate-50 py-3 px-6 pr-12 text-slate-900 placeholder:text-slate-300 focus:border-blue-500 focus:bg-white focus:outline-none transition-all font-semibold">
                                <button type="button" onclick="togglePassword('password')"
                                    class="absolute inset-y-0 right-4 flex items-center text-slate-400 hover:text-blue-600 transition-colors">
                                    <i id="password-eye"
                                        class="fi fi-rr-eye flex items-center justify-center text-lg"></i>
                                </button>
                            </div>
                            <p class="mt-1.5 text-[9px] font-bold text-slate-400 uppercase tracking-widest px-1 italic">
                                At least 6 chars, starts with Uppercase & includes numbers</p>
                        </div>
                    </div>

                    <div class="space-y-1.5">
                        <label
                            class="block text-[10px] font-black text-slate-400 uppercase tracking-[0.2em] ml-1">Confirm
                            Password</label>
                        <div class="relative group">
                            <input type="password" name="password_confirm" id="password_confirm" required
                                placeholder="••••••••"
                                class="block w-full rounded-2xl border-2 border-slate-100 bg-slate-50 py-3 px-6 pr-12 text-slate-900 placeholder:text-slate-300 focus:border-blue-500 focus:bg-white focus:outline-none transition-all font-semibold">
                            <button type="button" onclick="togglePassword('password_confirm')"
                                class="absolute inset-y-0 right-4 flex items-center text-slate-400 hover:text-blue-600 transition-colors">
                                <i id="password_confirm-eye"
                                    class="fi fi-rr-eye flex items-center justify-center text-lg"></i>
                            </button>
                        </div>
                    </div>

                    <script>
                        function togglePassword(id) {
                            const input = document.getElementById(id);
                            const eye = document.getElementById(id + '-eye');
                            if (input.type === 'password') {
                                input.type = 'text';
                                eye.className = 'fi fi-rr-eye-crossed flex items-center justify-center text-lg';
                            } else {
                                input.type = 'password';
                                eye.className = 'fi fi-rr-eye flex items-center justify-center text-lg';
                            }
                        }
                    </script>

                    <div class="pt-4">
                        <button type="submit"
                            class="w-full py-5 rounded-2xl bg-gradient-to-r from-blue-600 to-indigo-700 text-white font-black text-sm uppercase tracking-widest shadow-xl shadow-blue-500/20 hover:scale-[1.02] active:scale-95 transition-all">
                            REGISTER
                        </button>
                    </div>

                    <div class="text-center mt-6">
                        <p class="text-[11px] font-black text-slate-400 tracking-tight">
                            ALREADY HAVE AN ACCOUNT? <a href="login.php"
                                class="text-blue-600 hover:text-indigo-700 transition-colors ml-1 uppercase">LOGIN
                                HERE</a>
                        </p>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>