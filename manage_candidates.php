<?php
require_once __DIR__ . '/config.php';
require_role('admin');

$page_title = 'Manage Candidates';

$election_id = isset($_GET['election_id']) ? (int) $_GET['election_id'] : 0;
$election = null;
$positions = [];
if ($election_id > 0) {
    $stmt = $mysqli->prepare('SELECT * FROM elections WHERE id = ?');
    $stmt->bind_param('i', $election_id);
    $stmt->execute();
    $election = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    $pos_stmt = $mysqli->prepare("SELECT id, name FROM positions WHERE election_id = ? ORDER BY sort_order ASC, name ASC");
    $pos_stmt->bind_param('i', $election_id);
    $pos_stmt->execute();
    $positions = $pos_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $pos_stmt->close();
}

$message = '';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $election) {
    if (isset($_POST['add_candidate'])) {
        $name = trim($_POST['name'] ?? '');
        $manifesto = trim($_POST['manifesto'] ?? '');
        $position_id = isset($_POST['position_id']) && (int)$_POST['position_id'] > 0 ? (int)$_POST['position_id'] : null;
        
        $image_url = null;
        if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
            $file_tmp = $_FILES['image']['tmp_name'];
            $file_type = mime_content_type($file_tmp);
            
            if (in_array($file_type, $allowed_types)) {
                $ext = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
                $filename = uniqid('cand_') . '.' . $ext;
                $upload_dir = 'uploads/candidates/';
                if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);
                
                if (move_uploaded_file($file_tmp, $upload_dir . $filename)) {
                    $image_url = $upload_dir . $filename;
                }
            } else {
                $error = "Invalid image type. Only JPG, PNG, GIF, and WEBP are allowed.";
            }
        }

        if ($name !== '' && !$error) {
            $stmt = $mysqli->prepare('INSERT INTO candidates (election_id, position_id, name, manifesto, image_url) VALUES (?,?,?,?,?)');
            $stmt->bind_param('iisss', $election_id, $position_id, $name, $manifesto, $image_url);
            $stmt->execute();
            $candidate_id = $stmt->insert_id;
            $stmt->close();
            log_activity('ADD_CANDIDATE', "Added candidate: $name (ID: $candidate_id) to election ID: $election_id");
            $message = 'Candidate added.';
        } elseif ($name === '') {
            $error = "Candidate name is required.";
        }
    }

    if (isset($_POST['delete_candidate'])) {
        $id = (int) $_POST['candidate_id'];
        
        // Delete image file if exists
        $img_stmt = $mysqli->query("SELECT image_url FROM candidates WHERE id = $id AND election_id = $election_id");
        if ($img_stmt && $row = $img_stmt->fetch_assoc()) {
            if (!empty($row['image_url']) && file_exists($row['image_url'])) {
                unlink($row['image_url']);
            }
        }

        $mysqli->query("DELETE FROM candidates WHERE id = $id AND election_id = $election_id");
        log_activity('DELETE_CANDIDATE', "Deleted candidate ID: $id from election ID: $election_id");
        $message = 'Candidate removed.';
    }
}

$candidates = [];
if ($election) {
    $candidates = $mysqli->query("SELECT c.*, p.name as position_name FROM candidates c LEFT JOIN positions p ON c.position_id = p.id WHERE c.election_id = $election_id ORDER BY p.sort_order ASC, c.name ASC")->fetch_all(MYSQLI_ASSOC);
} else {
    // If no election selected, show all candidates with election title
    $candidates = $mysqli->query("SELECT c.*, e.title as election_title, p.name as position_name FROM candidates c JOIN elections e ON c.election_id = e.id LEFT JOIN positions p ON c.position_id = p.id ORDER BY e.created_at DESC, p.sort_order ASC, c.name ASC")->fetch_all(MYSQLI_ASSOC);
}

include 'header.php';
?>

