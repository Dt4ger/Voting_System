<?php
require_once __DIR__ . '/config.php';
require_role('admin');

$page_title = 'Elections Management';

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['create_election'])) {
        $title = trim($_POST['title'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $start_time = $_POST['start_time'] ?? '';
        $end_time = $_POST['end_time'] ?? '';

        if ($title === '' || $start_time === '' || $end_time === '') {
            $message = 'Please fill in all required fields.';
        } else {
            $stmt = $mysqli->prepare('INSERT INTO elections (title, description, start_time, end_time, is_active) VALUES (?,?,?,?, 1)');
            $stmt->bind_param('ssss', $title, $description, $start_time, $end_time);
            $stmt->execute();
            $election_id = $stmt->insert_id;
            $stmt->close();
            log_activity('CREATE_ELECTION', "Created election: $title (ID: $election_id)");
            $message = 'Election created successfully!';
        }
    } elseif (isset($_POST['delete_election'])) {
        $id = (int) $_POST['election_id'];
        $mysqli->query("DELETE FROM elections WHERE id = $id");
        log_activity('DELETE_ELECTION', "Deleted election ID: $id");
        $message = 'Election deleted.';
    }
}

$elections = $mysqli->query("SELECT * FROM elections ORDER BY created_at DESC")->fetch_all(MYSQLI_ASSOC);

include 'header.php';
?>

<div class="space-y-6">
    <div class="flex justify-between items-center">
        <h3 class="text-2xl font-black text-slate-800 tracking-tight">Elections List</h3>
        <button onclick="document.getElementById('createModal').showModal()"
            class="flex items-center gap-2 rounded-xl bg-blue-600 px-6 py-3 text-sm font-bold text-white shadow-lg shadow-blue-200 transition-all hover:bg-blue-700 active:scale-95">
            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none"
                stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round">
                <path d="M5 12h14" />
                <path d="M12 5v14" />
            </svg> Create New Election
        </button>
    </div>

    <?php if ($message): ?>
        <div class="p-4 rounded-2xl bg-blue-50 border border-blue-100 text-blue-600 font-bold text-sm">
            <?php echo h($message); ?>
        </div>
    <?php endif; ?>

    <div class="bg-white rounded-3xl border border-slate-200 shadow-sm overflow-hidden">
        <table class="w-full text-left">
            <thead>
                <tr class="border-b border-slate-100 bg-slate-50/50">
                    <th class="px-8 py-5 text-xs font-black uppercase tracking-[0.2em] text-slate-400">Title</th>
                    <th class="px-8 py-5 text-xs font-black uppercase tracking-[0.2em] text-slate-400">Status</th>
                    <th class="px-8 py-5 text-xs font-black uppercase tracking-[0.2em] text-slate-400">Time Window</th>
                    <th class="px-8 py-5 text-xs font-black uppercase tracking-[0.2em] text-slate-400 text-right">
                        Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php foreach ($elections as $e): ?>
                    <?php
                    $now = date('Y-m-d H:i:s');
                    $is_active = ($e['is_active'] && $e['start_time'] <= $now && $e['end_time'] >= $now);
                    ?>
                    <tr class="group hover:bg-slate-50/50 transition-colors">
                        <td class="px-8 py-6">
                            <span class="font-bold text-slate-800"><?php echo h($e['title']); ?></span>
                        </td>
                        <td class="px-8 py-6">
                            <?php if ($is_active): ?>
                                <span
                                    class="rounded-full bg-emerald-100 px-3 py-1 text-[10px] font-black uppercase tracking-widest text-emerald-600">Active</span>
                            <?php else: ?>
                                <span
                                    class="rounded-full bg-slate-100 px-3 py-1 text-[10px] font-black uppercase tracking-widest text-slate-400">Inactive</span>
                            <?php endif; ?>
                        </td>
                        <td class="px-8 py-6">
                            <p class="text-[10px] font-bold text-slate-400 uppercase tracking-tighter">
                                <?php echo date('M d, H:i', strtotime($e['start_time'])); ?> -
                                <?php echo date('M d, H:i', strtotime($e['end_time'])); ?>
                            </p>
                        </td>
                        <td class="px-8 py-6 text-right">
                            <div class="flex justify-end gap-2">
                                <a href="results.php?election_id=<?php echo $e['id']; ?>"
                                    class="px-4 py-2 rounded-xl bg-blue-50 text-blue-600 text-[10px] font-black uppercase tracking-widest hover:bg-blue-600 hover:text-white transition-all shadow-sm">
                                    Results
                                </a>
                                <a href="manage_candidates.php?election_id=<?php echo $e['id']; ?>"
                                    class="px-4 py-2 rounded-xl bg-orange-50 text-orange-600 text-[10px] font-black uppercase tracking-widest hover:bg-orange-500 hover:text-white transition-all shadow-sm">
                                    Candidates
                                </a>
                                <form method="post" onsubmit="return confirm('Delete this election?');" class="inline">
                                    <input type="hidden" name="election_id" value="<?php echo $e['id']; ?>">
                                    <button type="submit" name="delete_election"
                                        class="px-4 py-2 rounded-xl bg-red-50 text-red-600 text-[10px] font-black uppercase tracking-widest hover:bg-red-600 hover:text-white transition-all shadow-sm">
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

<!-- Create Modal -->
<dialog id="createModal"
    class="rounded-3xl shadow-2xl p-0 w-full max-w-lg border-0 bg-transparent backdrop:bg-slate-900/50">
    <div class="bg-white rounded-3xl overflow-hidden p-8">
        <div class="flex justify-between items-center mb-8">
            <h3 class="text-xl font-black text-slate-800">Create New Election</h3>
            <button onclick="document.getElementById('createModal').close()"
                class="text-slate-400 hover:text-slate-600">
                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none"
                    stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M18 6 6 18" />
                    <path d="m6 6 12 12" />
                </svg>
            </button>
        </div>

        <form method="post" class="space-y-6">
            <div>
                <label class="block text-xs font-black text-slate-400 uppercase tracking-widest mb-2">Election
                    Title</label>
                <input type="text" name="title" required placeholder="SSG ELECTION 2026-2027"
                    class="block w-full rounded-2xl border-2 border-slate-100 bg-slate-50 py-4 px-6 text-slate-900 placeholder:text-slate-300 focus:border-blue-500 focus:bg-white focus:outline-none transition-all font-semibold">
            </div>

            <div>
                <label
                    class="block text-xs font-black text-slate-400 uppercase tracking-widest mb-2">Description</label>
                <textarea name="description" rows="3" placeholder="Brief details about this election..."
                    class="block w-full rounded-2xl border-2 border-slate-100 bg-slate-50 py-4 px-6 text-slate-900 placeholder:text-slate-300 focus:border-blue-500 focus:bg-white focus:outline-none transition-all font-semibold"></textarea>
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-black text-slate-400 uppercase tracking-widest mb-2">Start
                        Date</label>
                    <input type="datetime-local" name="start_time" required
                        class="block w-full rounded-2xl border-2 border-slate-100 bg-slate-50 py-4 px-4 text-sm font-semibold text-slate-800 focus:border-blue-500 outline-none">
                </div>
                <div>
                    <label class="block text-xs font-black text-slate-400 uppercase tracking-widest mb-2">End
                        Date</label>
                    <input type="datetime-local" name="end_time" required
                        class="block w-full rounded-2xl border-2 border-slate-100 bg-slate-50 py-4 px-4 text-sm font-semibold text-slate-800 focus:border-blue-500 outline-none">
                </div>
            </div>

            <div class="pt-4 flex gap-4">
                <button type="button" onclick="document.getElementById('createModal').close()"
                    class="flex-grow py-4 rounded-2xl bg-slate-100 text-slate-600 font-black text-sm uppercase tracking-widest hover:bg-slate-200 transition-all">Cancel</button>
                <button type="submit" name="create_election"
                    class="flex-grow py-4 rounded-2xl bg-blue-600 text-white font-black text-sm uppercase tracking-widest shadow-xl shadow-blue-200 hover:bg-blue-700 transition-all">Create
                    Election</button>
            </div>
        </form>
    </div>
</dialog>

<?php include 'footer.php'; ?>