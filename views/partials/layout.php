<!DOCTYPE html>
<html lang="en" class="h-full bg-slate-50 dark:bg-slate-900">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $title ?? 'OptiTrack Pro' ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script>
        tailwind.config = { darkMode: 'class', theme: { extend: { fontFamily: { sans: ['Inter', 'sans-serif'] } } } }
    </script>
    <style type="text/tailwindcss">
        @layer utilities {
            .no-scrollbar::-webkit-scrollbar { display: none; }
            .no-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }
        }
    </style>
    <style>
        body { font-family: 'Inter', sans-serif; }
        ::-webkit-scrollbar { width: 4px; height: 4px; }
        ::-webkit-scrollbar-track { background: transparent; }
        ::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 4px; }
        .dark ::-webkit-scrollbar-thumb { background: #475569; }
        
        /* Fix for inline SVGs */
        .nav-icon svg { width: 1.25rem; height: 1.25rem; display: block; }
    </style>
</head>
<body class="h-full text-slate-800 dark:text-slate-200 antialiased flex overflow-hidden">

<?php
$base = BASE_URL;
$uri  = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
if ($base !== '' && strpos($uri, $base) === 0) {
    $uri = substr($uri, strlen($base));
}
if ($uri === '') $uri = '/';

$icons = [
    'dashboard'    => '<svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"></path></svg>',
    'projector'    => '<svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 10l4.553-2.276A1 1 0 0121 8.618v6.764a1 1 0 01-1.447.894L15 14M5 18h8a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z"></path></svg>',
    'monitor'      => '<svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path></svg>',
    'analytics'    => '<svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path></svg>',
    'reports'      => '<svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>',
    'alerts'       => '<svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>',
    'maintenance'  => '<svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>',
    'users'        => '<svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"></path></svg>',
    'automation'   => '<svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path></svg>',
    'settings'     => '<svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4"></path></svg>',
    'logs'         => '<svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path></svg>',
    'notif'        => '<svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"></path></svg>',
    'profile'      => '<svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5.121 17.804A13.937 13.937 0 0112 16c2.5 0 4.847.655 6.879 1.804M15 10a3 3 0 11-6 0 3 3 0 016 0zm6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>',
];
?>

    <!-- SIDEBAR -->
    <aside class="w-64 flex flex-col h-full bg-white dark:bg-slate-900 border-r border-slate-200/50 dark:border-slate-800/80 shadow-[4px_0_24px_rgba(0,0,0,0.02)] dark:shadow-[4px_0_24px_rgba(0,0,0,0.2)] z-20 relative transition-colors duration-300 flex-shrink-0">
        <!-- Logo Section -->
        <div class="h-20 flex items-center px-6 relative overflow-hidden">
            <!-- Subtle background accent -->
            <div class="absolute -top-10 -left-10 w-32 h-32 bg-blue-500/10 dark:bg-blue-500/5 rounded-full blur-2xl"></div>
            
            <div class="w-10 h-10 bg-gradient-to-br from-blue-600 to-indigo-600 rounded-xl flex items-center justify-center shadow-[0_4px_16px_rgba(37,99,235,0.3)] dark:shadow-[0_4px_24px_rgba(37,99,235,0.4)] border border-blue-400/20 mr-3 relative z-10">
                <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 10l4.553-2.276A1 1 0 0121 8.618v6.764a1 1 0 01-1.447.894L15 14M5 18h8a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z"></path></svg>
            </div>
            <div class="relative z-10 flex flex-col justify-center">
                <h1 class="font-extrabold text-xl text-slate-900 dark:text-white tracking-tight leading-none bg-clip-text text-transparent bg-gradient-to-r from-slate-900 to-slate-600 dark:from-white dark:to-slate-400">OptiTrack</h1>
                <span class="text-[10px] text-blue-600 dark:text-blue-400 font-bold tracking-[0.2em] uppercase mt-0.5 ml-0.5">Pro Edition</span>
            </div>
        </div>

        <!-- Navigation -->
        <nav class="flex-1 overflow-y-auto py-2 space-y-0.5 no-scrollbar scroll-smooth">
            <?php 
                $b = defined('BASE_URL') ? BASE_URL : '/projectors';
                $u = $uri;
                $activeClass = "text-blue-700 bg-blue-50/80 dark:bg-blue-900/20 dark:text-blue-400 shadow-[inset_0_1px_1px_rgba(255,255,255,0.8)] dark:shadow-none";
                $inactiveClass = "text-slate-500 hover:text-slate-800 dark:text-slate-400 dark:hover:text-slate-100 hover:bg-slate-50 dark:hover:bg-slate-800/50";
            ?>

            <!-- Dashboard -->
            <a href="<?= $b ?>/" class="flex items-center px-4 py-2.5 mx-3 mb-1 rounded-xl text-sm font-medium transition-all duration-300 <?= ($u === '/') ? $activeClass : $inactiveClass ?> relative group overflow-hidden">
                <div class="w-5 h-5 flex items-center justify-center mr-3 transition-transform duration-300 group-hover:scale-110 <?= ($u === '/') ? 'text-blue-600 dark:text-blue-400' : 'text-slate-400 group-hover:text-blue-500 dark:text-slate-500' ?> nav-icon"><?= $icons['dashboard'] ?></div>Dashboard
            </a>

            <!-- Projectors -->
            <a href="<?= $b ?>/projectors/list" class="flex items-center px-4 py-2.5 mx-3 mb-1 rounded-xl text-sm font-medium transition-all duration-300 <?= (strpos($u, '/projectors') === 0) ? $activeClass : $inactiveClass ?> relative group overflow-hidden">
                <div class="w-5 h-5 flex items-center justify-center mr-3 transition-transform duration-300 group-hover:scale-110 <?= (strpos($u, '/projectors') === 0) ? 'text-blue-600 dark:text-blue-400' : 'text-slate-400 group-hover:text-blue-500 dark:text-slate-500' ?> nav-icon"><?= $icons['projector'] ?></div>Projectors
            </a>

            <!-- Live Monitor -->
            <a href="<?= $b ?>/monitor" class="flex items-center px-4 py-2.5 mx-3 mb-1 rounded-xl text-sm font-medium transition-all duration-300 <?= (strpos($u, '/monitor') === 0) ? $activeClass : $inactiveClass ?> relative group overflow-hidden">
                <div class="w-5 h-5 flex items-center justify-center mr-3 transition-transform duration-300 group-hover:scale-110 <?= (strpos($u, '/monitor') === 0) ? 'text-blue-600 dark:text-blue-400' : 'text-slate-400 group-hover:text-blue-500 dark:text-slate-500' ?> nav-icon"><?= $icons['monitor'] ?></div>Live Monitor
            </a>

            <div class="px-5 pt-5 pb-2 text-[10px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-[0.2em]">Insights</div>
            
            <!-- Analytics -->
            <a href="<?= $b ?>/analytics" class="flex items-center px-4 py-2.5 mx-3 mb-1 rounded-xl text-sm font-medium transition-all duration-300 <?= (strpos($u, '/analytics') === 0) ? $activeClass : $inactiveClass ?> relative group overflow-hidden">
                <div class="w-5 h-5 flex items-center justify-center mr-3 transition-transform duration-300 group-hover:scale-110 <?= (strpos($u, '/analytics') === 0) ? 'text-blue-600 dark:text-blue-400' : 'text-slate-400 group-hover:text-blue-500 dark:text-slate-500' ?> nav-icon"><?= $icons['analytics'] ?></div>Analytics
            </a>

            <!-- Reports -->
            <a href="<?= $b ?>/reports" class="flex items-center px-4 py-2.5 mx-3 mb-1 rounded-xl text-sm font-medium transition-all duration-300 <?= (strpos($u, '/reports') === 0) ? $activeClass : $inactiveClass ?> relative group overflow-hidden">
                <div class="w-5 h-5 flex items-center justify-center mr-3 transition-transform duration-300 group-hover:scale-110 <?= (strpos($u, '/reports') === 0) ? 'text-blue-600 dark:text-blue-400' : 'text-slate-400 group-hover:text-blue-500 dark:text-slate-500' ?> nav-icon"><?= $icons['reports'] ?></div>Reports
            </a>

            <!-- Alerts -->
            <div class="relative group mx-3 mb-1">
                <a href="<?= $b ?>/alerts" class="flex items-center px-4 py-2.5 rounded-xl text-sm font-medium transition-all duration-300 <?= (strpos($u, '/alerts') === 0) ? $activeClass : $inactiveClass ?> relative overflow-hidden">
                    <div class="w-5 h-5 flex items-center justify-center mr-3 transition-transform duration-300 group-hover:scale-110 <?= (strpos($u, '/alerts') === 0) ? 'text-blue-600 dark:text-blue-400' : 'text-slate-400 group-hover:text-blue-500 dark:text-slate-500' ?> nav-icon"><?= $icons['alerts'] ?></div>Alerts
                </a>
                <span id="sidebar-alert-badge" class="absolute right-3 top-1/2 -translate-y-1/2 flex h-2 w-2 hidden">
                    <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-red-400 opacity-75"></span>
                    <span class="relative inline-flex rounded-full h-2 w-2 bg-red-500"></span>
                </span>
            </div>

            <div class="px-5 pt-5 pb-2 text-[10px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-[0.2em]">Management</div>
            
            <!-- Maintenance -->
            <a href="<?= $b ?>/maintenance" class="flex items-center px-4 py-2.5 mx-3 mb-1 rounded-xl text-sm font-medium transition-all duration-300 <?= (strpos($u, '/maintenance') === 0) ? $activeClass : $inactiveClass ?> relative group overflow-hidden">
                <div class="w-5 h-5 flex items-center justify-center mr-3 transition-transform duration-300 group-hover:scale-110 <?= (strpos($u, '/maintenance') === 0) ? 'text-blue-600 dark:text-blue-400' : 'text-slate-400 group-hover:text-blue-500 dark:text-slate-500' ?> nav-icon"><?= $icons['maintenance'] ?></div>Maintenance
            </a>

            <!-- Users -->
            <a href="<?= $b ?>/users" class="flex items-center px-4 py-2.5 mx-3 mb-1 rounded-xl text-sm font-medium transition-all duration-300 <?= (strpos($u, '/users') === 0) ? $activeClass : $inactiveClass ?> relative group overflow-hidden">
                <div class="w-5 h-5 flex items-center justify-center mr-3 transition-transform duration-300 group-hover:scale-110 <?= (strpos($u, '/users') === 0) ? 'text-blue-600 dark:text-blue-400' : 'text-slate-400 group-hover:text-blue-500 dark:text-slate-500' ?> nav-icon"><?= $icons['users'] ?></div>Users
            </a>

            <!-- Automation -->
            <a href="<?= $b ?>/automation" class="flex items-center px-4 py-2.5 mx-3 mb-1 rounded-xl text-sm font-medium transition-all duration-300 <?= (strpos($u, '/automation') === 0) ? $activeClass : $inactiveClass ?> relative group overflow-hidden">
                <div class="w-5 h-5 flex items-center justify-center mr-3 transition-transform duration-300 group-hover:scale-110 <?= (strpos($u, '/automation') === 0) ? 'text-blue-600 dark:text-blue-400' : 'text-slate-400 group-hover:text-blue-500 dark:text-slate-500' ?> nav-icon"><?= $icons['automation'] ?></div>Automation
            </a>

            <div class="px-5 pt-5 pb-2 text-[10px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-[0.2em]">System</div>
            
            <!-- Settings -->
            <a href="<?= $b ?>/settings" class="flex items-center px-4 py-2.5 mx-3 mb-1 rounded-xl text-sm font-medium transition-all duration-300 <?= (strpos($u, '/settings') === 0) ? $activeClass : $inactiveClass ?> relative group overflow-hidden">
                <div class="w-5 h-5 flex items-center justify-center mr-3 transition-transform duration-300 group-hover:scale-110 <?= (strpos($u, '/settings') === 0) ? 'text-blue-600 dark:text-blue-400' : 'text-slate-400 group-hover:text-blue-500 dark:text-slate-500' ?> nav-icon"><?= $icons['settings'] ?></div>Settings
            </a>

            <!-- Logs -->
            <a href="<?= $b ?>/logs/activity" class="flex items-center px-4 py-2.5 mx-3 mb-1 rounded-xl text-sm font-medium transition-all duration-300 <?= (strpos($u, '/logs') === 0) ? $activeClass : $inactiveClass ?> relative group overflow-hidden">
                <div class="w-5 h-5 flex items-center justify-center mr-3 transition-transform duration-300 group-hover:scale-110 <?= (strpos($u, '/logs') === 0) ? 'text-blue-600 dark:text-blue-400' : 'text-slate-400 group-hover:text-blue-500 dark:text-slate-500' ?> nav-icon"><?= $icons['logs'] ?></div>Logs
            </a>

            <!-- Notifications -->
            <a href="<?= $b ?>/notifications" class="flex items-center px-4 py-2.5 mx-3 mb-1 rounded-xl text-sm font-medium transition-all duration-300 <?= (strpos($u, '/notifications') === 0) ? $activeClass : $inactiveClass ?> relative group overflow-hidden">
                <div class="w-5 h-5 flex items-center justify-center mr-3 transition-transform duration-300 group-hover:scale-110 <?= (strpos($u, '/notifications') === 0) ? 'text-blue-600 dark:text-blue-400' : 'text-slate-400 group-hover:text-blue-500 dark:text-slate-500' ?> nav-icon"><?= $icons['notif'] ?></div>Notifications
            </a>
        </nav>

        <!-- User Profile Card -->
        <div class="p-4 mx-3 mb-4 mt-2 overflow-hidden relative">
            <div class="absolute inset-0 bg-slate-50 dark:bg-slate-800/60 rounded-2xl border border-slate-200/50 dark:border-slate-700/50 z-0 pointer-events-none transition-colors"></div>
            
            <div class="relative z-10 flex items-center group">
                <a href="<?= $base ?>/profile" class="flex-1 min-w-0 flex items-center py-1">
                    <div class="w-9 h-9 rounded-full bg-gradient-to-br from-blue-500 to-indigo-600 flex items-center justify-center text-white font-bold text-sm flex-shrink-0 shadow shadow-blue-500/20 group-hover:scale-105 transition-transform duration-300">
                        <?= strtoupper(substr($user['username'] ?? 'U', 0, 1)) ?>
                    </div>
                    <div class="ml-3 flex-1 min-w-0">
                        <p class="text-[13px] font-semibold text-slate-900 dark:text-white truncate transition-colors group-hover:text-blue-600 dark:group-hover:text-blue-400"><?= htmlspecialchars($user['username'] ?? 'User') ?></p>
                        <p class="text-[11px] <?= ($user['role'] ?? '') === 'Admin' ? 'text-blue-600 dark:text-blue-400 font-medium' : 'text-slate-500 dark:text-slate-400' ?> truncate"><?= htmlspecialchars($user['role'] ?? 'Viewer') ?></p>
                    </div>
                </a>
                
                <form action="<?= $base ?>/logout" method="POST" class="ml-1 flex-shrink-0">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token ?? '') ?>">
                    <button type="submit" class="p-2 text-slate-400 hover:text-red-500 hover:bg-red-50 dark:hover:bg-red-500/10 rounded-xl transition-all duration-300" title="Logout">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path></svg>
                    </button>
                </form>
            </div>
        </div>
    </aside>

    <!-- MAIN AREA -->
    <div class="flex-1 flex flex-col min-w-0 bg-slate-50 dark:bg-slate-900 transition-colors duration-300">
        <!-- TOP BAR -->
        <header class="h-16 flex items-center justify-between px-6 bg-white dark:bg-slate-800 border-b border-slate-200 dark:border-slate-700 shadow-sm z-10 gap-4">
            <div class="flex-1 max-w-md">
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                        <svg class="h-4 w-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                    </div>
                    <input type="text" placeholder="Search projectors, rooms..." class="block w-full pl-9 pr-3 py-2 border border-slate-200 dark:border-slate-600 rounded-lg text-sm bg-slate-50 dark:bg-slate-700/50 text-slate-900 dark:text-slate-100 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-500 transition-all">
                </div>
            </div>
            <div class="flex items-center gap-1">
                <button id="theme-toggle" class="p-2 text-slate-400 hover:text-slate-600 dark:hover:text-slate-300 rounded-lg hover:bg-slate-100 dark:hover:bg-slate-700 transition-colors">
                    <svg id="icon-dark" class="w-5 h-5 hidden" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"></path></svg>
                    <svg id="icon-light" class="w-5 h-5 hidden" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z"></path></svg>
                </button>
                <a href="<?= $base ?>/notifications" class="p-2 text-slate-400 hover:text-slate-600 dark:hover:text-slate-300 rounded-lg hover:bg-slate-100 dark:hover:bg-slate-700 transition-colors relative">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"></path></svg>
                    <span id="notif-indicator" class="absolute top-1.5 right-1.5 block h-2 w-2 rounded-full bg-red-500 hidden"></span>
                </a>
                <a href="<?= $base ?>/admin/system" class="p-2 text-slate-400 hover:text-slate-600 dark:hover:text-slate-300 rounded-lg hover:bg-slate-100 dark:hover:bg-slate-700 transition-colors" title="Admin">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"></path></svg>
                </a>
            </div>
        </header>

        <main class="flex-1 overflow-auto">
            <div class="p-6 md:p-8 h-full">
                <?= $content ?? '' ?>
            </div>
        </main>
    </div>

