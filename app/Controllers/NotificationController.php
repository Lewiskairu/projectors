<?php
// app/Controllers/NotificationController.php

class NotificationController extends BaseController {

    public function index(): void {
        Auth::check();
        $db   = Database::getConnection();
        $stmt = $db->prepare(
            "SELECT * FROM notifications
             WHERE user_id = ? OR user_id IS NULL
             ORDER BY created_at DESC
             LIMIT 50"
        );
        $stmt->execute([$_SESSION['user_id']]);
        $notifications = $stmt->fetchAll();

        // Mark all as read on page visit
        $db->prepare(
            "UPDATE notifications SET is_read = 1 WHERE user_id = ?"
        )->execute([$_SESSION['user_id']]);

        $this->view('notifications/index', [
            'title'         => 'Notifications',
            'notifications' => $notifications,
            'user'          => Auth::user(),
            'csrf_token'    => $this->getCsrfToken(),
        ]);
    }

    public function markRead(array $params): void {
        Auth::check();
        $this->verifyCsrf();

        $db = Database::getConnection();
        $db->prepare("UPDATE notifications SET is_read = 1 WHERE id = ?")->execute([$params['id']]);
        $this->json(['status' => 'success']);
    }

    public function markAllRead(): void {
        Auth::check();
        $this->verifyCsrf();

        $db = Database::getConnection();
        $db->prepare(
            "UPDATE notifications SET is_read = 1 WHERE user_id = ?"
        )->execute([$_SESSION['user_id']]);
        $this->json(['status' => 'success']);
    }
}