<div class="space-y-6">
    <div class="flex justify-between items-center">
        <div>
            <h3 class="text-2xl font-black text-slate-800 tracking-tight">
                <?php echo $election ? 'Candidates for ' . h($election['title']) : 'All Candidates'; ?>
            </h3>
            <?php if (!$election): ?>
                <p class="text-xs font-bold text-slate-400 uppercase mt-1">Select an election to add candidates</p>
            <?php endif; ?>
        </div>
        <?php if ($election): ?>
            <button onclick="document.getElementById('addCandidateModal').showModal()"
                class="flex items-center gap-2 rounded-xl bg-blue-600 px-6 py-3 text-sm font-bold text-white shadow-lg shadow-blue-200 transition-all hover:bg-blue-700 active:scale-95">
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none"
                    stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M5 12h14" />
                    <path d="M12 5v14" />
                </svg> Add Candidate
            </button>
        <?php endif; ?>
    </div>

    <?php if ($message): ?>
        <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-100 text-emerald-700 font-bold text-sm">
            <?php echo h($message); ?>
        </div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="p-4 rounded-xl bg-red-50 border border-red-100 text-red-600 font-bold text-sm">
            <?php echo h($error); ?>
        </div>
    <?php endif; ?>

    <div class="bg-white rounded-3xl border border-slate-200 shadow-sm overflow-hidden">
        <table class="w-full text-left">
            <thead>
                <tr class="border-b border-slate-100 bg-slate-50/50">
                    <th class="px-8 py-5 text-xs font-black uppercase tracking-[0.2em] text-slate-400">Candidate Name
                    </th>
                    <th class="px-8 py-5 text-xs font-black uppercase tracking-[0.2em] text-slate-400">Position</th>
                    <?php if (!$election): ?>
                        <th class="px-8 py-5 text-xs font-black uppercase tracking-[0.2em] text-slate-400">Election</th>
                    <?php endif; ?>
                    <th class="px-8 py-5 text-xs font-black uppercase tracking-[0.2em] text-slate-400">Manifesto</th>
                    <th class="px-8 py-5 text-xs font-black uppercase tracking-[0.2em] text-slate-400 text-right">
                        Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php if (!$candidates): ?>
                    <tr>
                        <td colspan="<?php echo $election ? 4 : 5; ?>"
                            class="px-8 py-12 text-center text-slate-400 font-medium">No candidates found.</td>
                    </tr>
                <?php endif; ?>
                <?php foreach ($candidates as $c): ?>
                    <tr class="group hover:bg-slate-50/50 transition-colors">
                        <td class="px-8 py-6">
                            <div class="flex items-center gap-4">
                                <?php if (!empty($c['image_url'])): ?>
                                    <div class="h-10 w-10 rounded-full bg-slate-200 overflow-hidden shrink-0 border border-slate-200">
                                        <img src="<?php echo h($c['image_url']); ?>" alt="Candidate" class="w-full h-full object-cover">
                                    </div>
                                <?php else: ?>
                                    <div class="h-10 w-10 rounded-full bg-orange-100 flex items-center justify-center text-orange-600 font-bold text-xs shrink-0 border border-orange-200">
                                        <?php echo strtoupper(substr($c['name'], 0, 1)); ?>
                                    </div>
                                <?php endif; ?>
                                <span class="font-bold text-slate-800"><?php echo h($c['name']); ?></span>
                            </div>
                        </td>
                        <td class="px-8 py-6">
                            <span class="px-3 py-1 bg-blue-50 text-blue-700 rounded-lg text-[10px] font-black uppercase tracking-widest whitespace-nowrap">
                                <?php echo h($c['position_name'] ?? 'N/A'); ?>
                            </span>
                        </td>
                        <?php if (!$election): ?>
                            <td class="px-8 py-6">
                                <span
                                    class="text-xs font-black text-slate-400 uppercase tracking-tighter"><?php echo h($c['election_title']); ?></span>
                            </td>
                        <?php endif; ?>
                        <td class="px-8 py-6">
                            <p class="text-[11px] font-semibold text-slate-500 line-clamp-2 max-w-xs leading-relaxed">
                                <?php echo h($c['manifesto']); ?>
                            </p>
                        </td>
                        <td class="px-8 py-6 text-right">
                            <div class="flex justify-end gap-2">
                                <form method="post" onsubmit="return confirm('Remove this candidate?');" class="inline">
                                    <input type="hidden" name="candidate_id" value="<?php echo $c['id']; ?>">
                                    <button type="submit" name="delete_candidate"
                                        class="px-4 py-2 rounded-xl bg-red-50 text-red-600 text-[10px] font-black uppercase tracking-widest hover:bg-red-600 hover:text-white transition-all shadow-sm shrink-0">
                                        Remove
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php if ($election): ?>
    <dialog id="addCandidateModal"
        class="rounded-3xl shadow-2xl p-0 w-full max-w-2xl border-0 bg-transparent backdrop:bg-slate-900/50">
        <div class="bg-white rounded-3xl overflow-hidden p-8">
            <div class="flex justify-between items-center mb-8">
                <h3 class="text-xl font-black text-slate-800">Add Candidate</h3>
                <button onclick="document.getElementById('addCandidateModal').close()"
                    class="text-slate-400 hover:text-slate-600">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none"
                        stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M18 6 6 18" />
                        <path d="m6 6 12 12" />
                    </svg>
                </button>
            </div>

            <form method="post" enctype="multipart/form-data" class="space-y-6">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div class="space-y-6">
                        <div>
                            <label class="block text-xs font-black text-slate-400 uppercase tracking-widest mb-2">Candidate Name</label>
                            <input type="text" name="name" required placeholder="Jane Doe"
                                class="block w-full rounded-2xl border-2 border-slate-100 bg-slate-50 py-4 px-6 text-slate-900 placeholder:text-slate-300 focus:border-blue-500 focus:bg-white focus:outline-none transition-all font-semibold">
                        </div>
                        <div>
                            <label class="block text-xs font-black text-slate-400 uppercase tracking-widest mb-2">Position</label>
                            <select name="position_id" required
                                class="block w-full rounded-2xl border-2 border-slate-100 bg-slate-50 py-4 px-6 text-sm font-semibold text-slate-800 focus:border-blue-500 outline-none">
                                <option value="">Select Position</option>
                                <?php foreach ($positions as $p): ?>
                                    <option value="<?php echo $p['id']; ?>"><?php echo h($p['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-black text-slate-400 uppercase tracking-widest mb-2">Candidate Image</label>
                        <div class="mt-1 flex justify-center px-6 pt-5 pb-6 border-2 border-slate-200 border-dashed rounded-2xl bg-slate-50 hover:bg-slate-100 transition-colors relative group">
                            <div class="space-y-1 text-center">
                                <svg class="mx-auto h-12 w-12 text-slate-300" stroke="currentColor" fill="none" viewBox="0 0 48 48" aria-hidden="true">
                                    <path d="M28 8H12a4 4 0 00-4 4v20m32-12v8m0 0v8a4 4 0 01-4 4H12a4 4 0 01-4-4v-4m32-4l-3.172-3.172a4 4 0 00-5.656 0L28 28M8 32l9.172-9.172a4 4 0 015.656 0L28 28m0 0l4 4m4-24h8m-4-4v8m-12 4h.02" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                                </svg>
                                <div class="flex text-sm text-slate-600 justify-center">
                                    <label class="relative cursor-pointer rounded-md font-medium text-blue-600 hover:text-blue-500 focus-within:outline-none focus-within:ring-2 focus-within:ring-offset-2 focus-within:ring-blue-500">
                                        <span>Upload a file</span>
                                        <input type="file" name="image" class="sr-only" accept="image/*">
                                    </label>
                                </div>
                                <p class="text-[10px] uppercase font-bold text-slate-400 tracking-wider">PNG, JPG, WEBP up to 5MB</p>
                            </div>
                        </div>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-black text-slate-400 uppercase tracking-widest mb-2">Manifesto / Bio</label>
                    <textarea name="manifesto" rows="3" placeholder="Brief details about the candidate..."
                        class="block w-full rounded-2xl border-2 border-slate-100 bg-slate-50 py-4 px-6 text-slate-900 placeholder:text-slate-300 focus:border-blue-500 focus:bg-white focus:outline-none transition-all font-semibold"></textarea>
                </div>

                <div class="pt-4 flex gap-4">
                    <button type="button" onclick="document.getElementById('addCandidateModal').close()"
                        class="flex-grow py-4 rounded-2xl bg-slate-100 text-slate-600 font-black text-sm uppercase tracking-widest hover:bg-slate-200 transition-all">Cancel</button>
                    <button type="submit" name="add_candidate"
                        class="flex-grow py-4 rounded-2xl bg-blue-600 text-white font-black text-sm uppercase tracking-widest shadow-xl shadow-blue-200 hover:bg-blue-700 transition-all">Add Candidate</button>
                </div>
            </form>
        </div>
    </dialog>
<?php endif; ?>

<script>
    // Simple file input preview logic
    document.querySelector('input[type="file"]').addEventListener('change', function(e) {
        if(e.target.files.length > 0) {
            const fileName = e.target.files[0].name;
            e.target.closest('.group').querySelector('p').textContent = 'Selected: ' + fileName;
        }
    });
</script>

<?php include 'footer.php'; ?>