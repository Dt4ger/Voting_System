<?php
require_once __DIR__ . '/config.php';
require_role('admin');

$page_title = 'Voters Management';

// Handle actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['approve_voter'])) {
        $voter_id = (int) $_POST['voter_id'];
        $mysqli->query("UPDATE users SET is_approved = 1 WHERE id = $voter_id AND role = 'voter'");
        log_activity('APPROVE_VOTER', "Approved voter ID: $voter_id");
    } elseif (isset($_POST['reject_voter'])) {
        $voter_id = (int) $_POST['voter_id'];
        $mysqli->query("DELETE FROM users WHERE id = $voter_id AND role = 'voter' AND is_approved = 0");
        log_activity('REJECT_VOTER', "Rejected voter ID: $voter_id");
    } elseif (isset($_POST['delete_voter'])) {
        $voter_id = (int) $_POST['voter_id'];
        $mysqli->query("DELETE FROM users WHERE id = $voter_id AND role = 'voter'");
        log_activity('DELETE_VOTER', "Deleted voter ID: $voter_id");
    }
}

$pending_voters = $mysqli->query("SELECT * FROM users WHERE role = 'voter' AND is_approved = 0 ORDER BY created_at DESC")->fetch_all(MYSQLI_ASSOC);
$approved_voters = $mysqli->query("SELECT * FROM users WHERE role = 'voter' AND is_approved = 1 ORDER BY created_at DESC")->fetch_all(MYSQLI_ASSOC);

include 'header.php';
?>

