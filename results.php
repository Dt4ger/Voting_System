<?php
require_once __DIR__ . '/config.php';
$user = current_user();
if (!$user) {
    header('Location: login.php');
    exit;
}

$election_id = (int) ($_GET['election_id'] ?? 0);
if ($election_id <= 0) {
    header('Location: index.php');
    exit;
}

$stmt = $mysqli->prepare("SELECT * FROM elections WHERE id = ?");
$stmt->bind_param('i', $election_id);
$stmt->execute();
$election = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$election) {
    header('Location: index.php');
    exit;
}

$page_title = 'Election Results';

// Fetch candidates and their votes
$stmt = $mysqli->prepare("
    SELECT c.*, (SELECT COUNT(*) FROM votes v WHERE v.candidate_id = c.id) as vote_count 
    FROM candidates c 
    WHERE c.election_id = ? 
    ORDER BY vote_count DESC
");
$stmt->bind_param('i', $election_id);
$stmt->execute();
$candidates = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$total_votes = array_sum(array_column($candidates, 'vote_count'));

include 'header.php';
?>

<div class="max-w-4xl mx-auto space-y-10">
    <div class="text-center space-y-4">
        <div
            class="h-20 w-20 rounded-3xl bg-blue-600 text-white flex items-center justify-center mx-auto shadow-xl shadow-blue-200">
            <svg xmlns="http://www.w3.org/2000/svg" width="32" height="32" viewBox="0 0 24 24" fill="none"
                stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                <path d="M21.21 15.89A10 10 0 1 1 8 2.83" />
                <path d="M22 12A10 10 0 1 1 12 2v10z" />
            </svg>
        </div>
        <h3 class="text-4xl font-black text-slate-800 tracking-tight"><?php echo h($election['title']); ?></h3>
        <p class="text-sm font-bold text-slate-400 uppercase tracking-[0.3em]">Official Results Tally</p>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        <div class="bg-white rounded-3xl p-8 border border-slate-100 shadow-sm text-center">
            <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-1">Total Votes</p>
            <p class="text-4xl font-black text-slate-800"><?php echo $total_votes; ?></p>
        </div>
        <div class="bg-white rounded-3xl p-8 border border-slate-100 shadow-sm text-center">
            <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-1">Status</p>
            <p class="text-xl font-black text-blue-600 uppercase italic">Validated</p>
        </div>
        <div class="bg-white rounded-3xl p-8 border border-slate-100 shadow-sm text-center">
            <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-1">Participants</p>
            <p class="text-4xl font-black text-slate-800"><?php echo count($candidates); ?></p>
        </div>
    </div>

    <div class="bg-white rounded-[2.5rem] border border-slate-200 shadow-xl overflow-hidden">
        <div class="p-10 border-b border-slate-100 flex justify-between items-center bg-slate-50/50">
            <h4 class="text-2xl font-black text-slate-800 tracking-tight">Candidates Standing</h4>
            <div class="flex items-center gap-2">
                <span class="h-2 w-2 rounded-full bg-blue-600 animate-pulse"></span>
                <span class="text-[10px] font-black uppercase tracking-widest text-blue-600">Final Results Tally</span>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200">
                        <th class="px-8 py-5 text-[10px] font-black uppercase tracking-widest text-slate-400">Rank</th>
                        <th class="px-8 py-5 text-[10px] font-black uppercase tracking-widest text-slate-400">Candidate
                        </th>
                        <th class="px-8 py-5 text-[10px] font-black uppercase tracking-widest text-slate-400">Progress
                        </th>
                        <th class="px-8 py-5 text-[10px] font-black uppercase tracking-widest text-slate-400">Votes</th>
                        <th
                            class="px-8 py-5 text-[10px] font-black uppercase tracking-widest text-slate-400 text-right">
                            Share</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php foreach ($candidates as $index => $c): ?>
                        <?php
                        $percent = $total_votes > 0 ? ($c['vote_count'] / $total_votes) * 100 : 0;
                        $isWinner = $index === 0;
                        ?>
                        <tr
                            class="hover:bg-slate-50/50 transition-colors group <?php echo $isWinner ? 'bg-blue-50/30' : ''; ?>">
                            <td class="px-8 py-6">
                                <div class="flex items-center gap-3">
                                    <span
                                        class="text-lg font-black <?php echo $isWinner ? 'text-blue-600' : 'text-slate-400'; ?>">
                                        <?php echo $index + 1; ?>    <?php echo ($index + 1 == 1 ? 'st' : ($index + 1 == 2 ? 'nd' : ($index + 1 == 3 ? 'rd' : 'th'))); ?>
                                    </span>
                                    <?php if ($isWinner): ?>
                                        <span class="text-xl">🏆</span>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td class="px-8 py-6">
                                <span
                                    class="text-sm font-black text-slate-800 <?php echo $isWinner ? 'text-blue-600' : ''; ?>">
                                    <?php echo h($c['name']); ?>
                                </span>
                            </td>
                            <td class="px-8 py-6 min-w-[200px]">
                                <div
                                    class="h-3 w-full bg-slate-100 rounded-full overflow-hidden p-0.5 border border-slate-100">
                                    <div class="h-full <?php echo $isWinner ? 'bg-blue-600' : 'bg-slate-300'; ?> rounded-full transition-all duration-1000"
                                        style="width: <?php echo $percent; ?>%"></div>
                                </div>
                            </td>
                            <td class="px-8 py-6">
                                <span
                                    class="text-sm font-black text-slate-700"><?php echo number_format($c['vote_count']); ?></span>
                                <span
                                    class="text-[9px] font-bold text-slate-400 uppercase tracking-tighter block ml-0.5">Votes</span>
                            </td>
                            <td class="px-8 py-6 text-right">
                                <span
                                    class="text-lg font-black text-slate-800"><?php echo number_format($percent, 1); ?>%</span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="text-center pt-10">
        <a href="<?php echo $user['role'] === 'admin' ? 'admin_dashboard.php' : 'voter_dashboard.php'; ?>"
            class="text-xs font-black text-blue-500 hover:text-blue-700 uppercase tracking-widest transition-colors flex items-center justify-center gap-2 mx-auto">
            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none"
                stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round">
                <path d="m15 18-6-6 6-6" />
            </svg>
            Back to Dashboard
        </a>
    </div>
</div>

<?php include 'footer.php'; ?>