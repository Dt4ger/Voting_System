<?php
require_once __DIR__ . '/config.php';
require_role('voter');

$page_title = 'Voter Dashboard';
$user = current_user();

// Fetch stats
$stmt = $mysqli->prepare('SELECT COUNT(*) FROM votes WHERE user_id = ?');
$stmt->bind_param('i', $user['id']);
$stmt->execute();
$stmt->bind_result($total_votes_cast);
$stmt->fetch();
$stmt->close();

$stmt = $mysqli->prepare('SELECT COUNT(*) FROM elections WHERE is_active = 1 AND end_time > NOW()');
$stmt->execute();
$stmt->bind_result($active_elections_count);
$stmt->fetch();
$stmt->close();

// Fetch active elections within time window
$now = date('Y-m-d H:i:s');
$stmt = $mysqli->prepare('
    SELECT e.*, 
           EXISTS(
               SELECT 1 FROM votes v WHERE v.election_id = e.id AND v.user_id = ?
           ) AS has_voted
    FROM elections e
    WHERE e.is_active = 1
      AND e.start_time <= ?
      AND e.end_time >= ?
    ORDER BY e.start_time ASC
');
$stmt->bind_param('iss', $user['id'], $now, $now);
$stmt->execute();
$result = $stmt->get_result();
$elections = [];
while ($row = $result->fetch_assoc()) {
    $elections[] = $row;
}
$stmt->close();

include 'header.php';
?>

<div class="max-w-7xl mx-auto space-y-8">
    <!-- Header Section -->
    <div class="flex flex-col md:flex-row justify-between items-end gap-6 pb-6 border-b border-slate-200">
        <div>
            <h1 class="text-4xl font-black text-slate-900 tracking-tight">Elections Center</h1>
            <p class="text-slate-500 font-medium mt-1">Hello, <?php echo h($user['name']); ?>. Manage your active voting
                sessions.</p>
        </div>
        <div class="flex gap-4">
            <div class="bg-white px-6 py-3 rounded-2xl border border-slate-200 shadow-sm flex items-center gap-3">
                <div class="h-10 w-10 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none"
                        stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M12 2v20M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6" />
                    </svg>
                </div>
                <div>
                    <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest leading-none mb-1">Votes
                        Cast</p>
                    <p class="text-lg font-black text-slate-800 leading-none"><?php echo $total_votes_cast; ?></p>
                </div>
            </div>
            <div class="bg-white px-6 py-3 rounded-2xl border border-slate-200 shadow-sm flex items-center gap-3">
                <div class="h-10 w-10 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none"
                        stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                        <rect width="18" height="18" x="3" y="3" rx="2" />
                        <path d="m9 12 2 2 4-4" />
                    </svg>
                </div>
                <div>
                    <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest leading-none mb-1">Open
                        Sessions</p>
                    <p class="text-lg font-black text-slate-800 leading-none"><?php echo $active_elections_count; ?></p>
                </div>
            </div>
        </div>
    </div>

    <!-- Main Content: Data Table -->
    <div class="bg-white rounded-3xl border border-slate-200 shadow-xl shadow-slate-200/50 overflow-hidden">
        <div class="p-8 border-b border-slate-100 flex justify-between items-center">
            <h2 class="text-xl font-black text-slate-800 tracking-tight flex items-center gap-3">
                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none"
                    stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"
                    class="text-blue-600">
                    <rect width="18" height="18" x="3" y="3" rx="2" />
                    <path d="M3 9h18" />
                    <path d="M9 21V9" />
                </svg>
                Available Elections
            </h2>
            <div class="flex items-center gap-2">
                <span class="h-2 w-2 rounded-full bg-blue-600 animate-pulse"></span>
                <span class="text-[10px] font-black uppercase tracking-widest text-blue-600">Live Updates Enabled</span>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200">
                        <th class="px-8 py-5 text-[10px] font-black uppercase tracking-widest text-slate-400">Election
                            Details</th>
                        <th class="px-8 py-5 text-[10px] font-black uppercase tracking-widest text-slate-400">Status
                        </th>
                        <th class="px-8 py-5 text-[10px] font-black uppercase tracking-widest text-slate-400">Deadline
                        </th>
                        <th
                            class="px-8 py-5 text-[10px] font-black uppercase tracking-widest text-slate-400 text-right">
                            Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php if (!$elections): ?>
                        <tr>
                            <td colspan="4" class="px-8 py-20 text-center">
                                <div
                                    class="h-16 w-16 rounded-2xl bg-slate-50 flex items-center justify-center text-slate-300 mx-auto mb-4">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="32" height="32" viewBox="0 0 24 24"
                                        fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
                                        stroke-linejoin="round">
                                        <circle cx="12" cy="12" r="10" />
                                        <line x1="12" y1="8" x2="12" y2="12" />
                                        <line x1="12" y1="16" x2="12.01" y2="16" />
                                    </svg>
                                </div>
                                <p class="text-slate-500 font-bold uppercase tracking-widest text-xs">No active elections
                                    found</p>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($elections as $e): ?>
                            <tr class="hover:bg-slate-50/50 transition-colors group">
                                <td class="px-8 py-6">
                                    <div class="flex flex-col">
                                        <span
                                            class="text-base font-black text-slate-800 tracking-tight group-hover:text-blue-600 transition-colors"><?php echo h($e['title']); ?></span>
                                        <span
                                            class="text-xs font-semibold text-slate-400 max-w-sm line-clamp-1 mt-0.5"><?php echo h($e['description']); ?></span>
                                    </div>
                                </td>
                                <td class="px-8 py-6">
                                    <?php if ($e['has_voted']): ?>
                                        <span
                                            class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-emerald-50 text-emerald-600 border border-emerald-100 text-[10px] font-black uppercase tracking-widest">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24"
                                                fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round"
                                                stroke-linejoin="round">
                                                <polyline points="20 6 9 17 4 12" />
                                            </svg>
                                            Voted
                                        </span>
                                    <?php else: ?>
                                        <span
                                            class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-blue-50 text-blue-600 border border-blue-100 text-[10px] font-black uppercase tracking-widest">
                                            <span class="h-1.5 w-1.5 rounded-full bg-blue-600 animate-pulse"></span>
                                            Available
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td class="px-8 py-6">
                                    <div class="flex flex-col">
                                        <span class="countdown-timer text-sm font-black text-slate-700 tracking-tight"
                                            data-end="<?php echo $e['end_time']; ?>">--:--:--</span>
                                        <span
                                            class="text-[9px] font-bold text-slate-400 uppercase tracking-tighter"><?php echo date('M d, Y', strtotime($e['end_time'])); ?></span>
                                    </div>
                                </td>
                                <td class="px-8 py-6 text-right">
                                    <?php if ($e['has_voted']): ?>
                                        <a href="results.php?election_id=<?php echo $e['id']; ?>"
                                            class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-slate-800 text-white text-[10px] font-black uppercase tracking-widest hover:bg-slate-700 transition-all">
                                            Results
                                            <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24"
                                                fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round"
                                                stroke-linejoin="round">
                                                <line x1="5" y1="12" x2="19" y2="12" />
                                                <polyline points="12 5 19 12 12 19" />
                                            </svg>
                                        </a>
                                    <?php else: ?>
                                        <a href="vote.php?election_id=<?php echo $e['id']; ?>"
                                            class="inline-flex items-center gap-2 px-6 py-2.5 rounded-xl bg-blue-600 text-white text-[10px] font-black uppercase tracking-widest hover:bg-blue-700 shadow-lg shadow-blue-200 hover:scale-105 active:scale-95 transition-all">
                                            Vote Now
                                            <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24"
                                                fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round"
                                                stroke-linejoin="round">
                                                <line x1="5" y1="12" x2="19" y2="12" />
                                                <polyline points="12 5 19 12 12 19" />
                                            </svg>
                                        </a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <div class="px-8 py-4 bg-slate-50 border-t border-slate-100 flex justify-between items-center">
            <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest">Showing all active records</p>
            <div class="flex items-center gap-4 text-[10px] font-black uppercase tracking-widest">
                <span class="flex items-center gap-1.5"><span class="h-1.5 w-1.5 rounded-full bg-blue-600"></span>
                    Available</span>
                <span class="flex items-center gap-1.5 text-slate-400 opacity-50"><span
                        class="h-1.5 w-1.5 rounded-full bg-slate-300"></span> Closed</span>
            </div>
        </div>
    </div>

    <!-- Info Banner (Text Only) -->
    <div class="pt-12 pb-6 border-t border-slate-100 mt-12">
        <div class="flex flex-col md:flex-row items-start gap-4 opacity-60">
            <div class="text-blue-600 flex-shrink-0 mt-1">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none"
                    stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="12" r="10" />
                    <line x1="12" y1="16" x2="12" y2="12" />
                    <line x1="12" y1="8" x2="12.01" y2="8" />
                </svg>
            </div>
            <div class="space-y-1">
                <p class="text-[10px] font-black text-slate-800 uppercase tracking-widest">Voter Security Protocol</p>
                <p class="text-[10px] font-bold text-slate-400 leading-relaxed uppercase tracking-widest max-w-3xl">All
                    ballots are cryptographically secured and strictly anonymous. Your personal identity is disconnected
                    from your vote to ensure complete privacy.</p>
            </div>
        </div>
    </div>
</div>

<script>
    function updateCountdowns() {
        const now = new Date().getTime();
        document.querySelectorAll('.countdown-timer').forEach(timer => {
            const endTime = new Date(timer.dataset.end).getTime();
            const distance = endTime - now;

            if (distance < 0) {
                timer.textContent = "CLOSED";
                timer.className = "text-xs font-black text-slate-400";
                return;
            }

            const days = Math.floor(distance / (1000 * 60 * 60 * 24));
            const hours = Math.floor((distance % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
            const minutes = Math.floor((distance % (1000 * 60 * 60)) / (1000 * 60));
            const seconds = Math.floor((distance % (1000 * 60)) / 1000);

            let display = "";
            if (days > 0) display += days + "d ";
            display += (hours < 10 ? "0" : "") + hours + ":" + (minutes < 10 ? "0" : "") + minutes + ":" + (seconds < 10 ? "0" : "") + seconds;
            timer.textContent = display;
        });
    }
    setInterval(updateCountdowns, 1000);
    updateCountdowns();
</script>

<?php include 'footer.php'; ?>