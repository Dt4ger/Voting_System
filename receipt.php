<?php
require_once __DIR__ . '/config.php';
require_role('voter');

$hash = $_GET['hash'] ?? '';
if (empty($hash)) {
    header('Location: voter_dashboard.php');
    exit;
}

$user_id = current_user()['id'];

$stmt = $mysqli->prepare("
    SELECT v.created_at, e.title as election_title, e.id as election_id
    FROM votes v
    JOIN elections e ON v.election_id = e.id
    WHERE v.receipt_hash = ? AND v.user_id = ?
    LIMIT 1
");
$stmt->bind_param('si', $hash, $user_id);
$stmt->execute();
$receipt = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$receipt) {
    header('Location: voter_dashboard.php');
    exit;
}

$page_title = 'Ballot Receipt';
$hide_nav = true;
include 'header.php';
?>

<style>
    @keyframes fadeUp { from { opacity:0; transform:translateY(20px); } to { opacity:1; transform:translateY(0); } }
    .fade-up { animation: fadeUp .45s ease both; }
    .delay-1 { animation-delay: .1s; }
    .delay-2 { animation-delay: .2s; }
    .delay-3 { animation-delay: .3s; }
</style>

<div class="min-h-screen bg-slate-50 flex items-center justify-center p-4">
    <div class="w-full max-w-sm space-y-6">

        <!-- Header -->
        <div class="text-center fade-up">
            <div class="mx-auto mb-5 h-20 w-20 rounded-full bg-emerald-500 flex items-center justify-center shadow-lg shadow-emerald-200">
                <svg class="h-10 w-10 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                </svg>
            </div>
            <h1 class="text-2xl font-black text-slate-900 tracking-tight">Vote Cast Successfully</h1>
            <p class="text-sm text-slate-500 font-medium mt-1">Your ballot has been securely recorded.</p>
        </div>

        <!-- Card -->
        <div class="bg-white rounded-3xl shadow-lg border border-slate-100 overflow-hidden fade-up delay-1">

            <!-- Election title bar -->
            <div class="bg-slate-900 px-6 py-4 text-center">
                <p class="text-[9px] font-black text-slate-400 uppercase tracking-widest mb-0.5">Official Election</p>
                <p class="text-base font-black text-white tracking-tight"><?php echo h($receipt['election_title']); ?></p>
            </div>

            <div class="p-6 space-y-5">
                <!-- Timestamp -->
                <div>
                    <p class="text-[9px] font-black text-slate-400 uppercase tracking-widest mb-1">Date & Time</p>
                    <p class="text-sm font-bold text-slate-800"><?php echo date('F j, Y · g:i A', strtotime($receipt['created_at'])); ?></p>
                </div>

                <div class="border-t border-dashed border-slate-200"></div>

                <!-- Hash -->
                <div>
                    <div class="flex items-center justify-between mb-2">
                        <p class="text-[9px] font-black text-slate-400 uppercase tracking-widest">Receipt Hash</p>
                        <button onclick="copyHash()" id="copyBtn"
                            class="text-[9px] font-black uppercase tracking-widest text-blue-600 hover:text-blue-700 transition-colors">
                            Copy
                        </button>
                    </div>
                    <div class="bg-slate-50 border border-slate-200 rounded-xl p-3">
                        <code id="receiptHash" class="text-[10px] font-mono text-slate-600 break-all leading-relaxed select-all"><?php echo h($hash); ?></code>
                    </div>
                    <p class="text-[9px] text-slate-400 font-medium mt-1.5 text-center">Save this to verify your ballot after the election.</p>
                </div>
            </div>
        </div>

        <!-- Buttons -->
        <div class="space-y-3 fade-up delay-2">
            <a href="voter_dashboard.php"
               class="w-full flex items-center justify-center py-3.5 rounded-2xl bg-blue-600 text-white text-sm font-black uppercase tracking-widest hover:bg-blue-700 shadow-lg shadow-blue-100 transition-all hover:scale-[1.02] active:scale-95">
                Back to Dashboard
            </a>
        </div>

        <p class="text-center text-[11px] text-slate-400 font-medium fade-up delay-3">
            Want to confirm later? <a href="verify.php" class="text-blue-600 font-bold hover:underline">Verify your vote here →</a>
        </p>

    </div>
</div>

<script>
function copyHash() {
    const text = document.getElementById('receiptHash').innerText;
    const btn  = document.getElementById('copyBtn');
    navigator.clipboard.writeText(text).then(() => {
        btn.textContent = '✓ Copied!';
        btn.classList.replace('text-blue-600', 'text-emerald-600');
        setTimeout(() => {
            btn.textContent = 'Copy';
            btn.classList.replace('text-emerald-600', 'text-blue-600');
        }, 2000);
    });
}
</script>

<?php include 'footer.php'; ?>
