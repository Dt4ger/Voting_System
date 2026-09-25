<?php
require_once __DIR__ . '/config.php';
require_role('voter');

$page_title = 'Verify Your Vote';
$user_id = current_user()['id'];

$result = null;
$error  = '';
$searched = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input_hash = trim($_POST['hash'] ?? '');
    $searched = true;

    if (empty($input_hash)) {
        $error = 'Please enter a receipt hash.';
    } else {
        // Only allow the voter to verify their own hashes
        $stmt = $mysqli->prepare("
            SELECT v.created_at, e.title AS election_title, e.end_time
            FROM votes v
            JOIN elections e ON v.election_id = e.id
            WHERE v.receipt_hash = ? AND v.user_id = ?
            LIMIT 1
        ");
        $stmt->bind_param('si', $input_hash, $user_id);
        $stmt->execute();
        $result = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$result) {
            $error = 'No vote found for this hash. Please make sure you copied it correctly.';
        }
    }
}

include 'header.php';
?>

<div class="max-w-xl mx-auto space-y-8">

    <!-- Page Header -->
    <div>
        <h1 class="text-2xl font-black text-slate-900 tracking-tight">Verify Your Vote</h1>
        <p class="text-sm text-slate-500 font-medium mt-1">Paste your receipt hash below to confirm your ballot was recorded.</p>
    </div>

    <!-- Input Form -->
    <div class="bg-white rounded-3xl border border-slate-200 shadow-sm p-8">
        <form method="POST" class="space-y-4">
            <div>
                <label class="block text-[10px] font-black text-slate-400 uppercase tracking-widest mb-2">Receipt Hash</label>
                <textarea
                    name="hash"
                    rows="3"
                    placeholder="Paste your receipt hash here..."
                    class="w-full rounded-2xl border-2 border-slate-100 bg-slate-50 p-4 text-sm font-mono text-slate-700 placeholder:text-slate-300 focus:border-blue-500 focus:bg-white focus:outline-none transition-all resize-none"
                    ><?php echo isset($input_hash) ? h($input_hash) : ''; ?></textarea>
            </div>
            <button type="submit"
                class="w-full py-3.5 rounded-2xl bg-blue-600 text-white text-sm font-black uppercase tracking-widest hover:bg-blue-700 shadow-lg shadow-blue-100 transition-all hover:scale-[1.01] active:scale-95">
                Verify Hash
            </button>
        </form>
    </div>

    <!-- Result -->
    <?php if ($searched): ?>
        <?php if ($result): ?>
            <!-- SUCCESS -->
            <div class="bg-white rounded-3xl border-2 border-emerald-200 shadow-sm overflow-hidden">
                <div class="bg-emerald-500 px-6 py-4 flex items-center gap-3">
                    <div class="h-9 w-9 rounded-full bg-white/20 flex items-center justify-center">
                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="white" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                    </div>
                    <div>
                        <p class="text-[10px] font-black text-white/70 uppercase tracking-widest">Status</p>
                        <p class="text-base font-black text-white leading-none">Vote Verified</p>
                    </div>
                </div>
                <div class="p-6 space-y-4">
                    <div class="grid grid-cols-2 gap-4">
                        <div class="bg-slate-50 rounded-2xl p-4">
                            <p class="text-[9px] font-black text-slate-400 uppercase tracking-widest mb-1">Election</p>
                            <p class="text-sm font-black text-slate-800"><?php echo h($result['election_title']); ?></p>
                        </div>
                        <div class="bg-slate-50 rounded-2xl p-4">
                            <p class="text-[9px] font-black text-slate-400 uppercase tracking-widest mb-1">Voted On</p>
                            <p class="text-sm font-black text-slate-800"><?php echo date('M d, Y', strtotime($result['created_at'])); ?></p>
                        </div>
                    </div>
                    <div class="bg-slate-50 rounded-2xl p-4">
                        <p class="text-[9px] font-black text-slate-400 uppercase tracking-widest mb-1">Time Recorded</p>
                        <p class="text-sm font-black text-slate-800"><?php echo date('g:i:s A', strtotime($result['created_at'])); ?></p>
                    </div>
                    <div class="flex items-start gap-3 bg-blue-50 border border-blue-100 rounded-2xl p-4">
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#3b82f6" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" class="mt-0.5 shrink-0"><circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg>
                        <p class="text-[11px] font-semibold text-blue-700 leading-relaxed">
                            Your ballot is confirmed as recorded. Note: your vote choices remain private and are not shown here.
                        </p>
                    </div>
                </div>
            </div>

        <?php else: ?>
            <!-- NOT FOUND -->
            <div class="bg-white rounded-3xl border-2 border-red-200 shadow-sm overflow-hidden">
                <div class="bg-red-500 px-6 py-4 flex items-center gap-3">
                    <div class="h-9 w-9 rounded-full bg-white/20 flex items-center justify-center">
                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="white" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                    </div>
                    <div>
                        <p class="text-[10px] font-black text-white/70 uppercase tracking-widest">Status</p>
                        <p class="text-base font-black text-white leading-none">Not Found</p>
                    </div>
                </div>
                <div class="p-6">
                    <p class="text-sm font-semibold text-slate-600"><?php echo h($error); ?></p>
                    <p class="text-[11px] text-slate-400 font-medium mt-2">Make sure you copied the full hash without any extra spaces.</p>
                </div>
            </div>
        <?php endif; ?>
    <?php endif; ?>

    <!-- How it works note -->
    <?php if (!$searched): ?>
    <div class="flex items-start gap-3 bg-slate-100 rounded-2xl p-5">
        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#94a3b8" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" class="mt-0.5 shrink-0"><circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg>
        <div class="space-y-1">
            <p class="text-[10px] font-black text-slate-600 uppercase tracking-widest">Where do I find my hash?</p>
            <p class="text-[11px] font-medium text-slate-500 leading-relaxed">
                After you vote, you receive a <strong>ballot receipt</strong> page showing your unique hash. Copy it from there, or check <a href="my_votes.php" class="text-blue-600 hover:underline font-bold">My History</a>.
            </p>
        </div>
    </div>
    <?php endif; ?>

</div>

<?php include 'footer.php'; ?>
