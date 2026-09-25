<?php
require_once __DIR__ . '/config.php';
require_role('admin');

$page_title = 'Manage Positions';
$message = '';
$error = '';

// Handle add position
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add') {
    $election_id = (int)$_POST['election_id'];
    $name = trim($_POST['name']);
    $description = trim($_POST['description']);
    $max_votes = max(1, (int)$_POST['max_votes']);
    $sort_order = (int)$_POST['sort_order'];

    if (empty($election_id) || empty($name)) {
        $error = 'Election and Position Name are required.';
    } else {
        $stmt = $mysqli->prepare("INSERT INTO positions (election_id, name, description, max_votes, sort_order) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("issii", $election_id, $name, $description, $max_votes, $sort_order);
        if ($stmt->execute()) {
            $message = 'Position added successfully.';
            log_activity('POSITION_ADDED', "Added position: $name (ID: {$stmt->insert_id}) to election ID: $election_id");
        } else {
            $error = 'Error adding position: ' . $mysqli->error;
        }
        $stmt->close();
    }
}

// Handle delete position
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete') {
    $id = (int)$_POST['id'];
    $stmt = $mysqli->prepare("DELETE FROM positions WHERE id = ?");
    $stmt->bind_param("i", $id);
    if ($stmt->execute()) {
        $message = 'Position deleted successfully.';
        log_activity('POSITION_DELETED', "Deleted position ID: $id");
    } else {
        $error = 'Error deleting position: ' . $mysqli->error;
    }
    $stmt->close();
}

$elections = $mysqli->query("SELECT id, title FROM elections ORDER BY created_at DESC")->fetch_all(MYSQLI_ASSOC);
$positions_query = "
    SELECT p.*, e.title as election_title 
    FROM positions p
    JOIN elections e ON p.election_id = e.id
    ORDER BY p.election_id DESC, p.sort_order ASC, p.id ASC
";
$positions = $mysqli->query($positions_query)->fetch_all(MYSQLI_ASSOC);

include 'header.php';
?>