<div class="space-y-6">
    <div class="flex justify-between items-center">
        <h3 class="text-2xl font-black text-slate-800 tracking-tight">Voters Management</h3>
    </div>

    <!-- Tabs -->
    <div class="flex gap-2 border-b border-slate-200">
        <button onclick="showTab('pending')" id="tab-pending"
            class="tab-btn px-5 py-3 text-[11px] font-black uppercase tracking-widest border-b-2 border-blue-600 text-blue-600 -mb-px transition-all">
            Pending Approval
            <?php if ($pending_voters): ?>
                <span class="ml-1.5 inline-flex items-center justify-center h-4 w-4 rounded-full bg-orange-500 text-white text-[9px]"><?php echo count($pending_voters); ?></span>
            <?php endif; ?>
        </button>
        <button onclick="showTab('approved')" id="tab-approved"
            class="tab-btn px-5 py-3 text-[11px] font-black uppercase tracking-widest border-b-2 border-transparent text-slate-400 -mb-px hover:text-slate-600 transition-all">
            Approved Voters
        </button>
    </div>

    <!-- Pending Voters Tab -->
    <div id="panel-pending">
        <div class="bg-white rounded-3xl border border-slate-200 shadow-sm overflow-hidden">
            <table class="w-full text-left">
                <thead>
                    <tr class="border-b border-slate-100 bg-slate-50/50">
                        <th class="px-8 py-5 text-xs font-black uppercase tracking-[0.2em] text-slate-400">Voter Name</th>
                        <th class="px-8 py-5 text-xs font-black uppercase tracking-[0.2em] text-slate-400">Email Address</th>
                        <th class="px-8 py-5 text-xs font-black uppercase tracking-[0.2em] text-slate-400">Registered</th>
                        <th class="px-8 py-5 text-xs font-black uppercase tracking-[0.2em] text-slate-400">Valid ID</th>
                        <th class="px-8 py-5 text-xs font-black uppercase tracking-[0.2em] text-slate-400 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php if (!$pending_voters): ?>
                        <tr>
                            <td colspan="5" class="px-8 py-12 text-center text-slate-400 font-medium">
                                <div class="flex flex-col items-center gap-2">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" class="text-slate-300">
                                        <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/>
                                        <polyline points="22 4 12 14.01 9 11.01"/>
                                    </svg>
                                    <span class="text-sm font-bold">No pending approvals</span>
                                </div>
                            </td>
                        </tr>
                    <?php endif; ?>
                    <?php foreach ($pending_voters as $v): ?>
                        <tr class="group hover:bg-orange-50/50 transition-colors">
                            <td class="px-8 py-6">
                                <div class="flex items-center gap-3">
                                    <div class="h-8 w-8 rounded-full bg-orange-100 flex items-center justify-center text-orange-600 font-bold text-[10px]">
                                        <?php echo strtoupper(substr($v['name'], 0, 1)); ?>
                                    </div>
                                    <span class="font-bold text-slate-800"><?php echo h($v['name']); ?></span>
                                </div>
                            </td>
                            <td class="px-8 py-6">
                                <span class="text-sm font-semibold text-slate-500"><?php echo h($v['email']); ?></span>
                            </td>
                            <td class="px-8 py-6">
                                <span class="text-[10px] font-bold text-slate-400 uppercase tracking-tighter"><?php echo date('M d, Y', strtotime($v['created_at'])); ?></span>
                            </td>
                            <td class="px-8 py-6">
                                <?php if ($v['valid_id']): ?>
                                    <a href="uploads/ids/<?php echo h($v['valid_id']); ?>" target="_blank"
                                        class="inline-flex items-center gap-2 px-3 py-1.5 rounded-xl bg-blue-50 text-blue-600 border border-blue-100 text-[10px] font-black uppercase tracking-widest hover:bg-blue-100 transition-all">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z" />
                                            <circle cx="12" cy="12" r="3" />
                                        </svg>
                                        View ID
                                    </a>
                                <?php else: ?>
                                    <span class="text-[10px] font-black uppercase tracking-widest text-slate-300">No ID</span>
                                <?php endif; ?>
                            </td>
                            <td class="px-8 py-6 text-right">
                                <div class="flex justify-end gap-2">
                                    <form method="post" class="inline">
                                        <input type="hidden" name="voter_id" value="<?php echo $v['id']; ?>">
                                        <button type="submit" name="approve_voter"
                                            class="px-4 py-2 rounded-xl bg-emerald-50 text-emerald-600 text-[10px] font-black uppercase tracking-widest hover:bg-emerald-600 hover:text-white transition-all shadow-sm">
                                            Approve
                                        </button>
                                    </form>
                                    <form method="post" onsubmit="return confirm('Reject and remove this registration?');" class="inline">
                                        <input type="hidden" name="voter_id" value="<?php echo $v['id']; ?>">
                                        <button type="submit" name="reject_voter"
                                            class="px-4 py-2 rounded-xl bg-red-50 text-red-600 text-[10px] font-black uppercase tracking-widest hover:bg-red-600 hover:text-white transition-all shadow-sm">
                                            Reject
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

    <!-- Approved Voters Tab -->
    <div id="panel-approved" style="display:none;">
        <div class="bg-white rounded-3xl border border-slate-200 shadow-sm overflow-hidden">
            <table class="w-full text-left">
                <thead>
                    <tr class="border-b border-slate-100 bg-slate-50/50">
                        <th class="px-8 py-5 text-xs font-black uppercase tracking-[0.2em] text-slate-400">Voter Name</th>
                        <th class="px-8 py-5 text-xs font-black uppercase tracking-[0.2em] text-slate-400">Email Address</th>
                        <th class="px-8 py-5 text-xs font-black uppercase tracking-[0.2em] text-slate-400">Joined Date</th>
                        <th class="px-8 py-5 text-xs font-black uppercase tracking-[0.2em] text-slate-400">Valid ID</th>
                        <th class="px-8 py-5 text-xs font-black uppercase tracking-[0.2em] text-slate-400 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php if (!$approved_voters): ?>
                        <tr>
                            <td colspan="5" class="px-8 py-12 text-center text-slate-400 font-medium">No approved voters yet.</td>
                        </tr>
                    <?php endif; ?>
                    <?php foreach ($approved_voters as $v): ?>
                        <tr class="group hover:bg-slate-50/50 transition-colors">
                            <td class="px-8 py-6">
                                <div class="flex items-center gap-3">
                                    <div class="h-8 w-8 rounded-full bg-blue-100 flex items-center justify-center text-blue-600 font-bold text-[10px]">
                                        <?php echo strtoupper(substr($v['name'], 0, 1)); ?>
                                    </div>
                                    <span class="font-bold text-slate-800"><?php echo h($v['name']); ?></span>
                                </div>
                            </td>
                            <td class="px-8 py-6">
                                <span class="text-sm font-semibold text-slate-500"><?php echo h($v['email']); ?></span>
                            </td>
                            <td class="px-8 py-6">
                                <span class="text-[10px] font-bold text-slate-400 uppercase tracking-tighter"><?php echo date('M d, Y', strtotime($v['created_at'])); ?></span>
                            </td>
                            <td class="px-8 py-6">
                                <?php if ($v['valid_id']): ?>
                                    <a href="uploads/ids/<?php echo h($v['valid_id']); ?>" target="_blank"
                                        class="inline-flex items-center gap-2 px-3 py-1.5 rounded-xl bg-blue-50 text-blue-600 border border-blue-100 text-[10px] font-black uppercase tracking-widest hover:bg-blue-100 transition-all">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z" />
                                            <circle cx="12" cy="12" r="3" />
                                        </svg>
                                        View ID
                                    </a>
                                <?php else: ?>
                                    <span class="text-[10px] font-black uppercase tracking-widest text-slate-300">No ID</span>
                                <?php endif; ?>
                            </td>
                            <td class="px-8 py-6 text-right">
                                <div class="flex justify-end gap-2">
                                    <form method="post" onsubmit="return confirm('Remove this voter account?');" class="inline">
                                        <input type="hidden" name="voter_id" value="<?php echo $v['id']; ?>">
                                        <button type="submit" name="delete_voter"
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
</div>

<script>
function showTab(tab) {
    document.getElementById('panel-pending').style.display = tab === 'pending' ? 'block' : 'none';
    document.getElementById('panel-approved').style.display = tab === 'approved' ? 'block' : 'none';

    document.getElementById('tab-pending').className = 'tab-btn px-5 py-3 text-[11px] font-black uppercase tracking-widest border-b-2 -mb-px transition-all ' +
        (tab === 'pending' ? 'border-blue-600 text-blue-600' : 'border-transparent text-slate-400 hover:text-slate-600');
    document.getElementById('tab-approved').className = 'tab-btn px-5 py-3 text-[11px] font-black uppercase tracking-widest border-b-2 -mb-px transition-all ' +
        (tab === 'approved' ? 'border-blue-600 text-blue-600' : 'border-transparent text-slate-400 hover:text-slate-600');
}
</script>

<?php include 'footer.php'; ?>