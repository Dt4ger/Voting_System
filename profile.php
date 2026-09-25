<?php
require_once __DIR__ . '/config.php';
require_login();

$u = current_user();
$page_title = 'My Profile';
$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($name === '' || $email === '') {
        $error = 'Name and email are required.';
    } else {
        // Update user
        if ($password !== '') {
            if (!preg_match('/^[A-Z](?=.*[0-9])[a-zA-Z0-9]{5,}$/', $password)) {
                $error = 'Password must be at least 6 characters, start with an Uppercase letter, and include at least one number.';
            } else {
                $newHash = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $mysqli->prepare('UPDATE users SET name = ?, email = ?, password_hash = ? WHERE id = ?');
                $stmt->bind_param('sssi', $name, $email, $newHash, $u['id']);
            }
        } else {
            $stmt = $mysqli->prepare('UPDATE users SET name = ?, email = ? WHERE id = ?');
            $stmt->bind_param('ssi', $name, $email, $u['id']);
        }
        $stmt->execute();
        $stmt->close();

        // Handle Valid ID Update
        if (isset($_FILES['valid_id']) && $_FILES['valid_id']['error'] === UPLOAD_ERR_OK) {
            $file = $_FILES['valid_id'];
            $allowed = ['image/jpeg', 'image/png', 'image/jpg'];
            if (in_array($file['type'], $allowed)) {
                $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
                $filename = uniqid('id_') . '.' . $ext;
                $target = __DIR__ . '/uploads/ids/' . $filename;

                if (move_uploaded_file($file['tmp_name'], $target)) {
                    // Delete old file if exists
                    $stmt = $mysqli->prepare('SELECT valid_id FROM users WHERE id = ?');
                    $stmt->bind_param('i', $u['id']);
                    $stmt->execute();
                    $stmt->bind_result($old_id);
                    if ($stmt->fetch() && $old_id) {
                        @unlink(__DIR__ . '/uploads/ids/' . $old_id);
                    }
                    $stmt->close();

                    $stmt = $mysqli->prepare('UPDATE users SET valid_id = ? WHERE id = ?');
                    $stmt->bind_param('si', $filename, $u['id']);
                    $stmt->execute();
                    $stmt->close();
                    $u['valid_id'] = $filename;
                    $_SESSION['user']['valid_id'] = $filename;
                }
            } else {
                $error = 'Invalid ID file type. Only JPG and PNG are allowed.';
            }
        }

        if (!$error) {
            $_SESSION['user']['name'] = $name;
            $_SESSION['user']['email'] = $email;
            log_activity('UPDATE_PROFILE', 'User updated their profile information.');
            $success = 'Profile updated successfully!';
        }
    }
}

include 'header.php';
?>

