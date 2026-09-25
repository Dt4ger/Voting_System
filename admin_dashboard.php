<?php
require_once __DIR__ . '/config.php';
require_role('admin');

$page_title = 'Dashboard';

// Stats
$total_voters = $mysqli->query("SELECT COUNT(*) as count FROM users WHERE role = 'voter'")->fetch_assoc()['count'];
$active_elections = $mysqli->query("SELECT COUNT(*) as count FROM elections WHERE is_active = 1 AND end_time > NOW()")->fetch_assoc()['count'];
$completed_elections = $mysqli->query("SELECT COUNT(*) as count FROM elections WHERE end_time <= NOW()")->fetch_assoc()['count'];
$pending_approvals = $mysqli->query("SELECT COUNT(*) as count FROM users WHERE role = 'voter' AND is_approved = 0")->fetch_assoc()['count'];

// Fetch real audit logs
$audit_logs_query = "SELECT a.*, u.name as user_name FROM audit_logs a 
                     LEFT JOIN users u ON a.user_id = u.id 
                     ORDER BY a.created_at DESC LIMIT 5";
$activities = $mysqli->query($audit_logs_query)->fetch_all(MYSQLI_ASSOC);

include 'header.php';
?>

<div class="space-y-8">
    <!-- Stat Cards -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
        <div class="bg-blue-600 rounded-3xl p-6 text-white shadow-lg shadow-blue-200">
            <p class="text-sm font-bold opacity-80 uppercase tracking-widest">Total Voters</p>
            <h3 class="text-5xl font-black mt-2"><?php echo $total_voters; ?></h3>
        </div>

        <div class="bg-[#F6AD55] rounded-3xl p-6 text-white shadow-lg shadow-orange-100">
            <p class="text-sm font-bold opacity-80 uppercase tracking-widest">Pending Approvals</p>
            <h3 class="text-5xl font-black mt-2"><?php echo $pending_approvals; ?></h3>
        </div>

        <div class="bg-[#38A169] rounded-3xl p-6 text-white shadow-lg shadow-green-100">
            <p class="text-sm font-bold opacity-80 uppercase tracking-widest">Active Elections</p>
            <h3 class="text-5xl font-black mt-2"><?php echo $active_elections; ?></h3>
        </div>

        <div class="bg-[#4FD1C5] rounded-3xl p-6 text-white shadow-lg shadow-teal-100">
            <p class="text-sm font-bold opacity-80 uppercase tracking-widest">Completed Elections</p>
            <h3 class="text-5xl font-black mt-2"><?php echo $completed_elections; ?></h3>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-[1.5fr_1fr] gap-8">
        <!-- Upcoming Elections -->
        <div class="bg-white rounded-3xl border border-slate-200 shadow-sm flex flex-col min-h-[400px]">
            <div class="p-6 border-b border-slate-100 flex items-center justify-between">
                <h4 class="text-lg font-black text-slate-800 tracking-tight">Voter Turnout Trends</h4>
                <div class="flex gap-2">
                    <span
                        class="px-3 py-1 rounded-full bg-blue-50 text-blue-600 text-[10px] font-black uppercase tracking-widest">Growth
                        +12%</span>
                </div>
            </div>
            <div class="p-8 flex-grow">
                <canvas id="turnoutChart" class="w-full h-full"></canvas>
            </div>
        </div>

        <script>
            document.addEventListener('DOMContentLoaded', function () {
                const ctx = document.getElementById('turnoutChart').getContext('2d');
                new Chart(ctx, {
                    type: 'line',
                    data: {
                        labels: ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'],
                        datasets: [{
                            label: 'Votes Cast',
                            data: [12, 19, 3, 5, 2, 3, 7], // Mock data for trend visualization
                            borderColor: '#3b82f6',
                            backgroundColor: 'rgba(59, 130, 246, 0.1)',
                            borderWidth: 4,
                            tension: 0.4,
                            fill: true,
                            pointRadius: 0,
                            pointHoverRadius: 6,
                            pointHoverBackgroundColor: '#3b82f6',
                            pointHoverBorderColor: '#fff',
                            pointHoverBorderWidth: 4
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: { display: false }
                        },
                        scales: {
                            y: {
                                beginAtZero: true,
                                grid: { color: 'rgba(0,0,0,0.05)', drawBorder: false },
                                ticks: { font: { weight: '600', size: 10 }, color: '#94a3b8' }
                            },
                            x: {
                                grid: { display: false },
                                ticks: { font: { weight: '600', size: 10 }, color: '#94a3b8' }
                            }
                        }
                    }
                });
            });
        </script>

        <!-- Recent Activities -->
        <div class="bg-white rounded-3xl border border-slate-200 shadow-sm flex flex-col min-h-[400px]">
            <div class="p-6 border-b border-slate-100">
                <h4 class="text-lg font-black text-slate-800 tracking-tight">Recent Activities</h4>
            </div>
            <div class="p-4 flex-grow overflow-y-auto">
                <div class="space-y-4">
                    <?php if (empty($activities)): ?>
                        <div class="p-8 text-center">
                            <p class="text-slate-400 font-medium italic">No recent activities.</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($activities as $act): ?>
                            <div
                                class="p-4 hover:bg-slate-50 rounded-2xl transition-all border-b last:border-0 border-slate-50 group">
                                <div class="flex justify-between items-start">
                                    <div>
                                        <p class="text-xs font-black uppercase tracking-widest text-blue-600">
                                            <?php echo h($act['action']); ?>
                                        </p>
                                        <p class="text-sm font-bold text-slate-400 mt-0.5">by <span
                                                class="text-slate-700"><?php echo h($act['user_name'] ?? 'System Administrator'); ?></span>
                                        </p>
                                        <?php if ($act['details']): ?>
                                            <p class="text-[10px] text-slate-400 mt-1 font-medium"><?php echo h($act['details']); ?>
                                            </p>
                                        <?php endif; ?>
                                    </div>
                                    <p class="text-[10px] font-bold text-slate-400 uppercase">
                                        <?php echo date('M d, H:i', strtotime($act['created_at'])); ?></p>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>