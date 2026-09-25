<?php
require_once __DIR__ . '/config.php';
require_role('admin');

$page_title = 'System Audit Logs';

// Pagination
$limit = 15;
$page = isset($_GET['page']) ? (int) $_GET['page'] : 1;
$offset = ($page - 1) * $limit;

$total_logs = $mysqli->query("SELECT COUNT(*) as count FROM audit_logs")->fetch_assoc()['count'];
$total_pages = ceil($total_logs / $limit);

$logs_query = "SELECT a.*, u.name as user_name, u.email as user_email 
               FROM audit_logs a 
               LEFT JOIN users u ON a.user_id = u.id 
               ORDER BY a.created_at DESC 
               LIMIT $limit OFFSET $offset";
$logs = $mysqli->query($logs_query)->fetch_all(MYSQLI_ASSOC);

include 'header.php';
?>

<div class="space-y-6">
    <div class="flex justify-between items-center">
        <h3 class="text-2xl font-black text-slate-800 tracking-tight">System Audit Logs</h3>
        <div class="flex gap-2">
            <span class="rounded-full bg-blue-100 px-4 py-2 text-xs font-bold text-blue-600 uppercase tracking-widest">
                Total Events: <?php echo $total_logs; ?>
            </span>
        </div>
    </div>

    <div class="bg-white rounded-[2.5rem] border border-slate-200 shadow-xl overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50/50 border-b border-slate-100">
                        <th class="px-8 py-5 text-[10px] font-black uppercase tracking-[0.2em] text-slate-400">Timestamp
                        </th>
                        <th class="px-8 py-5 text-[10px] font-black uppercase tracking-[0.2em] text-slate-400">User</th>
                        <th class="px-8 py-5 text-[10px] font-black uppercase tracking-[0.2em] text-slate-400">Action
                        </th>
                        <th class="px-8 py-5 text-[10px] font-black uppercase tracking-[0.2em] text-slate-400">Details
                        </th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php if (empty($logs)): ?>
                        <tr>
                            <td colspan="4" class="px-8 py-20 text-center text-slate-400 font-medium italic">
                                No audit logs found in the system.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($logs as $log): ?>
                            <tr class="hover:bg-slate-50/50 transition-colors group">
                                <td class="px-8 py-6 whitespace-nowrap">
                                    <p class="text-xs font-bold text-slate-500">
                                        <?php echo date('M d, Y', strtotime($log['created_at'])); ?></p>
                                    <p class="text-[10px] font-medium text-slate-400 mt-0.5">
                                        <?php echo date('H:i:s', strtotime($log['created_at'])); ?></p>
                                </td>
                                <td class="px-8 py-6">
                                    <div class="flex items-center gap-3">
                                        <div
                                            class="h-8 w-8 rounded-full bg-slate-100 flex items-center justify-center font-black text-slate-400 text-[10px]">
                                            <?php echo strtoupper(substr($log['user_name'] ?? 'S', 0, 1)); ?>
                                        </div>
                                        <div>
                                            <p class="text-xs font-black text-slate-800 uppercase tracking-tight">
                                                <?php echo h($log['user_name'] ?? 'System'); ?></p>
                                            <p class="text-[10px] font-medium text-slate-400">
                                                <?php echo h($log['user_email'] ?? 'auto-action'); ?></p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-8 py-6">
                                    <span
                                        class="inline-block px-3 py-1 rounded-full bg-blue-50 text-blue-600 text-[9px] font-black uppercase tracking-widest border border-blue-100">
                                        <?php echo h($log['action']); ?>
                                    </span>
                                </td>
                                <td class="px-8 py-6">
                                    <p class="text-xs font-semibold text-slate-500 leading-relaxed max-w-md">
                                        <?php echo h($log['details'] ?: 'No additional details provided.'); ?>
                                    </p>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <?php if ($total_pages > 1): ?>
            <div class="p-6 bg-slate-50 border-t border-slate-100 flex justify-between items-center">
                <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest">
                    Showing page <?php echo $page; ?> of <?php echo $total_pages; ?>
                </p>
                <div class="flex gap-2">
                    <?php if ($page > 1): ?>
                        <a href="?page=<?php echo $page - 1; ?>"
                            class="px-4 py-2 rounded-xl bg-white border border-slate-200 text-[10px] font-black text-slate-600 uppercase tracking-widest hover:bg-slate-100 transition-all shadow-sm">Previous</a>
                    <?php endif; ?>
                    <?php if ($page < $total_pages): ?>
                        <a href="?page=<?php echo $page + 1; ?>"
                            class="px-4 py-2 rounded-xl bg-blue-600 text-[10px] font-black text-white uppercase tracking-widest hover:bg-blue-700 transition-all shadow-lg shadow-blue-100">Next</a>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include 'footer.php'; ?>