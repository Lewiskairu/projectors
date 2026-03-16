<?php
// Simple 404 page
http_response_code(404);
?><!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>404 - Page Not Found</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
    <style>body { font-family: 'Inter', sans-serif; }</style>
</head>
<body class="bg-slate-900 min-h-screen flex items-center justify-center">
    <div class="text-center">
        <h1 class="text-8xl font-bold text-blue-500 mb-4">404</h1>
        <p class="text-2xl font-semibold text-white mb-2">Page Not Found</p>
        <p class="text-slate-400 mb-8">The page you're looking for doesn't exist.</p>
        <a href="<?= defined('BASE_URL') ? BASE_URL : '/projectors' ?>/" 
           class="px-6 py-3 bg-blue-600 hover:bg-blue-700 text-white rounded-xl font-medium transition-colors">
            Go to Dashboard
        </a>
    </div>
</body>
</html>