<div class="max-w-2xl mx-auto space-y-6">
    <div class="flex items-center justify-between">
        <h3 class="text-2xl font-black text-slate-800 tracking-tight">Edit Profile</h3>
    </div>

    <?php if ($success): ?>
        <div
            class="p-4 rounded-2xl bg-green-50 border border-green-100 text-green-700 text-sm font-bold animate-in fade-in slide-in-from-top-4 duration-500">
            <?php echo $success; ?>
        </div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="p-4 rounded-2xl bg-red-50 border border-red-100 text-red-700 text-sm font-bold">
            <?php echo $error; ?>
        </div>
    <?php endif; ?>

    <div class="bg-white rounded-[2.5rem] p-8 border border-slate-200 shadow-xl">
        <form method="POST" enctype="multipart/form-data" class="space-y-6">
            <div class="flex flex-col items-center mb-8">
                <div
                    class="h-24 w-24 rounded-full bg-blue-600 flex items-center justify-center font-black text-white text-3xl shadow-2xl shadow-blue-200 mb-4">
                    <?php echo strtoupper(substr($u['name'], 0, 1)); ?>
                </div>
                <p class="text-[10px] font-black text-blue-600 uppercase tracking-[0.2em] mb-1">Account Role</p>
                <p class="text-xs font-black text-slate-400 uppercase"><?php echo h($u['role']); ?></p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div class="space-y-2">
                    <label class="text-[10px] font-black text-slate-400 uppercase tracking-widest ml-1">Full
                        Name</label>
                    <input type="text" name="name" value="<?php echo h($u['name']); ?>" required
                        class="block w-full px-6 py-4 rounded-2xl bg-slate-50 border-2 border-transparent focus:bg-white focus:border-blue-600 focus:ring-0 transition-all font-bold text-slate-800">
                </div>
                <div class="space-y-2">
                    <label class="text-[10px] font-black text-slate-400 uppercase tracking-widest ml-1">Email
                        Address</label>
                    <input type="email" name="email" value="<?php echo h($u['email']); ?>" required
                        class="block w-full px-6 py-4 rounded-2xl bg-slate-50 border-2 border-transparent focus:bg-white focus:border-blue-600 focus:ring-0 transition-all font-bold text-slate-800">
                </div>
            </div>

            <div class="space-y-2">
                <label class="text-[10px] font-black text-slate-400 uppercase tracking-widest ml-1">New Password (Leave
                    blank to keep current)</label>
                <div class="group">
                    <div class="relative">
                        <input type="password" name="password" id="profile_password"
                            class="block w-full px-6 py-4 rounded-2xl bg-slate-50 border-2 border-transparent focus:bg-white focus:border-blue-600 focus:ring-0 transition-all font-bold text-slate-800"
                            placeholder="••••••••">
                        <button type="button" onclick="togglePassword('profile_password')"
                            class="absolute inset-y-0 right-0 pr-6 flex items-center text-slate-400 hover:text-blue-600 transition-colors">
                            <i id="profile_password-eye"
                                class="fi fi-rr-eye flex items-center justify-center text-xl"></i>
                        </button>
                    </div>
                    <p class="mt-1.5 text-[9px] font-bold text-slate-400 uppercase tracking-widest px-1 italic">At least
                        6 chars, starts with Uppercase & includes numbers</p>
                </div>
            </div>

            <div class="pt-6 border-t border-slate-100 mt-6">
                <label class="text-[10px] font-black text-slate-400 uppercase tracking-widest ml-1">Valid ID
                    Verification</label>
                <div class="mt-4 flex flex-col md:flex-row items-center gap-8">
                    <?php if (isset($u['valid_id']) && $u['valid_id']): ?>
                        <div class="relative group w-full md:w-1/2">
                            <img src="uploads/ids/<?php echo h($u['valid_id']); ?>" alt="Valid ID"
                                class="w-full h-48 object-cover rounded-2xl border-2 border-slate-100 shadow-sm group-hover:shadow-md transition-all">
                            <div
                                class="absolute inset-0 bg-black/40 opacity-0 group-hover:opacity-100 transition-opacity rounded-2xl flex items-center justify-center">
                                <span
                                    class="text-white text-[10px] font-black uppercase tracking-widest bg-white/20 px-4 py-2 rounded-full backdrop-blur-sm border border-white/20">Current
                                    ID</span>
                            </div>
                        </div>
                    <?php else: ?>
                        <div
                            class="w-full md:w-1/3 h-48 rounded-2xl bg-slate-50 border-2 border-dashed border-slate-200 flex flex-col items-center justify-center text-slate-300">
                            <svg xmlns="http://www.w3.org/2000/svg" width="32" height="32" viewBox="0 0 24 24" fill="none"
                                stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
                                class="mb-2">
                                <rect width="18" height="18" x="3" y="3" rx="2" ry="2" />
                                <circle cx="9" cy="9" r="2" />
                                <path d="m21 15-3.086-3.086a2 2 0 0 0-2.828 0L6 21" />
                            </svg>
                            <p class="text-[10px] font-black uppercase tracking-widest">No ID Uploaded</p>
                        </div>
                    <?php endif; ?>

                    <div class="flex-grow w-full">
                        <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-4">Update ID
                            Document</p>
                        <input type="file" name="valid_id" accept="image/*"
                            class="block w-full rounded-2xl border-2 border-slate-100 bg-slate-50 py-3 px-6 text-slate-900 file:mr-4 file:py-1 file:px-4 file:rounded-full file:border-0 file:text-[10px] file:font-black file:uppercase file:bg-blue-50 file:text-blue-600 hover:file:bg-blue-100 transition-all font-semibold cursor-pointer">
                        <p class="mt-3 text-[9px] font-bold text-slate-400 uppercase italic">Accepted formats: JPG, PNG.
                            Max size: 5MB.</p>
                    </div>
                </div>
            </div>

            <div class="pt-4">
                <button type="submit"
                    class="w-full py-5 rounded-2xl bg-blue-600 text-white font-black text-sm uppercase tracking-widest shadow-xl shadow-blue-200 hover:scale-[1.02] active:scale-95 transition-all">
                    Update Profile
                </button>
            </div>
        </form>
    </div>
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

<?php include 'footer.php'; ?>