<?php
require_once __DIR__ . '/config.php';
require_role('voter');

$page_title = 'My Voting History';
$user = current_user();

// Fetch election history for the user
$stmt = $mysqli->prepare('
    SELECT e.title, e.description, v.created_at as vote_time, e.id as election_id
    FROM votes v
    JOIN elections e ON v.election_id = e.id
    WHERE v.user_id = ?
    ORDER BY v.created_at DESC
');
$stmt->bind_param('i', $user['id']);
$stmt->execute();
$result = $stmt->get_result();
$history = [];
while ($row = $result->fetch_assoc()) {
    $history[] = $row;
}
$stmt->close();

include 'header.php';
?>

<div class="max-w-7xl mx-auto space-y-8">
    <!-- Header Section -->
    <div class="flex flex-col md:flex-row justify-between items-end gap-6 pb-6 border-b border-slate-200">
        <div>
            <h1 class="text-4xl font-black text-slate-900 tracking-tight">Voting History</h1>
            <p class="text-slate-500 font-medium mt-1">Review your participation and confirmed ballots.</p>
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
                    <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest leading-none mb-1">
                        Lifetime Participation</p>
                    <p class="text-lg font-black text-slate-800 leading-none"><?php echo count($history); ?> Sessions
                    </p>
                </div>
            </div>
        </div>
    </div>

    <!-- Main Content: History Table -->
    <div class="bg-white rounded-3xl border border-slate-200 shadow-xl shadow-slate-200/50 overflow-hidden">
        <div class="p-8 border-b border-slate-100 flex justify-between items-center">
            <h2 class="text-xl font-black text-slate-800 tracking-tight flex items-center gap-3">
                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none"
                    stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"
                    class="text-blue-600">
                    <path d="M12 8v4l3 3" />
                    <circle cx="12" cy="12" r="10" />
                </svg>
                Ballot log
            </h2>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200">
                        <th class="px-8 py-5 text-[10px] font-black uppercase tracking-widest text-slate-400">Election
                            Name</th>
                        <th class="px-8 py-5 text-[10px] font-black uppercase tracking-widest text-slate-400">
                            Confirmation Status</th>
                        <th class="px-8 py-5 text-[10px] font-black uppercase tracking-widest text-slate-400">Date
                            Logged</th>
                        <th
                            class="px-8 py-5 text-[10px] font-black uppercase tracking-widest text-slate-400 text-right">
                            Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php if (!$history): ?>
                        <tr>
                            <td colspan="4" class="px-8 py-20 text-center">
                                <div
                                    class="h-16 w-16 rounded-2xl bg-slate-50 flex items-center justify-center text-slate-300 mx-auto mb-4">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="32" height="32" viewBox="0 0 24 24"
                                        fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
                                        stroke-linejoin="round">
                                        <path d="M12 8v4l3 3" />
                                        <circle cx="12" cy="12" r="10" />
                                    </svg>
                                </div>
                                <p class="text-slate-500 font-bold uppercase tracking-widest text-xs">No voting history
                                    found</p>
                                <a href="voter_dashboard.php"
                                    class="mt-4 inline-block text-xs font-black text-blue-600 uppercase tracking-widest hover:underline">Go
                                    to Dashboard</a>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($history as $h): ?>
                            <tr class="hover:bg-slate-50/50 transition-colors group">
                                <td class="px-8 py-6">
                                    <div class="flex flex-col">
                                        <span
                                            class="text-base font-black text-slate-800 tracking-tight group-hover:text-blue-600 transition-colors"><?php echo h($h['title']); ?></span>
                                        <span
                                            class="text-xs font-semibold text-slate-400 max-w-sm line-clamp-1 mt-0.5"><?php echo h($h['description']); ?></span>
                                    </div>
                                </td>
                                <td class="px-8 py-6">
                                    <span
                                        class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-emerald-50 text-emerald-600 border border-emerald-100 text-[10px] font-black uppercase tracking-widest">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24"
                                            fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round"
                                            stroke-linejoin="round">
                                            <polyline points="20 6 9 17 4 12" />
                                        </svg>
                                        Confirmed
                                    </span>
                                </td>
                                <td class="px-8 py-6">
                                    <div class="flex flex-col">
                                        <span
                                            class="text-sm font-black text-slate-700 tracking-tight"><?php echo date('M d, Y', strtotime($h['vote_time'])); ?></span>
                                        <span
                                            class="text-[9px] font-bold text-slate-400 uppercase tracking-tighter"><?php echo date('h:i A', strtotime($h['vote_time'])); ?></span>
                                    </div>
                                </td>
                                <td class="px-8 py-6 text-right">
                                    <a href="results.php?election_id=<?php echo $h['election_id']; ?>"
                                        class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-slate-800 text-white text-[10px] font-black uppercase tracking-widest hover:bg-slate-700 transition-all">
                                        View Results
                                        <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24"
                                            fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round"
                                            stroke-linejoin="round">
                                            <line x1="5" y1="12" x2="19" y2="12" />
                                            <polyline points="12 5 19 12 12 19" />
                                        </svg>
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <div class="px-8 py-4 bg-slate-50 border-t border-slate-100 flex justify-between items-center">
            <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest">Audit trail complete</p>
        </div>
    </div>

    <!-- Security Banner (Text Only) -->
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
                <p class="text-[10px] font-black text-slate-800 uppercase tracking-widest">Immutable Voting Record</p>
                <p class="text-[10px] font-bold text-slate-400 leading-relaxed uppercase tracking-widest max-w-3xl">This
                    log serves as your personal receipt of participation. While your specific selections are encrypted
                    and private, your participation timestamp is preserved for auditing purposes.</p>
            </div>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>