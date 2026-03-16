<!DOCTYPE html>
<html lang="en" class="h-full bg-slate-900">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password - OptiTrack Pro</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; }
        .glass { background: rgba(30,41,59,0.80); backdrop-filter: blur(12px); border: 1px solid rgba(255,255,255,0.08); }
    </style>
</head>
<body class="flex items-center justify-center min-h-screen bg-slate-900 text-slate-200">

    <div class="glass p-8 rounded-2xl shadow-2xl w-full max-w-md">
        <div class="text-center mb-7">
            <div class="w-12 h-12 bg-green-600 rounded-xl mx-auto flex items-center justify-center mb-4 shadow-xl shadow-green-500/30">
                <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"></path>
                </svg>
            </div>
            <h1 class="text-2xl font-bold text-white">Reset Password</h1>
            <p class="text-sm text-slate-400 mt-1">Set a new password for your account.</p>
        </div>

        <?php if (!empty($error)): ?>
            <div class="bg-red-500/20 border border-red-500/40 text-red-300 px-4 py-2.5 rounded-lg mb-4 text-sm"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <?php $base = defined('BASE_URL') ? BASE_URL : ''; ?>
        <form action="<?= $base ?>/reset-password" method="POST" class="space-y-4">

            <!-- CSRF token — required by AuthController::resetPassword() -->
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token ?? '') ?>">

            <!-- Reset token from the email link -->
            <input type="hidden" name="token" value="<?= htmlspecialchars($token ?? '') ?>">

            <div>
                <label class="block text-xs font-medium text-slate-400 mb-1.5">New Password</label>
                <input type="password" name="password" required
                    class="w-full px-3.5 py-2.5 bg-slate-800/60 border border-slate-600 rounded-lg text-white focus:outline-none focus:ring-2 focus:ring-green-500 text-sm"
                    placeholder="Minimum 8 characters">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-400 mb-1.5">Confirm Password</label>
                <input type="password" name="password2" required
                    class="w-full px-3.5 py-2.5 bg-slate-800/60 border border-slate-600 rounded-lg text-white focus:outline-none focus:ring-2 focus:ring-green-500 text-sm"
                    placeholder="Repeat password">
            </div>

            <button type="submit"
                class="w-full bg-green-600 hover:bg-green-500 text-white font-semibold py-2.5 rounded-lg shadow-lg shadow-green-500/20 transition-all text-sm">
                Reset Password
            </button>
        </form>
    </div>
</body>
</html>