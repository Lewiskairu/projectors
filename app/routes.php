<?php



$router->get('/login',            ['AuthController', 'showLogin']);
$router->post('/login',           ['AuthController', 'login']);
$router->get('/register',         ['AuthController', 'showRegister']);
$router->post('/register',        ['AuthController', 'register']);
$router->get('/forgot-password',  ['AuthController', 'showForgotPassword']);
$router->post('/forgot-password', ['AuthController', 'forgotPassword']);
$router->get('/reset-password',   ['AuthController', 'showResetPassword']);
$router->post('/reset-password',  ['AuthController', 'resetPassword']);
$router->get('/2fa',              ['AuthController', 'show2FA']);
$router->post('/2fa',             ['AuthController', 'verify2FA']);
// Logout is POST to prevent CSRF-based forced logouts via a crafted <a> link.
// Update sidebar logout links to a small <form method="POST"> with a csrf_token field.
$router->post('/logout',          ['AuthController', 'logout']);
$router->get('/logout',           ['AuthController', 'logout']); // fallback during transition

// ─── DASHBOARD ───────────────────────────────────────────────
$router->get('/',          ['DashboardController', 'index']);
$router->get('/dashboard', ['DashboardController', 'index']);

// ─── PROJECTORS ──────────────────────────────────────────────
$router->get('/projectors',             ['ProjectorController', 'index']);
$router->get('/projectors/list',        ['ProjectorController', 'index']);
$router->get('/projectors/add',         ['ProjectorController', 'create']);
$router->post('/projectors/add',        ['ProjectorController', 'store']);
$router->get('/projectors/{id}',        ['ProjectorController', 'show']);
$router->get('/projectors/{id}/detail', ['ProjectorController', 'show']);
$router->get('/projectors/{id}/edit',   ['ProjectorController', 'edit']);
$router->post('/projectors/{id}/edit',  ['ProjectorController', 'update']);
$router->post('/projectors/{id}/delete',['ProjectorController', 'destroy']);

// PJLink hardware controls — all POST, all CSRF-verified
$router->post('/projectors/{id}/power-on',     ['ProjectorController', 'powerOn']);
$router->post('/projectors/{id}/power-off',    ['ProjectorController', 'powerOff']);
$router->post('/projectors/{id}/switch-input', ['ProjectorController', 'switchInput']);
$router->post('/projectors/{id}/raw',          ['ProjectorController', 'rawCommand']);
$router->post('/projectors/{id}/poll',         ['ProjectorController', 'pollStatus']);
$router->get('/projectors/{id}/info',          ['ProjectorController', 'hardwareInfo']);

// ─── LIVE MONITOR ─────────────────────────────────────────────
$router->get('/monitor', ['MonitorController', 'index']);

// ─── ALERTS ──────────────────────────────────────────────────
$router->get('/alerts',              ['AlertController', 'index']);
$router->get('/alerts/settings',     ['AlertController', 'settings']);
$router->post('/alerts/settings',    ['AlertController', 'saveSettings']); // FIX: was missing
$router->post('/alerts/{id}/resolve',['AlertController', 'resolve']);

// ─── ANALYTICS ───────────────────────────────────────────────
$router->get('/analytics', ['AnalyticsController', 'index']);

// ─── REPORTS ─────────────────────────────────────────────────
$router->get('/reports',           ['ReportController', 'index']);
$router->get('/reports/generate',  ['ReportController', 'generate']);
$router->post('/reports/generate', ['ReportController', 'store']);    // FIX: was missing
$router->get('/reports/export',    ['ReportController', 'export']);

// ─── MAINTENANCE ─────────────────────────────────────────────
$router->get('/maintenance',               ['MaintenanceController', 'index']);
$router->get('/maintenance/add',           ['MaintenanceController', 'create']);
$router->post('/maintenance/add',          ['MaintenanceController', 'store']);
$router->get('/maintenance/{id}/edit',     ['MaintenanceController', 'edit']);
$router->post('/maintenance/{id}/edit',    ['MaintenanceController', 'update']);
$router->post('/maintenance/{id}/delete',  ['MaintenanceController', 'destroy']);

// ─── USERS ───────────────────────────────────────────────────
$router->get('/users',               ['UserController', 'index']);
$router->get('/users/add',           ['UserController', 'create']);
$router->post('/users/add',          ['UserController', 'store']);
$router->get('/users/{id}/edit',     ['UserController', 'edit']);
$router->post('/users/{id}/edit',    ['UserController', 'update']);
$router->post('/users/{id}/delete',  ['UserController', 'destroy']);

// ─── SETTINGS ────────────────────────────────────────────────
$router->get('/settings',               ['SettingsController', 'index']);
$router->post('/settings',              ['SettingsController', 'save']);
$router->get('/settings/network',       ['SettingsController', 'network']);
$router->post('/settings/network',      ['SettingsController', 'saveNetwork']);
$router->get('/settings/automation',    ['SettingsController', 'automation']);
$router->post('/settings/automation',   ['SettingsController', 'saveAutomation']);
$router->get('/settings/email',         ['SettingsController', 'email']);
$router->post('/settings/email',        ['SettingsController', 'saveEmail']);

// ─── AUTOMATION ──────────────────────────────────────────────
$router->get('/automation',  ['AutomationController', 'index']);
$router->post('/automation', ['AutomationController', 'save']);  // FIX: was missing

// ─── LOGS ────────────────────────────────────────────────────
$router->get('/logs/activity', ['LogController', 'activity']);
$router->get('/logs/devices',  ['LogController', 'devices']);
$router->get('/logs/login',    ['LogController', 'login']);

// ─── NOTIFICATIONS ───────────────────────────────────────────
$router->get('/notifications',               ['NotificationController', 'index']);
$router->post('/notifications/{id}/read',    ['NotificationController', 'markRead']);
$router->post('/notifications/read-all',     ['NotificationController', 'markAllRead']);

// ─── PROFILE ─────────────────────────────────────────────────
$router->get('/profile',            ['ProfileController', 'index']);
$router->post('/profile',           ['ProfileController', 'update']);
$router->get('/profile/password',   ['ProfileController', 'showPassword']);
$router->post('/profile/password',  ['ProfileController', 'changePassword']);

// ─── ADMIN ───────────────────────────────────────────────────
$router->get('/admin/system',    ['AdminController', 'system']);
$router->get('/admin/server',    ['AdminController', 'server']);
$router->get('/admin/api-keys',  ['AdminController', 'apiKeys']);
$router->post('/admin/api-keys', ['AdminController', 'saveApiKey']); // FIX: was missing

// ─── API (AJAX) ───────────────────────────────────────────────
$router->get('/api/projectors/status',       ['ApiController', 'projectorStatus']);
$router->post('/api/projectors/poll-all',    ['ApiController', 'pollAllProjectors']);
$router->post('/api/projectors/{id}/power',  ['ApiController', 'projectorPower']);
$router->get('/api/analytics/data',          ['ApiController', 'analyticsData']);  // FIX: method now exists
$router->get('/api/alerts/unread',           ['ApiController', 'unreadAlerts']);