<script>
    // Theme
    if (localStorage.theme === 'dark' || (!('theme' in localStorage) && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
        document.documentElement.classList.add('dark');
        document.getElementById('icon-light').classList.remove('hidden');
    } else {
        document.getElementById('icon-dark').classList.remove('hidden');
    }
    document.getElementById('theme-toggle').addEventListener('click', function () {
        document.getElementById('icon-dark').classList.toggle('hidden');
        document.getElementById('icon-light').classList.toggle('hidden');
        if (document.documentElement.classList.contains('dark')) {
            document.documentElement.classList.remove('dark');
            localStorage.theme = 'light';
        } else {
            document.documentElement.classList.add('dark');
            localStorage.theme = 'dark';
        }
    });
    // Check unread alerts/notifications badge
    fetch('<?= $base ?>/api/alerts/unread')
        .then(r => r.json())
        .then(d => { if (d.count > 0) document.getElementById('notif-indicator').classList.remove('hidden'); })
        .catch(() => {});
</script>
<!-- Global UI Modal (Replacement for alert/confirm) -->
<div id="globalModal" class="fixed inset-0 z-[100] hidden" aria-labelledby="modal-title" role="dialog" aria-modal="true">
    <div class="fixed inset-0 bg-slate-900/50 backdrop-blur-sm transition-opacity opacity-0" id="globalModalOverlay"></div>
    <div class="fixed inset-0 z-10 w-screen overflow-y-auto">
        <div class="flex min-h-full items-end justify-center p-4 text-center sm:items-center sm:p-0">
            <div id="globalModalPanel" class="relative transform overflow-hidden rounded-xl bg-white dark:bg-slate-800 text-left shadow-2xl transition-all sm:my-8 sm:w-full sm:max-w-lg opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95 border border-slate-200 dark:border-slate-700">
                <div class="bg-white dark:bg-slate-800 px-4 pb-4 pt-5 sm:p-6 sm:pb-4">
                    <div class="sm:flex sm:items-start">
                        <div id="globalModalIconBox" class="mx-auto flex h-12 w-12 shrink-0 items-center justify-center rounded-full bg-blue-100 dark:bg-blue-900/30 sm:mx-0 sm:h-10 sm:w-10">
                            <svg id="globalModalIcon" class="h-6 w-6 text-blue-600 dark:text-blue-400" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M11.25 11.25l.041-.02a.75.75 0 011.063.852l-.708 2.836a.75.75 0 001.063.853l.041-.021M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-9-3.75h.008v.008H12V8.25z" />
                            </svg>
                        </div>
                        <div class="mt-3 text-center sm:ml-4 sm:mt-0 sm:text-left">
                            <h3 class="text-base font-semibold leading-6 text-slate-900 dark:text-white" id="globalModalTitle">Confirm Action</h3>
                            <div class="mt-2 text-sm text-slate-500 dark:text-slate-400" id="globalModalMessage">Are you sure you want to proceed?</div>
                        </div>
                    </div>
                </div>
                <div class="bg-slate-50 dark:bg-slate-800/50 px-4 py-3 sm:flex sm:flex-row-reverse sm:px-6 border-t border-slate-100 dark:border-slate-700">
                    <button type="button" id="globalModalConfirm" class="inline-flex w-full justify-center rounded-lg bg-blue-600 px-3 py-2 text-sm font-semibold text-white shadow-sm hover:bg-blue-500 sm:ml-3 sm:w-auto transition-colors">Confirm</button>
                    <button type="button" id="globalModalCancel" class="mt-3 inline-flex w-full justify-center rounded-lg bg-white dark:bg-slate-700 px-3 py-2 text-sm font-semibold text-slate-900 dark:text-slate-200 shadow-sm ring-1 ring-inset ring-slate-300 dark:ring-slate-600 hover:bg-slate-50 dark:hover:bg-slate-600 sm:mt-0 sm:w-auto transition-colors">Cancel</button>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
window.uiConfirm = function(message, title = "Confirm Action", isAlert = false, color = "blue", confirmText = "Confirm") {
    return new Promise((resolve) => {
        const modal = document.getElementById('globalModal');
        const overlay = document.getElementById('globalModalOverlay');
        const panel = document.getElementById('globalModalPanel');
        const titleEl = document.getElementById('globalModalTitle');
        const msgEl = document.getElementById('globalModalMessage');
        const iconBoxEl = document.getElementById('globalModalIconBox');
        const iconEl = document.getElementById('globalModalIcon');
        const btnConfirm = document.getElementById('globalModalConfirm');
        const btnCancel = document.getElementById('globalModalCancel');

        titleEl.textContent = title;
        msgEl.textContent = message;
        btnConfirm.textContent = confirmText;
        
        if (isAlert) {
            btnCancel.style.display = 'none';
            btnConfirm.textContent = 'OK';
        } else {
            btnCancel.style.display = '';
        }

        const colors = {
            blue: { box: 'bg-blue-100 dark:bg-blue-900/30', text: 'text-blue-600 dark:text-blue-400', btn: 'bg-blue-600 hover:bg-blue-500' },
            red: { box: 'bg-red-100 dark:bg-red-900/30', text: 'text-red-600 dark:text-red-400', btn: 'bg-red-600 hover:bg-red-500' }
        };
        const c = colors[color] || colors.blue;
        iconBoxEl.className = `mx-auto flex h-12 w-12 shrink-0 items-center justify-center rounded-full sm:mx-0 sm:h-10 sm:w-10 ${c.box}`;
        iconEl.className = `h-6 w-6 ${c.text}`;
        btnConfirm.className = `inline-flex w-full justify-center rounded-lg px-3 py-2 text-sm font-semibold text-white shadow-sm sm:ml-3 sm:w-auto transition-colors ${c.btn}`;

        modal.classList.remove('hidden');
        setTimeout(() => {
            overlay.classList.remove('opacity-0'); overlay.classList.add('opacity-100');
            panel.classList.remove('opacity-0', 'translate-y-4', 'sm:translate-y-0', 'sm:scale-95');
            panel.classList.add('opacity-100', 'translate-y-0', 'sm:scale-100');
        }, 10);

        function close(result) {
            overlay.classList.remove('opacity-100'); overlay.classList.add('opacity-0');
            panel.classList.remove('opacity-100', 'translate-y-0', 'sm:scale-100');
            panel.classList.add('opacity-0', 'translate-y-4', 'sm:translate-y-0', 'sm:scale-95');
            setTimeout(() => { modal.classList.add('hidden'); resolve(result); }, 200);
        }

        btnConfirm.onclick = () => close(true);
        btnCancel.onclick = () => close(false);
    });
};
</script>
</body>
</html>
