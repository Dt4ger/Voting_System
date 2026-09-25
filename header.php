<?php require_once __DIR__ . '/config.php'; ?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>VoteWisely | Online Election Platform</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        body {
            font-family: 'Inter', sans-serif;
        }
    </style>
    <!-- Flaticon Uicons -->
    <link rel='stylesheet'
        href='https://cdn-uicons.flaticon.com/2.6.0/uicons-regular-rounded/css/uicons-regular-rounded.css'>
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>

<body class="bg-slate-50 text-slate-900 flex h-screen overflow-hidden">
    <?php if (!isset($hide_nav) || !$hide_nav): ?>
        <?php if (current_user()): ?>
            <?php $u = current_user(); ?>
            <?php if ($u['role'] === 'admin'): ?>
                <!-- Sidebar (Admins Only) -->
                <aside class="w-64 bg-[#1e293b] text-slate-300 flex-shrink-0 flex flex-col h-full">
                    <div class="p-6 flex flex-col items-center border-b border-slate-700/50">
                        <div class="h-16 w-16 rounded-full bg-white p-2 flex items-center justify-center shadow-lg mb-4">
                            <img src="img/logo.png" alt="VoteWisely Logo" class="h-full w-auto object-contain">
                        </div>
                        <span class="text-xl font-black text-white tracking-widest leading-none">VoteWisely</span>
                        <span class="text-[10px] font-bold text-slate-400 mt-1 uppercase tracking-tighter">Admin Panel</span>
                    </div>

                    <nav class="flex-grow p-4 space-y-1 overflow-y-auto">
                        <a href="admin_dashboard.php"
                            class="flex items-center gap-3 px-4 py-3 rounded-xl transition-all <?php echo basename($_SERVER['PHP_SELF']) == 'admin_dashboard.php' ? 'bg-blue-600 text-white shadow-lg shadow-blue-900/20' : 'hover:bg-blue-600 hover:text-white'; ?>">
                            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none"
                                stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z" />
                                <polyline points="9 22 9 12 15 12 15 22" />
                            </svg>
                            <span class="text-sm font-semibold">Dashboard</span>
                        </a>

                        <a href="manage_elections.php"
                            class="flex items-center gap-3 px-4 py-3 rounded-xl transition-all <?php echo basename($_SERVER['PHP_SELF']) == 'manage_elections.php' ? 'bg-blue-600 text-white shadow-lg shadow-blue-900/20' : 'hover:bg-blue-600 hover:text-white'; ?>">
                            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none"
                                stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <rect width="18" height="18" x="3" y="3" rx="2" />
                                <path d="m9 12 2 2 4-4" />
                            </svg>
                            <span class="text-sm font-semibold">Elections</span>
                        </a>
                        <a href="manage_positions.php"
                            class="flex items-center gap-3 px-4 py-3 rounded-xl transition-all <?php echo basename($_SERVER['PHP_SELF']) == 'manage_positions.php' ? 'bg-blue-600 text-white shadow-lg shadow-blue-900/20' : 'hover:bg-blue-600 hover:text-white'; ?>">
                            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none"
                                stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M16 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2" />
                                <circle cx="12" cy="7" r="4" />
                            </svg>
                            <span class="text-sm font-semibold">Positions</span>
                        </a>
                        <a href="manage_candidates.php"
                            class="flex items-center gap-3 px-4 py-3 rounded-xl transition-all <?php echo basename($_SERVER['PHP_SELF']) == 'manage_candidates.php' ? 'bg-blue-600 text-white shadow-lg shadow-blue-900/20' : 'hover:bg-blue-600 hover:text-white'; ?>">
                            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none"
                                stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2" />
                                <circle cx="9" cy="7" r="4" />
                                <path d="M23 21v-2a4 4 0 0 0-3-3.87" />
                                <circle cx="19" cy="11" r="3" />
                            </svg>
                            <span class="text-sm font-semibold">Candidates</span>
                        </a>
                        <a href="manage_voters.php"
                            class="flex items-center gap-3 px-4 py-3 rounded-xl transition-all <?php echo basename($_SERVER['PHP_SELF']) == 'manage_voters.php' ? 'bg-blue-600 text-white shadow-lg shadow-blue-900/20' : 'hover:bg-blue-600 hover:text-white'; ?>">
                            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none"
                                stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M16 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2" />
                                <circle cx="12" cy="7" r="4" />
                            </svg>
                            <span class="text-sm font-semibold">Voters</span>
                        </a>
                        <a href="audit_logs.php"
                            class="flex items-center gap-3 px-4 py-3 rounded-xl transition-all <?php echo basename($_SERVER['PHP_SELF']) == 'audit_logs.php' ? 'bg-blue-600 text-white shadow-lg shadow-blue-900/20' : 'hover:bg-blue-600 hover:text-white'; ?>">
                            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none"
                                stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M14.5 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7.5L14.5 2z" />
                                <polyline points="14 2 14 8 20 8" />
                                <line x1="16" x2="8" y1="13" y2="13" />
                                <line x1="16" x2="8" y1="17" y2="17" />
                                <line x1="10" x2="8" y1="9" y2="9" />
                            </svg>
                            <span class="text-sm font-semibold">Audit Logs</span>
                        </a>
                    </nav>

                    <div class="p-4 border-t border-slate-700/50">
                        <a href="logout.php"
                            class="flex items-center gap-3 px-4 py-3 rounded-xl hover:bg-red-900/20 text-red-400 transition-colors">
                            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none"
                                stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4" />
                                <polyline points="16 17 21 12 16 7" />
                                <line x1="21" x2="9" y1="12" y2="12" />
                            </svg>
                            <span class="text-sm font-semibold">Logout</span>
                        </a>
                    </div>
                </aside>
            <?php endif; ?>

            <div
                class="<?php echo $u['role'] === 'admin' ? 'flex-grow transition-all duration-300' : 'w-full'; ?> flex flex-col min-w-0 bg-slate-50 overflow-hidden">
                <header
                    class="h-20 bg-white border-b border-slate-200 flex items-center justify-between px-8 flex-shrink-0 z-40 sticky top-0">
                    <div class="flex items-center gap-8">
                        <?php if ($u['role'] === 'voter'): ?>
                            <div class="flex items-center gap-3 pr-4 border-r border-slate-100">
                                <div
                                    class="h-10 w-10 rounded-full bg-white border border-slate-100 p-1.5 flex items-center justify-center shadow-sm">
                                    <img src="img/logo.png" alt="VoteWisely Logo" class="h-full w-auto object-contain">
                                </div>
                                <span class="text-xl font-black text-slate-800 tracking-tight">VoteWisely</span>
                            </div>
                            <nav class="hidden md:flex items-center gap-1">
                                <a href="voter_dashboard.php"
                                    class="px-5 py-2.5 rounded-2xl text-sm font-bold transition-all <?php echo basename($_SERVER['PHP_SELF']) == 'voter_dashboard.php' ? 'bg-blue-50 text-blue-600' : 'text-slate-500 hover:text-slate-800 hover:bg-slate-50'; ?>">Dashboard</a>
                                <a href="my_votes.php"
                                    class="px-5 py-2.5 rounded-2xl text-sm font-bold transition-all <?php echo basename($_SERVER['PHP_SELF']) == 'my_votes.php' ? 'bg-blue-50 text-blue-600' : 'text-slate-500 hover:text-slate-800 hover:bg-slate-50'; ?>">My
                                    History</a>
                                <a href="verify.php"
                                    class="px-5 py-2.5 rounded-2xl text-sm font-bold transition-all <?php echo basename($_SERVER['PHP_SELF']) == 'verify.php' ? 'bg-blue-50 text-blue-600' : 'text-slate-500 hover:text-slate-800 hover:bg-slate-50'; ?>">Verify Vote</a>
                            </nav>
                        <?php else: ?>
                            <h2 class="text-xl font-bold text-slate-800">
                                <?php echo isset($page_title) ? $page_title : 'Dashboard'; ?>
                            </h2>
                        <?php endif; ?>
                    </div>

                    <div class="flex items-center gap-5">
                        <!-- Notifications -->
                        <div class="relative group" id="notificationDropdown">
                            <?php
                            $notif_user_id = $u['id'];
                            if ($u['role'] === 'admin') {
                                $notifs = $mysqli->query("SELECT action, details, created_at FROM audit_logs ORDER BY created_at DESC LIMIT 5")->fetch_all(MYSQLI_ASSOC);
                            } else {
                                $notifs = $mysqli->query("SELECT action, details, created_at FROM audit_logs WHERE user_id = $notif_user_id ORDER BY created_at DESC LIMIT 5")->fetch_all(MYSQLI_ASSOC);
                            }
                            $has_notifs = count($notifs) > 0;
                            ?>
                            <button onclick="toggleDropdown('notifMenu')"
                                class="text-slate-400 hover:text-blue-600 transition-colors p-2.5 rounded-2xl hover:bg-slate-50 flex items-center justify-center relative">
                                <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none"
                                    stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9" />
                                    <path d="M10.3 21a1.94 1.94 0 0 0 3.4 0" />
                                </svg>
                                <?php if ($has_notifs): ?>
                                    <span class="absolute top-2.5 right-2.5 h-2 w-2 bg-blue-600 rounded-full border-2 border-white ring-2 ring-blue-100"></span>
                                <?php endif; ?>
                            </button>
                            <div id="notifMenu"
                                class="hidden absolute right-0 mt-4 w-80 bg-white rounded-[2rem] shadow-2xl border border-slate-100 overflow-hidden z-50">
                                <div class="p-5 bg-slate-50 border-b border-slate-100">
                                    <p class="text-[10px] font-black uppercase tracking-widest text-slate-800 text-center">
                                        Notifications Center</p>
                                </div>
                                <div class="max-h-[300px] overflow-y-auto custom-scrollbar">
                                    <?php if ($has_notifs): ?>
                                        <?php foreach ($notifs as $notif): ?>
                                            <div class="p-5 border-b border-slate-50 hover:bg-slate-50/80 transition-colors">
                                                <div class="flex justify-between items-start mb-1">
                                                    <p class="text-[10px] font-bold text-blue-600 uppercase"><?php echo h($notif['action']); ?></p>
                                                    <span class="text-[8px] font-bold text-slate-400"><?php echo date('M d, g:i A', strtotime($notif['created_at'])); ?></span>
                                                </div>
                                                <p class="text-xs font-semibold text-slate-600 leading-relaxed"><?php echo h($notif['details']); ?></p>
                                            </div>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <div class="p-8 text-center">
                                            <p class="text-xs font-semibold text-slate-400">No new notifications</p>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                <?php if ($u['role'] === 'admin'): ?>
                                    <a href="audit_logs.php"
                                        class="block p-5 text-[10px] font-black uppercase tracking-widest text-blue-600 text-center bg-white hover:bg-blue-50 transition-colors">View All Activities</a>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- User Profile -->
                        <div class="relative" id="userDropdown">
                            <button onclick="toggleDropdown('userMenu')"
                                class="flex items-center gap-3 p-1.5 pr-4 rounded-2xl hover:bg-slate-50 transition-all border border-transparent hover:border-slate-100 group">
                                <div
                                    class="h-9 w-9 rounded-xl bg-gradient-to-br from-blue-600 to-indigo-700 flex items-center justify-center font-black text-white text-xs shadow-lg shadow-blue-200 group-hover:scale-105 transition-transform">
                                    <?php echo strtoupper(substr($u['name'], 0, 1)); ?>
                                </div>
                                <div class="hidden sm:block text-left">
                                    <p
                                        class="text-[10px] font-black text-slate-400 uppercase tracking-widest leading-none mb-1">
                                        Welcome</p>
                                    <p class="text-sm font-black text-slate-800 uppercase tracking-tighter leading-none">
                                        <?php echo explode(' ', $u['name'])[0]; ?>
                                    </p>
                                </div>
                                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none"
                                    stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"
                                    class="text-slate-300 group-hover:text-slate-500 transition-colors">
                                    <path d="m6 9 6 6 6-6" />
                                </svg>
                            </button>
                            <div id="userMenu"
                                class="hidden absolute right-0 mt-4 w-64 bg-white rounded-[2.5rem] shadow-2xl border border-slate-100 overflow-hidden z-50">
                                <div class="p-8 text-center border-b border-slate-100 bg-slate-50/50">
                                    <div
                                        class="h-16 w-16 rounded-2xl bg-gradient-to-br from-blue-600 to-indigo-700 mx-auto flex items-center justify-center font-black text-white text-2xl shadow-xl shadow-blue-200 mb-4 rotate-3">
                                        <?php echo strtoupper(substr($u['name'], 0, 1)); ?>
                                    </div>
                                    <p class="text-sm font-black text-slate-800 uppercase tracking-tight">
                                        <?php echo h($u['name']); ?>
                                    </p>
                                    <p
                                        class="text-[10px] font-bold text-slate-400 mt-1.5 uppercase tracking-widest px-3 py-1 bg-slate-100 rounded-full inline-block">
                                        <?php echo h($u['role']); ?>
                                    </p>
                                </div>
                                <div class="p-3">
                                    <a href="profile.php"
                                        class="flex items-center gap-4 px-5 py-4 rounded-3xl hover:bg-blue-50 text-slate-600 hover:text-blue-600 font-bold text-sm transition-all tracking-tight capitalize">
                                        <div
                                            class="h-10 w-10 rounded-2xl bg-slate-50 flex items-center justify-center text-slate-400 group-hover:text-blue-600">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24"
                                                fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"
                                                stroke-linejoin="round">
                                                <path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2" />
                                                <circle cx="12" cy="7" r="4" />
                                            </svg>
                                        </div>
                                        My Profile
                                    </a>
                                    <a href="logout.php"
                                        class="flex items-center gap-4 px-5 py-4 rounded-3xl bg-red-50/50 text-red-600 font-bold text-sm transition-all tracking-tight capitalize group">
                                        <div
                                            class="h-10 w-10 rounded-2xl bg-white flex items-center justify-center text-red-600 shadow-sm group-hover:scale-110 transition-transform">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24"
                                                fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"
                                                stroke-linejoin="round">
                                                <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4" />
                                                <polyline points="16 17 21 12 16 7" />
                                                <line x1="21" x2="9" y1="12" y2="12" />
                                            </svg>
                                        </div>
                                        Sign Out
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>

                    <script>
                        function toggleDropdown(id) {
                            const el = document.getElementById(id);
                            const allMenus = ['notifMenu', 'userMenu'];
                            allMenus.forEach(menuId => {
                                if (menuId !== id) document.getElementById(menuId).classList.add('hidden');
                            });
                            el.classList.toggle('hidden');
                        }
                        window.onclick = function (event) {
                            if (!event.target.closest('#notificationDropdown') && !event.target.closest('#userDropdown')) {
                                document.getElementById('notifMenu') && document.getElementById('notifMenu').classList.add('hidden');
                                document.getElementById('userMenu') && document.getElementById('userMenu').classList.add('hidden');
                            }
                        }
                    </script>
                </header>
                <main class="p-8 flex-grow overflow-y-auto">
                <?php else: ?>
                    <nav class="bg-white border-b border-slate-200 h-20 flex items-center px-8 z-40 sticky top-0 shadow-sm">
                        <a href="index.php" class="text-2xl font-black text-slate-900 tracking-tight">VoteWisely</a>
                        <div class="ml-auto flex items-center gap-6">
                            <a href="login.php"
                                class="text-sm font-bold text-slate-600 hover:text-blue-600 uppercase tracking-widest">Login</a>
                            <a href="register.php"
                                class="rounded-2xl bg-blue-600 px-8 py-3 text-xs font-black text-white uppercase tracking-widest shadow-xl shadow-blue-200 hover:scale-105 active:scale-95 transition-all">Get
                                Started</a>
                        </div>
                    </nav>
                    <main class="flex-grow">
                    <?php endif; ?>
                <?php else: ?>
                    <main class="flex-grow h-full overflow-y-auto">
                    <?php endif; ?>