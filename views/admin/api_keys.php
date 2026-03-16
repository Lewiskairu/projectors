<?php
ob_start();
?>
<div class="max-w-xl mx-auto">
    <div class="mb-6 text-center"><h1 class="text-2xl font-bold text-slate-900 dark:text-white">API Keys</h1><p class="text-sm text-slate-500 mt-1">REST API access credentials for integrations.</p></div>
    <div class="bg-white dark:bg-slate-800 rounded-xl shadow-sm border border-slate-200 dark:border-slate-700 p-6">
        <div class="bg-amber-50 dark:bg-amber-900/20 border border-amber-200 dark:border-amber-700 p-4 rounded-lg text-amber-800 dark:text-amber-400 text-sm mb-6">
            <strong>Note:</strong> API key management is currently handled via session-based authentication. All REST endpoints under <code>/api/</code> require an active session login.
        </div>
        <div class="space-y-4">
            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-400 mb-2">Current API Base URL</label>
                <div class="flex items-center gap-2">
                    <code class="flex-1 px-4 py-2.5 bg-slate-50 dark:bg-slate-900 border border-slate-300 dark:border-slate-600 rounded-lg text-xs font-mono text-slate-700 dark:text-slate-300">
                        <?= htmlspecialchars($_ENV['APP_URL'] ?? 'http://localhost/projectors') ?>/api/
                    </code>
                    <button onclick="navigator.clipboard.writeText(this.previousElementSibling.textContent.trim())" class="px-3 py-2.5 text-xs bg-slate-100 dark:bg-slate-700 border border-slate-200 dark:border-slate-600 rounded-lg text-slate-600 dark:text-slate-300 hover:bg-slate-200 transition-colors">Copy</button>
                </div>
            </div>
            <div class="border-t border-slate-200 dark:border-slate-700 pt-4">
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-400 mb-3">Available Endpoints</label>
                <div class="space-y-2 font-mono text-xs text-slate-600 dark:text-slate-400">
                    <div class="flex gap-3"><span class="text-green-600 dark:text-green-400 w-12">GET</span><span>/api/projectors/status</span></div>
                    <div class="flex gap-3"><span class="text-blue-600 dark:text-blue-400 w-12">POST</span><span>/api/projectors/{id}/power</span></div>
                    <div class="flex gap-3"><span class="text-green-600 dark:text-green-400 w-12">GET</span><span>/api/analytics/data</span></div>
                    <div class="flex gap-3"><span class="text-green-600 dark:text-green-400 w-12">GET</span><span>/api/alerts/unread</span></div>
                </div>
            </div>
        </div>
    </div>
</div>
<?php $content = ob_get_clean(); require __DIR__ . '/../partials/layout.php'; ?>