<div class="space-y-6">
    <div class="flex justify-between items-center">
        <h3 class="text-2xl font-black text-slate-800 tracking-tight">Manage Positions</h3>
        <button onclick="document.getElementById('addModal').showModal()"
            class="flex items-center gap-2 rounded-xl bg-blue-600 px-6 py-3 text-sm font-bold text-white shadow-lg shadow-blue-200 transition-all hover:bg-blue-700 active:scale-95">
            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none"
                stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round">
                <path d="M5 12h14" />
                <path d="M12 5v14" />
            </svg> Add Position
        </button>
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
                    <th class="px-8 py-5 text-xs font-black uppercase tracking-[0.2em] text-slate-400">Election</th>
                    <th class="px-8 py-5 text-xs font-black uppercase tracking-[0.2em] text-slate-400">Position Name</th>
                    <th class="px-8 py-5 text-xs font-black uppercase tracking-[0.2em] text-slate-400">Max Votes</th>
                    <th class="px-8 py-5 text-xs font-black uppercase tracking-[0.2em] text-slate-400">Order</th>
                    <th class="px-8 py-5 text-xs font-black uppercase tracking-[0.2em] text-slate-400 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php if (empty($positions)): ?>
                    <tr>
                        <td colspan="5" class="px-8 py-10 text-center text-slate-500 font-medium">No positions created yet.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($positions as $p): ?>
                        <tr class="group hover:bg-slate-50/50 transition-colors">
                            <td class="px-8 py-6"><span class="font-bold text-slate-600 text-xs uppercase tracking-wider"><?php echo h($p['election_title']); ?></span></td>
                            <td class="px-8 py-6">
                                <span class="font-black text-slate-800 tracking-tight block"><?php echo h($p['name']); ?></span>
                                <?php if ($p['description']): ?>
                                    <span class="text-[10px] font-semibold text-slate-400 mt-1 block"><?php echo h($p['description']); ?></span>
                                <?php endif; ?>
                            </td>
                            <td class="px-8 py-6"><span class="font-bold text-slate-500"><?php echo h($p['max_votes']); ?></span></td>
                            <td class="px-8 py-6"><span class="px-3 py-1 bg-slate-100 rounded-lg text-xs font-bold text-slate-500"><?php echo h($p['sort_order']); ?></span></td>
                            <td class="px-8 py-6 text-right">
                                <form method="post" class="inline-block" onsubmit="return confirm('Are you sure you want to delete this position?');">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?php echo $p['id']; ?>">
                                    <button type="submit"
                                        class="px-4 py-2 rounded-xl bg-red-50 text-red-600 text-[10px] font-black uppercase tracking-widest hover:bg-red-600 hover:text-white transition-all shadow-sm">
                                        Remove
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Add Modal -->
<dialog id="addModal"
    class="rounded-3xl shadow-2xl p-0 w-full max-w-lg border-0 bg-transparent backdrop:bg-slate-900/50">
    <div class="bg-white rounded-3xl overflow-hidden p-8">
        <div class="flex justify-between items-center mb-8">
            <h3 class="text-xl font-black text-slate-800">Position Details</h3>
            <button onclick="document.getElementById('addModal').close()" class="text-slate-400 hover:text-slate-600">
                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none"
                    stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M18 6 6 18" />
                    <path d="m6 6 12 12" />
                </svg>
            </button>
        </div>

        <form method="post" class="space-y-6">
            <input type="hidden" name="action" value="add">
            <div>
                <label class="block text-xs font-black text-slate-400 uppercase tracking-widest mb-2">Election</label>
                <select name="election_id" required
                    class="block w-full rounded-2xl border-2 border-slate-100 bg-slate-50 py-4 px-6 text-sm font-semibold text-slate-800 focus:border-blue-500 outline-none">
                    <option value="">Select Election</option>
                    <?php foreach ($elections as $e): ?>
                        <option value="<?php echo $e['id']; ?>"><?php echo h($e['title']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label class="block text-xs font-black text-slate-400 uppercase tracking-widest mb-2">Position Name</label>
                <input type="text" name="name" required placeholder="e.g. PRESIDENT"
                    class="block w-full rounded-2xl border-2 border-slate-100 bg-slate-50 py-4 px-6 text-slate-900 placeholder:text-slate-300 focus:border-blue-500 focus:bg-white focus:outline-none transition-all font-semibold">
            </div>

            <div>
                <label class="block text-xs font-black text-slate-400 uppercase tracking-widest mb-2">Description</label>
                <textarea name="description" rows="2" placeholder="Duties of this position..."
                    class="block w-full rounded-2xl border-2 border-slate-100 bg-slate-50 py-4 px-6 text-slate-900 placeholder:text-slate-300 focus:border-blue-500 focus:bg-white focus:outline-none transition-all font-semibold"></textarea>
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-black text-slate-400 uppercase tracking-widest mb-2">Max Votes</label>
                    <input type="number" name="max_votes" value="1" min="1" required
                        class="block w-full rounded-2xl border-2 border-slate-100 bg-slate-50 py-4 px-6 text-slate-900 focus:border-blue-500 focus:bg-white focus:outline-none transition-all font-semibold">
                </div>
                <div>
                    <label class="block text-xs font-black text-slate-400 uppercase tracking-widest mb-2">Sort Order</label>
                    <input type="number" name="sort_order" value="1" min="0" required
                        class="block w-full rounded-2xl border-2 border-slate-100 bg-slate-50 py-4 px-6 text-slate-900 focus:border-blue-500 focus:bg-white focus:outline-none transition-all font-semibold">
                </div>
            </div>

            <div class="pt-4 flex gap-4">
                <button type="button" onclick="document.getElementById('addModal').close()"
                    class="flex-grow py-4 rounded-2xl bg-slate-100 text-slate-600 font-black text-sm uppercase tracking-widest hover:bg-slate-200 transition-all">Close</button>
                <button type="submit"
                    class="flex-grow py-4 rounded-2xl bg-blue-600 text-white font-black text-sm uppercase tracking-widest shadow-xl shadow-blue-200 hover:bg-blue-700 transition-all">Save
                    Position</button>
            </div>
        </form>
    </div>
</dialog>

<?php include 'footer.php'; ?>