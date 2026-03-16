<?php
// app/Controllers/NotificationController.php

class NotificationController extends BaseController {

    public function index() {
        Auth::check();
        $db = Database::getConnection();
        $stmt = $db->prepare("SELECT * FROM notifications WHERE user_id = ? OR user_id IS NULL ORDER BY created_at DESC LIMIT 50");
        $stmt->execute([$_SESSION['user_id']]);
        $notifications = $stmt->fetchAll();
        // Mark all as read
        $db->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ?")->execute([$_SESSION['user_id']]);
        $this->view('notifications/index', ['title' => 'Notifications', 'notifications' => $notifications, 'user' => Auth::user()]);
    }

    public function markRead($params) {
        Auth::check();
        $db = Database::getConnection();
        $db->prepare("UPDATE notifications SET is_read = 1 WHERE id = ?")->execute([$params['id']]);
        $this->json(['status' => 'success']);
    }

    public function markAllRead() {
        Auth::check();
        $db = Database::getConnection();
        $db->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ?")->execute([$_SESSION['user_id']]);
        $this->json(['status' => 'success']);
    }
}
