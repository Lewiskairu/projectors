<!DOCTYPE html>
<html lang="en" class="h-full bg-slate-900">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>2FA Verification - OptiTrack Pro</title>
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
            <div class="w-12 h-12 bg-indigo-600 rounded-xl mx-auto flex items-center justify-center mb-4 shadow-xl shadow-indigo-500/30">
                <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path>
                </svg>
            </div>
            <h1 class="text-2xl font-bold text-white">Two-Factor Auth</h1>
            <p class="text-sm text-slate-400 mt-1">Enter the 6-digit code from your authenticator app.</p>
        </div>

        <?php if (!empty($error)): ?>
            <div class="bg-red-500/20 border border-red-500/40 text-red-300 px-4 py-2.5 rounded-lg mb-4 text-sm"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <?php $base = defined('BASE_URL') ? BASE_URL : ''; ?>
        <form action="<?= $base ?>/2fa" method="POST" class="space-y-4">

            <!-- CSRF token — required by AuthController::verify2FA() -->
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token ?? '') ?>">

            <div>
                <input type="text" name="code" required maxlength="6" inputmode="numeric" pattern="[0-9]{6}"
                    class="w-full px-3.5 py-3 bg-slate-800/60 border border-slate-600 rounded-lg text-white font-mono text-center tracking-[0.5em] text-xl focus:outline-none focus:ring-2 focus:ring-indigo-500"
                    placeholder="000000" autocomplete="one-time-code">
            </div>

            <button type="submit"
                class="w-full bg-indigo-600 hover:bg-indigo-500 text-white font-semibold py-2.5 rounded-lg shadow-lg shadow-indigo-500/20 transition-all text-sm mt-2">
                Verify &amp; Login
            </button>
        </form>

        <p class="text-center mt-5 text-sm text-slate-500">
            <a href="<?= $base ?>/logout" class="text-slate-400 hover:text-white">Cancel login</a>
        </p>
    </div>
</body>
</html>